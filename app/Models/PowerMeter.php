<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PowerMeter extends Model
{
    public const TYPE_LARKIN = 'larkin_lr3hd3y';
    public const TYPE_SELEC_MFM384 = 'selec_mfm384';

    public const METER_TYPES = [
        self::TYPE_LARKIN       => 'Larkin LR-3HD 3Y',
        self::TYPE_SELEC_MFM384 => 'Selec MFM384',
    ];

    protected $fillable = [
        'kva_panel_id',
        'panel_code',
        'panel_name',
        'meter_type',
        'converter_name',
        'ip_address',
        'port',
        'slave_id',
        'is_active',
    ];

    public function getMeterTypeLabelAttribute(): string
    {
        return self::METER_TYPES[$this->meter_type] ?? 'Larkin LR-3HD 3Y';
    }

    public function kvaPanel()
    {
        return $this->belongsTo(KvaPanel::class, 'kva_panel_id');
    }

    public function energyLogs()
    {
        return $this->hasMany(EnergyLog::class);
    }
}
