<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EnergyLog extends Model
{
    protected $fillable = [
        'power_meter_id',
        'kwh_total',
        'kwh_usage',
        'active_power_kw',
        'apparent_power_kva',
        'voltage_avg',
        'current_avg',
        'power_factor',
        'thd_v',
        'thd_i',
        'recorded_at',
    ];

    protected $casts = [
        'recorded_at' => 'datetime',
    ];

    public function powerMeter()
    {
        return $this->belongsTo(PowerMeter::class);
    }
}
