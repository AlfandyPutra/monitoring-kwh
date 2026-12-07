<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Machine;
use App\Models\MaintenanceTicket;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class TicketDetailImportService
{
    /**
     * Kolom yang dibaca dari sheet "Ticket Detail".
     * Kolom AS (DT) dan AT (PM) sengaja TIDAK dibaca karena rumus Excel mentah masih dobel.
     */
    private const REQUIRED_COLUMNS = [
        'B', 'C', 'D', 'E', 'G', 'H', 'I', 'J', 'L', 'M', 'N',
        'W', 'X', 'Y', 'AA', 'AC', 'AY',
    ];

    public function __construct(
        private readonly FastXlsxReader $xlsxReader = new FastXlsxReader()
    ) {}

    public function import(string $filePath, string $sheetName = 'Ticket Detail'): array
    {
        if (! is_file($filePath)) {
            throw new \RuntimeException("File Excel tidak ditemukan: {$filePath}");
        }

        $records = [];

        $stats = [
            'total_rows_scanned' => 0,
            'skipped_empty' => 0,
            'valid_rows' => 0,
            'dt_rows' => 0,
            'pm_rows' => 0,
            'dt_hours' => 0.0,
            'pm_hours' => 0.0,
            'total_hours' => 0.0,
            'by_branch' => [],
            'by_jenis_size' => [],
        ];

        $branchNames = [
            'MMM' => ['name' => 'PT Mitra Mulia Makmur — Sidoarjo', 'city' => 'Sidoarjo'],
            'MMN' => ['name' => 'PT Mitra Mulia Makmur — Nganjuk', 'city' => 'Nganjuk'],
            'MMS' => ['name' => 'PT Mitra Mulia Makmur — Serang', 'city' => 'Serang'],
            'MMG' => ['name' => 'PT Mitra Mulia Makmur — Malang', 'city' => 'Malang'],
        ];

        $branchMap = Branch::pluck('id', 'code')->all();
        $machineMap = Machine::pluck('id', 'code')->all();
        $updatedMachineCodes = [];

        foreach ($this->xlsxReader->iterateSheetRows($filePath, $sheetName, self::REQUIRED_COLUMNS) as $r => $row) {
            if ($r <= 1) {
                continue;
            }

            $stats['total_rows_scanned']++;

            // Kolom utama sesuai spesifikasi mentor:
            // E = Request By, C = Branch Code, AC = BULAN, AY = JENIS/SIZE, H = Asset Name, W = Total Time
            // PENTING: Jangan pernah membaca kolom AS (DT) atau AT (PM) dari Excel karena rumus mentah ganda.
            $requestBy = $this->cleanText($row['E'] ?? null);
            $branchCode = strtoupper($this->cleanText($row['C'] ?? null));

            // Baris kosong (Request By kosong, atau Branch Code kosong / '0') -> abaikan
            if ($requestBy === '' || $branchCode === '' || $branchCode === '0') {
                $stats['skipped_empty']++;
                continue;
            }

            $ticketCode = $this->cleanText($row['B'] ?? null);
            $rawDate = $row['D'] ?? null;
            $assetCode = $this->cleanText($row['G'] ?? null);
            $assetName = $this->cleanText($row['H'] ?? null);
            $problemSummary = $this->cleanText($row['I'] ?? null);
            $problemDetail = $this->cleanText($row['J'] ?? null);
            $orderNote = $this->cleanText($row['L'] ?? null);
            $taskName = $this->cleanText($row['M'] ?? null);
            $employee = $this->cleanText($row['N'] ?? null);
            $rawTotalTime = $row['W'] ?? null;
            $noteX = $this->cleanText($row['X'] ?? null);
            $rawCost = $row['Y'] ?? null;
            $rawStatus = strtoupper($this->cleanText($row['AA'] ?? null));
            $bulan = strtoupper($this->cleanText($row['AC'] ?? null));
            $jenisSize = strtoupper($this->cleanText($row['AY'] ?? null));

            // Koreksi master branch dari mentor: mesin INJ-62 (I62-LY555) ikut MMN meski di Excel tertulis MMS
            $branchCode = $this->resolveCorrectedBranchCode($branchCode, $assetCode, $assetName);

            if ($jenisSize === '') {
                $jenisSize = 'OTHER';
            }

            // Total Time (kolom W) kosong / non-numeric diperlakukan sebagai 0
            $totalTime = $this->parseFloatValue($rawTotalTime);
            $totalCost = $this->parseCostValue($rawCost);

            // Aturan Bisnis Baru Mentor berdasarkan kolom Request By (E):
            // 1. Mengandung "PLANNER" (case-insensitive) -> PM / Perawatan, DT = 0
            // 2. Selain "PLANNER" (dan tidak kosong) -> Downtime (DT), PM = 0
            $isPlanner = stripos($requestBy, 'PLANNER') !== false;
            $type = $isPlanner ? 'PM' : 'DT';
            $dtHours = $isPlanner ? 0.0 : $totalTime;
            $pmHours = $isPlanner ? $totalTime : 0.0;
            $costDt = $isPlanner ? 0.0 : $totalCost;
            $costPm = $isPlanner ? $totalCost : 0.0;

            if (! isset($branchMap[$branchCode])) {
                $meta = $branchNames[$branchCode] ?? [
                    'name' => "PT Mitra Mulia Makmur — {$branchCode}",
                    'city' => $branchCode,
                ];
                $branch = Branch::updateOrCreate(['code' => $branchCode], $meta);
                $branchMap[$branchCode] = $branch->id;
            }
            $branchId = $branchMap[$branchCode];

            $machineCode = $assetCode !== '' ? $assetCode : ($assetName !== '' ? $assetName : "UNKNOWN-{$branchCode}-{$r}");
            $mappedCategory = $this->mapCategoryEnum($jenisSize);

            if (! isset($machineMap[$machineCode])) {
                $machine = Machine::updateOrCreate(
                    ['code' => $machineCode],
                    [
                        'branch_id' => $branchId,
                        'unit_name' => $assetName !== '' ? $assetName : $machineCode,
                        'category' => $mappedCategory,
                        'jenis_size' => $jenisSize,
                        'operational_status' => 'No Order',
                    ]
                );
                $machineMap[$machineCode] = $machine->id;
                $updatedMachineCodes[$machineCode] = true;
            } elseif (! isset($updatedMachineCodes[$machineCode])) {
                Machine::where('id', $machineMap[$machineCode])->update([
                    'branch_id' => $branchId,
                    'unit_name' => $assetName !== '' ? $assetName : $machineCode,
                    'category' => $mappedCategory,
                    'jenis_size' => $jenisSize,
                ]);
                $updatedMachineCodes[$machineCode] = true;
            }

            $problemText = $problemSummary !== '' ? $problemSummary : ($problemDetail !== '' ? $problemDetail : '-');
            if ($problemDetail !== '' && $problemDetail !== $problemSummary && $problemSummary !== '') {
                $problemText = "{$problemSummary} — {$problemDetail}";
            }

            $sparepartText = $orderNote !== '' && $orderNote !== '-' ? $orderNote : ($noteX !== '' && $noteX !== '-' ? $noteX : ($taskName !== '' ? $taskName : '-'));

            $ticketDate = $this->parseDateValue($rawDate);
            if ($bulan === '' && $ticketDate !== null) {
                $bulan = strtoupper(Carbon::parse($ticketDate)->format('M'));
            }

            $records[] = [
                'ticket_number' => $ticketCode !== '' ? $ticketCode : '-',
                'request_by' => $requestBy,
                'branch_id' => $branchId,
                'machine_id' => $machineMap[$machineCode],
                'jenis_size' => $jenisSize,
                'asset_name' => $assetName !== '' ? $assetName : $machineCode,
                'ticket_date' => $ticketDate ?? '2026-11-01',
                'bulan' => $bulan !== '' ? $bulan : 'NOV',
                'type' => $type,
                'dt_hours' => $dtHours,
                'pm_hours' => $pmHours,
                'cost_dt' => $costDt,
                'cost_pm' => $costPm,
                'status' => $this->mapStatusEnum($rawStatus),
                'problem_description' => $problemText,
                'sparepart_action' => $sparepartText,
                'pic_technician' => $employee !== '' && $employee !== '-' ? $employee : null,
            ];

            // Akumulasi statistik verifikasi
            $stats['valid_rows']++;
            if ($isPlanner) {
                $stats['pm_rows']++;
            } else {
                $stats['dt_rows']++;
            }
            $stats['dt_hours'] += $dtHours;
            $stats['pm_hours'] += $pmHours;

            if (! isset($stats['by_branch'][$branchCode])) {
                $stats['by_branch'][$branchCode] = ['dt_rows' => 0, 'pm_rows' => 0, 'dt_hours' => 0.0, 'pm_hours' => 0.0, 'total_hours' => 0.0];
            }
            $stats['by_branch'][$branchCode][$isPlanner ? 'pm_rows' : 'dt_rows']++;
            $stats['by_branch'][$branchCode]['dt_hours'] += $dtHours;
            $stats['by_branch'][$branchCode]['pm_hours'] += $pmHours;
            $stats['by_branch'][$branchCode]['total_hours'] += ($dtHours + $pmHours);

            if (! isset($stats['by_jenis_size'][$jenisSize])) {
                $stats['by_jenis_size'][$jenisSize] = ['dt_rows' => 0, 'pm_rows' => 0, 'dt_hours' => 0.0, 'pm_hours' => 0.0, 'total_hours' => 0.0];
            }
            $stats['by_jenis_size'][$jenisSize][$isPlanner ? 'pm_rows' : 'dt_rows']++;
            $stats['by_jenis_size'][$jenisSize]['dt_hours'] += $dtHours;
            $stats['by_jenis_size'][$jenisSize]['pm_hours'] += $pmHours;
            $stats['by_jenis_size'][$jenisSize]['total_hours'] += ($dtHours + $pmHours);
        }

        // Simpan ke database secara atomik (bersihkan tiket lama agar tidak dobel)
        $now = now();
        $isMysql = DB::getDriverName() === 'mysql';
        if ($isMysql) {
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        }
        MaintenanceTicket::truncate();
        if ($isMysql) {
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        }

        foreach (array_chunk($records, 250) as $chunk) {
            $batch = array_map(fn ($row) => array_merge($row, [
                'created_at' => $now,
                'updated_at' => $now,
            ]), $chunk);
            MaintenanceTicket::insert($batch);
        }

        Cache::store('file')->forget('maintenance_dashboard_payload_v2');
        Cache::forget('maintenance_dashboard_payload_v2');
        Cache::forget('maintenance_dashboard_payload_v1');
        Cache::forget('portal_summary_stats');

        // Pembulatan tampilan 2 desimal pada ringkasan statistik
        $stats['dt_hours'] = round($stats['dt_hours'], 2);
        $stats['pm_hours'] = round($stats['pm_hours'], 2);
        $stats['total_hours'] = round($stats['dt_hours'] + $stats['pm_hours'], 2);

        foreach ($stats['by_branch'] as &$bStat) {
            $bStat['dt_hours'] = round($bStat['dt_hours'], 2);
            $bStat['pm_hours'] = round($bStat['pm_hours'], 2);
            $bStat['total_hours'] = round($bStat['total_hours'], 2);
        }
        unset($bStat);
        ksort($stats['by_branch']);

        foreach ($stats['by_jenis_size'] as &$jStat) {
            $jStat['dt_hours'] = round($jStat['dt_hours'], 2);
            $jStat['pm_hours'] = round($jStat['pm_hours'], 2);
            $jStat['total_hours'] = round($jStat['total_hours'], 2);
        }
        unset($jStat);

        return $stats;
    }

    private function resolveCorrectedBranchCode(string $branchCode, string $assetCode, string $assetName): string
    {
        if (
            strtoupper($assetCode) === 'I62-LY555'
            || preg_match('/\bINJ-?62\b/i', $assetName) === 1
        ) {
            return 'MMN';
        }

        return $branchCode;
    }

    private function cleanText(mixed $val): string
    {
        if ($val === null) {
            return '';
        }

        return trim((string) $val);
    }

    private function parseFloatValue(mixed $val): float
    {
        if ($val === null || $val === '') {
            return 0.0;
        }
        if (is_int($val) || is_float($val)) {
            return (float) $val;
        }
        $str = trim((string) $val);
        $str = str_replace(['*', ' '], '', $str);
        if ($str === '' || $str === '-') {
            return 0.0;
        }
        if (is_numeric($str)) {
            return (float) $str;
        }
        $normalized = str_replace(',', '.', $str);

        return is_numeric($normalized) ? (float) $normalized : 0.0;
    }

    private function parseCostValue(mixed $val): float
    {
        if ($val === null || $val === '') {
            return 0.0;
        }
        if (is_int($val) || is_float($val)) {
            return (float) $val;
        }
        $clean = preg_replace('/[^0-9.\-]/', '', str_replace(',', '', (string) $val));

        return is_numeric($clean) ? (float) $clean : 0.0;
    }

    private function parseDateValue(mixed $val): ?string
    {
        if ($val === null || $val === '' || $val === '0' || $val === 0) {
            return null;
        }
        if (is_numeric($val) && (float) $val > 25569) {
            try {
                $days = (int) floor((float) $val);

                return Carbon::create(1899, 12, 30, 0, 0, 0, 'UTC')->addDays($days)->format('Y-m-d');
            } catch (\Throwable) {
                return null;
            }
        }
        $str = trim((string) $val);
        foreach (['d-m-Y', 'Y-m-d', 'd/m/Y', 'Y/m/d'] as $fmt) {
            try {
                $dt = Carbon::createFromFormat($fmt, $str);
                if ($dt !== false) {
                    return $dt->format('Y-m-d');
                }
            } catch (\Throwable) {
            }
        }

        return null;
    }

    private function mapCategoryEnum(string $jenisSize): string
    {
        return match ($jenisSize) {
            'INJECTION' => 'Injection',
            'PRINTING' => 'Printing',
            'BLOWING' => 'Blowing',
            'UTILITY' => 'Utility',
            'ROBOT' => 'Robot',
            'AUXILIARY' => 'Auxiliary',
            default => 'Lain-lain',
        };
    }

    private function mapStatusEnum(string $rawStatus): string
    {
        return match ($rawStatus) {
            'OPEN' => 'OPEN',
            'PROSES', 'ASSIGNMENT', 'ON PROGRESS', 'IN PROGRESS' => 'ASSIGNMENT',
            'OUTSTANDING', 'WAITING_TO_CLOSE', 'WAITING TO CLOSE' => 'WAITING_TO_CLOSE',
            default => 'CLOSED',
        };
    }
}
