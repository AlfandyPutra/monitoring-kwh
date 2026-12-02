<?php

namespace App\Console\Commands;

use App\Models\PowerMeter;
use App\Services\PowerMeterModbusManager;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

#[Signature('app:fetch-kwh-data {--panel= : Kode panel tertentu yang ingin dibaca} {--test : Hanya tes baca Modbus tanpa simpan ke database}')]
#[Description('Tarik data kWh & parameter listrik real-time dari Power Meter (Larkin LR-3HD 3Y / Selec MFM384) via Modbus TCP')]
class FetchKwhData extends Command
{
    public function handle(PowerMeterModbusManager $modbus): int
    {
        $query = PowerMeter::where('is_active', true)
            ->orderBy('converter_name')
            ->orderBy('slave_id');

        if ($panel = $this->option('panel')) {
            $query->where('panel_code', $panel);
        }

        $meters = $query->get();

        if ($meters->isEmpty()) {
            $this->warn('Tidak ada power meter aktif yang ditemukan.');

            return self::SUCCESS;
        }

        $isTest = (bool) $this->option('test');
        $successCount = 0;
        $failCount = 0;
        $rows = [];

        foreach ($meters as $meter) {
            try {
                if ($isTest) {
                    $reading = $modbus->readMeter($meter);
                    $rows[] = [
                        $meter->panel_code,
                        "{$meter->ip_address}:{$meter->port} (#{$meter->slave_id})",
                        number_format($reading['kwh_total'], 2, ',', '.') . ' kWh',
                        number_format($reading['voltage_avg'], 1, ',', '.') . ' V',
                        number_format($reading['current_avg'], 2, ',', '.') . ' A',
                        number_format($reading['power_factor'], 2, ',', '.'),
                        "{$reading['latency_ms']} ms",
                        'OK (Test)',
                    ];
                } else {
                    $log = $modbus->fetchAndStore($meter);
                    $rows[] = [
                        $meter->panel_code,
                        "{$meter->ip_address}:{$meter->port} (#{$meter->slave_id})",
                        number_format((float) $log->kwh_total, 2, ',', '.') . ' kWh',
                        number_format((float) $log->voltage_avg, 1, ',', '.') . ' V',
                        number_format((float) $log->current_avg, 2, ',', '.') . ' A',
                        number_format((float) $log->power_factor, 2, ',', '.'),
                        '-',
                        'Tersimpan (+' . number_format((float) $log->kwh_usage, 2, ',', '.') . ' kWh)',
                    ];
                }
                $successCount++;
            } catch (Throwable $e) {
                $failCount++;
                Log::warning('Modbus fetch gagal', [
                    'panel_code' => $meter->panel_code,
                    'ip_address' => $meter->ip_address,
                    'port'       => $meter->port,
                    'slave_id'   => $meter->slave_id,
                    'error'      => $e->getMessage(),
                ]);

                $rows[] = [
                    $meter->panel_code,
                    "{$meter->ip_address}:{$meter->port} (#{$meter->slave_id})",
                    '-',
                    '-',
                    '-',
                    '-',
                    '-',
                    'GAGAL: ' . $e->getMessage(),
                ];
            }
        }

        $this->table(
            ['Panel', 'Target Modbus', 'Total kWh', 'Tegangan', 'Arus', 'Cos φ', 'Latency', 'Status'],
            $rows
        );

        $this->info("Selesai: {$successCount} berhasil, {$failCount} gagal.");

        return $failCount > 0 && $successCount === 0 ? self::FAILURE : self::SUCCESS;
    }
}
