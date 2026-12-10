<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ParkingSlot extends Model
{
    protected $fillable = [
        'rack_name',
        'slot_code',
        'status',
        'is_armed',
    ];

    protected $casts = [
        'is_armed' => 'boolean',
    ];

    public function parkingLogs()
    {
        return $this->hasMany(ParkingLog::class, 'slot_id');
    }

    public function securityAlerts()
    {
        return $this->hasMany(SecurityAlert::class, 'slot_id');
    }
}