# Event Management System

A PHP and MySQL campus event platform for attendees and event teams. It combines event discovery, seat reservations, personal QR passes, entry check-in, booking history, feedback, and role-based administration in one project.

> **Project status:** This repository contains the source code, not a running website. The previous Render web service is suspended and auto-deploy is off. The TiDB public endpoint is disabled, the Brevo OTP API key is deactivated, and the former Google OAuth client has been removed. Publishing this repository does not reactivate any of them.

## What it includes

| Area | Features |
| --- | --- |
| Attendee experience | Event listings and details, campus calendar, schematic venue map, interests, registration and cancellation, current/past/cancelled booking history, personal QR pass, profile and photo controls, and feedback. |
| Event operations | Event editor, registration management, QR check-in, feedback review, and reports for permitted roles. |
| Accounts | Shared sign-in for students and staff, role-based destination and server-side access checks, optional Google sign-in, password change, and email OTP password recovery when a mail provider is configured. |
| Presentation | Peacock-themed intro, event card motion, card-to-cover transition where supported, ticket flip and Sakura-style QR reveal, and responsive dashboard and profile layouts. Reduced-motion preferences are respected. |

### Roles and permissions

| Role | Access |
| --- | --- |
| Student | Their own profile, registrations, booking history, passes, and feedback. |
| Co-head | Staff overview, registrations, and QR check-in. |
| Head | Co-head access plus events and feedback. |
| Convener | Head access plus reports. |
| Admin | Staff features plus user/role management and event deletion. |

Permissions are checked in PHP routes. A role name in the interface alone does not grant access. Staff permissions currently apply across events; this project does not implement event-by-event staff assignment.

## What it does not include

- No hosted website, bundled production database, real attendee records, or working production credentials.
- No turnkey Google sign-in or OTP email delivery. Each installation needs its own OAuth client and verified email sender/API credentials.
- The campus venue map is a programme diagram, not a surveyed or GPS navigation map.
- Cross-page cover transitions depend on browser support. Motion can be reduced by the visitor's accessibility settings.
- The repository does not include a guarantee that a deployment is secure without configuring HTTPS, environment variables, database access, email delivery, backups, and operational monitoring for that installation.

## Local setup with XAMPP

1. Put the project in a new folder under XAMPP `htdocs`; do not overwrite an existing installation.
2. Start Apache and MySQL. Import [`database/database.sql`](database/database.sql) into a **new** database with phpMyAdmin. It creates `event_management_local` and sample programme entries. Never import it over a database containing real data.
3. Copy `.env.example` to `.env` and set your local database values. `.env` is ignored by Git. Keep credentials outside the repository.
4. Open `http://localhost/<your-folder>/` in your browser. Create an attendee account through Sign up.
5. The initial administrator is locked. Run `php bin/provision-admin.php you@example.com` in a private terminal using your configured database, and store the generated password securely. Do not use the example administrator password visible in old Git history or reuse it in another installation.

For an existing installation, back up its database first. [`database/booking-history.sql`](database/booking-history.sql) adds booking history and [`database/upgrade-roles.sql`](database/upgrade-roles.sql) adds staff roles. Review each migration against the schema you already have before importing. Booking records overwritten before the history upgrade cannot be recovered from the registrations table.

## Optional integrations and deployment

- **Email recovery:** Password reset uses a short-lived, single-use OTP. Supply a verified sender and configure either local SMTP or a supported HTTPS transactional mail API. See `.env.example` for variable names. Without this, email delivery is unavailable.
- **Google login:** Create your own OAuth web client, set its client ID, secret, and exact redirect URI in private environment settings, and configure the same redirect in Google Cloud. The project's previous client was removed.
- **Hosting:** The Dockerfile and `render.yaml` are templates for a future PHP deployment. A host also needs a MySQL-compatible database, HTTPS, secure secrets, and backups. The former Render service remains suspended with auto-deploy disabled. This repository can be public while the site stays offline.

## Security and sharing notes

The tracked `.env.example` contains placeholders only. Do not commit `.env`, database exports with personal data, API keys, private certificates, profile photos, or production logs. The current schema locks the sample administrator until it is provisioned with a new password. Older commits contain a retired **demo** administrator credential; it must never be reused. Security controls in source include password hashing, role checks, CSRF protection, rate limiting on sensitive actions, and production-oriented headers. Review and test your own deployment before accepting real users.

The Composer project is marked `proprietary`; a public repository does not automatically grant reuse rights for the application or bundled artwork/fonts. Third-party packages retain their own licenses in their package directories.
