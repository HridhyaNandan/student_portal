<?php
require 'includes/config.php';
require 'includes/db.php';
require 'includes/helpers.php';

$email = 'testotp@example.com';
$otp = '406031';

$stmt = $conn->prepare('SELECT NOW() AS db_now, expires_at, otp_code, is_used FROM password_otps WHERE email = ? ORDER BY id DESC LIMIT 1');
$stmt->bind_param('s', $email);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stmt->close();

var_export($row);
echo "\n";

if ($row) {
    $sql = "SELECT COUNT(*) AS cnt FROM password_otps WHERE email = '$email' AND otp_code = '$otp' AND is_used = 0 AND expires_at >= NOW()";
    $res = $conn->query($sql);
    $count = $res->fetch_assoc()['cnt'];
    echo "manual count=" . $count . "\n";
}
