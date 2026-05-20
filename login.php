<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/lib/passwords.php';

require_once __DIR__ . '/lib/security_logger.php';
require_once __DIR__ . '/lib/rate_limiter.php';

$userIP = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';
rate_limit($userIP, 5, 60);

$MAX_ATTEMPTS = 5;
$LOCK_TIME = 15;

if (isset($_SESSION['user_id'])) {
    $role = strtolower($_SESSION['role'] ?? '');
    if ($role === "admin") {
        header("Location: admin_dashboard.php");
    } else {
        header("Location: dashboard.php");
    }
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

  $username_or_email = trim($_POST['username_or_email'] ?? '');
  $password          = trim($_POST['password'] ?? '');

  if ($username_or_email === '' || $password === '') {
    $error = "⚠ Please fill in all fields.";
  } else {

    $recaptcha_response = $_POST['g-recaptcha-response'] ?? '';
    if (empty($recaptcha_response)) {
      $error = "⚠ Please complete the reCAPTCHA verification.";
    } else {
      $url = 'https://www.google.com/recaptcha/api/siteverify';
      $data = [
        'secret' => RECAPTCHA_SECRET_KEY,
        'response' => $recaptcha_response,
        'remoteip' => $_SERVER['REMOTE_ADDR'] ?? ''
      ];
      $options = [
        'http' => [
          'header' => "Content-type: application/x-www-form-urlencoded\r\n",
          'method' => 'POST',
          'content' => http_build_query($data)
        ]
      ];
      $context = stream_context_create($options);
      $result = @file_get_contents($url, false, $context);
      $result_json = $result ? json_decode($result, true) : null;
      if (empty($result_json['success'])) {
        $error = "⚠ reCAPTCHA verification failed. Please try again.";
      }
    }

    if (empty($error)) {
      $sql = "
        SELECT u.*, d.name AS department_name
        FROM users u
        LEFT JOIN departments d ON u.department_id = d.id
        WHERE u.username = ? OR u.email = ?
        LIMIT 1
      ";

      $stmt = $conn->prepare($sql);
      $stmt->execute([$username_or_email, $username_or_email]);
      $user = $stmt->fetch(PDO::FETCH_ASSOC);

      if (!$user) {
        SecurityLogger::log('Failed Login - No User', null, $username_or_email, $userIP);
        $error = "❌ Invalid credentials.";
      } else {

        $lock_until = $user['lock_until'] ?? null;
        if (!empty($lock_until) && strtotime($lock_until) > time()) {
          $remaining = ceil((strtotime($lock_until) - time()) / 60);
          $error = "🔒 Account locked. Try again in {$remaining} minutes.";
        } else {

          $hashed = $user['password'] ?? '';
          if (!password_verify($password, $hashed)) {

            $failed_attempts = (int)($user['failed_attempts'] ?? 0);
            $attempts = $failed_attempts + 1;
            $lockUntil = null;

            if ($attempts >= $MAX_ATTEMPTS) {
              $lockUntil = date("Y-m-d H:i:s", strtotime("+$LOCK_TIME minutes"));
              $attempts = 0;
            }

            $conn->prepare("UPDATE users SET failed_attempts=?, lock_until=? WHERE id=?")
               ->execute([$attempts, $lockUntil, (int)$user['id']]);

            SecurityLogger::log('Failed Login', (int)$user['id'], $username_or_email, $userIP);
            $error = "❌ Invalid credentials.";

          } else {

            $role = $user['role'] ?? '';
            $email_verified = (int)($user['email_verified'] ?? 0);
            $status = $user['status'] ?? '';

            if (strtolower($role) !== 'admin' && $email_verified === 0) {
              $error = "⚠ Please verify your email before logging in.";
            } elseif ($status === 'pending') {
              $error = "⏳ Your account is pending admin approval. Please wait.";
            } elseif ($status === 'inactive') {
              $error = "🚫 Your account has been disabled. Please contact the administrator.";
            } elseif ($status !== 'active') {
              $error = "❌ Your account is not active. Please contact the administrator.";
            } else {

              $conn->prepare("UPDATE users SET failed_attempts=0, lock_until=NULL WHERE id=?")
                 ->execute([(int)$user['id']]);

              session_regenerate_id(true);

              try {
                maybe_rehash_password($conn, (int)$user['id'], $hashed, $password);
              } catch (Throwable $e) {}

              $_SESSION['user_id']         = (int)$user['id'];
              $_SESSION['username']        = $user['username'] ?? $username_or_email;
              $_SESSION['fullname']        = $user['full_name'] ?? ($user['name'] ?? ($_SESSION['username']));
              $_SESSION['role']            = $role;
              $_SESSION['department_id']   = $user['department_id'] ?? null;
              $_SESSION['department_name'] = $user['department_name'] ?? null;
              $_SESSION['last_activity']   = time();
              $_SESSION['ip']              = $userIP;

              SecurityLogger::log('Login Success', (int)$user['id'], $_SESSION['username'], $userIP);

              if (strtolower($role) === "admin") {
                header("Location: admin_dashboard.php");
              } else {
                header("Location: dashboard.php");
              }
              exit;
            }
          }
        }
      }
    }
  }
}

