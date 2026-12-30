<?php

namespace App\Services;

use App\Models\Machine;
use App\Models\MaintenanceTicket;
use Carbon\Carbon;

class MentorReportXlsxExportService
{
    private const ROBOT_TO_INJ_BY_BRANCH = [
        'MMM' => [
            'RBT-01' => 'INJ-131', 'RBT-02' => 'INJ-134', 'RBT-03' => 'INJ-136', 'RBT-04' => 'INJ-183',
            'RBT-05' => 'INJ-78',  'RBT-09' => 'INJ-118', 'RBT-10' => 'INJ-103', 'RBT-12' => 'INJ-108',
            'RBT-13' => 'INJ-107', 'RBT-14' => 'I128-LY155', 'RBT-15' => 'INJ-83', 'RBT-16' => 'INJ-145',
            'RBT-18' => 'INJ-106', 'RBT-22' => 'INJ-144', 'RBT-23' => 'INJ-99',  'RBT-24' => 'INJ-141',
            'RBT-28' => 'INJ-178', 'RBT-29' => 'INJ-176', 'RBT-30' => 'INJ-177', 'RBT-32' => 'INJ-138',
            'RBT-34' => 'INJ-105', 'RBT-35' => 'INJ-104', 'RBT-36' => 'INJ-140', 'RBT-37' => 'INJ-175',
            'RBT-40' => 'INJ-117', 'RBT-41' => 'INJ-116', 'RBT-42' => 'INJ-135', 'RBT-43' => 'INJ-142',
            'RBT-44' => 'INJ-88',  'RBT-45' => 'INJ-92',  'RBT-46' => 'INJ-143', 'RBT-47' => 'INJ-179',
            'RBT-48' => 'INJ-139', 'RBT-49' => 'INJ-133', 'RBT-54' => 'INJ-155', 'RBT-55' => 'INJ-153',
        ],
        'MMN' => [
            'RBT-08' => 'INJ-174', 'RBT-25' => 'INJ-158', 'RBT-33' => 'INJ-157', 'RBT-38' => 'INJ-180',
            'RBT-39' => 'INJ-152', 'RBT-50' => 'INJ-162', 'RBT-51' => 'INJ-154', 'RBT-52' => 'INJ-156',
        ],
        'MMS' => [
            'RBT-06' => 'INJ-129', 'RBT-07' => 'INJ-130', 'RBT-11' => 'INJ-43',  'RBT-17' => 'INJ-148',
            'RBT-19' => 'INJ-151', 'RBT-20' => 'INJ-149', 'RBT-21' => 'INJ-150', 'RBT-26' => 'INJ-42',
            'RBT-27' => 'INJ-146', 'RBT-31' => 'INJ-147', 'RBT-53' => 'INJ-159',
        ],
    ];

