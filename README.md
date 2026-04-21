Overview

Project ini dibuat sebagai technical test dengan dua fokus utama:

Parsing pesan WhatsApp menjadi structured JSON
Database design untuk optimasi pencarian truck berdasarkan lokasi (latitude & longitude) dalam radius tertentu

Tech Stack
Laravel 10
PHP 8+
MySQL / MariaDB
XAMPP (development environment)

//===================

How to Run

1. Clone repository or extract zip file

git clone <repo-url>

2. Install dependencies

composer install

3. Setup environment

cp .env.example .env

4. Generate app key

php artisan key:generate

5. Setup database
- Create database manually (e.g. whatsapp_parser)
- Update .env if needed

6. Run migration

php artisan migrate

7. Run server

php artisan serve

8. Run test

php artisan test

//===================================================
Feature 1 — WhatsApp Parser API

Endpoint : POST /api/parse-whatsapp
Request Example :
{
  "message": "*Dear Team Transporter*\n*Rabu, 23 Oktober 2024*\n*Origin KCS Karawang*\nCsa Cikupa + Rajeg 45 Cbm 1 Unit (Gudang Bayur)\nTuj Pekalongan 46 Cbm 2 Unit\nCsa Rajeg 47 Cbm 1 Unit"
}

Menggunakan regex-based extraction untuk menangani variasi format pesan WhatsApp
Normalisasi tanggal menggunakan Carbon
Parsing item berbasis pattern CBM, UNIT, PO DATE, dan notes
Support multi-destination dengan delimiter parsing

//====================================================
Feature 2 — Truck Location Radius API
Endpoint : POST /api/trucks/nearby

Request Example : 
{
  "lat": -6.2,
  "lng": 106.8,
  "radius": 5
}

Response Example :
[
  {
    "truck_id": 1,
    "license_plate_number": "B 1234 ABC",
    "latitude": -6.2100000,
    "longitude": 106.8100000,
    "distance": 1.2
  }
]

Database Design :
CREATE TABLE trucks (
    truck_id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    license_plate_number VARCHAR(20) NOT NULL UNIQUE,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,

    INDEX idx_license_plate (license_plate_number)
);

CREATE TABLE location_history (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    truck_id BIGINT UNSIGNED NOT NULL,

    latitude DECIMAL(10,7) NOT NULL,
    longitude DECIMAL(10,7) NOT NULL,

    address VARCHAR(255) NULL,
    recorded_at TIMESTAMP NOT NULL,

    INDEX idx_truck_latest (truck_id, recorded_at),
    INDEX idx_location (latitude, longitude),

    FOREIGN KEY (truck_id) REFERENCES trucks(truck_id)
        ON DELETE CASCADE
);

CREATE TABLE latest_location (
    truck_id BIGINT PRIMARY KEY,

    latitude DECIMAL(10,7),
    longitude DECIMAL(10,7),
    recorded_at TIMESTAMP,

    INDEX idx_latest_location (latitude, longitude),

    FOREIGN KEY (truck_id) REFERENCES trucks(truck_id)
        ON DELETE CASCADE
);

Database Trigger :
DELIMITER $$

CREATE TRIGGER trg_update_latest_location
AFTER INSERT ON location_history
FOR EACH ROW
BEGIN
    INSERT INTO latest_location (
        truck_id,
        latitude,
        longitude,
        recorded_at
    )
    VALUES (
        NEW.truck_id,
        NEW.latitude,
        NEW.longitude,
        NEW.recorded_at
    )
    ON DUPLICATE KEY UPDATE
        latitude = VALUES(latitude),
        longitude = VALUES(longitude),
        recorded_at = VALUES(recorded_at);
END$$

DELIMITER ;

Query langsung ke latest_location untuk performa maksimal
Sorting berdasarkan jarak terdekat
Menggunakan Haversine formula untuk menghitung jarak antar koordinat (approximate distance calculation).

Keuntungan
Query sangat cepat (real-time lookup)
Tidak perlu scan millions rows
Scalable untuk data besar
Write tetap sederhana (via trigger)

Scalability Strategy
location_history → write-optimized (append-only, millions rows)
latest_location → read-optimized (1 row per truck)
Indexing optimal untuk query cepat
Trigger menjaga konsistensi data otomatis


//=============================================================

3. Term of Payment (TOP) Calculation
Objective

Calculate the final Term of Payment (TOP) for transporter invoices based on:

Baseline TOP
POD (Proof of Delivery) delay
ePOD (Electronic Proof of Delivery) delay
Business constraints (maximum caps)

Formula
POD Delay = min(POD Late Days, 30)
ePOD Delay = min(ePOD Late Days, 30)
Penalty = POD Delay + ePOD Delay
Total TOP = Baseline TOP + Penalty
Final TOP = min(Total TOP, 45)
Final TOP = min(Total TOP, 45)

Implementation

Location: app/Services/TopCalculatorService.php

Features:

Handles negative input values (treated as 0)
Applies individual caps for POD and ePOD delays
Applies final cap to limit maximum TOP
Designed as a reusable service class (clean architecture)

Unit Testing

Location: tests/Unit/TopCalculatorTest.php

Run test: php artisan test

All test cases pass successfully:

Basic calculation
Max cap scenarios
Negative values
Edge cases

//=====================
Additional Questions
//=====================
 
a) Why cap delays individually?

Capping delays individually ensures fairness and accurate penalty calculation for each document type.
If only the total penalty were capped, large delays in both POD and ePOD could be underestimated.

Example:
POD = 30 days, ePOD = 30 days → total = 60
If capped at 30 → under-penalized 

b) Why use a 45-day cap?
Without the final cap, the TOP could become excessively large, leading to very long payment delays.

Example:
Baseline = 30, POD = 30, ePOD = 30 → TOP = 90 days 

Impact:

Unstable cash flow
Poor vendor relationship
Unreasonable payment delay

c) Configurable caps

Caps can be made configurable using:

Config file (config/top.php)
Database (settings table) + caching

This allows flexibility without changing code.

Edge Cases
Negative values → treated as 0
Extremely large values → handled by caps
Invalid input → should be validated before processing

Conclusion
Fully follows the required formula
Handles edge cases properly
Uses clean and maintainable architecture
Is validated with unit testing