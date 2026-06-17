<?php
// includes/helpers.php
// Shared helper functions: email domain check, OTP generation, simple mailer

/**
 * Check if an email's domain is in the allowed list (gmail.com, rayblaze.com).
 * Case-insensitive on the domain part.
 */
function isAllowedEmailDomain(string $email): bool {
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    $parts = explode('@', $email);
    if (count($parts) !== 2) {
        return false;
    }
    $domain = strtolower(trim($parts[1]));
    $allowed = array_map('strtolower', ALLOWED_EMAIL_DOMAINS);
    return in_array($domain, $allowed, true);
}

/**
 * Return a human-readable string of allowed domains for error messages.
 * e.g. "gmail.com or rayblaze.com"
 */
function allowedDomainsText(): string {
    $domains = ALLOWED_EMAIL_DOMAINS;
    if (count($domains) === 1) return $domains[0];
    $last = array_pop($domains);
    return implode(', ', $domains) . ' or ' . $last;
}

/**
 * Generate a numeric OTP code of OTP_LENGTH digits.
 */
function generateOtp(): string {
    $max = (int) str_repeat('9', OTP_LENGTH);
    $min = (int) ('1' . str_repeat('0', OTP_LENGTH - 1));
    return (string) random_int($min, $max);
}

/**
 * Store a fresh OTP for the given email. Invalidates any previous
 * unused OTPs for that email first.
 */
