<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bicycle;
use App\Models\ParkingLog;
use App\Models\ParkingSlot;
use App\Models\SecurityAlert;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TelemetryController extends Controller
{
    public function park(Request $request): JsonResponse
    {
        if ($request->has('rfid_uid')) {
            $request->merge(['rfid_uid' => strtoupper(trim((string) $request->input('rfid_uid')))]);
        }

        $validated = $request->validate([
            'slot_code' => ['required', 'string', 'exists:parking_slots,slot_code'],
            'rfid_uid'  => ['required', 'string', 'exists:bicycles,rfid_uid'],
        ]);

        $slot = ParkingSlot::where('slot_code', $validated['slot_code'])->firstOrFail();
        $bicycle = Bicycle::with('user')->where('rfid_uid', $validated['rfid_uid'])->firstOrFail();

        if ($slot->status === 'occupied') {
            throw ValidationException::withMessages([
                'slot_code' => ["Slot {$slot->slot_code} is already occupied."],
            ]);
        }

        if ($slot->status === 'alert') {
            throw ValidationException::withMessages([
                'slot_code' => ["Slot {$slot->slot_code} has an active security alert. Resolve the alert first."],
            ]);
        }

        $log = DB::transaction(function () use ($slot, $bicycle) {
            $slot->update([
                'status'   => 'occupied',
                'is_armed' => true,
            ]);

            return ParkingLog::create([
                'bicycle_id' => $bicycle->id,
                'slot_id'    => $slot->id,
                'time_in'    => now(),
            ]);
        });

        return response()->json([
            'status'  => 'ok',
            'message' => 'Bicycle parked and slot armed.',
            'slot'    => $slot->fresh(),
            'bicycle' => $bicycle,
            'log'     => $log,
        ], 200);
    }

    public function unpark(Request $request): JsonResponse
    {
        if ($request->has('rfid_uid')) {
            $request->merge(['rfid_uid' => strtoupper(trim((string) $request->input('rfid_uid')))]);
        }

        $validated = $request->validate([
            'slot_code' => ['required', 'string', 'exists:parking_slots,slot_code'],
            'rfid_uid'  => ['required', 'string', 'exists:bicycles,rfid_uid'],
        ]);

        $slot = ParkingSlot::where('slot_code', $validated['slot_code'])->firstOrFail();
        $bicycle = Bicycle::with('user')->where('rfid_uid', $validated['rfid_uid'])->firstOrFail();

        if ($slot->status !== 'occupied') {
            throw ValidationException::withMessages([
                'slot_code' => ["Slot {$slot->slot_code} is not currently occupied."],
            ]);
        }

        $activeLog = ParkingLog::where('slot_id', $slot->id)
            ->whereNull('time_out')
            ->latest('time_in')
            ->first();

        if ($activeLog && $activeLog->bicycle_id !== $bicycle->id) {
            throw ValidationException::withMessages([
                'rfid_uid' => ['Scanned RFID tag does not match the currently parked bicycle.'],
            ]);
        }

        DB::transaction(function () use ($slot, $activeLog) {
            if ($activeLog) {
                $activeLog->update(['time_out' => now()]);
            }

            $slot->update([
                'status'   => 'vacant',
                'is_armed' => false,
            ]);
        });

        return response()->json([
            'status'  => 'ok',
            'message' => 'Authorized check-out complete. Slot is now vacant.',
            'slot'    => $slot->fresh(),
            'bicycle' => $bicycle,
            'log'     => $activeLog?->fresh(),
        ], 200);
    }

    public function alert(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'slot_code'  => ['required', 'string', 'exists:parking_slots,slot_code'],
            'alert_type' => ['nullable', 'string', 'max:100'],
        ]);

        $slot = ParkingSlot::where('slot_code', $validated['slot_code'])->firstOrFail();

        $activeLog = ParkingLog::where('slot_id', $slot->id)
            ->whereNull('time_out')
            ->latest('time_in')
            ->first();

        $alert = DB::transaction(function () use ($slot, $activeLog, $validated) {
            $slot->update([
                'status'   => 'alert',
                'is_armed' => false,
            ]);

            return SecurityAlert::create([
                'slot_id'    => $slot->id,
                'bicycle_id' => $activeLog?->bicycle_id,
                'alert_type' => $validated['alert_type'] ?? 'unauthorized_removal',
            ]);
        });

        $alert->load(['slot', 'bicycle.user']);

        return response()->json([
            'status'  => 'alert',
            'message' => 'Security alert logged.',
            'alert'   => $alert,
        ], 201);
    }

    public function recordScan(Request $request): JsonResponse
    {
        if ($request->has('rfid_uid')) {
            $request->merge(['rfid_uid' => strtoupper(trim((string) $request->input('rfid_uid')))]);
        }

        $validated = $request->validate([
            'rfid_uid' => ['required', 'string', 'max:50'],
        ]);

        $alreadyRegistered = Bicycle::where('rfid_uid', $validated['rfid_uid'])->exists();

        $payload = [
            'rfid_uid'           => $validated['rfid_uid'],
            'already_registered' => $alreadyRegistered,
            'scanned_at'         => now()->toIso8601String(),
        ];

        Cache::put('last_rfid_scan', $payload, now()->addSeconds(60));

        return response()->json([
            'status' => 'ok',
            'scan'   => $payload,
        ], 200);
    }

    public function lastScan(): JsonResponse
    {
        return response()->json([
            'scan' => Cache::get('last_rfid_scan'),
        ], 200);
    }
}