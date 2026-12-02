<?php

namespace App\Http\Controllers;

use App\Models\EnergyLog;
use App\Models\PowerMeter;
use App\Services\PowerMeterModbusManager;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Throwable;

class EnergyDashboardController extends Controller
{
    public function index(Request $request)
    {
        $month = $request->input('month', Carbon::now()->format('Y-m'));
        $converter = $request->input('converter', 'ALL');
        $panelCode = $request->input('panel', 'ALL');

        $allMeters = PowerMeter::where('is_active', true)
            ->orderBy('converter_name')
            ->orderBy('slave_id')
            ->get();

        $allMetersForSettings = PowerMeter::orderBy('converter_name')
            ->orderBy('slave_id')
            ->get();

        $converters = $allMeters
            ->groupBy(fn(PowerMeter $m) => $m->converter_name ?: 'USR-DR302')
            ->map(function ($group, $name) {
                $first = $group->first();

                return [
                    'name'   => $name,
                    'ip'     => $first->ip_address,
                    'port'   => $first->port,
                    'slaves' => $group->map(fn(PowerMeter $m) => "#{$m->slave_id} {$m->panel_code}")->implode(', '),
                    'count'  => $group->count(),
                ];
            })
            ->values();

        $query = PowerMeter::where('is_active', true)
            ->orderBy('converter_name')
            ->orderBy('slave_id');

        if ($converter !== 'ALL') {
            $query->where('converter_name', $converter);
        }

        if ($panelCode !== 'ALL') {
            $query->where('panel_code', $panelCode);
        }

        $meters = $query->with(['energyLogs' => function ($q) use ($month) {
            $q->where('recorded_at', 'like', $month . '%')
                ->orderBy('recorded_at', 'desc');
        }])->get();

        // Hitung metrik utama (Incoming vs Panel Distribusi)
        $incomingMeter = $allMeters->firstWhere('panel_code', 'INCOMING');
        $incomingMtdKwh = 0;
        $incomingLatestPf = null;

        if ($incomingMeter) {
            $incomingLogs = EnergyLog::where('power_meter_id', $incomingMeter->id)
                ->where('recorded_at', 'like', $month . '%')
                ->orderBy('recorded_at', 'desc')
                ->get();
            $incomingMtdKwh = (float) $incomingLogs->sum('kwh_usage');
            $incomingLatestPf = optional($incomingLogs->first())->power_factor;
        }

        $distributionMeters = $allMeters->where('panel_code', '!=', 'INCOMING');
        $distributionMtdKwh = 0;
        foreach ($distributionMeters as $distMeter) {
            $distributionMtdKwh += (float) EnergyLog::where('power_meter_id', $distMeter->id)
                ->where('recorded_at', 'like', $month . '%')
                ->sum('kwh_usage');
        }

        $lossesKwh = max(0, round($incomingMtdKwh - $distributionMtdKwh, 2));
        $lossesPercent = $incomingMtdKwh > 0
            ? round(($lossesKwh / $incomingMtdKwh) * 100, 1)
            : 0;

        // Estimasi biaya MTD (default Rp 1.445 / kWh)
        $tariffPerKwh = 1445;
        $baseKwhForCost = $incomingMeter ? $incomingMtdKwh : $distributionMtdKwh;
        $estimatedCost = round($baseKwhForCost * $tariffPerKwh);

        // Kualitas daya 3-fasa & beban arus dari panel yang sedang tampil
        $voltages = [];
        $currents = [];
        $pfs = [];
        $anomalyCount = 0;
        $peakCurrent = 0;
        $peakCurrentTime = null;

        foreach ($meters as $meter) {
            $latest = $meter->energyLogs->first();
            $pfVal = $latest ? (float) $latest->power_factor : 0.96;

            if ($latest) {
                $voltages[] = (float) $latest->voltage_avg;
                $currents[] = (float) $latest->current_avg;
                $pfs[] = $pfVal;
            }

            if ($latest && $pfVal > 0 && $pfVal < 0.90) {
                $anomalyCount++;
            }

            foreach ($meter->energyLogs as $log) {
                if ((float) $log->current_avg > $peakCurrent) {
                    $peakCurrent = (float) $log->current_avg;
                    $peakCurrentTime = Carbon::parse($log->recorded_at)->format('H:i');
                }
            }
        }

        $avgVoltage = count($voltages) > 0 ? round(array_sum($voltages) / count($voltages), 1) : 0.0;
        $avgPf = count($pfs) > 0 ? round(array_sum($pfs) / count($pfs), 2) : 0.0;
        $totalCurrent = round(array_sum($currents), 1);

        // Data grafik tren harian pada bulan terpilih
        $startOfMonth = Carbon::parse($month . '-01')->startOfMonth();
        $endOfMonth = $month === Carbon::now()->format('Y-m')
            ? Carbon::now()->endOfDay()
            : $startOfMonth->copy()->endOfMonth();

        $chartLabels = [];
        $incomingDailySeries = [];
        $distributionDailySeries = [];

        $cursor = $startOfMonth->copy();
        $daysCount = 0;
        while ($cursor->lte($endOfMonth)) {
            $dateStr = $cursor->format('Y-m-d');
            $chartLabels[] = $cursor->format('d M');

            $incDay = $incomingMeter
                ? (float) EnergyLog::where('power_meter_id', $incomingMeter->id)
                    ->whereDate('recorded_at', $dateStr)
                    ->sum('kwh_usage')
                : 0;

            $distDay = 0;
            foreach ($distributionMeters as $distMeter) {
                $distDay += (float) EnergyLog::where('power_meter_id', $distMeter->id)
                    ->whereDate('recorded_at', $dateStr)
                    ->sum('kwh_usage');
            }

            $incomingDailySeries[] = round($incDay, 2);
            $distributionDailySeries[] = round($distDay, 2);
            $daysCount++;
            $cursor->addDay();
        }

        $avgDailyKwh = $daysCount > 0 ? round($baseKwhForCost / $daysCount, 1) : 0;

        $lastUpdate = EnergyLog::orderBy('recorded_at', 'desc')->first();
        $lastUpdateLabel = $lastUpdate
            ? Carbon::parse($lastUpdate->recorded_at)->format('d M Y, H:i') . ' WIB'
            : 'Belum ada data';

        return view('dashboard', compact(
            'meters',
            'allMeters',
            'allMetersForSettings',
            'converters',
            'distributionMeters',
            'month',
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
            'chartLabels',
            'incomingDailySeries',
            'distributionDailySeries',
            'avgDailyKwh',
            'lastUpdateLabel'
        ));
    }

