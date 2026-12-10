# CampusCycle: An Embedded IoT System for Real-Time Bicycle Parking and Safety Monitoring

A capstone project for **CCC181 Application Development** at **Mindanao State University – Iligan Institute of Technology (MSU-IIT)**.

**Team:**
- Carl Hovan B. Chan — *ESP32 Hardware Node & Laravel REST API*
- Kurt Nathan L. Gabinete — *Documentation & Presentation*
- Sean Marie G. Rabago — *Frontend / Mobile App Integration*
- **Course Supervisor:** Prof. Phoebe Ruth Sudaria

---

## Repository Structure
- `src/main.cpp` — ESP32 firmware (MFRC522 RFID + IR obstacle sensor + buzzer/LEDs + Wi-Fi HTTP telemetry)
- `include/secrets.example.h` — Template for Wi-Fi & server IP config (copy to `include/secrets.h`, gitignored)
- `platformio.ini` — PlatformIO configuration (`esp32dev`, `MFRC522`)
- `database_backend/` — Laravel 13 REST API, MySQL migrations/seeders, and Blade + Leaflet.js dashboard (see [`database_backend/README.md`](database_backend/README.md))

---

## ESP32 Hardware Pinout (3.3V Logic)

| Component | Pin / Signal | ESP32 GPIO |
| :--- | :--- | :--- |
| **MFRC522 RFID** | `SDA (SS)` / `SCK` / `MOSI` / `MISO` / `RST` | `5` / `18` / `23` / `19` / `22` *(3.3V ONLY)* |
| **IR Obstacle Sensor** | `OUT` | `GPIO 27` *(VCC on 3.3V)* |
| **Active Piezo Buzzer** | `+` | `GPIO 26` |
| **Green Status LED** | Anode (`+` via 220Ω) | `GPIO 25` |
| **Red Alert LED** | Anode (`+` via 220Ω) | `GPIO 33` |

---

## Quick Start

### 1. Start the Laravel Backend & Web Dashboard
Follow the setup steps in [`database_backend/README.md`](database_backend/README.md), then run:
```bash
cd database_backend
php artisan migrate:fresh --seed
php artisan serve --host=0.0.0.0 --port=8000
```
Open `http://127.0.0.1:8000` in your browser.

### 2. Flash the ESP32 Rack Node (`RACK-A1`)
1. Copy `include/secrets.example.h` to `include/secrets.h`.
2. Set your **2.4 GHz Wi-Fi** credentials and your host PC's LAN IPv4 address (`ipconfig`):
   ```cpp
   #define WIFI_SSID     "YOUR_2_4GHZ_WIFI"
   #define WIFI_PASSWORD "YOUR_WIFI_PASSWORD"
   #define SERVER_BASE   "http://192.168.1.34:8000/api"
   #define SLOT_CODE     "RACK-A1"
   ```
3. Build and upload using **PlatformIO** (`monitor_speed = 115200`).

---

## Demo Test Credentials & RFID Tags
- **Authorized Tag 1 (Pre-registered to `2023-0001`):** `39:97:2B:07`
- **Unregistered Test Tag 2 (For `422` rejection & Tap-to-Register):** `22:2F:11:07`
- **Live Hardware Slot:** `RACK-A1` (CCS / ICT Building)