<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bicycle extends Model
{
    protected $fillable = [
        'user_id',
        'rfid_uid',
        'bike_model',
        'color',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function parkingLogs()
    {
        return $this->hasMany(ParkingLog::class);
    }

    public function securityAlerts()
    {
        return $this->hasMany(SecurityAlert::class);
    }
}