    /**
     * Baca data live dari semua Power Meter aktif via AJAX tanpa reload halaman & tanpa menulis ke database.
     */
    public function liveReadings(PowerMeterModbusManager $modbus): JsonResponse
    {
        $month = Carbon::now()->format('Y-m');

        $meters = PowerMeter::where('is_active', true)
            ->orderBy('converter_name')
            ->orderBy('slave_id')
            ->get();

        $results = [];
        $voltages = [];
        $currents = [];
        $pfs = [];
        $onlineCount = 0;
        $incomingMtdKwh = 0.0;
        $distributionMtdKwh = 0.0;
        $hasIncoming = false;

        foreach ($meters as $meter) {
            $savedMtd = (float) EnergyLog::where('power_meter_id', $meter->id)
                ->where('recorded_at', 'like', $month . '%')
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
                $pfs[] = (float) $reading['power_factor'];

                $liveDelta = 0.0;
                if ($lastLog !== null) {
                    $diff = round((float) $reading['kwh_total'] - (float) $lastLog->kwh_total, 2);
                    $liveDelta = $diff > 0 ? $diff : 0.0;
                }
                $liveMtd = round($savedMtd + $liveDelta, 2);

                if ($isIncoming) {
                    $incomingMtdKwh = $liveMtd;
                } else {
                    $distributionMtdKwh += $liveMtd;
                }

                $results[$meter->id] = [
                    'ok'              => true,
                    'panel_code'      => $meter->panel_code,
                    'kwh_total'       => $reading['kwh_total'],
                    'mtd_usage'       => $liveMtd,
                    'voltage_avg'     => $reading['voltage_avg'],
                    'current_avg'     => $reading['current_avg'],
                    'power_factor'    => $reading['power_factor'],
                    'active_power_kw' => $reading['active_power_kw'],
                    'frequency'       => $reading['frequency'],
                    'latency_ms'      => $reading['latency_ms'],
                ];
            } catch (Throwable $e) {
                if ($isIncoming) {
                    $incomingMtdKwh = round($savedMtd, 2);
                } else {
                    $distributionMtdKwh += round($savedMtd, 2);
                }

                $results[$meter->id] = [
                    'ok'         => false,
                    'panel_code' => $meter->panel_code,
                    'message'    => $e->getMessage(),
                ];
            }
        }

        $distributionMtdKwh = round($distributionMtdKwh, 2);
        $lossesKwh = max(0, round($incomingMtdKwh - $distributionMtdKwh, 2));
        $lossesPercent = $incomingMtdKwh > 0
            ? round(($lossesKwh / $incomingMtdKwh) * 100, 1)
            : 0.0;

        $tariffPerKwh = 1445;
        $baseKwhForCost = $hasIncoming ? $incomingMtdKwh : $distributionMtdKwh;
        $estimatedCost = round($baseKwhForCost * $tariffPerKwh);

        return response()->json([
            'ok'         => $onlineCount > 0,
            'updated_at' => Carbon::now()->format('d M Y, H:i:s') . ' WIB',
            'summary'    => [
                'incoming_mtd_kwh'     => round($incomingMtdKwh, 2),
                'estimated_cost'       => $estimatedCost,
                'distribution_mtd_kwh' => $distributionMtdKwh,
                'losses_kwh'           => $lossesKwh,
                'losses_percent'       => $lossesPercent,
                'avg_voltage'          => count($voltages) > 0 ? round(array_sum($voltages) / count($voltages), 1) : 0.0,
                'avg_pf'               => count($pfs) > 0 ? round(array_sum($pfs) / count($pfs), 2) : 0.0,
                'total_current'        => round(array_sum($currents), 1),
                'online_count'         => $onlineCount,
                'total_count'          => $meters->count(),
            ],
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
     * Perbarui konfigurasi IP, Port, Slave ID, tipe meter, atau nama panel Power Meter.
     */
    public function updateMeter(Request $request, PowerMeter $meter): RedirectResponse
    {
        $validated = $request->validate([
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
                'power_meter_id' => $meter->id,
                'kwh_total'      => $newTotal,
                'kwh_usage'      => $usage,
                'voltage_avg'    => round(mt_rand(3790, 3840) / 10, 1),
                'current_avg'    => round(mt_rand(650, 1850) / 10, 1),
                'power_factor'   => $pf,
                'recorded_at'    => Carbon::now(),
            ]);
        }

        return redirect()->back()->with('success', 'Data simulasi kWh berhasil ditambahkan ke database.');
    }
}
