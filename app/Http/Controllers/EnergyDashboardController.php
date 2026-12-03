<?php

namespace App\Http\Controllers;

use App\Models\EnergyLog;
use App\Models\KvaPanel;
use App\Models\PowerMeter;
use App\Services\PowerMeterModbusManager;
use App\Services\SimpleXlsxService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Throwable;

class EnergyDashboardController extends Controller
{
    public function index(Request $request)
    {
        $period = in_array($request->input('period'), ['day', 'week', 'month', 'year'], true)
            ? $request->input('period')
            : 'month';
        $date = $request->input('date', Carbon::now()->format('Y-m-d'));
        $month = $request->input('month', Carbon::now()->format('Y-m'));
        $year = (int) $request->input('year', Carbon::now()->year);
        if ($year < 2020 || $year > 2100) {
            $year = (int) Carbon::now()->year;
        }
        $converter = $request->input('converter', 'ALL');
        $panelCode = $request->input('panel', 'ALL');

        $kvaPanels = KvaPanel::orderBy('sort_order')->get();

        $allMeters = PowerMeter::with('kvaPanel')
            ->where('is_active', true)
            ->orderBy('converter_name')
            ->orderBy('slave_id')
            ->get();

        $allMetersForSettings = PowerMeter::with('kvaPanel')
            ->orderBy('converter_name')
            ->orderBy('slave_id')
            ->get();

        $converters = $allMeters
            ->groupBy(fn (PowerMeter $m) => $m->converter_name ?: 'USR-DR302')
            ->map(function ($group, $name) {
                $first = $group->first();

                return [
                    'name'   => $name,
                    'ip'     => $first->ip_address,
                    'port'   => $first->port,
                    'slaves' => $group->map(fn (PowerMeter $m) => "#{$m->slave_id} {$m->panel_code}")->implode(', '),
                    'count'  => $group->count(),
                ];
            })
            ->values();

        // Hitung rentang waktu & bucket grafik sesuai mode: day, week, month, year
        $todayStr = Carbon::now()->format('Y-m-d');
        $chartLabels = [];
        $dateKeys = [];

        if ($period === 'day') {
            $targetDate = Carbon::parse($date);
            $periodStart = $targetDate->copy()->startOfDay();
            $periodEnd = $targetDate->copy()->endOfDay();
            $periodLabel = $targetDate->translatedFormat('d F Y');
            $periodShortLabel = $targetDate->format('d M Y');
            $chartTitle = 'Grafik Konsumsi Per Jam (kWh)';
            $bucketFormat = 'Y-m-d H';

            for ($h = 0; $h < 24; $h++) {
                $hourCursor = $periodStart->copy()->addHours($h);
                $dateKeys[] = $hourCursor->format('Y-m-d H');
                $chartLabels[] = $hourCursor->format('H:00');
            }
        } elseif ($period === 'week') {
            $targetDate = Carbon::parse($date);
            $periodStart = $targetDate->copy()->startOfWeek(Carbon::MONDAY);
            $periodEnd = $targetDate->copy()->endOfWeek(Carbon::SUNDAY);
            $periodLabel = $periodStart->format('d M') . ' – ' . $periodEnd->format('d M Y');
            $periodShortLabel = $periodLabel;
            $chartTitle = 'Grafik Konsumsi Mingguan (kWh)';
            $bucketFormat = 'Y-m-d';

            $cursor = $periodStart->copy();
            while ($cursor->lte($periodEnd)) {
                $dateKeys[] = $cursor->format('Y-m-d');
                $chartLabels[] = $cursor->translatedFormat('D, d M');
                $cursor->addDay();
            }
        } elseif ($period === 'year') {
            $periodStart = Carbon::create($year, 1, 1)->startOfYear();
            $periodEnd = Carbon::create($year, 12, 31)->endOfYear();
            $periodLabel = 'Tahun ' . $year;
            $periodShortLabel = (string) $year;
            $chartTitle = 'Grafik Konsumsi Bulanan (kWh)';
            $bucketFormat = 'Y-m';

            for ($m = 1; $m <= 12; $m++) {
                $monthCursor = Carbon::create($year, $m, 1);
                $dateKeys[] = $monthCursor->format('Y-m');
                $chartLabels[] = $monthCursor->translatedFormat('M');
            }
        } else {
            $startOfMonth = Carbon::parse($month . '-01')->startOfMonth();
            $periodStart = $startOfMonth->copy();
            $periodEnd = $month === Carbon::now()->format('Y-m')
                ? Carbon::now()->endOfDay()
                : $startOfMonth->copy()->endOfMonth();
            $periodLabel = $startOfMonth->translatedFormat('F Y');
            $periodShortLabel = $startOfMonth->translatedFormat('M Y');
            $chartTitle = 'Grafik Konsumsi Harian (kWh)';
            $bucketFormat = 'Y-m-d';

            $cursor = $periodStart->copy();
            while ($cursor->lte($periodEnd)) {
                $dateKeys[] = $cursor->format('Y-m-d');
                $chartLabels[] = $cursor->format('d M');
                $cursor->addDay();
            }
        }

        $isCurrentPeriod = Carbon::now()->between($periodStart, $periodEnd);
        $daysCount = max(1, count($dateKeys));

        // Hitung periode pembanding sebelumnya untuk badge tren (▲ / ▼)
        if ($period === 'day') {
            $prevStart = $periodStart->copy()->subDay()->startOfDay();
            $prevEnd = $periodStart->copy()->subDay()->endOfDay();
            $prevLabel = 'vs kemarin';
        } elseif ($period === 'week') {
            $prevStart = $periodStart->copy()->subWeek()->startOfWeek(Carbon::MONDAY);
            $prevEnd = $periodStart->copy()->subWeek()->endOfWeek(Carbon::SUNDAY);
            $prevLabel = 'vs minggu lalu';
        } elseif ($period === 'year') {
            $prevStart = $periodStart->copy()->subYear()->startOfYear();
            $prevEnd = $periodStart->copy()->subYear()->endOfYear();
            $prevLabel = 'vs tahun lalu';
        } else {
            $prevStart = $periodStart->copy()->subMonthNoOverflow()->startOfMonth();
            $prevEnd = $periodStart->copy()->subMonthNoOverflow()->endOfMonth();
            $prevLabel = 'vs bulan lalu';
        }

        $prevPeriodKwh = (float) EnergyLog::whereIn('power_meter_id', $allMeters->pluck('id'))
            ->whereBetween('recorded_at', [$prevStart, $prevEnd])
            ->sum('kwh_usage');

        $query = PowerMeter::with('kvaPanel')
            ->where('is_active', true)
            ->orderBy('converter_name')
            ->orderBy('slave_id');

        if ($converter !== 'ALL') {
            $query->where('converter_name', $converter);
        }

        if ($panelCode !== 'ALL') {
            $query->where('panel_code', $panelCode);
        }

        $meters = $query->with(['energyLogs' => function ($q) use ($periodStart, $periodEnd) {
            $q->whereBetween('recorded_at', [$periodStart, $periodEnd])
                ->orderBy('recorded_at', 'desc');
        }])->get();

        // Statistik per meter (Stand Awal, Hari Ini, Periode Terpilih, latest kVA/kW/V/A/PF/THD)
        $meterStats = [];
        $voltages = [];
        $currents = [];
        $pfs = [];
        $anomalyCount = 0;
        $lowestPf = null;
        $lowestPfPanel = null;
        $peakCurrent = 0;
        $peakCurrentTime = null;

        // Preload semua active meter logs pada periode terpilih agar Panel KVA cards & grafik akurat
        $allMetersWithLogs = PowerMeter::with(['kvaPanel', 'energyLogs' => function ($q) use ($periodStart, $periodEnd) {
            $q->whereBetween('recorded_at', [$periodStart, $periodEnd])
                ->orderBy('recorded_at', 'desc');
        }])->where('is_active', true)->get();

        $logsByMeterId = $allMetersWithLogs->keyBy('id');

        foreach ($meters as $meter) {
            $latest = $meter->energyLogs->first();
            $oldest = $meter->energyLogs->last();
            $pfVal = $latest ? (float) $latest->power_factor : 0.0;

            $standAwal = $oldest
                ? max(0, round((float) $oldest->kwh_total - (float) $oldest->kwh_usage, 2))
                : null;

            $todayUsage = (float) $meter->energyLogs
                ->filter(fn ($log) => Carbon::parse($log->recorded_at)->format('Y-m-d') === $todayStr)
                ->sum('kwh_usage');

            $meterStats[$meter->id] = [
                'stand_awal'         => $standAwal,
                'today_usage'        => round($todayUsage, 2),
                'mtd_usage'          => round((float) $meter->energyLogs->sum('kwh_usage'), 2),
                'active_power_kw'    => $latest?->active_power_kw !== null ? (float) $latest->active_power_kw : null,
                'apparent_power_kva' => $latest?->apparent_power_kva !== null ? (float) $latest->apparent_power_kva : null,
                'thd_v'              => $latest?->thd_v !== null ? (float) $latest->thd_v : null,
                'thd_i'              => $latest?->thd_i !== null ? (float) $latest->thd_i : null,
            ];

            if ($latest) {
                $voltages[] = (float) $latest->voltage_avg;
                $currents[] = (float) $latest->current_avg;
                $pfs[] = $pfVal;
            }

            if ($latest && $pfVal > 0 && $pfVal < 0.90) {
                $anomalyCount++;
                if ($lowestPf === null || $pfVal < $lowestPf) {
                    $lowestPf = $pfVal;
                    $lowestPfPanel = $meter->panel_code;
                }
            }

            foreach ($meter->energyLogs as $log) {
                if ((float) $log->current_avg > $peakCurrent) {
                    $peakCurrent = (float) $log->current_avg;
                    $peakCurrentTime = Carbon::parse($log->recorded_at)->format('H:i');
                }
            }
        }

        // Bangun ringkasan 4 Card Panel KVA sesuai sketsa manajemen
        $kvaPanelsData = [];
        $totalPlantKwhMtd = 0.0;
        $totalPlantKwhToday = 0.0;
        $totalKvaCapacity = 0;
        $totalKvaLoad = 0.0;

        foreach ($kvaPanels as $panel) {
            $panelMeters = $allMetersWithLogs->where('kva_panel_id', $panel->id)->values();
            $totalKvaCapacity += (int) $panel->capacity_kva;

            $panelMtdKwh = 0.0;
            $panelTodayKwh = 0.0;
            $panelStandKwh = 0.0;
            $panelKvaLoad = 0.0;
            $panelKwLoad = 0.0;
            $panelCurrentSum = 0.0;
            $panelVoltages = [];
            $panelPfs = [];
            $panelThdV = [];
            $panelThdI = [];
            $childMetersData = [];

            // Seri harian untuk grafik saat Card Panel KVA diklik
            $dailyMap = array_fill_keys($dateKeys, 0.0);

            foreach ($panelMeters as $pm) {
                $pmLogs = $pm->energyLogs;
                $latest = $pmLogs->first();

                $pmMtd = round((float) $pmLogs->sum('kwh_usage'), 2);
                $pmToday = round((float) $pmLogs
                    ->filter(fn ($l) => Carbon::parse($l->recorded_at)->format('Y-m-d') === $todayStr)
                    ->sum('kwh_usage'), 2);

                $childDailyMap = array_fill_keys($dateKeys, 0.0);
                foreach ($pmLogs as $log) {
                    $dKey = Carbon::parse($log->recorded_at)->format($bucketFormat);
                    if (isset($dailyMap[$dKey])) {
                        $dailyMap[$dKey] += (float) $log->kwh_usage;
                    }
                    if (isset($childDailyMap[$dKey])) {
                        $childDailyMap[$dKey] += (float) $log->kwh_usage;
                    }
                }

                $panelMtdKwh += $pmMtd;
                $panelTodayKwh += $pmToday;
                if ($latest) {
                    $panelStandKwh += (float) $latest->kwh_total;
                    $panelCurrentSum += (float) $latest->current_avg;
                    $panelVoltages[] = (float) $latest->voltage_avg;
                    $panelPfs[] = (float) $latest->power_factor;

                    if ($latest->apparent_power_kva !== null) {
                        $panelKvaLoad += (float) $latest->apparent_power_kva;
                    }
                    if ($latest->active_power_kw !== null) {
                        $panelKwLoad += (float) $latest->active_power_kw;
                    }
                    if ($latest->thd_v !== null) {
                        $panelThdV[] = (float) $latest->thd_v;
                    }
                    if ($latest->thd_i !== null) {
                        $panelThdI[] = (float) $latest->thd_i;
                    }
                }

                $childMetersData[] = [
                    'id'                 => $pm->id,
                    'panel_code'         => $pm->panel_code,
                    'panel_name'         => $pm->panel_name,
                    'meter_type_label'   => $pm->meter_type_label,
                    'converter_name'     => $pm->converter_name,
                    'ip_address'         => $pm->ip_address,
                    'port'               => $pm->port,
                    'slave_id'           => $pm->slave_id,
                    'kwh_total'          => $latest ? round((float) $latest->kwh_total, 2) : 0.0,
                    'today_usage'        => $pmToday,
                    'mtd_usage'          => $pmMtd,
                    'apparent_power_kva' => $latest?->apparent_power_kva !== null ? round((float) $latest->apparent_power_kva, 2) : null,
                    'active_power_kw'    => $latest?->active_power_kw !== null ? round((float) $latest->active_power_kw, 2) : null,
                    'voltage_avg'        => $latest ? round((float) $latest->voltage_avg, 1) : 0.0,
                    'kv_avg'             => $latest ? round((float) $latest->voltage_avg / 1000, 3) : 0.0,
                    'current_avg'        => $latest ? round((float) $latest->current_avg, 2) : 0.0,
                    'power_factor'       => $latest ? round((float) $latest->power_factor, 2) : 0.0,
                    'thd_v'              => $latest?->thd_v !== null ? round((float) $latest->thd_v, 2) : null,
                    'thd_i'              => $latest?->thd_i !== null ? round((float) $latest->thd_i, 2) : null,
                    'daily_series'       => array_values(array_map(fn ($v) => round($v, 2), $childDailyMap)),
                ];
            }

            $totalPlantKwhMtd += $panelMtdKwh;
            $totalPlantKwhToday += $panelTodayKwh;
            $totalKvaLoad += $panelKvaLoad;

            $avgPanelV = count($panelVoltages) > 0 ? round(array_sum($panelVoltages) / count($panelVoltages), 1) : 0.0;

            $kvaPanelsData[] = [
                'id'                => $panel->id,
                'code'              => $panel->code,
                'name'              => $panel->name,
                'capacity_kva'      => (int) $panel->capacity_kva,
                'previous_kva'      => $panel->previous_kva ? (int) $panel->previous_kva : null,
                'target_kwh_meters' => (int) $panel->target_kwh_meters,
                'mdp_notes'         => $panel->mdp_notes,
                'meter_count'       => $panelMeters->count(),
                'meter_ids'         => $panelMeters->pluck('id')->values()->all(),
                'mtd_kwh'           => round($panelMtdKwh, 2),
                'today_kwh'         => round($panelTodayKwh, 2),
                'stand_kwh_total'   => round($panelStandKwh, 2),
                'kva_load'          => round($panelKvaLoad, 2),
                'kva_percent'       => $panel->capacity_kva > 0 ? round(($panelKvaLoad / $panel->capacity_kva) * 100, 1) : 0.0,
                'kw_load'           => round($panelKwLoad, 2),
                'voltage_avg'       => $avgPanelV,
                'kv_avg'            => round($avgPanelV / 1000, 3),
                'current_sum'       => round($panelCurrentSum, 2),
                'pf_avg'            => count($panelPfs) > 0 ? round(array_sum($panelPfs) / count($panelPfs), 2) : 0.0,
                'thd_v_avg'         => count($panelThdV) > 0 ? round(array_sum($panelThdV) / count($panelThdV), 2) : null,
                'thd_i_avg'         => count($panelThdI) > 0 ? round(array_sum($panelThdI) / count($panelThdI), 2) : null,
                'daily_series'      => array_values(array_map(fn ($v) => round($v, 2), $dailyMap)),
                'meters'            => $childMetersData,
            ];
        }

        // Hitung metrik Incoming vs Distribusi
        $incomingMeter = $allMeters->firstWhere('panel_code', 'INCOMING');
        $incomingMtdKwh = 0.0;
        $incomingLatestPf = null;

        if ($incomingMeter && isset($logsByMeterId[$incomingMeter->id])) {
            $incomingLogs = $logsByMeterId[$incomingMeter->id]->energyLogs;
            $incomingMtdKwh = (float) $incomingLogs->sum('kwh_usage');
            $incomingLatestPf = optional($incomingLogs->first())->power_factor;
        }

        $distributionMeters = $allMeters->where('panel_code', '!=', 'INCOMING');
        $distributionMtdKwh = 0.0;
        foreach ($distributionMeters as $distMeter) {
            if (isset($logsByMeterId[$distMeter->id])) {
                $distributionMtdKwh += (float) $logsByMeterId[$distMeter->id]->energyLogs->sum('kwh_usage');
            }
        }

        $lossesKwh = max(0, round($incomingMtdKwh - $distributionMtdKwh, 2));
        $lossesPercent = $incomingMtdKwh > 0
            ? round(($lossesKwh / $incomingMtdKwh) * 100, 1)
            : 0;

        // Estimasi biaya MTD (default Rp 1.445 / kWh)
        $tariffPerKwh = 1445;
        $baseKwhForCost = $incomingMeter ? $incomingMtdKwh : $totalPlantKwhMtd;
        $estimatedCost = round($baseKwhForCost * $tariffPerKwh);

        $avgVoltage = count($voltages) > 0 ? round(array_sum($voltages) / count($voltages), 1) : 0.0;
        $avgPf = count($pfs) > 0 ? round(array_sum($pfs) / count($pfs), 2) : 0.0;
        $totalCurrent = round(array_sum($currents), 1);

        // Data grafik tren harian Incoming vs Distribusi
        $incomingDailySeries = [];
        $distributionDailySeries = [];
        foreach ($dateKeys as $dateStr) {
            $incDay = ($incomingMeter && isset($logsByMeterId[$incomingMeter->id]))
                ? (float) $logsByMeterId[$incomingMeter->id]->energyLogs
                    ->filter(fn ($l) => Carbon::parse($l->recorded_at)->format('Y-m-d') === $dateStr)
                    ->sum('kwh_usage')
                : 0.0;

            $distDay = 0.0;
            foreach ($distributionMeters as $distMeter) {
                if (isset($logsByMeterId[$distMeter->id])) {
                    $distDay += (float) $logsByMeterId[$distMeter->id]->energyLogs
                        ->filter(fn ($l) => Carbon::parse($l->recorded_at)->format('Y-m-d') === $dateStr)
                        ->sum('kwh_usage');
                }
            }

            $incomingDailySeries[] = round($incDay, 2);
            $distributionDailySeries[] = round($distDay, 2);
        }

        $avgDailyKwh = $daysCount > 0 ? round($baseKwhForCost / $daysCount, 1) : 0;
        $trendPercent = $prevPeriodKwh > 0
            ? round((($totalPlantKwhMtd - $prevPeriodKwh) / $prevPeriodKwh) * 100, 1)
            : null;

        $lastUpdate = EnergyLog::orderBy('recorded_at', 'desc')->first();
        $lastUpdateLabel = $lastUpdate
            ? Carbon::parse($lastUpdate->recorded_at)->format('d M Y, H:i') . ' WIB'
            : 'Belum ada data';

        return view('dashboard', compact(
            'kvaPanels',
            'kvaPanelsData',
            'totalPlantKwhMtd',
            'totalPlantKwhToday',
            'totalKvaCapacity',
            'totalKvaLoad',
            'meters',
            'allMeters',
            'allMetersForSettings',
            'converters',
            'distributionMeters',
            'period',
            'date',
            'month',
            'year',
            'periodLabel',
            'periodShortLabel',
            'chartTitle',
            'isCurrentPeriod',
            'trendPercent',
            'prevLabel',
            'converter',
            'panelCode',
            'incomingMtdKwh',
            'incomingLatestPf',
            'distributionMtdKwh',
            'lossesKwh',
            'lossesPercent',
            'estimatedCost',
            'avgVoltage',
            'avgPf',
            'totalCurrent',
            'peakCurrent',
            'peakCurrentTime',
            'anomalyCount',
            'lowestPf',
            'lowestPfPanel',
            'meterStats',
            'chartLabels',
            'incomingDailySeries',
            'distributionDailySeries',
            'avgDailyKwh',
            'lastUpdateLabel'
        ));
    }

