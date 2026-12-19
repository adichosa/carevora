# Carevora

CodeIgniter 4 multi-tenant starter with AdminLTE 4. Includes a superadmin console, tenant management, tenant-scoped user administration, shared-database tenant isolation, and CI4 migrations.

## Setup
1. Copy `.env.example` to `.env` and set the URL and database credentials.
2. Create the configured MySQL database (default `carevora`).
3. Run `php spark migrate`.
4. Bootstrap the first superadmin directly in `users`: `tenant_id = NULL`, `role = superadmin`, `is_active = 1`, and a password created with PHP `password_hash()`. Public superadmin signup is disabled.
5. Serve the `public/` directory (`php spark serve` for development).

Superadmin tenant creation provisions the initial tenant administrator in the same transaction. Tenant administrators can create and disable users within their own tenant.
