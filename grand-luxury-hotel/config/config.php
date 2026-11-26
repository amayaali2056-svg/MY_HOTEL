<?php
declare(strict_types=1);

define('APP_NAME', 'Bakka Hotel');
define('BASE_URL', getenv('BASE_URL') ?: '/grand-luxury-hotel/public');
define('DB_HOST', getenv('DB_HOST') ?: getenv('MYSQLHOST') ?: '127.0.0.1');
define('DB_NAME', getenv('DB_NAME') ?: getenv('MYSQLDATABASE') ?: 'grand_luxury_hotel');
define('DB_USER', getenv('DB_USER') ?: getenv('MYSQLUSER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: getenv('MYSQLPASSWORD') ?: '');
define('DB_PORT', getenv('DB_PORT') ?: getenv('MYSQLPORT') ?: '3306');
define('APP_CURRENCY', 'USD');
date_default_timezone_set('Africa/Mogadishu');