function createOtpForEmail(mysqli $conn, string $email): string {
    // Invalidate old unused OTPs for this email
    $stmt = $conn->prepare("UPDATE password_otps SET is_used = 1 WHERE email = ? AND is_used = 0");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->close();

    $otp = generateOtp();
    $expiresAt = date('Y-m-d H:i:s', time() + (OTP_EXPIRY_MINUTES * 60));

    $stmt = $conn->prepare("INSERT INTO password_otps (email, otp_code, expires_at) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $email, $otp, $expiresAt);
    $stmt->execute();
    $stmt->close();

    return $otp;
}

/**
 * Verify an OTP for a given email. Returns true if valid & not expired & not used.
 * Marks it as used on successful verification.
 */
function verifyOtp(mysqli $conn, string $email, string $otp): bool {
    $stmt = $conn->prepare(
        "SELECT id FROM password_otps
         WHERE email = ? AND otp_code = ? AND is_used = 0 AND expires_at >= NOW()
         ORDER BY id DESC LIMIT 1"
    );
    $stmt->bind_param("ss", $email, $otp);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();

    if (!$row) {
        return false;
    }

    // Mark this OTP as used so it can't be reused
    $stmt = $conn->prepare("UPDATE password_otps SET is_used = 1 WHERE id = ?");
    $stmt->bind_param("i", $row['id']);
    $stmt->execute();
    $stmt->close();

    return true;
}

/**
 * Send an email. In MAIL_DEBUG_MODE, this does NOT send a real email —
 * instead it stores the OTP in session so it can be displayed on-screen
 * for local XAMPP testing. Switch MAIL_DEBUG_MODE to false and fill in
 * SMTP settings in config.php to send real emails (requires PHPMailer).
 */
function sendOtpEmail(string $toEmail, string $otp, string $fromEmail = '', string $fromName = ''): bool {
    if ($fromEmail === '') {
        $fromEmail = defined('SMTP_FROM_EMAIL') ? SMTP_FROM_EMAIL : SMTP_USERNAME;
    }
    if ($fromName === '') {
        $fromName = defined('SMTP_FROM_NAME') ? SMTP_FROM_NAME : 'Student Portal';
    }
    if (MAIL_DEBUG_MODE) {
        // Local testing mode — no real email sent.
        $_SESSION['debug_otp'] = $otp;
        $_SESSION['debug_from'] = $fromEmail;
        return true;
    }

    $subject = 'Your Password Reset OTP';
    $htmlBody = "<p>Your OTP code is: <strong>" . htmlspecialchars($otp) . "</strong></p>"
              . "<p>It expires in " . OTP_EXPIRY_MINUTES . " minutes.</p>";
    $altBody = "Your OTP code is: " . $otp . " (expires in " . OTP_EXPIRY_MINUTES . " minutes)";

    return smtpSendMail(
        SMTP_HOST,
        SMTP_PORT,
        SMTP_USERNAME,
        SMTP_PASSWORD,
        $fromEmail,
        $fromName,
        $toEmail,
        $subject,
        $htmlBody,
        $altBody
    );
}

/**
 * Send an email via SMTP using direct socket commands.
 */
function smtpSendMail(
    string $host,
    int $port,
    string $username,
    string $password,
    string $fromEmail,
    string $fromName,
    string $toEmail,
    string $subject,
    string $htmlBody,
    string $altBody = ''
): bool {
    $timeout = 15;
    $socket = fsockopen($host, $port, $errno, $errstr, $timeout);
    if (!$socket) {
        $_SESSION['mail_error'] = "SMTP connect failed: {$errno} {$errstr}";
        return false;
    }

    stream_set_timeout($socket, $timeout);
    $response = fgets($socket, 512);
    if (strpos($response, '220') !== 0) {
        fclose($socket);
        $_SESSION['mail_error'] = 'SMTP greeting failed: ' . trim($response);
        return false;
    }

    $send = function (string $command) use ($socket) {
        fwrite($socket, $command . "\r\n");
        $response = '';
        while ($line = fgets($socket, 512)) {
            $response .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }
        return $response;
    };

    $resp = $send('EHLO localhost');
    if (strpos($resp, '250') !== 0) {
        fclose($socket);
        $_SESSION['mail_error'] = 'EHLO failed: ' . trim($resp);
        return false;
    }

    $resp = $send('STARTTLS');
    if (strpos($resp, '220') !== 0) {
        fclose($socket);
        $_SESSION['mail_error'] = 'STARTTLS failed: ' . trim($resp);
        return false;
    }

    if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
        fclose($socket);
        $_SESSION['mail_error'] = 'Failed to enable TLS.';
        return false;
    }

    $resp = $send('EHLO localhost');
    if (strpos($resp, '250') !== 0) {
        fclose($socket);
        $_SESSION['mail_error'] = 'EHLO after STARTTLS failed: ' . trim($resp);
        return false;
    }

    $resp = $send('AUTH LOGIN');
    if (strpos($resp, '334') !== 0) {
        fclose($socket);
        $_SESSION['mail_error'] = 'AUTH LOGIN failed: ' . trim($resp);
        return false;
    }

    $resp = $send(base64_encode($username));
    if (strpos($resp, '334') !== 0) {
        fclose($socket);
        $_SESSION['mail_error'] = 'Username not accepted: ' . trim($resp);
        return false;
    }

    $resp = $send(base64_encode($password));
    if (strpos($resp, '235') !== 0) {
        fclose($socket);
        $_SESSION['mail_error'] = 'Password not accepted: ' . trim($resp);
        return false;
    }

    $resp = $send("MAIL FROM:<{$fromEmail}>");
    if (strpos($resp, '250') !== 0) {
        fclose($socket);
        $_SESSION['mail_error'] = 'MAIL FROM rejected: ' . trim($resp);
        return false;
    }

    $resp = $send("RCPT TO:<{$toEmail}>");
    if (strpos($resp, '250') !== 0 && strpos($resp, '251') !== 0) {
        fclose($socket);
        $_SESSION['mail_error'] = 'RCPT TO rejected: ' . trim($resp);
        return false;
    }

    $resp = $send('DATA');
    if (strpos($resp, '354') !== 0) {
        fclose($socket);
        $_SESSION['mail_error'] = 'DATA rejected: ' . trim($resp);
        return false;
    }

    $headers = [];
    $headers[] = 'From: ' . $fromName . ' <' . $fromEmail . '>';
    $headers[] = 'To: ' . $toEmail;
    $headers[] = 'Subject: ' . $subject;
    $headers[] = 'MIME-Version: 1.0';
    $headers[] = 'Content-Type: text/html; charset=UTF-8';
    $headers[] = 'Content-Transfer-Encoding: 8bit';
    $headers[] = 'Date: ' . date('r');
    $headers[] = 'X-Mailer: PHP/' . phpversion();

    $message = implode("\r\n", $headers) . "\r\n\r\n" . $htmlBody;
    $message = str_replace("\n.\r\n", "\n..\r\n", $message);
    fwrite($socket, $message . "\r\n.\r\n");

    $resp = fgets($socket, 512);
    if (strpos($resp, '250') !== 0) {
        fclose($socket);
        $_SESSION['mail_error'] = 'Message rejected: ' . trim($resp);
        return false;
    }

    $send('QUIT');
    fclose($socket);
    return true;
}

/**
 * Mark that an admin has changed a student's password.
 * The student will see a notice banner on their dashboard until they log in
 * and acknowledge it (handled by clear_password_notice.php).
 */
function flagAdminPasswordChange(mysqli $conn, int $studentId): void {
    $stmt = $conn->prepare(
        "UPDATE students SET password_changed_by_admin = 1, password_changed_at = NOW() WHERE id = ?"
    );
    $stmt->bind_param("i", $studentId);
    $stmt->execute();
    $stmt->close();
}
?>
