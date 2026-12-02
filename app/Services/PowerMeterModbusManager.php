<?php

namespace App\Services;

use App\Models\EnergyLog;
use App\Models\PowerMeter;

class PowerMeterModbusManager
{
    public function __construct(
        private readonly LarkinModbusService $larkin,
        private readonly SelecMfm384ModbusService $selecMfm384,
    ) {}

    public function readMeter(PowerMeter $meter): array
    {
        return match ($meter->meter_type) {
            PowerMeter::TYPE_SELEC_MFM384 => $this->selecMfm384->readMeter($meter),
            default                       => $this->larkin->readMeter($meter),
        };
    }

    public function fetchAndStore(PowerMeter $meter): EnergyLog
    {
        return match ($meter->meter_type) {
            PowerMeter::TYPE_SELEC_MFM384 => $this->selecMfm384->fetchAndStore($meter),
            default                       => $this->larkin->fetchAndStore($meter),
        };
    }
}
