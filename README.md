# Bracu Ride Share (Laravel + SQLite + Bootstrap 5 + JavaScript)

Implements the **Common Workflows**, **Module 1 Feature 2 (User Profile & Vehicle Management)**, and **Module 2 Feature 2 (Total Distance Calculation & Non-Profit Fare Estimator / Cost-Split Calculator)** from the CSE471 Functional Requirements.

## Tech Stack
- **Backend:** PHP 8.2+ / Laravel 11 or 12 (Eloquent ORM)
- **Database:** SQLite (`database/database.sqlite`)
- **Frontend:** JavaScript (ES6+), Blade Templates
- **Styling:** Bootstrap 5.3 + Custom CSS
- **Server:** `php artisan serve`

## Quick Setup (Step-by-Step)
1. Create a fresh Laravel project (if you haven't already):
   ```bash
   laravel new bracu-ride-share
   cd bracu-ride-share
   ```
   *(When prompted: Starter kit = None, Database = SQLite)*

2. Extract this ZIP directly into the `bracu-ride-share` root folder, replacing existing files when prompted (`bootstrap/app.php`, `routes/web.php`, `database/seeders/DatabaseSeeder.php`, `app/Models/User.php`, and the default `users` migration).
   > **Note:** Delete any duplicate default `0001_01_01_000000_create_users_table.php` if your Laravel install created one with a different timestamp, or keep only the migrations included in `database/migrations/`.

3. Ensure your `.env` file uses SQLite:
   ```env
   DB_CONNECTION=sqlite
   ```
   Make sure `database/database.sqlite` exists (create an empty file if needed).

4. Run migrations and seed sample BRACU data:
   ```bash
   php artisan migrate:fresh --seed
   ```

5. Start the local Laravel server:
   ```bash
   php artisan serve
   ```
   Visit **http://127.0.0.1:8000** in your browser.

## Pre-Seeded Test Accounts (Password: `password123`)
| Role | Email | Status |
|---|---|---|
| **Administrator** | `admin@bracu.ac.bd` | Verified |
| **Approved Driver** | `sazal.driver@g.bracu.ac.bd` | Verified & Approved (Toyota Corolla Axio) |
| **Pending Driver** | `nafis.driver@g.bracu.ac.bd` | Verified, Pending Admin Approval |
| **Rider** | `lamisa.rider@g.bracu.ac.bd` | Verified |

## Features Included
- **Common Workflow 1:** Registration (with BRACU university email validation, student ID, phone, hashed passwords, and conditional driver license + vehicle inputs), Email Verification flow (with local dev one-click verification banner), Session-protected Login/Logout, Role-specific Dashboards.
- **Common Workflow 2:** Role-based access control (`role:admin`, `role:driver`, `role:rider`, `driver.approved`), Admin Driver Application Review (Approve/Reject with System Notifications), Predefined Pickup Points & Route Distance management.
- **Module 1 Feature 2:** Profile editing (name, phone, home area, gender, same-gender-only preference), Driver Vehicle Management (type, plate number, seat capacity, color, fuel profile) with **immediate sync to future rides**, Unified Current & Past Bookings view, and **Active-Booking-Only Contact Privacy** (phone/email hidden unless an active pending/confirmed booking exists).
- **Module 2 Feature 2:** Vehicle Base Fuel Efficiency Profile (fuel type, km/L, BDT/unit), Predefined Pickup/Drop-off Distance Matrix (no GPS), Automatic Non-Profit Distance-Based Fare Estimator & Cost-Split Calculator (fuel charge + tolls divided evenly across passengers with 0% driver profit), integrated into both the standalone calculator and live Ride Posting / Booking pages.
- **M2-5 Notifications:** Database-backed in-system notifications for booking and ride events. Standard notifications expire after 7 days; important driver-cancellation notices expire after 30 days and cannot be cleared until acknowledged. Notifications are shown on the next page load; no real-time push delivery is claimed.

## Notification Scheduler
For automatic departure reminders and notification cleanup, run Laravel's scheduler from cron once per minute or keep the local scheduler running:

```bash
php artisan schedule:work
```

Departure reminders are sent once to the driver and confirmed riders within 60 minutes of departure. Cleared and expired notification rows are removed by the daily cleanup task. Expiry durations and reminder lead time are configurable in `config/rides.php`.
