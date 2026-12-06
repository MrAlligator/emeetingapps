# E-Meeting Enterprise Portal

An internal multi-branch meeting room reservation and action-item tracking system built with PHP 8.2, CodeIgniter 4, and Microsoft SQL Server.

## The Problem

In multi-branch offices, managing shared meeting rooms through group chats or spreadsheets creates three recurring operational bottlenecks:

1. **Double-booked rooms:** Two teams reserve the same room and time slot simultaneously without a database-level lock.
2. **Ghost bookings and idle rooms:** Meetings end 30 minutes early, yet the room stays locked on the calendar while other teams wait.
3. **Lost follow-ups:** Meeting minutes (*notulensi*) sit in scattered documents with no link between a meeting, its attendees, and who owns each follow-up task.

## Solution & Architecture

E-Meeting centralizes room scheduling, post-meeting minutes, and task ownership in a single web portal backed by a 16-table SQL Server schema:

- **Concurrency-safe room booking (`sp_getapplock`):** Reservation writes acquire a SQL Server transaction-scoped application mutex before validating time-slot overlaps, preventing race-condition double-bookings under concurrent requests.
- **Live branch availability & early checkout:** Interactive FullCalendar view paired with a real-time per-branch status strip. Organizers can trigger early checkout (`finish-early`) to release the room back to the pool immediately.
- **Meeting minutes & action-item tracking:** Organizers record meeting minutes directly on the booking and assign post-meeting tasks (`meeting_tasks`) to specific participants with due dates and completion tracking, plus in-app inbox notifications.
- **Database-driven RBAC & multi-branch master data:** Per-role, per-menu permission matrix (`create`, `read`, `update`, `delete`, `print`) across `superadmin`, `admin_ga`, and `employee` roles, scoped across branches, divisions, job positions, rooms, and room facilities.
- **Bilingual UI (EN / ID):** Runtime language switching backed by a database translation table (`app_translations`).
- **Application security controls:** Rate limiting on login and booking endpoints, SVG upload XSS sanitization, script execution blocking in upload directories, and HTTP security headers.

## Tech Stack

- **Backend:** PHP 8.2+, CodeIgniter 4.7
- **Database:** Microsoft SQL Server 2019 / 2022 / 2025 (`sqlsrv` / `pdo_sqlsrv`, T-SQL)
- **Frontend:** Bootstrap 5, FullCalendar 6, DataTables, SweetAlert2, Tabler Icons
- **Testing:** PHPUnit 10

## Running Locally

### Prerequisites
- PHP 8.2 or newer with `sqlsrv` / `pdo_sqlsrv`, `intl`, and `mbstring` extensions enabled
- Composer
- Microsoft SQL Server (2019 or newer) listening on port `1433`

### Setup Steps

1. **Clone the repository and install PHP dependencies**
   ```bash
   git clone https://github.com/MrAlligator/emeetingapps.git
   cd emeetingapps
   composer install
   ```

2. **Initialize the SQL Server database**
   Execute the two SQL scripts inside `database/migrations_sqlserver/` in order (via SSMS or `sqlcmd`):
   - `01_schema_sqlserver.sql`: creates the `emeeting_db` database and all 16 tables.
   - `02_seed_demo.sql`: seeds roles, dynamic menus, RBAC permissions, EN/ID translations, sample rooms, and demo accounts.

3. **Configure environment variables**
   ```bash
   cp .env.example .env
   ```
   Open `.env` and fill in your SQL Server credentials (`database.default.username` and `database.default.password`). Set `CI_ENVIRONMENT = development` for local debugging.

4. **Start the local server**
   Point your web server (`Apache` / `Nginx` / `Laragon`) document root to `public/`, or run the built-in CodeIgniter server:
   ```bash
   php spark serve
   ```
   Then open `http://localhost:8080` in your browser.

### Demo Accounts

Seeded by `02_seed_demo.sql`:

| Role | Username | Email | Password |
| :--- | :--- | :--- | :--- |
| Superadmin | `admin` | `admin@demo.local` | `admin123` |
| Admin HRGA | `hrga` | `hrga@demo.local` | `demo123` |
| Employee | `employee` | `employee@demo.local` | `demo123` |

For the complete end-to-end workflow and per-role usage guide (Superadmin, Admin HRGA, Employee, and Kiosk Display), see [USER_GUIDE.md](USER_GUIDE.md).

## Open-Core Repository Scope

All core portal workflows (authentication, `sp_getapplock` room scheduling, early room release, meeting minutes, participant action items, inbox notifications, and RBAC master-data administration) are complete and runnable in this repository.

Four commercial on-premise add-on handlers under `app/Enterprise/` (Digital Door Kiosk Display `/display`, Thermal 80mm QR Door Pass, White-Label Branding Saver, and Mobile REST API v1 handlers `/api/v1/*`) are omitted from this public edition and return a *Portfolio Demo Edition* notice when called.

## License

Released under the [MIT License](LICENSE).
