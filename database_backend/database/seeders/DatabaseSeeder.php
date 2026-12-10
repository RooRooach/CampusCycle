<?php

namespace Database\Seeders;

use App\Models\Bicycle;
use App\Models\ParkingSlot;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $cyclist = User::updateOrCreate(
            ['school_id' => '2023-0001'],
            [
                'name'     => 'Carl Hovan Chan',
                'email'    => 'carl.chan@g.msuiit.edu.ph',
                'password' => Hash::make('password123'),
                'role'     => 'cyclist',
            ]
        );

        User::updateOrCreate(
            ['school_id' => 'ADMIN-001'],
            [
                'name'     => 'MSU-IIT Admin',
                'email'    => 'admin@g.msuiit.edu.ph',
                'password' => Hash::make('password123'),
                'role'     => 'admin',
            ]
        );

        User::updateOrCreate(
            ['school_id' => 'SEC-001'],
            [
                'name'     => 'Campus Security',
                'email'    => 'security@g.msuiit.edu.ph',
                'password' => Hash::make('password123'),
                'role'     => 'security',
            ]
        );

        Bicycle::updateOrCreate(
            ['rfid_uid' => '39:97:2B:07'],
            [
                'user_id'    => $cyclist->id,
                'bike_model' => 'Trinx M136 Mountain Bike',
                'color'      => 'Matte Black',
            ]
        );

        ParkingSlot::updateOrCreate(
            ['slot_code' => 'RACK-A1'],
            [
                'rack_name' => 'SCS / ICT Building Rack A',
                'status'    => 'vacant',
                'is_armed'  => false,
            ]
        );

        ParkingSlot::updateOrCreate(
            ['slot_code' => 'RACK-A2'],
            [
                'rack_name' => 'SCS / ICT Building Rack A',
                'status'    => 'vacant',
                'is_armed'  => false,
            ]
        );

        ParkingSlot::updateOrCreate(
            ['slot_code' => 'RACK-B1'],
            [
                'rack_name' => 'Main Library Rack B',
                'status'    => 'vacant',
                'is_armed'  => false,
            ]
        );
    }
}