# E-Meeting Enterprise Portal

A full-stack internal **Meeting Room Reservation, Kiosk Display, and Action Item Tracking** web application built with **CodeIgniter 4**, **Microsoft SQL Server (SQLSRV)**, **Bootstrap 5**, and a **REST API v1** for mobile clients.

## Key Features

- **Real-Time Room Calendar & Availability:** Interactive FullCalendar schedule, live room status strip per branch, and collision-free booking protected by SQL Server transaction mutex (`sp_getapplock`).
- **Action Items & Meeting Minutes (Notulensi):** Track meeting outcomes, assign tasks to participants, finish meetings early to free rooms immediately, and print thermal 80mm door passes.
- **Digital Door Kiosk Display (`/display`):** Dedicated full-screen tablet signage mode showing live room occupancy and upcoming schedule without requiring login.
- **Role-Based Access Control (RBAC):** Fine-grained per-menu permissions (`create`, `read`, `update`, `delete`, `print`) across `superadmin`, `admin_ga`, and `employee` roles.
- **Security Hardening:** Multi-layer login & booking rate limiting (anti-brute-force without locking out legitimate users), SVG upload XSS filtering, `.htaccess` script execution blocking on uploads, and global `secureheaders`.
- **Dynamic Branding & Bilingual UI (ID / EN):** Upload company logo, application logo, and favicon from System Settings with cached asset versioning.
- **REST API v1 (`/api/v1/*`):** Token-authenticated JSON endpoints (`Bearer` token) for mobile apps.

## Tech Stack

- **Backend:** PHP 8.2+ / CodeIgniter 4
- **Database:** Microsoft SQL Server 2019/2022/2025 (`sqlsrv` / `pdo_sqlsrv`)
- **Frontend:** Bootstrap 5, Tabler Icons, FullCalendar 6, DataTables, SweetAlert2

## Quick Setup (Local / Demo)

1. **Clone & install dependencies**
   ```bash
   composer install
   ```

2. **Database setup (SQL Server)**
   - Run `database/migrations_sqlserver/01_schema_sqlserver.sql` to create the empty `emeeting_db` schema (16 tables).
   - Run `database/migrations_sqlserver/02_seed_demo.sql` to populate structural roles, menus, RBAC matrix, i18n translations, and demo accounts.

3. **Environment configuration**
   ```bash
   cp .env.example .env
   ```
   Update `.env` with your SQL Server credentials and `CI_ENVIRONMENT = development` for local testing (keep `production` when deployed).

4. **Serve the application**
   Point your web server DocumentRoot to `public/` or run:
   ```bash
   php spark serve
   ```

## Demo Accounts (from `02_seed_demo.sql`)

| Role | Username | Email | Password |
| :--- | :--- | :--- | :--- |
| Superadmin | `admin` | `admin@demo.local` | `admin123` |
| Employee | `employee` | `employee@demo.local` | `demo123` |

## Portfolio Edition Note (Open-Core)

Core architecture, security guards, calendar scheduling (`sp_getapplock` mutex), meeting minutes, action items, inbox notifications, and RBAC master management are **fully open and runnable** in this public repository.

Commercial / on-premise add-on modules (`app/Enterprise/` — **Digital Door Kiosk Display**, **Thermal 80mm QR Door Pass**, **White-Label Branding Saver**, and **Mobile REST API v1 handlers**) are excluded from the public repository and display a *Portfolio Demo Edition* notice when invoked.

