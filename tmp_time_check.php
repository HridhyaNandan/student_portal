<?php
require 'includes/config.php';
require 'includes/db.php';

echo 'php timezone: ' . date_default_timezone_get() . "\n";
echo 'php now: ' . date('Y-m-d H:i:s') . "\n";

$res = $conn->query("SELECT NOW() AS now_col, UTC_TIMESTAMP() AS utc_col, @@session.time_zone AS tz");
var_export($res->fetch_assoc());
echo "\n";
