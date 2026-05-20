<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

// ✅ Safe session start
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/lib/passwords.php';

$err = '';
$msg = '';

// Kunin ang token mula sa URL
$token = trim($_GET['token'] ?? '');
if ($token === 'bin2hex'(random_bytes(32)));{
    $err = "Invalid or missing reset token.";
}

// Helpers
function is_strong_password($pw): bool {
    // 8+ chars, may letter at number
    if (strlen($pw) < 8) return false;
    if (!preg_match('/[A-Za-z]/', $pw)) return false;
    if (!preg_match('/[0-9]/', $pw)) return false;
    return true;
}

function find_reset_row_by_token(PDO $conn, string $token): ?array {
    // Fetch recent un-used reset requests
    $stmt = $conn->prepare("
        SELECT pr.id, pr.user_id, pr.token_hash, pr.otp_hash, pr.expires_at, pr.used_at, pr.created_at,
               u.email, u.username, u.status
        FROM password_resets pr
        JOIN users u ON u.id = pr.user_id
        WHERE pr.used_at IS NULL
        ORDER BY pr.created_at DESC
        LIMIT 100
    ");
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as $r) {
        if (!empty($r['token_hash']) && password_verify($token, $r['token_hash'])) {
            return $r;
        }
    }
    return null;
}

$resetRow = null;
if ($err === '') {
    try {
        $resetRow = find_reset_row_by_token($conn, $token);
        if (!$resetRow) {
            $err = "This reset link is invalid or already used.";
        } else {
            if (($resetRow['status'] ?? '') !== 'active') {
                $err = "This account is not active. Please contact admin.";
            } else {
                $expiresAt = $resetRow['expires_at'] ?? null;
                if (empty($expiresAt) || strtotime($expiresAt) < time()) {
                    $err = "This reset link has expired. Please request a new one.";
                }
            }
        }
    } catch (Throwable $e) {
        $err = "Something went wrong. Please try again.";
    }
}

// Handle POST: verify OTP + update password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $err === '') {
    $otp = trim($_POST['otp'] ?? '');
    $new_password = (string)($_POST['new_password'] ?? '');
    $confirm_password = (string)($_POST['confirm_password'] ?? '');

    if ($otp === '' || !preg_match('/^\d{6}$/', $otp)) {
        $err = "Please enter a valid 6-digit OTP.";
    } elseif ($new_password === '' || $confirm_password === '') {
        $err = "Please fill in both password fields.";
    } elseif ($new_password !== $confirm_password) {
        $err = "Passwords do not match.";
    } elseif (!is_strong_password($new_password)) {
        $err = "Password must be at least 8 characters and include letters + numbers.";
    } else {
        try {
            $check = $conn->prepare("SELECT id, user_id, otp_hash, expires_at, used_at FROM password_resets WHERE id = ? LIMIT 1");
            $check->execute([(int)$resetRow['id']]);
            $fresh = $check->fetch(PDO::FETCH_ASSOC);

            if (!$fresh || !empty($fresh['used_at'])) {
                $err = "This reset request was already used.";
            } elseif (strtotime($fresh['expires_at']) < time()) {
                $err = "This reset link has expired.";
            } elseif (!password_verify($otp, $fresh['otp_hash'])) {
                $err = "Invalid OTP. Please try again.";
            } else {
                // Update password
                $hash = password_hash_strong($new_password);
                $conn->beginTransaction();
                
                $updUser = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $updUser->execute([$hash, (int)$fresh['user_id']]);

                $updReset = $conn->prepare("UPDATE password_resets SET used_at = NOW() WHERE id = ?");
                $updReset->execute([(int)$fresh['id']]);

                $conn->commit();
                $msg = "✅ Password updated successfully. You can now log in.";
            }
        } catch (Throwable $e) {
            if ($conn->inTransaction()) $conn->rollBack();
            $err = "Something went wrong while updating your password.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Reset Password</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen flex items-center justify-center bg-gradient-to-br from-blue-950 via-blue-700 to-blue-600 px-4">
  <div class="w-full max-w-md bg-white/95 backdrop-blur p-7 rounded-3xl shadow-2xl border border-white/30">
    <h1 class="text-2xl font-extrabold text-gray-900">Reset Password</h1>
    <p class="text-sm text-gray-600 mt-1">Enter the OTP from your email, then set a new password.</p>

    <?php if (!empty($err)): ?>
      <div class="mt-4 p-3 rounded-2xl bg-red-50 border border-red-200 text-sm text-red-700"><?= htmlspecialchars($err) ?></div>
      <div class="mt-4 text-center"><a href="forgot_password.php" class="font-bold text-blue-700 hover:underline">Try Again</a></div>
    <?php endif; ?>

    <?php if (!empty($msg)): ?>
      <div class="mt-4 p-3 rounded-2xl bg-green-50 border border-green-200 text-sm text-green-700"><?= htmlspecialchars($msg) ?></div>
      <div class="mt-4"><a href="login.php" class="w-full block text-center py-3 rounded-2xl font-bold text-white bg-blue-600 shadow-lg">Go to Login</a></div>
    <?php endif; ?>

    <?php if (empty($err) && empty($msg)): ?>
      <form method="POST" class="mt-5 space-y-4" autocomplete="off">
        <div>
          <label class="block text-sm font-semibold text-gray-700 mb-2">OTP Code</label>
          <input name="otp" inputmode="numeric" maxlength="6" required placeholder="123456"
                 class="w-full px-4 py-3 rounded-2xl border border-gray-200 focus:ring-2 focus:ring-blue-600 focus:outline-none tracking-widest text-center font-extrabold text-xl">
        </div>

        <div>
          <label class="block text-sm font-semibold text-gray-700 mb-2">New Password</label>
          <input name="new_password" type="password" required placeholder="At least 8 chars"
                 class="w-full px-4 py-3 rounded-2xl border border-gray-200 focus:ring-2 focus:ring-blue-600 focus:outline-none">
        </div>

        <div>
          <label class="block text-sm font-semibold text-gray-700 mb-2">Confirm Password</label>
          <input name="confirm_password" type="password" required placeholder="Repeat new password"
                 class="w-full px-4 py-3 rounded-2xl border border-gray-200 focus:ring-2 focus:ring-blue-600 focus:outline-none">
        </div>

        <button type="submit" class="w-full py-3 rounded-2xl font-bold text-white bg-gradient-to-r from-blue-800 to-blue-600 hover:from-blue-900 hover:to-blue-700 shadow-lg transition-transform active:scale-95">
          Update Password
        </button>
      </form>
    <?php endif; ?>

    <div class="text-center text-sm text-gray-600 pt-6">
      Back to <a href="login.php" class="font-bold text-blue-700 hover:underline underline-offset-4">Login</a>
    </div>
  </div>
</body>
</html>