    /**
     * Menghasilkan konten biner .xlsx multi-sheet sesuai format laporan bulanan mentor:
     * - scope = 'UTILITY'  -> 2 sheet: COST, DOWNTIME
     * - scope = 'PRODUKSI' -> 3 sheet: COST, DOWNTIME, FREKUENSI DT
     *
     * @param  array<string, mixed>  $filters
     */
    public function generateXlsxBinary(string $scope, array $filters): string
    {
        $scope = strtoupper($scope) === 'UTILITY' ? 'UTILITY' : 'PRODUKSI';
        $dataset = $this->collectReportData($scope, $filters);

        $sheets = [
            [
                'name' => 'COST',
                'widths' => [8, 36, 13, 24, 10, 34, 38, 18],
                'rows' => $this->buildCostSheetRows($scope, $dataset, $filters),
            ],
            [
                'name' => 'DOWNTIME',
                'widths' => [8, 36, 13, 24, 34, 38, 16, 16],
                'rows' => $this->buildDowntimeSheetRows($scope, $dataset, $filters),
            ],
        ];

        if ($scope === 'PRODUKSI') {
            $sheets[] = [
                'name' => 'FREKUENSI DT',
                'widths' => [8, 36, 13, 24, 34, 36, 18, 14],
                'rows' => $this->buildFrekuensiSheetRows($dataset, $filters),
            ];
        }

        return $this->compileWorkbookXlsx($sheets);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function collectReportData(string $scope, array $filters): array
    {
        $branchFilter = strtoupper(trim((string) ($filters['branch'] ?? 'ALL')));
        $bulanFilter = strtoupper(trim((string) ($filters['bulan'] ?? 'ALL')));
        $categoryFilter = strtoupper(trim((string) ($filters['category'] ?? 'ALL')));
        $machineCodeFilter = trim((string) ($filters['machineCode'] ?? 'ALL'));
        $startDate = trim((string) ($filters['startDate'] ?? ''));
        $endDate = trim((string) ($filters['endDate'] ?? ''));
        $mergeRobot = filter_var($filters['mergeRobot'] ?? true, FILTER_VALIDATE_BOOLEAN);

        $machines = Machine::with('branch:id,code')
            ->select(['id', 'branch_id', 'code', 'unit_name', 'category', 'jenis_size'])
            ->get();

        $injLookup = [];
        foreach (self::ROBOT_TO_INJ_BY_BRANCH as $bCode => $map) {
            $injLookup[$bCode] = [];
            foreach ($map as $rbtKey => $injPrefix) {
                $target = $machines->first(function (Machine $m) use ($bCode, $injPrefix) {
                    if (($m->branch?->code ?? '') !== $bCode) {
                        return false;
                    }
                    $codeUp = strtoupper($m->code);
                    $nameUp = strtoupper($m->unit_name);

                    return $codeUp === $injPrefix || str_starts_with($nameUp, $injPrefix . ' ') || $nameUp === $injPrefix;
                });
                if ($target) {
                    $injLookup[$bCode][$rbtKey] = $target;
                }
            }
        }

        $tickets = MaintenanceTicket::with(['branch:id,code', 'machine:id,code,unit_name,category,jenis_size'])
            ->where('type', '!=', 'EMPTY')
            ->get();

        $machineAgg = [];
        $scopeLogs = [];

        foreach ($tickets as $t) {
            $reqBy = trim((string) ($t->request_by ?? ''));
            $branchCode = $t->branch?->code ?? 'MMM';
            $dateStr = $t->ticket_date?->format('Y-m-d') ?? '2026-11-01';
            $bulanStr = strtoupper(trim((string) ($t->bulan ?: Carbon::parse($dateStr)->format('M'))));

            if ($branchFilter !== 'ALL' && $branchCode !== $branchFilter) {
                continue;
            }
            if ($bulanFilter !== 'ALL' && $bulanStr !== $bulanFilter) {
                continue;
            }
            if ($startDate !== '' && $dateStr < $startDate) {
                continue;
            }
            if ($endDate !== '' && $dateStr > $endDate) {
                continue;
            }

            $machineCode = $t->machine?->code ?? '-';
            $unitName = $t->asset_name ?: ($t->machine?->unit_name ?? $machineCode);
            $jenisSize = strtoupper(trim((string) ($t->jenis_size ?: $t->machine?->jenis_size ?: $t->machine?->category ?: 'OTHER')));
            if ($jenisSize === 'LAIN-LAIN') {
                $jenisSize = 'OTHER';
            }

            $mergedFrom = null;
            if ($mergeRobot && isset($injLookup[$branchCode])) {
                $hay = strtoupper("{$unitName} {$machineCode}");
                if (preg_match('/\b(RBT-\d+)\b/', $hay, $m)) {
                    $rbtKey = $m[1];
                    if (isset($injLookup[$branchCode][$rbtKey])) {
                        $targetM = $injLookup[$branchCode][$rbtKey];
                        $mergedFrom = $rbtKey;
                        $machineCode = $targetM->code;
                        $unitName = $targetM->unit_name;
                        $jenisSize = 'INJECTION';
                    }
                }
            }

            if ($machineCodeFilter !== 'ALL' && $machineCode !== $machineCodeFilter) {
                continue;
            }
            if ($categoryFilter !== 'ALL' && $jenisSize !== $categoryFilter) {
                continue;
            }

            $isUtility = $jenisSize === 'UTILITY';
            if ($scope === 'UTILITY' && ! $isUtility) {
                continue;
            }
            if ($scope === 'PRODUKSI' && $isUtility) {
                continue;
            }

            $isPm = $reqBy !== '' ? (stripos($reqBy, 'PLANNER') !== false) : ($t->type === 'PM');
            $dtHours = $isPm ? 0.0 : (float) $t->dt_hours;
            $pmHours = $isPm ? (float) $t->pm_hours : 0.0;
            $costDt = $isPm ? 0.0 : (float) $t->cost_dt;
            $costPm = $isPm ? (float) $t->cost_pm : 0.0;

            if (! isset($machineAgg[$machineCode])) {
                $machineAgg[$machineCode] = [
                    'code' => $machineCode,
                    'unitName' => $unitName,
                    'branch' => $branchCode,
                    'jenisSize' => $jenisSize,
                    'dtRepair' => 0.0,
                    'dtPm' => 0.0,
                    'costDt' => 0.0,
                    'costPm' => 0.0,
                    'totalCost' => 0.0,
                    'logs' => [],
                ];
            }

            $machineAgg[$machineCode]['dtRepair'] += $dtHours;
            $machineAgg[$machineCode]['dtPm'] += $pmHours;
            $machineAgg[$machineCode]['costDt'] += $costDt;
            $machineAgg[$machineCode]['costPm'] += $costPm;
            $machineAgg[$machineCode]['totalCost'] += ($costDt + $costPm);

            $logItem = [
                'date' => $dateStr,
                'ticketCode' => $t->ticket_number,
                'branch' => $branchCode,
                'code' => $machineCode,
                'unitName' => $unitName,
                'isPm' => $isPm,
                'dtRepair' => $dtHours,
                'pmRegular' => $pmHours,
                'costDt' => $costDt,
                'costPm' => $costPm,
                'totalCost' => $costDt + $costPm,
                'problem' => $t->problem_description ?? '-',
                'sparepart' => $t->sparepart_action ?? '-',
                'pic' => $t->pic_technician ?? '-',
                'mergedFrom' => $mergedFrom,
            ];

            $machineAgg[$machineCode]['logs'][] = $logItem;
            $scopeLogs[] = $logItem;
        }

        $machineList = array_values($machineAgg);

        return [
            'machines' => $machineList,
            'logs' => $scopeLogs,
            'costDtTotal' => array_sum(array_column($machineList, 'costDt')),
            'costPmTotal' => array_sum(array_column($machineList, 'costPm')),
            'costGrandTotal' => array_sum(array_column($machineList, 'totalCost')),
            'dtHoursTotal' => array_sum(array_column($machineList, 'dtRepair')),
            'pmHoursTotal' => array_sum(array_column($machineList, 'dtPm')),
        ];
    }

    /**
     * @param  array<string, mixed>  $dataset
     * @param  array<string, mixed>  $filters
     * @return array<int, array<string, mixed>>
     */
    private function buildCostSheetRows(string $scope, array $dataset, array $filters): array
    {
        $subBagian = $scope === 'UTILITY' ? 'ENGINEERING & MAINTENANCE UTILITY' : 'ENGINEERING & MAINTENANCE PRODUKSI';
        $rows = $this->buildBannerHeaderRows($subBagian, $filters);

        $rows[] = ['cells' => [['col' => 0, 'val' => "1. BIAYA {$subBagian}", 'style' => 2, 'span' => 8]]];
        $rows[] = ['cells' => [
            ['col' => 0, 'val' => 'Cost DT Total (Rp)', 'style' => 4, 'span' => 6],
            ['col' => 6, 'val' => round($dataset['costDtTotal']), 'style' => 6, 'type' => 'n', 'span' => 2],
        ]];
        $rows[] = ['cells' => [
            ['col' => 0, 'val' => 'Cost PM Total (Rp)', 'style' => 4, 'span' => 6],
            ['col' => 6, 'val' => round($dataset['costPmTotal']), 'style' => 6, 'type' => 'n', 'span' => 2],
        ]];
        $rows[] = ['cells' => [
            ['col' => 0, 'val' => 'Total Cost DT + PM (Rp)', 'style' => 8, 'span' => 6],
            ['col' => 6, 'val' => round($dataset['costGrandTotal']), 'style' => 9, 'type' => 'n', 'span' => 2],
        ]];

        $rows[] = ['cells' => [['col' => 0, 'val' => '', 'style' => 0]]];

        $pareto5 = $dataset['machines'];
        usort($pareto5, fn ($a, $b) => $b['totalCost'] <=> $a['totalCost']);
        $pareto5 = array_slice(array_values(array_filter($pareto5, fn ($m) => $m['totalCost'] > 0)), 0, 5);

        $rows[] = ['cells' => [
            ['col' => 0, 'val' => 'Rank', 'style' => 3],
            ['col' => 1, 'val' => "Pareto 5 Besar Cost ({$scope})", 'style' => 3, 'span' => 5],
            ['col' => 6, 'val' => 'Total Biaya (Rp)', 'style' => 3, 'span' => 2],
        ]];

        if (empty($pareto5)) {
            $rows[] = ['cells' => [['col' => 0, 'val' => 'Tidak ada data biaya pada periode/filter ini.', 'style' => 5, 'span' => 8]]];
        } else {
            foreach ($pareto5 as $idx => $m) {
                $rows[] = ['cells' => [
                    ['col' => 0, 'val' => $idx + 1, 'style' => 5, 'type' => 'n'],
                    ['col' => 1, 'val' => "{$m['code']} — {$m['unitName']}", 'style' => 4, 'span' => 5],
                    ['col' => 6, 'val' => round($m['totalCost']), 'style' => 6, 'type' => 'n', 'span' => 2],
                ]];
            }
        }

        $rows[] = ['cells' => [['col' => 0, 'val' => '', 'style' => 0]]];
        $rows[] = ['cells' => [['col' => 0, 'val' => "RINCIAN TIKET PARETO 5 BESAR COST ({$scope})", 'style' => 2, 'span' => 8]]];
        $rows[] = ['cells' => [
            ['col' => 0, 'val' => 'No', 'style' => 3],
            ['col' => 1, 'val' => 'Mesin', 'style' => 3],
            ['col' => 2, 'val' => 'Tgl', 'style' => 3],
            ['col' => 3, 'val' => 'Ticket Request', 'style' => 3],
            ['col' => 4, 'val' => 'Tipe', 'style' => 3],
            ['col' => 5, 'val' => 'Masalah / Problem', 'style' => 3],
            ['col' => 6, 'val' => 'Tindakan / Sparepart', 'style' => 3],
            ['col' => 7, 'val' => 'Total (Rp)', 'style' => 3],
        ]];

        $detailNo = 1;
        foreach ($pareto5 as $m) {
            $costLogs = array_values(array_filter($m['logs'], fn ($l) => $l['totalCost'] > 0));
            usort($costLogs, fn ($a, $b) => $b['totalCost'] <=> $a['totalCost']);
            foreach ($costLogs as $l) {
                $machineLabel = $m['unitName'] . ($l['mergedFrom'] ? " (Dari {$l['mergedFrom']})" : '');
                $rows[] = ['cells' => [
                    ['col' => 0, 'val' => $detailNo++, 'style' => 5, 'type' => 'n'],
                    ['col' => 1, 'val' => $machineLabel, 'style' => 4],
                    ['col' => 2, 'val' => $l['date'], 'style' => 5],
                    ['col' => 3, 'val' => $l['ticketCode'], 'style' => 5],
                    ['col' => 4, 'val' => $l['isPm'] ? 'PM' : 'DT', 'style' => 5],
                    ['col' => 5, 'val' => $l['problem'], 'style' => 4],
                    ['col' => 6, 'val' => $l['sparepart'], 'style' => 4],
                    ['col' => 7, 'val' => round($l['totalCost']), 'style' => 6, 'type' => 'n'],
                ]];
            }
        }

        if ($detailNo === 1) {
            $rows[] = ['cells' => [['col' => 0, 'val' => 'Tidak ada rincian tiket berbiaya.', 'style' => 5, 'span' => 8]]];
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $dataset
     * @param  array<string, mixed>  $filters
     * @return array<int, array<string, mixed>>
     */
    private function buildDowntimeSheetRows(string $scope, array $dataset, array $filters): array
    {
        $subBagian = $scope === 'UTILITY' ? 'ENGINEERING & MAINTENANCE UTILITY' : 'ENGINEERING & MAINTENANCE PRODUKSI';
        $rows = $this->buildBannerHeaderRows($subBagian, $filters);

        $rows[] = ['cells' => [['col' => 0, 'val' => "2. DOWNTIME {$subBagian}", 'style' => 2, 'span' => 8]]];
        $rows[] = ['cells' => [
            ['col' => 0, 'val' => 'DT Total (Jam)', 'style' => 4, 'span' => 6],
            ['col' => 6, 'val' => round($dataset['dtHoursTotal'], 2), 'style' => 7, 'type' => 'n', 'span' => 2],
        ]];
        $rows[] = ['cells' => [
            ['col' => 0, 'val' => 'PM Total (Jam)', 'style' => 4, 'span' => 6],
            ['col' => 6, 'val' => round($dataset['pmHoursTotal'], 2), 'style' => 7, 'type' => 'n', 'span' => 2],
        ]];
        $rows[] = ['cells' => [
            ['col' => 0, 'val' => 'Total DT + PM (Jam)', 'style' => 10, 'span' => 6],
            ['col' => 6, 'val' => round($dataset['dtHoursTotal'] + $dataset['pmHoursTotal'], 2), 'style' => 11, 'type' => 'n', 'span' => 2],
        ]];

        $rows[] = ['cells' => [['col' => 0, 'val' => '', 'style' => 0]]];

        $pareto5 = $dataset['machines'];
        usort($pareto5, fn ($a, $b) => $b['dtRepair'] <=> $a['dtRepair']);
        $pareto5 = array_slice(array_values(array_filter($pareto5, fn ($m) => $m['dtRepair'] > 0)), 0, 5);

        $rows[] = ['cells' => [
            ['col' => 0, 'val' => 'Rank', 'style' => 3],
            ['col' => 1, 'val' => "Pareto 5 Besar DT ({$scope})", 'style' => 3, 'span' => 5],
            ['col' => 6, 'val' => 'Downtime (Jam)', 'style' => 3, 'span' => 2],
        ]];

        if (empty($pareto5)) {
            $rows[] = ['cells' => [['col' => 0, 'val' => 'Tidak ada data downtime pada periode/filter ini.', 'style' => 5, 'span' => 8]]];
        } else {
            foreach ($pareto5 as $idx => $m) {
                $rows[] = ['cells' => [
                    ['col' => 0, 'val' => $idx + 1, 'style' => 5, 'type' => 'n'],
                    ['col' => 1, 'val' => "{$m['code']} — {$m['unitName']}", 'style' => 4, 'span' => 5],
                    ['col' => 6, 'val' => round($m['dtRepair'], 2), 'style' => 7, 'type' => 'n', 'span' => 2],
                ]];
            }
        }

        $rows[] = ['cells' => [['col' => 0, 'val' => '', 'style' => 0]]];
        $rows[] = ['cells' => [['col' => 0, 'val' => "RINCIAN TIKET PARETO 5 BESAR DOWNTIME ({$scope})", 'style' => 2, 'span' => 8]]];
        $rows[] = ['cells' => [
            ['col' => 0, 'val' => 'No', 'style' => 3],
            ['col' => 1, 'val' => 'Mesin', 'style' => 3],
            ['col' => 2, 'val' => 'Tgl', 'style' => 3],
            ['col' => 3, 'val' => 'No SPK', 'style' => 3],
            ['col' => 4, 'val' => 'Masalah / Problem', 'style' => 3],
            ['col' => 5, 'val' => 'Tindakan / Sparepart', 'style' => 3],
            ['col' => 6, 'val' => 'PIC', 'style' => 3],
            ['col' => 7, 'val' => 'Jam DT', 'style' => 3],
        ]];

        $detailNo = 1;
        foreach ($pareto5 as $m) {
            $dtLogs = array_values(array_filter($m['logs'], fn ($l) => ! $l['isPm'] && $l['dtRepair'] != 0.0));
            usort($dtLogs, fn ($a, $b) => $b['dtRepair'] <=> $a['dtRepair']);
            foreach ($dtLogs as $l) {
                $machineLabel = $m['unitName'] . ($l['mergedFrom'] ? " (Dari {$l['mergedFrom']})" : '');
                $rows[] = ['cells' => [
                    ['col' => 0, 'val' => $detailNo++, 'style' => 5, 'type' => 'n'],
                    ['col' => 1, 'val' => $machineLabel, 'style' => 4],
                    ['col' => 2, 'val' => $l['date'], 'style' => 5],
                    ['col' => 3, 'val' => $l['ticketCode'], 'style' => 5],
                    ['col' => 4, 'val' => $l['problem'], 'style' => 4],
                    ['col' => 5, 'val' => $l['sparepart'], 'style' => 4],
                    ['col' => 6, 'val' => $l['pic'], 'style' => 5],
                    ['col' => 7, 'val' => round($l['dtRepair'], 2), 'style' => 7, 'type' => 'n'],
                ]];
            }
        }

        if ($scope === 'UTILITY') {
            $allLogs = $dataset['logs'];
            $dtGtHalf = count(array_filter($allLogs, fn ($l) => ! $l['isPm'] && $l['dtRepair'] > 0.5));
            $dtLeHalf = count(array_filter($allLogs, fn ($l) => ! $l['isPm'] && $l['dtRepair'] <= 0.5));
            $pmCount = count(array_filter($allLogs, fn ($l) => $l['isPm']));

            $rows[] = ['cells' => [['col' => 0, 'val' => '', 'style' => 0]]];
            $rows[] = ['cells' => [['col' => 0, 'val' => 'REKAPITULASI SPK UTILITY', 'style' => 2, 'span' => 8]]];
            $rows[] = ['cells' => [['col' => 0, 'val' => 'Total SPK Utility', 'style' => 4, 'span' => 6], ['col' => 6, 'val' => count($allLogs), 'style' => 5, 'type' => 'n', 'span' => 2]]];
            $rows[] = ['cells' => [['col' => 0, 'val' => 'SPK DT Utility > 0,5 Jam', 'style' => 4, 'span' => 6], ['col' => 6, 'val' => $dtGtHalf, 'style' => 5, 'type' => 'n', 'span' => 2]]];
            $rows[] = ['cells' => [['col' => 0, 'val' => 'SPK DT Utility <= 0,5 Jam', 'style' => 4, 'span' => 6], ['col' => 6, 'val' => $dtLeHalf, 'style' => 5, 'type' => 'n', 'span' => 2]]];
            $rows[] = ['cells' => [['col' => 0, 'val' => 'SPK PM / Perawatan Utility', 'style' => 4, 'span' => 6], ['col' => 6, 'val' => $pmCount, 'style' => 5, 'type' => 'n', 'span' => 2]]];
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $dataset
     * @param  array<string, mixed>  $filters
     * @return array<int, array<string, mixed>>
     */
    private function buildFrekuensiSheetRows(array $dataset, array $filters): array
    {
        $rows = $this->buildBannerHeaderRows('ENGINEERING & MAINTENANCE PRODUKSI', $filters);
        $rows[] = ['cells' => [['col' => 0, 'val' => '3. FREKUENSI 3 BESAR MASALAH BERULANG (DT PRODUKSI)', 'style' => 2, 'span' => 8]]];

        $groups = [];
        $seenSpk = [];
        foreach ($dataset['logs'] as $l) {
            if ($l['isPm']) {
                continue;
            }
            $probUp = strtoupper($l['problem']);
            if (str_contains($probUp, 'PERAWATAN RUTIN') || str_contains($probUp, 'PERAWATAN HARIAN') || str_contains($probUp, 'PERAWATAN REGULAR')) {
                continue;
            }
            $pKey = $this->normalizeRecurringProblemKey($l['problem']);
            $gKey = "{$l['code']}__{$pKey}";
            if (! isset($groups[$gKey])) {
                $groups[$gKey] = [
                    'code' => $l['code'],
                    'unitName' => $l['unitName'],
                    'problemKey' => $pKey,
                    'count' => 0,
                    'dtHours' => 0.0,
                    'costTotal' => 0.0,
                    'logs' => [],
                ];
                $seenSpk[$gKey] = [];
            }
            $spk = ($l['ticketCode'] !== '' && $l['ticketCode'] !== '-') ? $l['ticketCode'] : ($l['date'] . '_' . count($groups[$gKey]['logs']));
            if (! isset($seenSpk[$gKey][$spk])) {
                $seenSpk[$gKey][$spk] = true;
                $groups[$gKey]['count']++;
            }
            $groups[$gKey]['dtHours'] += $l['dtRepair'];
            $groups[$gKey]['costTotal'] += $l['totalCost'];
            $groups[$gKey]['logs'][] = $l;
        }

        $candidates = array_values(array_filter($groups, fn ($g) => $g['count'] >= 2 && $g['dtHours'] > 0));
        usort($candidates, fn ($a, $b) => $b['count'] <=> $a['count'] ?: $b['dtHours'] <=> $a['dtHours']);

        $top3 = [];
        $seenMachines = [];
        foreach ($candidates as $g) {
            if (isset($seenMachines[$g['code']])) {
                continue;
            }
            $seenMachines[$g['code']] = true;
            $top3[] = $g;
            if (count($top3) >= 3) {
                break;
            }
        }

        $rows[] = ['cells' => [
            ['col' => 0, 'val' => 'No', 'style' => 3],
            ['col' => 1, 'val' => 'Mesin', 'style' => 3],
            ['col' => 2, 'val' => 'Frekuensi', 'style' => 3],
            ['col' => 3, 'val' => 'Pola Masalah', 'style' => 3, 'span' => 3],
            ['col' => 6, 'val' => 'Total Biaya (Rp)', 'style' => 3],
            ['col' => 7, 'val' => 'Total Jam DT', 'style' => 3],
        ]];

        foreach ($top3 as $idx => $g) {
            $rows[] = ['cells' => [
                ['col' => 0, 'val' => $idx + 1, 'style' => 5, 'type' => 'n'],
                ['col' => 1, 'val' => "{$g['code']} — {$g['unitName']}", 'style' => 4],
                ['col' => 2, 'val' => "{$g['count']}x", 'style' => 5],
                ['col' => 3, 'val' => $g['problemKey'], 'style' => 4, 'span' => 3],
                ['col' => 6, 'val' => round($g['costTotal']), 'style' => 6, 'type' => 'n'],
                ['col' => 7, 'val' => round($g['dtHours'], 2), 'style' => 7, 'type' => 'n'],
            ]];
        }

        $rows[] = ['cells' => [['col' => 0, 'val' => '', 'style' => 0]]];
        $rows[] = ['cells' => [['col' => 0, 'val' => 'RINCIAN KEJADIAN FREKUENSI 3 BESAR DT', 'style' => 2, 'span' => 8]]];
        $rows[] = ['cells' => [
            ['col' => 0, 'val' => 'No', 'style' => 3],
            ['col' => 1, 'val' => 'Mesin', 'style' => 3],
            ['col' => 2, 'val' => 'Tanggal', 'style' => 3],
            ['col' => 3, 'val' => 'Work Request', 'style' => 3],
            ['col' => 4, 'val' => 'Problem', 'style' => 3],
            ['col' => 5, 'val' => 'Tindakan / Sparepart', 'style' => 3],
            ['col' => 6, 'val' => 'Harga (Rp)', 'style' => 3],
            ['col' => 7, 'val' => 'Jam DT', 'style' => 3],
        ]];

        $detailNo = 1;
        foreach ($top3 as $g) {
            $gLogs = $g['logs'];
            usort($gLogs, fn ($a, $b) => strcmp($b['date'], $a['date']));
            foreach ($gLogs as $l) {
                $machineLabel = $g['unitName'] . ($l['mergedFrom'] ? " (Dari {$l['mergedFrom']})" : '');
                $rows[] = ['cells' => [
                    ['col' => 0, 'val' => $detailNo++, 'style' => 5, 'type' => 'n'],
                    ['col' => 1, 'val' => $machineLabel, 'style' => 4],
                    ['col' => 2, 'val' => $l['date'], 'style' => 5],
                    ['col' => 3, 'val' => $l['ticketCode'], 'style' => 5],
                    ['col' => 4, 'val' => $l['problem'], 'style' => 4],
                    ['col' => 5, 'val' => $l['sparepart'], 'style' => 4],
                    ['col' => 6, 'val' => round($l['totalCost']), 'style' => 6, 'type' => 'n'],
                    ['col' => 7, 'val' => round($l['dtRepair'], 2), 'style' => 7, 'type' => 'n'],
                ]];
            }
        }

        if ($detailNo === 1) {
            $rows[] = ['cells' => [['col' => 0, 'val' => 'Belum ada gangguan berulang (>= 2 kali) pada filter aktif.', 'style' => 5, 'span' => 8]]];
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<int, array<string, mixed>>
     */
    private function buildBannerHeaderRows(string $subBagian, array $filters): array
    {
        $branch = strtoupper((string) ($filters['branch'] ?? 'ALL'));
        $bulan = strtoupper((string) ($filters['bulan'] ?? 'ALL'));
        $periode = trim(($filters['startDate'] ?? '') . ' s/d ' . ($filters['endDate'] ?? ''));

        return [
            ['cells' => [['col' => 0, 'val' => 'LAPORAN BULANAN MAINTENANCE — PT MITRA MULIA MAKMUR', 'style' => 1, 'span' => 8]]],
            ['cells' => [
                ['col' => 0, 'val' => 'SUB BAGIAN', 'style' => 12, 'span' => 2],
                ['col' => 2, 'val' => ": {$subBagian}", 'style' => 12, 'span' => 6],
            ]],
            ['cells' => [
                ['col' => 0, 'val' => 'PERIODE / FILTER', 'style' => 12, 'span' => 2],
                ['col' => 2, 'val' => ": {$periode} | Bulan: {$bulan} | Plant: {$branch}", 'style' => 12, 'span' => 6],
            ]],
            ['cells' => [['col' => 0, 'val' => '', 'style' => 0]]],
        ];
    }

    private function normalizeRecurringProblemKey(string $problemText): string
    {
        $raw = strtoupper(explode(' — ', $problemText)[0] ?? '');
        $cleaned = preg_replace('/\bSTATIK\b/', 'STATIC', $raw);
        $cleaned = preg_replace('/\bEROR\b/', 'ERROR', (string) $cleaned);
        $cleaned = preg_replace('/\bISOLATING\b/', 'OSCILATING', (string) $cleaned);
        $cleaned = preg_replace('/\bNO\.?\s*(\d+)\b/', 'NO $1', (string) $cleaned);
        $cleaned = trim((string) preg_replace('/\s+/', ' ', (string) preg_replace('/[^A-Z0-9\s]/', ' ', (string) $cleaned)));

        if (str_contains($cleaned, 'ETHERCAT')) {
            return 'ALARM ETHERCAT';
        }
        if (str_contains($cleaned, 'STATIC')) {
            return 'STATIC ERROR / BOCOR';
        }
        if (str_contains($cleaned, 'OSCILATING')) {
            return 'ROLL OSCILATING MACET';
        }

        $stop = array_flip(['ROBOT', 'VARIABEL', 'MESIN', 'ALARM', 'ERROR', 'LEMAH', 'BOCOR', 'RUSAK', 'TIDAK', 'BISA', 'PADA', 'DAN', 'YANG', 'KE', 'DI', 'NOT']);
        $tokens = array_values(array_filter(explode(' ', $cleaned), fn ($t) => strlen($t) > 1 && ! isset($stop[$t])));

        return implode(' ', array_slice($tokens, 0, 3)) ?: ($cleaned ?: 'LAINNYA');
    }

    /**
     * @param  array<int, array{name:string, widths:array<int,int>, rows:array<int, array<string, mixed>>}>  $sheets
     */
    private function compileWorkbookXlsx(array $sheets): string
    {
        $sharedStrings = [];
        $sharedIndex = [];
        $intern = static function (string $val) use (&$sharedStrings, &$sharedIndex): int {
            $clean = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $val);
            if (! isset($sharedIndex[$clean])) {
                $sharedIndex[$clean] = count($sharedStrings);
                $sharedStrings[] = $clean;
            }

            return $sharedIndex[$clean];
        };

        $entries = [];
        $sheetOverrides = '';
        $workbookSheetsXml = '';
        $workbookRelsXml = '';

        foreach ($sheets as $sIdx => $sheet) {
            $sheetNum = $sIdx + 1;
            $rid = "rId{$sheetNum}";
            $sheetNameEsc = htmlspecialchars($sheet['name'], ENT_XML1);
            $sheetOverrides .= "<Override PartName=\"/xl/worksheets/sheet{$sheetNum}.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml\"/>";
            $workbookSheetsXml .= "<sheet name=\"{$sheetNameEsc}\" sheetId=\"{$sheetNum}\" r:id=\"{$rid}\"/>";
            $workbookRelsXml .= "<Relationship Id=\"{$rid}\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet\" Target=\"worksheets/sheet{$sheetNum}.xml\"/>";

            $colsXml = '<cols>';
            foreach ($sheet['widths'] as $cIdx => $w) {
                $colNum = $cIdx + 1;
                $colsXml .= "<col min=\"{$colNum}\" max=\"{$colNum}\" width=\"{$w}\" customWidth=\"1\"/>";
            }
            $colsXml .= '</cols>';

            $merges = [];
            $rowsXml = '';
            foreach ($sheet['rows'] as $rIdx => $rowDef) {
                $rNum = $rIdx + 1;
                $rowsXml .= "<row r=\"{$rNum}\">";
                foreach ($rowDef['cells'] as $cell) {
                    $col = (int) $cell['col'];
                    $span = (int) ($cell['span'] ?? 1);
                    $style = (int) ($cell['style'] ?? 0);
                    $type = $cell['type'] ?? 's';
                    $startRef = $this->colLetter($col) . $rNum;

                    if ($type === 'n') {
                        $numVal = is_numeric($cell['val']) ? $cell['val'] : 0;
                        $rowsXml .= "<c r=\"{$startRef}\" s=\"{$style}\"><v>{$numVal}</v></c>";
                    } else {
                        $ssIdx = $intern((string) $cell['val']);
                        $rowsXml .= "<c r=\"{$startRef}\" t=\"s\" s=\"{$style}\"><v>{$ssIdx}</v></c>";
                    }

                    if ($span > 1) {
                        $endRef = $this->colLetter($col + $span - 1) . $rNum;
                        $merges[] = "{$startRef}:{$endRef}";
                        for ($k = 1; $k < $span; $k++) {
                            $padRef = $this->colLetter($col + $k) . $rNum;
                            $rowsXml .= "<c r=\"{$padRef}\" s=\"{$style}\"/>";
                        }
                    }
                }
                $rowsXml .= '</row>';
            }

            $mergeXml = '';
            if (! empty($merges)) {
                $mergeXml = '<mergeCells count="' . count($merges) . '">';
                foreach ($merges as $ref) {
                    $mergeXml .= "<mergeCell ref=\"{$ref}\"/>";
                }
                $mergeXml .= '</mergeCells>';
            }

            $entries["xl/worksheets/sheet{$sheetNum}.xml"] = '<?xml version="1.0" encoding="UTF-8"?>'
                . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                . $colsXml . '<sheetData>' . $rowsXml . '</sheetData>' . $mergeXml . '</worksheet>';
        }

        $stylesRid = 'rId' . (count($sheets) + 1);
        $ssRid = 'rId' . (count($sheets) + 2);
        $workbookRelsXml .= "<Relationship Id=\"{$stylesRid}\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles\" Target=\"styles.xml\"/>";
        $workbookRelsXml .= "<Relationship Id=\"{$ssRid}\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings\" Target=\"sharedStrings.xml\"/>";

        $ssItemsXml = '';
        foreach ($sharedStrings as $s) {
            $ssItemsXml .= '<si><t>' . htmlspecialchars($s, ENT_XML1) . '</t></si>';
        }

        $entries['[Content_Types].xml'] = '<?xml version="1.0" encoding="UTF-8"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-officedocument.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '<Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>'
            . $sheetOverrides . '</Types>';

        $entries['_rels/.rels'] = '<?xml version="1.0" encoding="UTF-8"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';

        $entries['xl/workbook.xml'] = '<?xml version="1.0" encoding="UTF-8"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . $workbookSheetsXml . '</sheets></workbook>';

        $entries['xl/_rels/workbook.xml.rels'] = '<?xml version="1.0" encoding="UTF-8"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . $workbookRelsXml . '</Relationships>';

        $entries['xl/sharedStrings.xml'] = '<?xml version="1.0" encoding="UTF-8"?>'
            . '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="' . count($sharedStrings) . '" uniqueCount="' . count($sharedStrings) . '">'
            . $ssItemsXml . '</sst>';

        $entries['xl/styles.xml'] = $this->buildStylesXml();

        return $this->packZip($entries);
    }

    private function buildStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="2">'
            . '<numFmt numFmtId="164" formatCode="&quot;Rp &quot;#,##0"/>'
            . '<numFmt numFmtId="165" formatCode="0.00"/>'
            . '</numFmts>'
            . '<fonts count="3">'
            . '<font><sz val="10"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FF1E293B"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="7">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF1F3864"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF1F5F9"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFEF3C7"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFEE2E2"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFE2E8F0"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FFCBD5E1"/></left><right style="thin"><color rgb="FFCBD5E1"/></right><top style="thin"><color rgb="FFCBD5E1"/></top><bottom style="thin"><color rgb="FFCBD5E1"/></bottom></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="13">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>' // 0 plain
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 1 banner
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>' // 2 section hdr
            . '<xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>' // 3 table hdr
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="top" wrapText="1"/></xf>' // 4 text left
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="top" wrapText="1"/></xf>' // 5 text center
            . '<xf numFmtId="164" fontId="2" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="top"/></xf>' // 6 Rp right
            . '<xf numFmtId="165" fontId="2" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="top"/></xf>' // 7 dec right
            . '<xf numFmtId="0" fontId="2" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>' // 8 amber label
            . '<xf numFmtId="164" fontId="2" fillId="4" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' // 9 amber Rp
            . '<xf numFmtId="0" fontId="2" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>' // 10 rose label
            . '<xf numFmtId="165" fontId="2" fillId="5" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' // 11 rose dec
            . '<xf numFmtId="0" fontId="2" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>' // 12 sub-banner
            . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>';
    }

    private function colLetter(int $index): string
    {
        $letter = '';
        while ($index >= 0) {
            $letter = chr(65 + ($index % 26)) . $letter;
            $index = intdiv($index, 26) - 1;
        }

        return $letter;
    }

    /**
     * @param  array<string, string>  $entries
     */
    private function packZip(array $entries): string
    {
        $out = '';
        $cd = '';
        $offset = 0;

        foreach ($entries as $name => $content) {
            $compressed = gzdeflate($content);
            $crc = crc32($content);
            $compSize = strlen($compressed);
            $uncompSize = strlen($content);
            $nameLen = strlen($name);

            $localHeader = pack(
                'VvvvvvVVVvv',
                0x04034B50, 20, 0, 8, 0, 0,
                $crc, $compSize, $uncompSize, $nameLen, 0
            ) . $name;

            $out .= $localHeader . $compressed;

            $cd .= pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014B50, 20, 20, 0, 8, 0, 0,
                $crc, $compSize, $uncompSize, $nameLen, 0, 0, 0, 0, 0, $offset
            ) . $name;

            $offset += strlen($localHeader) + $compSize;
        }

        $eocd = pack(
            'VvvvvVVv',
            0x06054B50, 0, 0, count($entries), count($entries),
            strlen($cd), $offset, 0
        );

        return $out . $cd . $eocd;
    }
}
