# Switch Monitor (PHP + MySQL + MikroTik RouterOS API)

This package contains a small, DB-driven switch inventory plus a RouterOS-based SFP monitoring UI.

## Quick Start

1. **Create DB & tables**
   - Import `db.sql` into your MySQL/MariaDB (phpMyAdmin / CLI).
2. **Configure DB credentials**
   - Open `db.php` and set `$DB_HOST`, `$DB_NAME`, `$DB_USER`, `$DB_PASS`.
3. **Deploy files** to your PHP webroot:
   - `config.php`, `db.php`, `auth.php`, `login.php`, `logout.php`, `index.php`, `switch.php`, `admin.php`, `mikrotik_api_class.php`
4. **First run**
   - Navigate to `/login.php`. If no users exist, you'll see an **Initial Admin Setup** form.
   - Create the first admin user, then log in.
5. **Add switches**
   - Go to `/admin.php` (requires admin role).
   - Add switches (label, IP, API user, API pass, location).

> IMPORTANT: Replace the placeholder `mikrotik_api_class.php` with the actual MikroTik RouterOS PHP API class you already use.
> The placeholder returns no data—it's provided so the project structure is complete.

## Files

- `config.php`   – App title & global config
- `db.php`       – PDO helper & HTML escape helper
- `auth.php`     – Session auth + role guard (DB-based users)
- `login.php`    – Login + initial admin setup (if users table empty)
- `logout.php`   – Ends session
- `index.php`    – Switch inventory (DB) → "Monitor" button
- `switch.php`   – Per-switch *Port Cards* UI (SFP Rx/Tx/Temp/λ/Vendor)
- `admin.php`    – CRUD for switches (admin only)
- `db.sql`       – DB schema for `switches` & `users`

## Security note

- This is designed for a **private network**.
- If exposed publicly, add proper HTTPS, stronger session settings, and (optionally) IP allowlisting / reverse proxy auth.
- Store API passwords encrypted at rest if needed.
