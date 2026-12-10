# CampusCycle — Laravel Backend & MySQL Database

Backend REST API and database layer for **CampusCycle: An Embedded IoT System for Real-Time Bicycle Parking and Safety Monitoring** (MSU-IIT CCC181).

## Tech Stack
- Laravel (PHP 8.2+)
- MySQL / MariaDB (XAMPP)

## Local Setup (XAMPP)
1. Start **Apache** and **MySQL** in XAMPP Control Panel.
2. Open phpMyAdmin (`http://localhost/phpmyadmin`) and create an empty database named `campuscycle`.
3. Install dependencies and configure environment:
   ```bash
   cd database_backend
   composer install
   cp .env.example .env
   php artisan key:generate
   ```
4. Confirm `.env` uses `DB_CONNECTION=mysql` and `DB_DATABASE=campuscycle`.
5. Run migrations and seeders:
   ```bash
   php artisan migrate:fresh --seed
   ```
6. Start the LAN-accessible server (required for ESP32 & Android testing):
   ```bash
   php artisan serve --host=0.0.0.0 --port=8000
   ```

## Database Schema (5 Core Tables)
- `users` — Cyclists, admins, and security personnel (`school_id`, `role`)
- `bicycles` — Registered bikes paired to `users` and unique `rfid_uid`
- `parking_slots` — Monitored campus rack slots (`slot_code`, `status`, `is_armed`)
- `parking_logs` — Check-in (`time_in`) and check-out (`time_out`) records
- `security_alerts` — Unauthorized removal / tamper logs (`alert_type`, `resolved_at`)

## Seeded Test Data
- **Cyclist:** `school_id = 2023-0001`, password: `password123`
- **Admin:** `school_id = ADMIN-001`, password: `password123`
- **Security:** `school_id = SEC-001`, password: `password123`
- **Authorized RFID Tag:** `39:97:2B:07`
- **Live Hardware Slot:** `RACK-A1` (plus `RACK-A2`, `RACK-B1`)