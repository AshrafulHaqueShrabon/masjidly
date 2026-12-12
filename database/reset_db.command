#!/bin/sh
# Masjidly - rebuild the database with the sample data (macOS and Linux).
# Double-click this file in Finder, or run it in Terminal:  sh reset_db.command
# XAMPP's MySQL must be running (XAMPP's manager-osx app > Manage Servers).
cd "$(dirname "$0")" || exit 1

# Change these two lines if XAMPP is in another folder or MySQL uses another port.
MYSQL="${MYSQL:-/Applications/XAMPP/xamppfiles/bin/mysql}"
PORT="${PORT:-3306}"

if [ ! -x "$MYSQL" ]; then
  echo "Could not find $MYSQL"
  echo "Open this file in a text editor and fix the MYSQL line."
  exit 1
fi

echo "Rebuilding the masjidly database..."
if ! "$MYSQL" -u root --port="$PORT" < schema.sql ||
   ! "$MYSQL" -u root --port="$PORT" masjidly < seed.sql; then
  echo "Something went wrong. Is MySQL running in XAMPP?"
  exit 1
fi
echo "Done: 10 tables, 1 view and the sample data."

printf "Move the sample dates up to this month (for a demo)? [y/N] "
read -r answer
case "$answer" in
  [Yy]*)
    "$MYSQL" -u root --port="$PORT" masjidly < demo_dates.sql &&
    echo "Done: the sample dates now end this month." ;;
esac
