<?php
require 'includes/config.php';
require 'includes/db.php';
require 'includes/helpers.php';

$email = 'testotp@example.com';
$otp = '406031';
$expiresAt = date('Y-m-d H:i:s', time() + 600);

$stmt = $conn->prepare('DELETE FROM password_otps WHERE email = ?');
$stmt->bind_param('s', $email);
$stmt->execute();
$stmt->close();

$stmt = $conn->prepare('INSERT INTO password_otps (email, otp_code, expires_at) VALUES (?, ?, ?)');
$stmt->bind_param('sss', $email, $otp, $expiresAt);
$stmt->execute();
$stmt->close();

$stmt = $conn->prepare('SELECT email, otp_code, expires_at, is_used FROM password_otps WHERE email = ? ORDER BY id DESC LIMIT 1');
$stmt->bind_param('s', $email);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stmt->close();

var_export($row);
echo "\n";

$ok = verifyOtp($conn, $email, $otp);
echo "verifyOtp=" . ($ok ? 'true' : 'false') . "\n";
