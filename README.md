# Event Management System for XAMPP

A campus event platform built with PHP and MySQL. Students can browse the calendar and venue map, reserve seats, and retrieve current, past and cancelled tickets from Booking History. Organizers manage events, verify QR passes at entry, collect feedback and export reports. The homepage intro, fonts, theme, event artwork and QR libraries are bundled locally.

## When you are ready to set it up

1. Extract the project into a new directory inside XAMPP's htdocs. If an event-management folder already exists, use event-management-local to keep both copies.
2. Start Apache and MySQL in XAMPP.
3. Import database/database.sql in phpMyAdmin for a fresh database. It creates event_management_local and seeds five programme entries. Existing installations with the same database name should use a separate database name in both the SQL and the app configuration.
4. Open localhost followed by the directory name, for example http://localhost/event-management-local/.

The demo administrator signs in on the Admin console page with the student ID ADMIN001 and password Admin@123. Change the demo password in the profile before sharing the installation. Attendees can create accounts from Get access.

Default database settings use 127.0.0.1, port 3306, user root and an empty password. To use other credentials, copy .env.example to .env and edit the DB settings.

Email delivery requires SMTP settings. Optional Google sign-in requires a Google OAuth web client, a client secret and the exact localhost callback for your chosen directory. Set these in .env and register the same callback in Google Cloud. On first use, sign in with the local account password to connect the verified Google identity.

## Booking history and campus planner

For an existing installation from this project, select its database in phpMyAdmin and import database/booking-history.sql once. New installations use database/database.sql. The upgrade preserves registrations and imports existing confirmed and cancelled records. Bookings previously overwritten before the upgrade cannot be recovered from the current registrations table.

Campus venues are presented as a schematic, not a surveyed map. Administrators can add verified nearby landmarks in the event editor. Card-to-cover animation uses cross-document view transitions in browsers that support them.

