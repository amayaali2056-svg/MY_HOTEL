# Bakka Hotel Backend

PHP/MySQL API for the Bakka Hotel frontend.

## Endpoints

- `api.php?action=overview`
- `api.php?action=rooms`
- `api.php?action=guests`
- `api.php?action=bookings`
- `api.php?action=payments`
- `api.php?action=payment_options`
- `api.php?action=booking_options`
- `POST api.php?action=create_booking` with JSON fields `guest_name`, `phone`, optional `email`, `room_id`, `check_in`, `check_out`, and `number_of_guests`
- `POST api.php?action=create_payment` with JSON fields `booking_id`, `amount`, and `method`

Booking creation validates room capacity and date conflicts, then inserts the guest and reservation in one transaction.
Payment creation locks the booking, validates the remaining balance, and records the payment in one transaction.

The API uses these environment variables when available:

- `DB_HOST` or `MYSQLHOST`
- `DB_PORT` or `MYSQLPORT`
- `DB_NAME` or `MYSQLDATABASE`
- `DB_USER` or `MYSQLUSER`
- `DB_PASS` or `MYSQLPASSWORD`

The default local database is `grand_luxury_hotel`.

For XAMPP, serve the repository's `frontend/` directory and import
`grand-luxury-hotel/database/schema.sql` into MySQL. The frontend resolves the
API relative to its own location, so keep `backend/` beside `frontend/`.
