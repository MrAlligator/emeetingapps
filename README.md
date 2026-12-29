# E-Meeting Enterprise Portal

**Documentation:** **Technical Overview (EN)** · [Operational User Guide (ID)](USER_GUIDE.md)  
**Live Demo:** [mralligator.github.io/emeetingapps-demo](https://mralligator.github.io/emeetingapps-demo/)

An internal multi-branch meeting room reservation, dynamic RBAC, and action-item tracking portal built with PHP 8.2, CodeIgniter 4, and Microsoft SQL Server.

## The Problem

In multi-branch offices, managing shared meeting rooms through group chats or spreadsheets creates three recurring operational bottlenecks:

1. **Double-booked rooms:** Two teams reserve the same room and time slot simultaneously without a database-level lock.
2. **Ghost bookings and idle rooms:** Upcoming meetings get canceled informally or ongoing meetings end 30 minutes early, yet the room stays locked on the calendar while other teams wait.
3. **Lost follow-ups:** Meeting minutes (*notulensi*) sit in scattered documents with no link between a meeting, its attendees, and who owns each follow-up task.

## Solution & Architecture

E-Meeting centralizes room scheduling, post-meeting minutes, task ownership, and role administration in a single web portal backed by a 16-table SQL Server schema:

- **Concurrency-safe room booking (`sp_getapplock`):** Reservation writes acquire a SQL Server transaction-scoped application mutex before validating time-slot overlaps, preventing race-condition double-bookings under concurrent requests.
- **Live branch availability, recurring series, in-place rescheduling, cancellation & early checkout:** Interactive FullCalendar view paired with a real-time per-branch status strip. Organizers (and authorized Admins) can book atomic **recurring meeting series** (Daily, Workdays Mon–Fri, Weekly, Monthly up to 24 sessions / 90 days with deadlock-free sorted `sp_getapplock` validation and a single consolidated invite notification), edit or reschedule individual sessions in place (`/dashboard/update-booking`), cancel a single session or all upcoming sessions in a series (`/my-bookings/cancel`), or trigger early checkout (`finish-early`) to release the room immediately.
- **Room check-in & automatic no-show release:** The host or any participant checks in from the dashboard or My Bookings, from 10 minutes before the start. If nobody has checked in within the configured time (`booking_checkin_minutes`, 15 in the demo seed, 0 = off), the booking is cancelled, the room becomes bookable again, and everyone in the meeting is notified. The release runs on normal page activity and before every booking, so no server scheduler is needed.
- **Meeting minutes & action-item tracking:** Organizers attach meeting materials, record minutes directly on the booking, and assign post-meeting tasks (`meeting_tasks`) to specific participants with due dates, status tracking, and in-app inbox notifications.
- **Dynamic Role & Permission Matrix UI (`/master/access`):** Superadmins can create custom roles, rename or delete unused roles, and toggle per-menu permissions (`create`, `read`, `update`, `delete`, `print`) live in the browser without editing SQL. Includes responsive mobile permission chip cards, per-request permission caching, separation of `update` vs. `delete` (activation toggle) across master data, privilege-escalation checks, and anti-lockout guards that prevent Superadmin from revoking its own administrative access.
- **Bilingual UI (EN / ID):** Complete runtime language switching across views, real-time AJAX polling, SweetAlert dialogs, validation messages, and notifications, backed by an 864-key database translation dictionary (`app_translations`), a JSON-safe `jt()` script helper, and automatic translation cache invalidation on locale switch.
- **Defense-in-depth application security:**
  - **Global session-backed CSRF & input sanitization:** Enforces server-side session CSRF tokens across all state-changing web routes (`POST`, `PUT`, `PATCH`, `DELETE`, exempting stateless Bearer-token `/api/v1/*` endpoints) with an automatic same-origin `X-CSRF-TOKEN` header guard for `fetch()` and jQuery `$.ajax()`, paired with CodeIgniter's `InvalidChars` filter to block null-byte (`\0`) and malformed UTF-8 payloads.
  - **Binary magic-byte upload validation:** Meeting attachments and profile avatars inspect the first 4 KB of file bytes and format signatures (`%PDF-`, ZIP/OOXML, OLE2, image headers) to block disguised executables (`MZ`, `ELF`, shebangs) and embedded PHP payloads, strip SVG script vectors, and store uploads under CSPRNG random hex filenames.
  - **Dual web-server upload hardening:** Ships both `public/uploads/.htaccess` (Apache) and `public/uploads/web.config` (Windows IIS) to disable script execution and enforce `X-Content-Type-Options: nosniff`.
  - **XSS, rate-limiting & session hygiene:** Session ID and CSRF hash rotation upon login (preventing session fixation), rate limiting on login and booking endpoints, context-aware DOM/JSON escaping, URL-scheme allowlisting on notification links, HTTP security headers, and automatic revocation of active Remember-Me and API tokens upon password change.

## Tech Stack

- **Backend:** PHP 8.2+, CodeIgniter 4.7
- **Database:** Microsoft SQL Server 2019 / 2022 / 2025 (`sqlsrv` / `pdo_sqlsrv`, T-SQL)
- **Web Server Support:** Apache (`.htaccess`) and Windows IIS (`web.config`)
- **Frontend:** Bootstrap 5.3.3, jQuery 3.7.1, DataTables 1.13.7, FullCalendar 6.1.11, SweetAlert2 11.14.5, Tabler Icons 3.35.0, Poppins. All served from `public/assets/`, so pages load without internet access; update these files by hand for security releases.
- **Testing:** PHPUnit 10.5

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
   Execute the SQL scripts inside `database/migrations_sqlserver/` in order (via SSMS or `sqlcmd`):
   - `01_schema_sqlserver.sql`: creates the `emeeting_db` database and all 16 tables.
   - `02_seed_demo.sql`: seeds default roles, dynamic menus (`/master/access` and master data), RBAC matrix entries, 864 EN/ID translations, and sample branch/room data.
   - `03_indexes.sql`: adds lookup indexes (safe to re-run on an existing database).
   - `04_demo_users.sql`: creates the demo accounts below. **Demo only:** their passwords are public, so skip it on a real installation.

   **Upgrading an existing database:** re-run `01_schema_sqlserver.sql` before deploying new code; it adds missing columns (such as `bookings.checked_in_at`) without touching existing data. Then re-run `03_indexes.sql` for new indexes. If the database was seeded by an older version, disable the demo accounts or change their passwords.

   **First account on a real installation:** hash your own password, then insert one Superadmin (role `1`). Create everyone else from the User menu.
   ```bash
   php -r "echo password_hash('your-strong-password', PASSWORD_BCRYPT);"
   ```
   ```sql
   INSERT INTO dbo.users (username, email, password_hash, full_name, role, is_active, branch_id)
   VALUES (N'yourname', N'you@company.com', N'<paste the hash>', N'Your Name', 1, 1, 1);
   ```

3. **Configure environment variables**
   ```bash
   cp .env.example .env
   ```
   Open `.env` and fill in your SQL Server credentials (`database.default.username` and `database.default.password`). Set `CI_ENVIRONMENT = development` for local debugging.

   Attachments can be up to 20 MB, so set `upload_max_filesize = 20M` and `post_max_size = 25M` (or higher) in `php.ini`. PHP's defaults (2M / 8M) reject larger files.

4. **Start the local server**
   Point your web server (`Apache` / `IIS` / `Nginx` / `Laragon`) document root to `public/`, or run the built-in CodeIgniter server:
   ```bash
   php spark serve
   ```
   Then open `http://localhost:8080` in your browser.

### Demo Accounts

Created by `04_demo_users.sql` (custom roles can also be added at `/master/access`):

| Role | Username | Email | Password | Default Scope |
| :--- | :--- | :--- | :--- | :--- |
| **Superadmin** | `admin` | `admin@demo.local` | `admin123` | Full system settings, Role & Permission Matrix (`/master/access`), user & master data management |
| **Admin HRGA** | `hrga` | `hrga@demo.local` | `demo123` | Operational oversight across bookings, rooms, facilities, and organizational master data |
| **Employee** | `employee` | `employee@demo.local` | `demo123` | Room reservation, meeting minutes, attachments, participant task tracking, and inbox notifications |

For the step-by-step per-role operational manual and meeting lifecycle diagram, see [USER_GUIDE.md](USER_GUIDE.md).

## Open-Core Repository Scope

All core portal workflows (authentication, `sp_getapplock` single-room scheduling, in-place meeting rescheduling, booking cancellation and early room release, meeting minutes, file attachments, participant action items, unclosed-meeting reminders, in-app inbox notifications, single-branch management, and 3 built-in RBAC roles) are complete and runnable in this repository.

Commercial on-premise add-on handlers under `app/Enterprise/` are omitted from this public edition and return a *Portfolio Demo Edition* notice (or read-only mode) when called:
- **Digital Door Kiosk Display** (`/display` — `DisplayManager`)
- **Thermal 80mm QR Door Pass** (`/my-bookings/print/{id}` — `PrintSlipManager`)
- **White-Label Branding & System Settings Saver** (`POST /system-settings/save` — `SettingManager`)
- **Mobile REST API v1 Handlers** (`/api/v1/*` — `Api\V1\*Handler`)
- **Unlimited Multi-Branch Management** (`BranchManager` — public edition is limited to 1 branch)
- **Dynamic Custom Role & Live Permission Matrix Editor** (`AccessManager` — public edition is read-only)
- **Recurring Meeting Series & Series Cancellation** (`RecurrenceManager`)
- **Automated SMTP Email Notifications & Overdue Auto-Close Policy** (`AutomationManager`)

## License

Source-available for portfolio review and non-commercial evaluation only. Commercial deployment, rebranding, or redistribution requires a separate written license. See [LICENSE](LICENSE) for full terms.
