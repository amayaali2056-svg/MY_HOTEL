# Bakka Hotel Management System

A bilingual (English/Somali) PHP + MySQL hotel management starter application for XAMPP.

## Requirements
- PHP 8.1+
- MySQL 5.7+ / MariaDB 10.4+
- Apache (XAMPP recommended)

## Installation (XAMPP)
1. Extract `grand-luxury-hotel.zip` into `C:\xampp\htdocs\`.
2. Start Apache and MySQL in XAMPP.
3. Open phpMyAdmin: `http://localhost/phpmyadmin`.
4. Create/import database by importing `database/schema.sql`.
5. Edit `config/config.php` if your MySQL username/password differs.
6. Open `http://localhost/grand-luxury-hotel/public/`.
7. Sign in using the seeded account:
   - Email: `admin@grandhotel.test`
   - Password: `password`
8. Other users can create their own account from the **Create an account** link on the login page. New self-registered accounts receive the limited `staff` role by default.

## Features
- Bilingual English / Somali interface (language switch in top bar)
- Self-service registration: each person can create an account using their own unique email address\n- Secure login with password hashing and session authentication
- Dashboard metrics and recent bookings
- Room management (create, edit, delete, room status)
- Guest management
- Booking creation with date-overlap validation
- Payment recording and balance tracking
- Check-in and check-out actions
- Responsive luxury navy/gold design
- MySQL schema and demo seed data

## Project layout
- `public/` browser entry point, CSS and JS
- `app/` controllers, views and helpers
- `config/` database and app configuration
- `database/schema.sql` tables and demo data

## Notes
Public self-registration is enabled and assigns the limited `staff` role; it does not grant administrator access. This is a functional starter system intended for local testing and further customization. Before public production use, configure HTTPS, change the seeded admin password, set strong database credentials, configure backups, review permissions, and add email/SMS/payment-gateway integrations as needed. Do not expose `config/` or database backups publicly.
