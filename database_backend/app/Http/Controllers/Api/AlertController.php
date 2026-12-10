<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ParkingLog;
use App\Models\SecurityAlert;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AlertController extends Controller
{
    public function latest(): JsonResponse
    {
        $alerts = SecurityAlert::with(['slot', 'bicycle.user'])
            ->latest()
            ->take(20)
            ->get();

        $unresolvedCount = SecurityAlert::whereNull('resolved_at')->count();

        return response()->json([
            'unresolved_count'  => $unresolvedCount,
            'latest_unresolved' => $alerts->firstWhere('resolved_at', null),
            'alerts'            => $alerts,
        ], 200);
    }

    public function resolve(int $id): JsonResponse
    {
        $alert = SecurityAlert::with('slot')->findOrFail($id);

        if ($alert->resolved_at !== null) {
            throw ValidationException::withMessages([
                'alert' => ['This security alert is already resolved.'],
            ]);
        }

        DB::transaction(function () use ($alert) {
            $alert->update(['resolved_at' => now()]);

            // Close any dangling open parking log on this slot
            ParkingLog::where('slot_id', $alert->slot_id)
                ->whereNull('time_out')
                ->update(['time_out' => now()]);

            // Reset slot back to vacant if no other unresolved alerts exist
            $stillHasAlerts = SecurityAlert::where('slot_id', $alert->slot_id)
                ->whereNull('resolved_at')
                ->exists();

            if (! $stillHasAlerts && $alert->slot) {
                $alert->slot->update([
                    'status'   => 'vacant',
                    'is_armed' => false,
                ]);
            }
        });

        return response()->json([
            'status'  => 'ok',
            'message' => 'Alert resolved and slot reset to vacant.',
            'alert'   => $alert->fresh(['slot', 'bicycle.user']),
        ], 200);
    }
}