<?php

namespace Database\Seeders;

use App\Models\PowerMeter;
use Illuminate\Database\Seeder;

class PowerMeterSeeder extends Seeder
{
    public function run(): void
    {
        // Konfigurasi default untuk percobaan 2 alat Larkin LR-3HD 3Y via 2x USR-DR302.
        // IP, Port, Slave ID, dan nama panel dapat langsung diubah lewat tombol "Kelola Alat" di web.
        $meters = [
            [
                'panel_code'     => 'INCOMING',
                'panel_name'     => 'Panel Uji #1 (Incoming / Larkin LR-3HD 3Y)',
                'converter_name' => 'USR-DR302 #1',
                'ip_address'     => '192.168.1.201',
                'port'           => 502,
                'slave_id'       => 1,
                'is_active'      => true,
            ],
            [
                'panel_code'     => 'MDP-01NJK',
                'panel_name'     => 'Panel Uji #2 (Distribusi / Larkin LR-3HD 3Y)',
                'converter_name' => 'USR-DR302 #2',
                'ip_address'     => '192.168.1.202',
                'port'           => 502,
                'slave_id'       => 1,
                'is_active'      => true,
            ],
        ];

        foreach ($meters as $meter) {
            PowerMeter::updateOrCreate(['panel_code' => $meter['panel_code']], $meter);
        }
    }
}
