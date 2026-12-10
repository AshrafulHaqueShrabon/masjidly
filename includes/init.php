<?php
// includes/init.php - the first line of every page:
//   require_once __DIR__ . '/includes/init.php';      (pages in the main folder)
//   require_once __DIR__ . '/../includes/init.php';   (pages in admin/ or member/)
session_start();

// Bangladesh time for date() in PHP, whatever the laptop's php.ini says.
// db.php sets the same time zone for CURDATE() and NOW() in SQL.
date_default_timezone_set('Asia/Dhaka');

// The project's folder name inside htdocs: http://localhost/masjidly/
define('BASE_URL', '/masjidly');

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth.php';
