# Event Management System for XAMPP

A campus event platform built with PHP and MySQL. Students can browse the calendar and venue map, reserve seats, and retrieve current, past and cancelled tickets from Booking History. Organizers manage events, verify QR passes at entry, collect feedback and export reports. The homepage intro, fonts, theme, event artwork and QR libraries are bundled locally.

## Render deployment

The included Dockerfile and render.yaml run this PHP application on a free Render web service. Create a MySQL-compatible online database first. The database must allow connections from Render. TiDB Cloud Starter in MySQL compatibility mode is one free-tier option.

Import `database/database.sql` into the database using its SQL console. Omit its first two statements (`CREATE DATABASE` and `USE`), because the hosted database already exists. Set the Render Blueprint's `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASS` prompts to the values supplied by that database. Set `DB_PORT` to its connection port if different from 3306. If the provider requires a CA certificate, add its PEM file to the project and set `DB_SSL_CA` to its relative path in Render's Environment settings.

In Render, choose New > Blueprint, connect this GitHub repository, and apply `render.yaml`. The first deployment provides an `onrender.com` address. Set `APP_URL` in Render's Environment settings to that complete HTTPS address. Provision the locked initial administrator by running `php bin/provision-admin.php you@example.com` in a private terminal with the production database environment configured. Save the generated password privately. SMTP and Google sign-in need their own service credentials and callbacks.

The free Render web service sleeps when idle, so the first request after a pause can take longer. Database-backed sessions and uploaded images remain available across restarts.

## When you are ready to set it up

1. Extract the project into a new directory inside XAMPP's htdocs. If an event-management folder already exists, use event-management-local to keep both copies.
2. Start Apache and MySQL in XAMPP.
3. Import database/database.sql in phpMyAdmin for a fresh database. It creates event_management_local and seeds five programme entries. Existing installations with the same database name should use a separate database name in both the SQL and the app configuration.
4. Open localhost followed by the directory name, for example http://localhost/event-management-local/.

The initial administrator is locked. Run `C:\xampp\php\php.exe bin\provision-admin.php you@example.com` from the project directory, then save the generated password privately. The administrator ID is ADMIN001. Attendees can create accounts from Get access.

Default database settings use 127.0.0.1, port 3306, user root and an empty password. To use other credentials, copy .env.example to .env and edit the DB settings.

Email delivery uses SMTP for XAMPP or Brevo's HTTPS transactional API on Render. Configure a verified sender and set `MAIL_ENABLED=1`, `MAIL_FROM`, `MAIL_TRANSPORT=brevo` and `BREVO_API_KEY` in Render's environment, or configure the SMTP settings locally. Keep provider credentials out of Git. Optional Google sign-in requires a Google OAuth web client, a client secret and the exact localhost callback for your chosen directory. Set these in .env and register the same callback in Google Cloud. On first use, sign in with the local account password to connect the verified Google identity.

## Booking history and campus planner

For an existing installation from this project, select its database in phpMyAdmin and import database/booking-history.sql once. New installations use database/database.sql. The upgrade preserves registrations and imports existing confirmed and cancelled records. Bookings previously overwritten before the upgrade cannot be recovered from the current registrations table.

Campus venues are presented as a schematic, not a surveyed map. Administrators can add verified nearby landmarks in the event editor. Card-to-cover animation uses cross-document view transitions in browsers that support them.


### Staff roles on an existing database

Import `database/upgrade-roles.sql` once before assigning staff roles. Admin can assign them under Users.

- **Convener** manages events, registrations, check-in, feedback, and reports.
- **Head** manages events, registrations, check-in, and feedback.
- **Co-head** views registrations and checks in attendees.
- **Admin** manages users and role assignments and can delete events.
