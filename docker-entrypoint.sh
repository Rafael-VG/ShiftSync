#!/bin/sh

set -e

# Configure Apache's port.
PORT="${PORT:-10000}"

sed -i "s/^Listen 80$/Listen ${PORT}/" \
    /etc/apache2/ports.conf

sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" \
    /etc/apache2/sites-available/000-default.conf

# Make sure the database URL exists.
if [ -z "$DATABASE_URL" ]; then
    echo "ERROR: DATABASE_URL is missing."
    exit 1
fi

# Create database tables automatically.
i=0

until psql "$DATABASE_URL" -1 -v ON_ERROR_STOP=1 \
    -f /var/www/html/database/schema.sql
do
    i=$((i + 1))

    if [ "$i" -ge 15 ]; then
        echo "ERROR: Could not initialize database."
        exit 1
    fi

    sleep 3
done

# Check whether the demo account already exists.
DEMO_EXISTS=$(psql "$DATABASE_URL" -At -v ON_ERROR_STOP=1 \
    -c "SELECT COUNT(*) FROM users WHERE email = 'demo@shiftsync.example';")

# Insert sample data on the initial deployment.
if [ "$DEMO_EXISTS" = "0" ]; then

    psql "$DATABASE_URL" -v ON_ERROR_STOP=1 \
        -f /var/www/html/database/seed.sql

    echo "Demo data inserted."

else

    echo "Demo data already exists."

fi

# Start Apache.
exec "$@"