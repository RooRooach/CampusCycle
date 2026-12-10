<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ParkingLog;
use App\Models\ParkingSlot;
use Illuminate\Http\JsonResponse;

class SlotController extends Controller
{
    public function index(): JsonResponse
    {
        $slots = ParkingSlot::orderBy('slot_code')->get()->map(function (ParkingSlot $slot) {
            $activeLog = null;

            if ($slot->status === 'occupied' || $slot->status === 'alert') {
                $activeLog = ParkingLog::with('bicycle.user')
                    ->where('slot_id', $slot->id)
                    ->whereNull('time_out')
                    ->latest('time_in')
                    ->first();
            }

            return [
                'id'         => $slot->id,
                'rack_name'  => $slot->rack_name,
                'slot_code'  => $slot->slot_code,
                'status'     => $slot->status,
                'is_armed'   => $slot->is_armed,
                'updated_at' => $slot->updated_at,
                'active_log' => $activeLog,
            ];
        });

        return response()->json([
            'summary' => [
                'total'    => $slots->count(),
                'vacant'   => $slots->where('status', 'vacant')->count(),
                'occupied' => $slots->where('status', 'occupied')->count(),
                'alert'    => $slots->where('status', 'alert')->count(),
            ],
            'slots' => $slots->values(),
        ], 200);
    }

    public function logs(): JsonResponse
    {
        $logs = ParkingLog::with(['bicycle.user', 'slot'])
            ->latest('time_in')
            ->take(20)
            ->get();

        return response()->json([
            'logs' => $logs,
        ], 200);
    }
}