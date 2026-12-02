<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KvaPanel extends Model
{
    protected $fillable = [
        'code',
        'name',
        'capacity_kva',
        'previous_kva',
        'target_kwh_meters',
        'mdp_notes',
        'sort_order',
    ];

    public function powerMeters()
    {
        return $this->hasMany(PowerMeter::class, 'kva_panel_id');
    }
}
