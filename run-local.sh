#!/bin/bash
# Run Talent Freelancer on this Mac at http://localhost:8000
# Needs PHP and MySQL:  brew install php mysql
set -e
cd "$(dirname "$0")"
export PATH="/opt/homebrew/bin:/usr/local/bin:$PATH"

command -v php   >/dev/null || { echo "PHP not found. Install it with:  brew install php";   exit 1; }
command -v mysql >/dev/null || { echo "MySQL not found. Install it with: brew install mysql"; exit 1; }

DB_NAME=talentfreelancer
DB_USER=${DB_USER:-root}
DB_PASS=${DB_PASS:-}
PASSARG=(); [ -n "$DB_PASS" ] && PASSARG=(-p"$DB_PASS")

# Start MySQL if it isn't running
if ! mysqladmin -u"$DB_USER" "${PASSARG[@]}" ping >/dev/null 2>&1; then
  echo "Starting MySQL…"
  brew services start mysql >/dev/null 2>&1 || mysql.server start
  for i in {1..30}; do mysqladmin -u"$DB_USER" "${PASSARG[@]}" ping >/dev/null 2>&1 && break; sleep 1; done
fi

# Create the database and import the schema the first time
mysql -u"$DB_USER" "${PASSARG[@]}" -e "CREATE DATABASE IF NOT EXISTS $DB_NAME CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
if ! mysql -u"$DB_USER" "${PASSARG[@]}" $DB_NAME -e "SELECT 1 FROM users LIMIT 1" >/dev/null 2>&1; then
  echo "Importing database.sql…"
  mysql -u"$DB_USER" "${PASSARG[@]}" $DB_NAME < database.sql
  NEW_DB=1
fi

# Local config (kept separate from the live config.php)
if [ ! -f config.local.php ]; then
  cat > config.local.php <<PHP
<?php
define('DB_HOST', '127.0.0.1');
define('DB_NAME', '$DB_NAME');
define('DB_USER', '$DB_USER');
define('DB_PASS', '$DB_PASS');
define('SITE_NAME', 'Talent Freelancer');
define('SITE_URL', 'http://localhost:8000');
define('SITE_EMAIL', 'hello@talentfreelancer.com');
define('DEBUG', true);
date_default_timezone_set('UTC');
PHP
fi

if [ -n "$NEW_DB" ]; then
  php create-admin.php hello@talentfreelancer.com "Admin@12345" "Site Admin"
  echo "  Local admin login: hello@talentfreelancer.com / Admin@12345"
fi

echo ""
echo "  Talent Freelancer is running →  http://localhost:8000"
echo "  Press Ctrl+C to stop."
echo ""
php -S localhost:8000 router.php
