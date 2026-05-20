<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

// ✅ Safe session start (avoid "session already active")
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/lib/mailer.php';
require_once __DIR__ . '/lib/passwords.php';

$msg = '';
$err = '';

// ✅ Optional: simple rate limit per IP (basic)
function rate_limit_forgot($key, $max = 5, $seconds = 60) {
    if (!isset($_SESSION['rate_limit'])) $_SESSION['rate_limit'] = [];
    $now = time();

    // cleanup old
    foreach ($_SESSION['rate_limit'] as $k => $data) {
        if (($data['reset_at'] ?? 0) <= $now) unset($_SESSION['rate_limit'][$k]);
    }

    if (!isset($_SESSION['rate_limit'][$key])) {
        $_SESSION['rate_limit'][$key] = [
            'count' => 0,
            'reset_at' => $now + $seconds
        ];
    }

    $_SESSION['rate_limit'][$key]['count']++;

    if ($_SESSION['rate_limit'][$key]['count'] > $max) {
        return false;
    }
    return true;
}

function send_reset_email($toEmail, $toName, $resetLink, $otp) {
    $subject = "Password Reset (PNP Document Tracking)";

    $safeName = htmlspecialchars($toName ?? 'User', ENT_QUOTES);
    $safeLink = htmlspecialchars($resetLink, ENT_QUOTES);
    $safeOtp  = htmlspecialchars($otp, ENT_QUOTES);

    $html = "
    <div style='font-family:Arial,sans-serif; line-height:1.5; color:#111'>
      <h2 style='margin:0 0 10px'>Password Reset</h2>
      <p>Hello <b>{$safeName}</b>,</p>
      <p>We received a request to reset your password.</p>

      <div style='padding:12px; border:1px solid #e5e7eb; border-radius:12px; background:#f9fafb; margin:12px 0'>
        <p style='margin:0 0 8px'><b>Reset Link:</b></p>
        <p style='margin:0'><a href='{$safeLink}'>{$safeLink}</a></p>

        <p style='margin:14px 0 6px'><b>Verification Code (OTP):</b></p>
        <div style='font-size:20px; font-weight:700; letter-spacing:2px'>{$safeOtp}</div>
      </div>

      <p style='margin-top:10px'>This link/code expires in <b>15 minutes</b>.</p>
      <p>If you did not request this, ignore this email.</p>
      <p style='color:#6b7280; font-size:12px'>- System</p>
    </div>";

    $text = "Hello {$toName}\n\nReset Link:\n{$resetLink}\n\nOTP: {$otp}\n\nExpires in 15 minutes.\n";

    return send_mail_gmail([$toEmail => $toName], $subject, $html, $text);
}

// ✅ Build base URL correctly even if project is inside a folder
function build_base_url(): string {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $scheme = $isHttps ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    // folder where this file lives (ex: /document_tracking)
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');

    return $scheme . '://' . $host . $dir;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';
    $rl_key = 'forgot:' . $ip;

    if (!rate_limit_forgot($rl_key, 5, 60)) {
        // still generic
        $msg = "If that email exists, we sent a reset link & code. Please check your inbox.";
    } else {
        $email = trim($_POST['email'] ?? '');

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $err = "⚠ Please enter a valid email.";
        } else {
            // ✅ Always generic response
            $genericMsg = "If that email exists, we sent a reset link & code. Please check your inbox.";

            try {
                // Find user
                $stmt = $conn->prepare("SELECT id, username, email, status FROM users WHERE email = ? LIMIT 1");
                $stmt->execute([$email]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                // If user not found / not active -> generic msg
                if (!$user || (($user['status'] ?? '') !== 'active')) {
                    $msg = $genericMsg;
                } else {
                    $uid = (int)$user['id'];

                    // Invalidate older unused reset requests (optional)
                    $conn->prepare("UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL")
                         ->execute([$uid]);

                    // Create token + OTP
                    $token = bin2hex(random_bytes(32)); // 64 chars
                    $otp = (string)random_int(100000, 999999);

                    $token_hash = password_hash_strong($token);
                    $otp_hash   = password_hash_strong($otp);
                    $expires_at = date('Y-m-d H:i:s', time() + (15 * 60)); // 15 mins

                    // Insert
                    $ins = $conn->prepare("
                        INSERT INTO password_resets (user_id, token_hash, otp_hash, expires_at, request_ip)
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    $ins->execute([$uid, $token_hash, $otp_hash, $expires_at, $ip]);

                    // Build reset link (auto folder)
                    $base = build_base_url();
                    $resetLink = $base . "/reset_password.php?token=" . urlencode($token);

                    // Send email
                    $sent = send_reset_email($user['email'], $user['username'] ?? 'User', $resetLink, $otp);

                    // Always generic to user
                    $msg = $genericMsg;

                    // Optional: if you want to debug mail sending, uncomment:
                    // if (!$sent) { $err = "Mailer failed (check SMTP config)."; }
                }
            } catch (Throwable $e) {
                // Generic to user; you may log $e->getMessage()
                $msg = "If that email exists, we sent a reset link & code. Please check your inbox.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Forgot Password</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen flex items-center justify-center bg-gradient-to-br from-blue-950 via-blue-700 to-blue-600 px-4">
  <div class="w-full max-w-md bg-white/95 backdrop-blur p-7 rounded-3xl shadow-2xl border border-white/30">
    <h1 class="text-2xl font-extrabold text-gray-900">Forgot Password</h1>
    <p class="text-sm text-gray-600 mt-1">Enter your account email. We’ll send a reset link + OTP code.</p>

    <?php if (!empty($err)): ?>
      <div class="mt-4 p-3 rounded-2xl bg-red-50 border border-red-200 text-sm text-red-700">
        <?= htmlspecialchars($err) ?>
      </div>
    <?php endif; ?>

    <?php if (!empty($msg)): ?>
      <div class="mt-4 p-3 rounded-2xl bg-green-50 border border-green-200 text-sm text-green-700">
        <?= htmlspecialchars($msg) ?>
      </div>
    <?php endif; ?>

    <form method="POST" class="mt-5 space-y-4" autocomplete="off">
      <div>
        <label class="block text-sm font-semibold text-gray-700 mb-2">Email</label>
        <input name="email" type="email" required
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
               class="w-full px-4 py-3 rounded-2xl border border-gray-200 focus:ring-2 focus:ring-blue-600 focus:outline-none"
               placeholder="juan@email.com">
      </div>

      <button type="submit"
              class="w-full py-3 rounded-2xl font-bold text-white bg-gradient-to-r from-blue-800 to-blue-600 hover:from-blue-900 hover:to-blue-700 shadow-lg">
        Send Reset Link
      </button>

      <div class="text-center text-sm text-gray-600">
        Back to <a href="login.php" class="font-bold text-blue-700 hover:text-blue-900 underline underline-offset-4">Login</a>
      </div>
    </form>
  </div>
</body>
</html>