    /**
     * Export rekapitulasi kWh & parameter listrik dalam format Excel (.xlsx) dengan styling, lebar kolom pas, dan rumus SUM.
     */
    public function exportCsv(Request $request, SimpleXlsxService $xlsx): Response
    {
        $period = in_array($request->input('period'), ['day', 'week', 'month', 'year'], true)
            ? $request->input('period')
            : 'month';
        $date = $request->input('date', Carbon::now()->format('Y-m-d'));
        $month = $request->input('month', Carbon::now()->format('Y-m'));
        $year = (int) $request->input('year', Carbon::now()->year);
        if ($year < 2020 || $year > 2100) {
            $year = (int) Carbon::now()->year;
        }

        if ($period === 'day') {
            $targetDate = Carbon::parse($date);
            $periodStart = $targetDate->copy()->startOfDay();
            $periodEnd = $targetDate->copy()->endOfDay();
            $periodText = $targetDate->translatedFormat('d F Y');
            $fileSuffix = $targetDate->format('Y-m-d');
        } elseif ($period === 'week') {
            $targetDate = Carbon::parse($date);
            $periodStart = $targetDate->copy()->startOfWeek(Carbon::MONDAY);
            $periodEnd = $targetDate->copy()->endOfWeek(Carbon::SUNDAY);
            $periodText = $periodStart->format('d M') . ' - ' . $periodEnd->format('d M Y');
            $fileSuffix = 'week_' . $periodStart->format('Y-m-d');
        } elseif ($period === 'year') {
            $periodStart = Carbon::create($year, 1, 1)->startOfYear();
            $periodEnd = Carbon::create($year, 12, 31)->endOfYear();
            $periodText = 'Tahun ' . $year;
            $fileSuffix = (string) $year;
        } else {
            $startOfMonth = Carbon::parse($month . '-01')->startOfMonth();
            $periodStart = $startOfMonth->copy();
            $periodEnd = $month === Carbon::now()->format('Y-m')
                ? Carbon::now()->endOfDay()
                : $startOfMonth->copy()->endOfMonth();
            $periodText = $startOfMonth->translatedFormat('F Y');
            $fileSuffix = $month;
        }

        $todayStr = Carbon::now()->format('Y-m-d');
        $tariffPerKwh = 1445;

        $meters = PowerMeter::with(['kvaPanel', 'energyLogs' => function ($q) use ($periodStart, $periodEnd) {
            $q->whereBetween('recorded_at', [$periodStart, $periodEnd])
                ->orderBy('recorded_at', 'desc');
        }])
            ->where('is_active', true)
            ->orderBy('kva_panel_id')
            ->orderBy('slave_id')
            ->get();

        $rows = [];
        // Row 1: Judul Utama
        $rows[] = [['value' => 'REKAPITULASI MONITORING ENERGI LISTRIK (kWh) — PT MITRA MULIA MAKMUR', 'style' => 1]];
        // Row 2: Subjudul Periode
        $rows[] = [[
            'value' => "Periode: {$periodText}  |  Dicetak: " . Carbon::now()->format('d M Y H:i') . " WIB  |  Tarif Acuan: Rp " . number_format($tariffPerKwh, 0, ',', '.') . ' / kWh',
            'style' => 2,
        ]];
        // Row 3: Spacer
        $rows[] = [['value' => '', 'style' => 0]];
        // Row 4: Header Tabel (Dark #18181B + Gold #FACC15)
        $headers = [
            'Kode Panel',
            'Nama Panel / Mesin',
            'Tipe Meter',
            'Grup Panel KVA',
            'Kapasitas (kVA)',
            'Gateway & Slave',
            'Stand Awal (kWh)',
            'Stand Akhir (kWh)',
            'Hari Ini (kWh)',
            'Pemakaian Periode (kWh)',
            'Estimasi Biaya (Rp)',
            'Daya (kW)',
            'Beban (kVA)',
            'Tegangan (V)',
            'Arus (A)',
            'Cos Phi (PF)',
            'THD-V (%)',
            'THD-I (%)',
            'Update Terakhir',
        ];
        $rows[] = array_map(fn (string $h) => ['value' => $h, 'style' => 3], $headers);

        $firstDataRow = 5;
        $currentRow = $firstDataRow;

        foreach ($meters as $meter) {
            $latest = $meter->energyLogs->first();
            $oldest = $meter->energyLogs->last();

            $standAwal = $oldest ? max(0, round((float) $oldest->kwh_total - (float) $oldest->kwh_usage, 2)) : 0;
            $standAkhir = $latest ? round((float) $latest->kwh_total, 2) : 0;
            $todayUsage = round((float) $meter->energyLogs
                ->filter(fn ($l) => Carbon::parse($l->recorded_at)->format('Y-m-d') === $todayStr)
                ->sum('kwh_usage'), 2);
            $periodUsage = round((float) $meter->energyLogs->sum('kwh_usage'), 2);

            $rows[] = [
                ['value' => $meter->panel_code, 'style' => 4],
                ['value' => $meter->panel_name, 'style' => 4],
                ['value' => $meter->meter_type_label, 'style' => 4],
                ['value' => $meter->kvaPanel ? $meter->kvaPanel->name : '-', 'style' => 4],
                ['value' => $meter->kvaPanel ? (int) $meter->kvaPanel->capacity_kva : 0, 'type' => 'number', 'style' => 7],
                ['value' => ($meter->converter_name ?? 'USR-DR302') . ' #' . $meter->slave_id, 'style' => 4],
                ['value' => $standAwal, 'type' => 'number', 'style' => 5],
                ['value' => $standAkhir, 'type' => 'number', 'style' => 5],
                ['value' => $todayUsage, 'type' => 'number', 'style' => 5],
                ['value' => $periodUsage, 'type' => 'number', 'style' => 5],
                ['value' => "J{$currentRow}*{$tariffPerKwh}", 'type' => 'formula', 'style' => 8],
                ['value' => ($latest && $latest->active_power_kw !== null) ? round((float) $latest->active_power_kw, 2) : '', 'type' => 'number', 'style' => 5],
                ['value' => ($latest && $latest->apparent_power_kva !== null) ? round((float) $latest->apparent_power_kva, 2) : '', 'type' => 'number', 'style' => 5],
                ['value' => $latest ? round((float) $latest->voltage_avg, 1) : '', 'type' => 'number', 'style' => 6],
                ['value' => $latest ? round((float) $latest->current_avg, 2) : '', 'type' => 'number', 'style' => 5],
                ['value' => $latest ? round((float) $latest->power_factor, 2) : '', 'type' => 'number', 'style' => 5],
                ['value' => ($latest && $latest->thd_v !== null) ? round((float) $latest->thd_v, 2) : '', 'type' => 'number', 'style' => 5],
                ['value' => ($latest && $latest->thd_i !== null) ? round((float) $latest->thd_i, 2) : '', 'type' => 'number', 'style' => 5],
                ['value' => $latest ? Carbon::parse($latest->recorded_at)->format('d M Y H:i:s') : '-', 'style' => 4],
            ];
            $currentRow++;
        }

        $lastDataRow = max($firstDataRow, $currentRow - 1);
        $hasData = $meters->isNotEmpty();

        // Baris TOTAL (Highlight Kuning + Rumus SUM Excel Asli)
        $rows[] = [
            ['value' => 'TOTAL', 'style' => 9],
            ['value' => '', 'style' => 9],
            ['value' => '', 'style' => 9],
            ['value' => '', 'style' => 9],
            ['value' => '', 'style' => 9],
            ['value' => '', 'style' => 9],
            ['value' => '', 'style' => 9],
            ['value' => '', 'style' => 9],
            $hasData ? ['value' => "SUM(I{$firstDataRow}:I{$lastDataRow})", 'type' => 'formula', 'style' => 10] : ['value' => 0, 'type' => 'number', 'style' => 10],
            $hasData ? ['value' => "SUM(J{$firstDataRow}:J{$lastDataRow})", 'type' => 'formula', 'style' => 10] : ['value' => 0, 'type' => 'number', 'style' => 10],
            $hasData ? ['value' => "SUM(K{$firstDataRow}:K{$lastDataRow})", 'type' => 'formula', 'style' => 11] : ['value' => 0, 'type' => 'number', 'style' => 11],
            ['value' => '', 'style' => 9],
            ['value' => '', 'style' => 9],
            ['value' => '', 'style' => 9],
            ['value' => '', 'style' => 9],
            ['value' => '', 'style' => 9],
            ['value' => '', 'style' => 9],
            ['value' => '', 'style' => 9],
            ['value' => '', 'style' => 9],
        ];

        $colWidths = [16, 26, 18, 18, 15, 18, 18, 18, 16, 22, 20, 12, 13, 13, 11, 13, 12, 12, 22];
        $merges = ['A1:S1', 'A2:S2'];

        $binary = $xlsx->build('Rekap kWh', $rows, $colWidths, 4, $merges);
        $filename = "rekap_kwh_mmm_{$fileSuffix}.xlsx";

        return response($binary, 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control'       => 'max-age=0',
        ]);
    }

    /**
     * Baca data live dari semua Power Meter aktif via AJAX tanpa reload halaman & tanpa menulis ke database.
     */
    public function liveReadings(PowerMeterModbusManager $modbus): JsonResponse
    {
        $month = Carbon::now()->format('Y-m');
        $todayStr = Carbon::now()->format('Y-m-d');

        $kvaPanels = KvaPanel::orderBy('sort_order')->get();
        $meters = PowerMeter::where('is_active', true)
            ->orderBy('converter_name')
            ->orderBy('slave_id')
            ->get();

        $results = [];
        $voltages = [];
        $currents = [];
        $pfs = [];
        $onlineCount = 0;
        $anomalyCount = 0;
        $lowestPf = null;
        $lowestPfPanel = null;
        $totalActivePowerKw = 0.0;
        $totalApparentPowerKva = 0.0;
        $incomingMtdKwh = 0.0;
        $distributionMtdKwh = 0.0;
        $hasIncoming = false;

        foreach ($meters as $meter) {
            $savedMtd = (float) EnergyLog::where('power_meter_id', $meter->id)
                ->where('recorded_at', 'like', $month . '%')
                ->sum('kwh_usage');

            $savedToday = (float) EnergyLog::where('power_meter_id', $meter->id)
                ->whereDate('recorded_at', $todayStr)
                ->sum('kwh_usage');

            $lastLog = EnergyLog::where('power_meter_id', $meter->id)
                ->orderBy('recorded_at', 'desc')
                ->first();

            $isIncoming = $meter->panel_code === 'INCOMING';
            if ($isIncoming) {
                $hasIncoming = true;
            }

            try {
                $reading = $modbus->readMeter($meter);
                $onlineCount++;

                $voltages[] = (float) $reading['voltage_avg'];
                $currents[] = (float) $reading['current_avg'];
                $pfVal = (float) $reading['power_factor'];
                $pfs[] = $pfVal;
                $totalActivePowerKw += (float) $reading['active_power_kw'];
                $totalApparentPowerKva += (float) ($reading['apparent_power_kva'] ?? 0);

                if ($pfVal > 0 && $pfVal < 0.90) {
                    $anomalyCount++;
                    if ($lowestPf === null || $pfVal < $lowestPf) {
                        $lowestPf = $pfVal;
                        $lowestPfPanel = $meter->panel_code;
                    }
                }

                $liveDelta = 0.0;
                if ($lastLog !== null) {
                    $diff = round((float) $reading['kwh_total'] - (float) $lastLog->kwh_total, 2);
                    $liveDelta = $diff > 0 ? $diff : 0.0;
                }
                $liveMtd = round($savedMtd + $liveDelta, 2);
                $liveToday = round($savedToday + $liveDelta, 2);

                if ($isIncoming) {
                    $incomingMtdKwh = $liveMtd;
                } else {
                    $distributionMtdKwh += $liveMtd;
                }

                $results[$meter->id] = [
                    'ok'                 => true,
                    'kva_panel_id'       => $meter->kva_panel_id,
                    'panel_code'         => $meter->panel_code,
                    'panel_name'         => $meter->panel_name,
                    'kwh_total'          => $reading['kwh_total'],
                    'today_usage'        => $liveToday,
                    'mtd_usage'          => $liveMtd,
                    'voltage_avg'        => $reading['voltage_avg'],
                    'kv_avg'             => round((float) $reading['voltage_avg'] / 1000, 3),
                    'current_avg'        => $reading['current_avg'],
                    'power_factor'       => $reading['power_factor'],
                    'active_power_kw'    => $reading['active_power_kw'],
                    'apparent_power_kva' => $reading['apparent_power_kva'] ?? 0.0,
                    'frequency'          => $reading['frequency'],
                    'thd_v'              => $reading['thd_v'] ?? null,
                    'thd_i'              => $reading['thd_i'] ?? null,
                    'details'            => $reading['details'] ?? [],
                    'latency_ms'         => $reading['latency_ms'],
                ];
            } catch (Throwable $e) {
                if ($isIncoming) {
                    $incomingMtdKwh = round($savedMtd, 2);
                } else {
                    $distributionMtdKwh += round($savedMtd, 2);
                }

                $results[$meter->id] = [
                    'ok'           => false,
                    'kva_panel_id' => $meter->kva_panel_id,
                    'panel_code'   => $meter->panel_code,
                    'today_usage'  => round($savedToday, 2),
                    'mtd_usage'    => round($savedMtd, 2),
                    'message'      => $e->getMessage(),
                ];
            }
        }

        // Agregasi live per Panel KVA
        $kvaPanelsLive = [];
        $totalPlantKwhMtd = 0.0;
        $totalPlantKwhToday = 0.0;
        $totalKvaCapacity = 0;

        foreach ($kvaPanels as $panel) {
            $panelMeters = $meters->where('kva_panel_id', $panel->id);
            $totalKvaCapacity += (int) $panel->capacity_kva;

            $pMtd = 0.0;
            $pToday = 0.0;
            $pStand = 0.0;
            $pKva = 0.0;
            $pKw = 0.0;
            $pCur = 0.0;
            $pVolts = [];
            $pPfs = [];
            $pThdV = [];
            $pThdI = [];
            $pOnline = 0;

            foreach ($panelMeters as $pm) {
                $r = $results[$pm->id] ?? null;
                if (! $r) {
                    continue;
                }
                $pMtd += (float) ($r['mtd_usage'] ?? 0);
                $pToday += (float) ($r['today_usage'] ?? 0);

                if (! empty($r['ok'])) {
                    $pOnline++;
                    $pStand += (float) $r['kwh_total'];
                    $pKva += (float) ($r['apparent_power_kva'] ?? 0);
                    $pKw += (float) ($r['active_power_kw'] ?? 0);
                    $pCur += (float) ($r['current_avg'] ?? 0);
                    $pVolts[] = (float) $r['voltage_avg'];
                    $pPfs[] = (float) $r['power_factor'];
                    if ($r['thd_v'] !== null) {
                        $pThdV[] = (float) $r['thd_v'];
                    }
                    if ($r['thd_i'] !== null) {
                        $pThdI[] = (float) $r['thd_i'];
                    }
                }
            }

            $totalPlantKwhMtd += $pMtd;
            $totalPlantKwhToday += $pToday;
            $avgV = count($pVolts) > 0 ? round(array_sum($pVolts) / count($pVolts), 1) : 0.0;

            $kvaPanelsLive[$panel->id] = [
                'id'              => $panel->id,
                'code'            => $panel->code,
                'name'            => $panel->name,
                'capacity_kva'    => (int) $panel->capacity_kva,
                'meter_count'     => $panelMeters->count(),
                'online_count'    => $pOnline,
                'mtd_kwh'         => round($pMtd, 2),
                'today_kwh'       => round($pToday, 2),
                'stand_kwh_total' => round($pStand, 2),
                'kva_load'        => round($pKva, 2),
                'kva_percent'     => $panel->capacity_kva > 0 ? round(($pKva / $panel->capacity_kva) * 100, 1) : 0.0,
                'kw_load'         => round($pKw, 2),
                'voltage_avg'     => $avgV,
                'kv_avg'          => round($avgV / 1000, 3),
                'current_sum'     => round($pCur, 2),
                'pf_avg'          => count($pPfs) > 0 ? round(array_sum($pPfs) / count($pPfs), 2) : 0.0,
                'thd_v_avg'       => count($pThdV) > 0 ? round(array_sum($pThdV) / count($pThdV), 2) : null,
                'thd_i_avg'       => count($pThdI) > 0 ? round(array_sum($pThdI) / count($pThdI), 2) : null,
            ];
        }

        $distributionMtdKwh = round($distributionMtdKwh, 2);
        $lossesKwh = max(0, round($incomingMtdKwh - $distributionMtdKwh, 2));
        $lossesPercent = $incomingMtdKwh > 0
            ? round(($lossesKwh / $incomingMtdKwh) * 100, 1)
            : 0.0;

        $tariffPerKwh = 1445;
        $baseKwhForCost = $hasIncoming ? $incomingMtdKwh : $totalPlantKwhMtd;
        $estimatedCost = round($baseKwhForCost * $tariffPerKwh);

        return response()->json([
            'ok'         => $onlineCount > 0,
            'updated_at' => Carbon::now()->format('d M Y, H:i:s') . ' WIB',
            'summary'    => [
                'total_plant_kwh_mtd'    => round($totalPlantKwhMtd, 2),
                'total_plant_kwh_today'  => round($totalPlantKwhToday, 2),
                'total_kva_load'         => round($totalApparentPowerKva, 2),
                'total_kva_capacity'     => $totalKvaCapacity,
                'incoming_mtd_kwh'       => round($incomingMtdKwh, 2),
                'estimated_cost'         => $estimatedCost,
                'distribution_mtd_kwh'   => $distributionMtdKwh,
                'losses_kwh'             => $lossesKwh,
                'losses_percent'         => $lossesPercent,
                'avg_voltage'            => count($voltages) > 0 ? round(array_sum($voltages) / count($voltages), 1) : 0.0,
                'avg_pf'                 => count($pfs) > 0 ? round(array_sum($pfs) / count($pfs), 2) : 0.0,
                'total_current'          => round(array_sum($currents), 1),
                'total_active_power_kw'  => round($totalActivePowerKw, 2),
                'online_count'           => $onlineCount,
                'total_count'            => $meters->count(),
                'anomaly_count'          => $anomalyCount,
                'normal_count'           => max(0, $onlineCount - $anomalyCount),
                'lowest_pf'              => $lowestPf,
                'lowest_pf_panel'        => $lowestPfPanel,
            ],
            'kva_panels' => $kvaPanelsLive,
            'meters'     => $results,
        ]);
    }

    /**
     * Tarik data real-time dari seluruh Power Meter aktif melalui Modbus TCP (USR-DR302 -> Larkin / Selec MFM384).
     */
    public function fetchModbus(Request $request, PowerMeterModbusManager $modbus): RedirectResponse|JsonResponse
    {
        $meters = PowerMeter::where('is_active', true)
            ->orderBy('converter_name')
            ->orderBy('slave_id')
            ->get();

        if ($meters->isEmpty()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok'             => false,
                    'message'        => 'Belum ada power meter aktif yang dikonfigurasi.',
                    'success_panels' => [],
                    'failed'         => [],
                ], 422);
            }

            return redirect()->back()->with('warning', 'Belum ada power meter aktif yang dikonfigurasi.');
        }

        $successPanels = [];
        $failedMessages = [];

        foreach ($meters as $meter) {
            try {
                $modbus->fetchAndStore($meter);
                $successPanels[] = $meter->panel_code;
            } catch (Throwable $e) {
                Log::warning('Web Modbus fetch gagal', [
                    'panel_code' => $meter->panel_code,
                    'ip_address' => $meter->ip_address,
                    'port'       => $meter->port,
                    'slave_id'   => $meter->slave_id,
                    'error'      => $e->getMessage(),
                ]);
                $failedMessages[] = "{$meter->panel_code} ({$meter->ip_address}:{$meter->port} #{$meter->slave_id}): {$e->getMessage()}";
            }
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok'             => count($successPanels) > 0,
                'success_panels' => $successPanels,
                'failed'         => $failedMessages,
                'updated_at'     => Carbon::now()->format('d M Y, H:i:s') . ' WIB',
            ], count($successPanels) > 0 ? 200 : 422);
        }

        if (count($successPanels) > 0 && count($failedMessages) === 0) {
            return redirect()->back()->with(
                'success',
                'Berhasil menarik data Modbus dari ' . count($successPanels) . ' alat: ' . implode(', ', $successPanels) . '.'
            );
        }

        if (count($successPanels) > 0) {
            return redirect()->back()
                ->with('success', 'Berhasil: ' . implode(', ', $successPanels) . '.')
                ->with('warning', 'Sebagian alat gagal dibaca: ' . implode(' | ', $failedMessages));
        }

        return redirect()->back()->with(
            'error',
            'Gagal terhubung ke semua alat Modbus. Pastikan USR-DR302 sudah menyala, satu jaringan LAN, dan mode Modbus TCP aktif. Detail: ' . implode(' | ', $failedMessages)
        );
    }

    /**
     * Tes koneksi & baca live register dari satu meter tanpa menyimpan ke database.
     */
    public function testMeter(PowerMeter $meter, PowerMeterModbusManager $modbus): JsonResponse
    {
        try {
            $reading = $modbus->readMeter($meter);

            return response()->json([
                'ok'      => true,
                'panel'   => $meter->panel_code,
                'type'    => $meter->meter_type_label,
                'target'  => "{$meter->ip_address}:{$meter->port} (Slave #{$meter->slave_id})",
                'reading' => $reading,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'ok'      => false,
                'panel'   => $meter->panel_code,
                'type'    => $meter->meter_type_label,
                'target'  => "{$meter->ip_address}:{$meter->port} (Slave #{$meter->slave_id})",
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Tambah konfigurasi Power Meter baru.
     */
    public function storeMeter(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kva_panel_id'   => ['nullable', 'exists:kva_panels,id'],
            'panel_code'     => ['required', 'string', 'max:50', 'unique:power_meters,panel_code'],
            'panel_name'     => ['required', 'string', 'max:120'],
            'meter_type'     => ['required', Rule::in(array_keys(PowerMeter::METER_TYPES))],
            'converter_name' => ['required', 'string', 'max:80'],
            'ip_address'     => ['required', 'ip'],
            'port'           => ['required', 'integer', 'min:1', 'max:65535'],
            'slave_id'       => ['required', 'integer', 'min:1', 'max:247'],
        ]);

        PowerMeter::create([
            ...$validated,
            'is_active' => true,
        ]);

        return redirect()->back()->with('success', "Alat {$validated['panel_code']} berhasil ditambahkan.");
    }

    /**
     * Perbarui konfigurasi IP, Port, Slave ID, tipe meter, grup KVA, atau nama panel Power Meter.
     */
    public function updateMeter(Request $request, PowerMeter $meter): RedirectResponse
    {
        $validated = $request->validate([
            'kva_panel_id'   => ['nullable', 'exists:kva_panels,id'],
            'panel_code'     => ['required', 'string', 'max:50', 'unique:power_meters,panel_code,' . $meter->id],
            'panel_name'     => ['required', 'string', 'max:120'],
            'meter_type'     => ['required', Rule::in(array_keys(PowerMeter::METER_TYPES))],
            'converter_name' => ['required', 'string', 'max:80'],
            'ip_address'     => ['required', 'ip'],
            'port'           => ['required', 'integer', 'min:1', 'max:65535'],
            'slave_id'       => ['required', 'integer', 'min:1', 'max:247'],
            'is_active'      => ['nullable', 'boolean'],
        ]);

        $meter->update([
            'kva_panel_id'   => $validated['kva_panel_id'] ?? null,
            'panel_code'     => $validated['panel_code'],
            'panel_name'     => $validated['panel_name'],
            'meter_type'     => $validated['meter_type'],
            'converter_name' => $validated['converter_name'],
            'ip_address'     => $validated['ip_address'],
            'port'           => $validated['port'],
            'slave_id'       => $validated['slave_id'],
            'is_active'      => $request->boolean('is_active', true),
        ]);

        return redirect()->back()->with('success', "Konfigurasi alat {$meter->panel_code} berhasil diperbarui.");
    }

    /**
     * Hapus Power Meter beserta log-nya.
     */
    public function destroyMeter(PowerMeter $meter): RedirectResponse
    {
        $code = $meter->panel_code;
        $meter->delete();

        return redirect()->back()->with('success', "Alat {$code} berhasil dihapus.");
    }

    /**
     * Mode simulasi offline untuk menguji tampilan dashboard sebelum alat fisik terhubung.
     */
    public function simulateFetch(): RedirectResponse
    {
        $meters = PowerMeter::where('is_active', true)->get();

        $distUsages = [];
        foreach ($meters as $meter) {
            if ($meter->panel_code !== 'INCOMING') {
                $distUsages[$meter->id] = round(mt_rand(120, 480) / 10, 2);
            }
        }

        $totalDistThisFetch = array_sum($distUsages);
        $incomingUsage = round($totalDistThisFetch + (mt_rand(40, 180) / 10), 2);

        foreach ($meters as $meter) {
            $lastLog = EnergyLog::where('power_meter_id', $meter->id)
                ->orderBy('recorded_at', 'desc')
                ->first();

            $baseTotal = match ($meter->panel_code) {
                'INCOMING'  => 146297.20,
                'MDP-01NJK' => 69349.40,
                'MDP-02NJK' => 55135.30,
                'SDP-D1'    => 13361.00,
                'SDP-E1'    => 11220.50,
                default     => 10000.00,
            };

            $usage = $meter->panel_code === 'INCOMING'
                ? $incomingUsage
                : ($distUsages[$meter->id] ?? 25.00);

            $newTotal = $lastLog ? round((float) $lastLog->kwh_total + $usage, 2) : round($baseTotal + $usage, 2);

            $pf = $meter->panel_code === 'INCOMING'
                ? (mt_rand(0, 1) === 0 ? 0.87 : 0.93)
                : round(mt_rand(94, 99) / 100, 2);

            EnergyLog::create([
                'power_meter_id'     => $meter->id,
                'kwh_total'          => $newTotal,
                'kwh_usage'          => $usage,
                'active_power_kw'    => round(mt_rand(100, 350) / 10, 2),
                'apparent_power_kva' => round(mt_rand(110, 380) / 10, 2),
                'voltage_avg'        => round(mt_rand(3790, 3840) / 10, 1),
                'current_avg'        => round(mt_rand(650, 1850) / 10, 1),
                'power_factor'       => $pf,
                'thd_v'              => round(mt_rand(15, 42) / 10, 2),
                'thd_i'              => round(mt_rand(30, 75) / 10, 2),
                'recorded_at'        => Carbon::now(),
            ]);
        }

        return redirect()->back()->with('success', 'Data simulasi kWh berhasil ditambahkan ke database.');
    }
}