$showRegister = file_exists(__DIR__ . '/register.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>PNP Region 4A - Secure Login</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://www.google.com/recaptcha/api.js" async defer></script>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }

    html, body {
      height: 100%;
      overflow: hidden;
    }

    body {
      display: flex;
      align-items: center;
      justify-content: center;
      /* ← SAME GRADIENT AS REGISTER */
      background: linear-gradient(135deg, #1e3a8a 0%, #1d4ed8 50%, #2563eb 100%);
      font-family: 'Inter', sans-serif;
    }

    .blob1 {
      position: fixed; top: -50px; left: -50px;
      width: 200px; height: 200px;
      background: rgba(255,255,255,0.07);
      border-radius: 50%; filter: blur(35px);
      pointer-events: none;
    }
    .blob2 {
      position: fixed; bottom: -50px; right: -30px;
      width: 220px; height: 220px;
      background: rgba(255,255,255,0.07);
      border-radius: 50%; filter: blur(35px);
      pointer-events: none;
    }
    /* ← EXTRA BLOB LIKE REGISTER */
    .blob3 {
      position: fixed; bottom: -100px; left: 33%;
      width: 300px; height: 300px;
      background: rgba(255,255,255,0.07);
      border-radius: 50%; filter: blur(35px);
      pointer-events: none;
    }

    .wrapper {
      width: 100%;
      max-width: 520px;
      padding: 0 20px;
      position: relative;
      z-index: 10;
    }

    .header-section {
      text-align: center;
      margin-bottom: 12px;
    }

    .shield-icon {
      width: 54px; height: 54px;
      background: rgba(255,255,255,0.15);
      border-radius: 14px;
      display: flex; align-items: center; justify-content: center;
      margin: 0 auto 7px;
      font-size: 24px;
      border: 1px solid rgba(255,255,255,0.2);
    }

    .site-title {
      color: white;
      font-size: 26px;
      font-weight: 800;
      letter-spacing: -0.5px;
    }

    .site-sub {
      color: rgba(255,255,255,0.7);
      font-size: 13px;
      margin: 2px 0 7px;
    }

    .secure-badge {
      display: inline-flex;
      align-items: center;
      gap: 5px;
      padding: 4px 14px;
      background: rgba(255,255,255,0.12);
      border: 1px solid rgba(255,255,255,0.2);
      border-radius: 999px;
      color: rgba(255,255,255,0.85);
      font-size: 11px;
    }

    .dot-green {
      width: 6px; height: 6px;
      background: #4ade80;
      border-radius: 50%;
    }

    .login-card {
      background: rgba(255,255,255,0.97);
      border-radius: 24px;
      padding: 34px 38px;
      width: 100%;
      box-shadow: 0 20px 50px rgba(0,0,0,0.25);
      border: 1px solid rgba(255,255,255,0.4);
    }

    .error-box {
      margin-bottom: 12px;
      border-radius: 10px;
      border: 1px solid #fecaca;
      background: #fef2f2;
      padding: 10px 14px;
      font-size: 13px;
      color: #b91c1c;
      display: flex;
      gap: 7px;
      align-items: flex-start;
    }

    .form-label {
      display: block;
      font-size: 13px;
      font-weight: 600;
      color: #374151;
      margin-bottom: 5px;
    }

    .input-wrap {
      position: relative;
      margin-bottom: 12px;
    }

    .input-icon {
      position: absolute;
      left: 13px; top: 50%;
      transform: translateY(-50%);
      color: #9ca3af;
      width: 17px; height: 17px;
    }

    .form-input {
      width: 100%;
      padding: 13px 15px 13px 40px;
      border: 1.5px solid #e5e7eb;
      border-radius: 14px;
      font-size: 14px;
      background: white;
      outline: none;
      transition: border-color 0.2s, box-shadow 0.2s;
      color: #111827;
    }

    .form-input:focus {
      border-color: #2563eb;
      box-shadow: 0 0 0 3px rgba(37,99,235,0.1);
    }

    .form-input::placeholder { color: #9ca3af; }

    .eye-btn {
      position: absolute;
      right: 12px; top: 50%;
      transform: translateY(-50%);
      background: none; border: none;
      cursor: pointer; color: #6b7280;
      padding: 3px;
      display: flex; align-items: center;
    }

    .eye-btn:hover { color: #111827; }

    .row-flex {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 12px;
    }

    .remember-label {
      display: flex;
      align-items: center;
      gap: 6px;
      font-size: 13px;
      color: #4b5563;
      cursor: pointer;
    }

    .forgot-link {
      font-size: 13px;
      font-weight: 600;
      color: #2563eb;
      text-decoration: none;
    }

    .recaptcha-wrap {
      display: flex;
      justify-content: center;
      margin-bottom: 12px;
      transform: scale(0.85);
      transform-origin: center top;
      height: 68px;
    }

    .sign-in-btn {
      width: 100%;
      padding: 13px;
      border-radius: 14px;
      font-size: 15px;
      font-weight: 700;
      color: white;
      background: linear-gradient(135deg, #1e40af, #2563eb);
      border: none;
      cursor: pointer;
      transition: all 0.2s;
      box-shadow: 0 4px 12px rgba(37,99,235,0.3);
      margin-bottom: 12px;
    }

    .sign-in-btn:hover:not(:disabled) {
      background: linear-gradient(135deg, #1e3a8a, #1d4ed8);
      transform: translateY(-1px);
      box-shadow: 0 6px 16px rgba(37,99,235,0.4);
    }

    .sign-in-btn:disabled {
      opacity: 0.5;
      cursor: not-allowed;
    }

    .register-row {
      text-align: center;
      font-size: 13px;
      color: #6b7280;
      margin-bottom: 8px;
    }

    .register-row a {
      font-weight: 700;
      color: #2563eb;
      text-decoration: underline;
      text-underline-offset: 2px;
    }

    .policy-text {
      text-align: center;
      font-size: 11px;
      color: #9ca3af;
      line-height: 1.5;
    }

    .footer-copy {
      text-align: center;
      color: rgba(255,255,255,0.55);
      font-size: 11px;
      margin-top: 14px;
    }

    .hidden { display: none; }
  </style>
</head>

<body>
  <div class="blob1"></div>
  <div class="blob2"></div>
  <div class="blob3"></div>

  <div class="wrapper">

    <!-- Header -->
    <div class="header-section">
      <div class="shield-icon">🛡️</div>
      <div class="site-title">PNP Region 4A</div>
      <div class="site-sub">Document Tracking System</div>
      <span class="secure-badge">
        <span class="dot-green"></span>
        Secure Portal &bull; Authorized Access Only
      </span>
    </div>

    <!-- Card -->
    <div class="login-card">

      <?php if (!empty($error)): ?>
        <div class="error-box">
          <span style="font-size:16px;">⚠️</span>
          <div>
            <div style="font-weight:700; margin-bottom:3px;">Login failed</div>
            <div><?= htmlspecialchars($error) ?></div>
          </div>
        </div>
      <?php endif; ?>

      <form method="POST" action="login.php">

        <!-- Username -->
        <label class="form-label">Username or Email</label>
        <div class="input-wrap">
          <svg class="input-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
            <path d="M10 10a4 4 0 100-8 4 4 0 000 8z"/>
            <path fill-rule="evenodd" d="M.458 16.642A8 8 0 0110 12a8 8 0 019.542 4.642A1 1 0 0118.659 18H1.341a1 1 0 01-.883-1.358z" clip-rule="evenodd"/>
          </svg>
          <input
            type="text"
            name="username_or_email"
            required
            value="<?= htmlspecialchars($_POST['username_or_email'] ?? '') ?>"
            placeholder="e.g. juan@pnp.gov.ph"
            class="form-input"
          >
        </div>

        <!-- Password -->
        <label class="form-label">Password</label>
        <div class="input-wrap">
          <svg class="input-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd" d="M5 8V6a5 5 0 0110 0v2a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2zm2-2a3 3 0 016 0v2H7V6z" clip-rule="evenodd"/>
          </svg>
          <input
            id="password"
            type="password"
            name="password"
            required
            placeholder="••••••••"
            class="form-input"
            style="padding-right: 38px;"
          >
          <button type="button" class="eye-btn" onclick="togglePassword()">
            <svg id="eyeOpen" xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 20 20" fill="currentColor">
              <path d="M10 3c-5 0-9 4.5-9 7s4 7 9 7 9-4.5 9-7-4-7-9-7zm0 12a5 5 0 110-10 5 5 0 010 10z"/>
              <path d="M10 7a3 3 0 100 6 3 3 0 000-6z"/>
            </svg>
            <svg id="eyeClosed" xmlns="http://www.w3.org/2000/svg" width="15" height="15" class="hidden" viewBox="0 0 20 20" fill="currentColor">
              <path fill-rule="evenodd" d="M3.172 3.172a.75.75 0 011.06 0l12.596 12.596a.75.75 0 11-1.06 1.06l-2.03-2.03A9.47 9.47 0 0110 17c-5 0-9-4.5-9-7 0-1.44.84-3.19 2.26-4.72l-1.088-1.088a.75.75 0 010-1.06zM6.49 7.55A3 3 0 0010 13a2.99 2.99 0 001.45-.37L6.49 7.55z" clip-rule="evenodd"/>
            </svg>
          </button>
        </div>

        <!-- Remember + Forgot -->
        <div class="row-flex">
          <label class="remember-label">
            <input type="checkbox" style="width:13px; height:13px; accent-color:#2563eb;">
            Remember me
          </label>
          <a href="forgot_password.php" class="forgot-link">Forgot password?</a>
        </div>

        <!-- reCAPTCHA -->
        <div class="recaptcha-wrap">
          <div id="recaptcha-container"></div>
        </div>

        <!-- Submit -->
        <button id="loginSubmit" type="submit" disabled class="sign-in-btn">
          Sign In
        </button>

        <!-- Register -->
        <?php if ($showRegister): ?>
          <div class="register-row">
            Don't have an account? <a href="register.php">Register</a>
          </div>
        <?php endif; ?>

        <!-- Policy -->
        <div class="policy-text">
          By signing in, you agree to comply with official use policies.<br>
          <span style="color:#d1d5db;">Authorized personnel only.</span>
        </div>

      </form>
    </div>

    <!-- Footer -->
    <p class="footer-copy">
      © <?= date('Y') ?> PNP Region 4A &bull; Document Tracking System
    </p>

  </div>

  <script>
  function togglePassword() {
    const p = document.getElementById('password');
    const open = document.getElementById('eyeOpen');
    const closed = document.getElementById('eyeClosed');
    if (p.type === 'password') {
      p.type = 'text';
      open.classList.add('hidden');
      closed.classList.remove('hidden');
    } else {
      p.type = 'password';
      closed.classList.add('hidden');
      open.classList.remove('hidden');
    }
  }

  function onRecaptchaSuccess(token) {
    const btn = document.getElementById('loginSubmit');
    if (btn) btn.disabled = false;
  }

  function onRecaptchaExpired() {
    const btn = document.getElementById('loginSubmit');
    if (btn) btn.disabled = true;
  }

  (function renderRecaptchaWhenReady() {
    if (window.grecaptcha && typeof grecaptcha.render === 'function') {
      window.recaptchaWidgetId = grecaptcha.render('recaptcha-container', {
        'sitekey': '<?= RECAPTCHA_SITE_KEY ?>',
        'callback': onRecaptchaSuccess,
        'expired-callback': onRecaptchaExpired
      });
    } else {
      setTimeout(renderRecaptchaWhenReady, 200);
    }
  })();

  (function() {
    const form = document.querySelector('form[method="POST"][action="login.php"]');
    if (!form) return;
    form.addEventListener('submit', function(e) {
      try {
        const resp = (window.grecaptcha && typeof grecaptcha.getResponse === 'function')
          ? grecaptcha.getResponse(window.recaptchaWidgetId) : '';
        if (!resp) {
          e.preventDefault();
          alert('Please complete the reCAPTCHA verification before signing in.');
        }
      } catch (err) {}
    });
  })();
  </script>

</body>
</html>