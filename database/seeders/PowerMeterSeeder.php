<?php

namespace Database\Seeders;

use App\Models\KvaPanel;
use App\Models\PowerMeter;
use Illuminate\Database\Seeder;

class PowerMeterSeeder extends Seeder
{
    public function run(): void
    {
        $panel1 = KvaPanel::where('code', 'PANEL-1')->first();
        $panel2 = KvaPanel::where('code', 'PANEL-2')->first();

        $meters = [
            [
                'kva_panel_id'   => $panel1?->id,
                'panel_code'     => 'INCOMING',
                'panel_name'     => 'Panel Utama Incoming PLN (Larkin LR-3HD 3Y)',
                'meter_type'     => PowerMeter::TYPE_LARKIN,
                'converter_name' => 'USR-DR302 #1',
                'ip_address'     => '192.168.0.201',
                'port'           => 502,
                'slave_id'       => 1,
                'is_active'      => true,
            ],
            [
                'kva_panel_id'   => $panel2?->id,
                'panel_code'     => 'INJ-141 HM308',
                'panel_name'     => 'Mesin Uji Selec MFM384',
                'meter_type'     => PowerMeter::TYPE_SELEC_MFM384,
                'converter_name' => 'USR-DR302 #2',
                'ip_address'     => '192.168.0.202',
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
