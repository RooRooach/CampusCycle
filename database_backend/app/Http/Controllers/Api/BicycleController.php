<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bicycle;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class BicycleController extends Controller
{
    public function index(): JsonResponse
    {
        $bicycles = Bicycle::with('user')->latest()->get();

        return response()->json([
            'bicycles' => $bicycles,
        ], 200);
    }

    public function store(Request $request): JsonResponse
    {
        if ($request->has('rfid_uid')) {
            $request->merge(['rfid_uid' => strtoupper(trim((string) $request->input('rfid_uid')))]);
        }

        $validated = $request->validate([
            'user_id'    => ['required_without:school_id', 'integer', 'exists:users,id'],
            'school_id'  => ['required_without:user_id', 'string', 'exists:users,school_id'],
            'rfid_uid'   => ['required', 'string', 'max:50', 'unique:bicycles,rfid_uid'],
            'bike_model' => ['required', 'string', 'max:100'],
            'color'      => ['required', 'string', 'max:50'],
        ]);

        $userId = $validated['user_id']
            ?? User::where('school_id', $validated['school_id'])->value('id');

        $bicycle = Bicycle::create([
            'user_id'    => $userId,
            'rfid_uid'   => $validated['rfid_uid'],
            'bike_model' => $validated['bike_model'],
            'color'      => $validated['color'],
        ]);

        return response()->json([
            'status'  => 'ok',
            'message' => 'Bicycle registered successfully.',
            'bicycle' => $bicycle->load('user'),
        ], 201);
    }

    public function registerCyclist(Request $request): JsonResponse
    {
        if ($request->has('rfid_uid')) {
            $request->merge(['rfid_uid' => strtoupper(trim((string) $request->input('rfid_uid')))]);
        }

        $validated = $request->validate([
            'school_id'  => ['required', 'string', 'max:50', 'unique:users,school_id'],
            'name'       => ['required', 'string', 'max:120'],
            'email'      => ['required', 'email', 'max:120', 'unique:users,email'],
            'rfid_uid'   => ['required', 'string', 'max:50', 'unique:bicycles,rfid_uid'],
            'bike_model' => ['required', 'string', 'max:100'],
            'color'      => ['required', 'string', 'max:50'],
        ]);

        $bicycle = DB::transaction(function () use ($validated) {
            $user = User::create([
                'school_id' => $validated['school_id'],
                'name'      => $validated['name'],
                'email'     => $validated['email'],
                'password'  => Hash::make('password123'),
                'role'      => 'cyclist',
            ]);

            return Bicycle::create([
                'user_id'    => $user->id,
                'rfid_uid'   => $validated['rfid_uid'],
                'bike_model' => $validated['bike_model'],
                'color'      => $validated['color'],
            ]);
        });

        return response()->json([
            'status'  => 'ok',
            'message' => 'Cyclist and bicycle registered successfully.',
            'bicycle' => $bicycle->load('user'),
        ], 201);
    }

    public function show(Bicycle $bicycle): JsonResponse
    {
        return response()->json([
            'bicycle' => $bicycle->load(['user', 'parkingLogs.slot']),
        ], 200);
    }

    public function update(Request $request, Bicycle $bicycle): JsonResponse
    {
        if ($request->has('rfid_uid')) {
            $request->merge(['rfid_uid' => strtoupper(trim((string) $request->input('rfid_uid')))]);
        }

        $validated = $request->validate([
            'user_id'    => ['sometimes', 'integer', 'exists:users,id'],
            'rfid_uid'   => ['sometimes', 'string', 'max:50', Rule::unique('bicycles', 'rfid_uid')->ignore($bicycle->id)],
            'bike_model' => ['sometimes', 'string', 'max:100'],
            'color'      => ['sometimes', 'string', 'max:50'],
        ]);

        $bicycle->update($validated);

        return response()->json([
            'status'  => 'ok',
            'message' => 'Bicycle updated successfully.',
            'bicycle' => $bicycle->fresh('user'),
        ], 200);
    }

    public function destroy(Bicycle $bicycle): JsonResponse
    {
        $bicycle->delete();

        return response()->json([
            'status'  => 'ok',
            'message' => 'Bicycle deleted successfully.',
        ], 200);
    }
}