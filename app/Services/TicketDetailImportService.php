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
        'A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'L', 'M', 'N',
        'W', 'X', 'Y', 'Z', 'AA', 'AC', 'AY',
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

        $colMap = null;
        $lastTicketMeta = [];

        $hasUsageSheet = $this->xlsxReader->hasSheet($filePath, 'Usage Sparepart');
        $usageCostBySpk = $hasUsageSheet ? $this->loadUsageSparepartCosts($filePath) : [];
        $assignedUsageSpk = [];

        foreach ($this->xlsxReader->iterateSheetRows($filePath, $sheetName, self::REQUIRED_COLUMNS) as $r => $row) {
            if ($colMap === null) {
                $detected = $this->detectHeaderColumns($row);
                if ($detected !== null) {
                    $colMap = $detected;
                }
                continue;
            }

            $noVal = strtoupper($this->cleanText($row[$colMap['no']] ?? null));
            if ($noVal === 'TOTAL') {
                continue;
            }

            $stats['total_rows_scanned']++;

            $ticketCode = $this->cleanText($row[$colMap['code']] ?? null);
            $rawDate = $row[$colMap['request_date']] ?? null;
            $requestBy = $this->cleanText($row[$colMap['request_by']] ?? null);
            $branchCode = strtoupper($this->cleanText($row[$colMap['branch_code']] ?? null));
            $assetCode = $this->cleanText($row[$colMap['asset_code']] ?? null);
            $assetName = $this->cleanText($row[$colMap['asset_name']] ?? null);
            $rawStatus = strtoupper($this->cleanText($row[$colMap['status']] ?? null));

            // Sub-baris multi-task: No. dan Code kosong tetapi baris memiliki data yang masih satu paket dengan tiket sebelumnya
            // (bukan baris kosong biasa dan bukan tiket mandiri yang kebetulan Code-nya kosong).
            $isSubRow = ($noVal === '' && $ticketCode === '' && ! empty($lastTicketMeta)
                && ($branchCode !== '' || $requestBy !== '' || $assetName !== '')
                && ($requestBy === '' || $requestBy === $lastTicketMeta['request_by'])
                && ($assetCode === '' || $assetCode === $lastTicketMeta['asset_code']));
            if ($isSubRow && ! empty($lastTicketMeta)) {
                $ticketCode = $lastTicketMeta['code'];
                if ($branchCode === '') {
                    $branchCode = $lastTicketMeta['branch_code'];
                }
                if ($rawDate === null || $rawDate === '') {
                    $rawDate = $lastTicketMeta['request_date'];
                }
                if ($requestBy === '') {
                    $requestBy = $lastTicketMeta['request_by'];
                }
                if ($assetCode === '') {
                    $assetCode = $lastTicketMeta['asset_code'];
                }
                if ($assetName === '') {
                    $assetName = $lastTicketMeta['asset_name'];
                }
                if ($rawStatus === '') {
                    $rawStatus = $lastTicketMeta['status'];
                }
            }

            // Baris kosong (Request By kosong, atau Branch Code kosong / '0') -> abaikan
            if ($requestBy === '' || $branchCode === '' || $branchCode === '0') {
                $stats['skipped_empty']++;
                continue;
            }

            if (! $isSubRow) {
                $lastTicketMeta = [
                    'code' => $ticketCode,
                    'branch_code' => $branchCode,
                    'request_date' => $rawDate,
                    'request_by' => $requestBy,
                    'asset_code' => $assetCode,
                    'asset_name' => $assetName,
                    'status' => $rawStatus,
                ];
            }

            $problemSummary = $this->cleanText($row[$colMap['problem_summary']] ?? null);
            $problemDetail = $this->cleanText($row[$colMap['problem_detail']] ?? null);
            $orderNote = $this->cleanText($row[$colMap['order_note']] ?? null);
            $taskName = $this->cleanText($row[$colMap['task_name']] ?? null);
            $employee = $this->cleanText($row[$colMap['employee']] ?? null);
            $rawTotalTime = $row[$colMap['total_time']] ?? null;
            $noteX = $this->cleanText($row[$colMap['note']] ?? null);
            $rawCost = $row[$colMap['total_cost']] ?? null;
            $bulan = $colMap['bulan'] !== null ? strtoupper($this->cleanText($row[$colMap['bulan']] ?? null)) : '';
            $jenisSize = $colMap['jenis_size'] !== null ? strtoupper($this->cleanText($row[$colMap['jenis_size']] ?? null)) : '';

            // Koreksi master branch dari mentor: mesin INJ-62 (I62-LY555) ikut MMN meski di Excel tertulis MMS
            $branchCode = $this->resolveCorrectedBranchCode($branchCode, $assetCode, $assetName);

            if ($jenisSize === '') {
                $jenisSize = $this->classifyJenisSize($assetName, $assetCode);
            }

            // Total Time (kolom W / X) kosong / non-numeric / negatif diperlakukan sebagai 0
            $totalTime = max(0.0, $this->parseFloatValue($rawTotalTime));
            if ($hasUsageSheet) {
                if ($ticketCode !== '' && $ticketCode !== '-' && ! isset($assignedUsageSpk[$ticketCode])) {
                    $totalCost = (float) ($usageCostBySpk[$ticketCode] ?? 0.0);
                    $assignedUsageSpk[$ticketCode] = true;
                } else {
                    $totalCost = 0.0;
                }
            } else {
                $totalCost = $this->parseCostValue($rawCost);
            }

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

    /**
     * Deteksi baris header berdasarkan nama kolom (mendukung format mentah web baris 4
     * maupun format olahan mentor baris 1).
     *
     * @param  array<string, string>  $row
     * @return array<string, string|null>|null
     */
    private function detectHeaderColumns(array $row): ?array
    {
        $byName = [];
        foreach ($row as $col => $val) {
            $norm = strtolower(trim((string) $val));
            if ($norm !== '') {
                $byName[$norm] = $col;
            }
        }

        if (! isset($byName['branch code']) || ! isset($byName['request by'])) {
            return null;
        }

        return [
            'no' => $byName['no.'] ?? ($byName['no'] ?? 'A'),
            'code' => $byName['code'] ?? 'B',
            'branch_code' => $byName['branch code'] ?? 'C',
            'request_date' => $byName['request date'] ?? 'D',
            'request_by' => $byName['request by'] ?? 'E',
            'status' => $byName['ticket request state'] ?? ($byName['status'] ?? 'AA'),
            'asset_code' => $byName['asset code'] ?? 'G',
            'asset_name' => $byName['asset name'] ?? 'H',
            'problem_summary' => $byName['problem summary'] ?? 'I',
            'problem_detail' => $byName['problem detail'] ?? 'J',
            'order_note' => $byName['ticket order note'] ?? 'L',
            'task_name' => $byName['task name'] ?? 'M',
            'employee' => $byName['employee'] ?? 'N',
            'total_time' => $byName['total time'] ?? 'W',
            'note' => $byName['note'] ?? 'X',
            'total_cost' => $byName['total cost'] ?? 'Y',
            'bulan' => $byName['bulan'] ?? null,
            'jenis_size' => $byName['jenis/size'] ?? null,
        ];
    }

    /**
     * Klasifikasi otomatis JENIS/SIZE berdasarkan Asset Name dan Asset Code
     * sesuai urutan prioritas mentor.
     */
    public function classifyJenisSize(string $assetName, string $assetCode): string
    {
        $name = strtoupper($assetName);
        $code = strtoupper(trim($assetCode));

        foreach (['PALLETIZER', 'PTZ-', 'AOKI', 'BLOW MOULDING', 'BLW-', 'EBM-', 'CRUSHER', 'CONVEYOR', 'MIXER', 'MIX-'] as $kw) {
            if (str_contains($name, $kw)) {
                return 'OTHER';
            }
        }

        if (str_contains($name, 'ROBOT') || str_contains($name, 'RBT-')) {
            return 'ROBOT';
        }

        if (str_contains($name, 'PRINT') || str_contains($name, 'PRT-') || str_starts_with($code, 'P0') || str_starts_with($code, 'P1')) {
            return 'PRINTING';
        }

        $utilityKeywords = [
            'CHILLER', 'CHL-', 'AIR DRYER', 'ADR-', 'KOMPRESOR', 'COMPRESSOR', 'CMP-',
            'POMPA', 'PPA-', 'WATER', 'PANEL', 'COOLING', 'TOWER', 'HOIST', 'CRANE',
            'GENSET', 'TRAFO', 'UTILITY', 'BOILER', 'TANKI', 'TANGKI', 'FILTER',
            'VACCUM', 'VACUUM', 'MOT-', 'DEHUMIDIFIER', 'EMERGENCY LAMP', 'CEL-',
            'LAMPU', 'INSTALASI', 'PIPA', 'HYDRANT', 'APAR', 'LIFT',
        ];
        foreach ($utilityKeywords as $kw) {
            if (str_contains($name, $kw)) {
                return 'UTILITY';
            }
        }
        foreach (['APF', 'APM', 'IPK', 'ISL', 'MUT'] as $prefix) {
            if (str_starts_with($code, $prefix)) {
                return 'UTILITY';
            }
        }

        $injectionKeywords = ['INJECTION', 'INJ-', 'LIEN YU', 'HWAMDA', 'ENGEL', 'HAITIAN', 'NISSEI', 'SUMITOMO', 'TOSHIBA', 'JSW'];
        foreach ($injectionKeywords as $kw) {
            if (str_contains($name, $kw)) {
                return 'INJECTION';
            }
        }
        if (preg_match('/^I[0-9]/', $code) === 1) {
            return 'INJECTION';
        }

        return 'OTHER';
    }

    /**
     * Membaca sheet "Usage Sparepart" dan menjumlahkan kolom Subtotal per No SPK (Code)
     * agar biaya SPK dengan multi-task tidak terhitung ganda.
     *
     * @return array<string, float>
     */
    private function loadUsageSparepartCosts(string $filePath): array
    {
        $costs = [];
        $noCol = null;
        $codeCol = null;
        $subtotalCol = null;
        $lastCode = '';

        foreach ($this->xlsxReader->iterateSheetRows($filePath, 'Usage Sparepart', ['A', 'B', 'Z', 'AA', 'AB']) as $row) {
            if ($codeCol === null || $subtotalCol === null) {
                $byName = [];
                foreach ($row as $col => $val) {
                    $norm = strtolower(trim((string) $val));
                    if ($norm !== '') {
                        $byName[$norm] = $col;
                    }
                }
                if (isset($byName['code']) && isset($byName['subtotal'])) {
                    $noCol = $byName['no.'] ?? ($byName['no'] ?? 'A');
                    $codeCol = $byName['code'];
                    $subtotalCol = $byName['subtotal'];
                }
                continue;
            }

            $noVal = strtoupper($this->cleanText($row[$noCol] ?? null));
            if ($noVal === 'TOTAL') {
                continue;
            }

            $code = $this->cleanText($row[$codeCol] ?? null);
            if ($code === '' && $noVal === '' && $lastCode !== '') {
                $code = $lastCode;
            } elseif ($code !== '') {
                $lastCode = $code;
            }

            if ($code === '' || $code === '-') {
                continue;
            }

            $subtotal = $this->parseCostValue($row[$subtotalCol] ?? null);
            if (! isset($costs[$code])) {
                $costs[$code] = 0.0;
            }
            $costs[$code] += $subtotal;
        }

        return $costs;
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
