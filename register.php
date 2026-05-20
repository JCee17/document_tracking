<?php
session_start();
require_once 'db.php';
require_once 'lib/PHPMailer/verification_mailer.php';

$error = '';
$success = '';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function is_strong_password_server($p) {
    return strlen($p) >= 10
        && preg_match('/[a-z]/', $p)
        && preg_match('/[A-Z]/', $p)
        && preg_match('/[0-9]/', $p)
        && preg_match('/[^a-zA-Z0-9]/', $p);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = 'Invalid request.';
    } else {
        $fullname = trim($_POST['fullname'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $password_confirm = trim($_POST['password_confirm'] ?? '');
        $department_id = intval($_POST['department'] ?? 0);
        $verification_code = trim($_POST['verification_code'] ?? '');

        // LOGIC: SEND CODE ONLY
        if (isset($_POST['send_code'])) {
            if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Please enter a valid email address first.';
            } else {
                try {
                    $stmt = $conn->prepare('SELECT id, email_verified, full_name FROM users WHERE email = ? LIMIT 1');
                    $stmt->execute([$email]);
                    $u = $stmt->fetch(PDO::FETCH_ASSOC);
                    $code = sprintf('%06d', random_int(0, 999999));

                    if ($u && (int)$u['email_verified'] === 1) {
                        $error = 'Email already taken.';
                    } else {
                        if ($u) {
                            $conn->prepare('UPDATE users SET verification_code = ? WHERE id = ?')->execute([$code, $u['id']]);
                        } else {
                            require_once __DIR__ . '/lib/passwords.php';
                            $hp = password_hash_strong($password ?: 'Temporary123!');
                            $ins = $conn->prepare('INSERT INTO users (full_name, username, email, password, role, department_id, status, verification_code, email_verified) VALUES (?, ?, ?, ?, "officer", ?, "pending", ?, 0)');
                            $ins->execute([$fullname, $username, $email, $hp, $department_id, $code]);
                        }
                        
                        if (sendVerificationEmail($email, $fullname ?: 'User', $code)) {
                            $success = 'Verification code sent to your email.';
                        } else {
                            $error = 'Failed to send verification email.';
                        }
                    }
                } catch (PDOException $e) { $error = 'Database error.'; }
            }
        } 
        // LOGIC: FINALIZE REGISTRATION
        elseif (isset($_POST['create_account'])) {
            $errors = [];
            if ($fullname === '') $errors[] = 'Full name is required.';
            if ($username === '') $errors[] = 'Username is required.';
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
            if (!is_strong_password_server($password)) $errors[] = 'Password does not meet requirements.';
            if ($password !== $password_confirm) $errors[] = 'Passwords do not match.';
            if ($verification_code === '') $errors[] = 'Verification code is required.';

            if (!$errors) {
                try {
                    $stmt = $conn->prepare('SELECT id, verification_code FROM users WHERE email = ? AND email_verified = 0 LIMIT 1');
                    $stmt->execute([$email]);
                    $row = $stmt->fetch(PDO::FETCH_ASSOC);

                    if (!$row) {
                        $error = 'No unverified account found. Please send a code first.';
                    } elseif ($row['verification_code'] !== $verification_code) {
                        $error = 'Invalid verification code.';
                    } else {
                        require_once __DIR__ . '/lib/passwords.php';
                        $hp = password_hash_strong($password);
                        $conn->prepare('UPDATE users SET email_verified = 1, verification_code = NULL, password = ?, full_name = ?, username = ?, department_id = ? WHERE id = ?')
                             ->execute([$hp, $fullname, $username, $department_id, $row['id']]);
                        $showSuccessPopup = true; // ← trigger popup
                    }
                } catch (PDOException $e) { $error = 'Database error.'; }
            } else {
                $error = implode(' ', $errors);
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>PNP Region 4A - Register</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/zxcvbn/4.4.2/zxcvbn.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="min-h-screen flex items-center justify-center bg-gradient-to-br from-blue-950 via-blue-700 to-blue-600 px-4">

  <div class="absolute inset-0 overflow-hidden pointer-events-none">
    <div class="absolute -top-24 -left-24 w-72 h-72 bg-white/10 rounded-full blur-3xl"></div>
    <div class="absolute top-40 -right-24 w-80 h-80 bg-white/10 rounded-full blur-3xl"></div>
    <div class="absolute -bottom-24 left-1/3 w-96 h-96 bg-white/10 rounded-full blur-3xl"></div>
  </div>

  <div class="relative w-full max-w-md my-10">
    <div class="text-center mb-6">
      <div class="mx-auto w-16 h-16 rounded-2xl bg-white/15 backdrop-blur flex items-center justify-center shadow-lg border border-white/20">
        <span class="text-2xl">🛡️</span>
      </div>
      <h1 class="text-white text-3xl font-extrabold mt-4 tracking-tight">PNP Region 4A</h1>
      <p class="text-white/80 text-sm mt-1">Document Tracking System</p>
    </div>

    <div class="bg-white/95 backdrop-blur-xl p-8 rounded-3xl shadow-2xl border border-white/40">

      <?php if (!empty($error)): ?>
        <div class="mb-5 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 flex gap-3 items-start">
          <div class="mt-0.5">⚠️</div>
          <div><div class="font-semibold">Issue</div><div><?= htmlspecialchars($error) ?></div></div>
        </div>
      <?php endif; ?>

      <?php if (!empty($success)): ?>
        <div class="mb-5 rounded-2xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700 flex gap-3 items-start">
          <div class="mt-0.5">✔️</div>
          <div><div class="font-semibold">Success</div><div><?= htmlspecialchars($success) ?></div></div>
        </div>
      <?php endif; ?>

      <form method="POST" action="register.php" class="space-y-5">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

        <div>
          <label class="block text-sm font-semibold text-gray-700 mb-2">Full name</label>
          <div class="relative">
            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor"><path d="M10 10a4 4 0 100-8 4 4 0 000 8z"/><path fill-rule="evenodd" d="M.458 16.642A8 8 0 0110 12a8 8 0 019.542 4.642A1 1 0 0118.659 18H1.341a1 1 0 01-.883-1.358z" clip-rule="evenodd"/></svg>
            </span>
            <input type="text" name="fullname" required value="<?= htmlspecialchars($_POST['fullname'] ?? '') ?>" placeholder="e.g. Juan Dela Cruz" class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-2xl bg-white focus:outline-none focus:ring-2 focus:ring-blue-600 shadow-sm">
          </div>
        </div>

        <div>
          <label class="block text-sm font-semibold text-gray-700 mb-2">Username</label>
          <div class="relative">
            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor"><path d="M10 10a4 4 0 100-8 4 4 0 000 8z"/><path fill-rule="evenodd" d="M.458 16.642A8 8 0 0110 12a8 8 0 019.542 4.642A1 1 0 0118.659 18H1.341a1 1 0 01-.883-1.358z" clip-rule="evenodd"/></svg>
            </span>
            <input type="text" name="username" required value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" placeholder="Choose a username" class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-2xl bg-white focus:outline-none focus:ring-2 focus:ring-blue-600 shadow-sm">
          </div>
        </div>

        <div>
          <label class="block text-sm font-semibold text-gray-700 mb-2">Email address</label>
          <div class="relative">
            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor"><path d="M2.94 6.94a1 1 0 011.32-.083L10 11.293l5.74-4.436a1 1 0 011.18 1.6l-6 4.633a1 1 0 01-1.2 0l-6-4.633a1 1 0 01-.08-1.32z"/></svg>
            </span>
            <input type="email" name="email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" placeholder="you@example.com" class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-2xl bg-white focus:outline-none focus:ring-2 focus:ring-blue-600 shadow-sm">
          </div>
        </div>

        <div>
          <label class="block text-sm font-semibold text-gray-700 mb-2">Department</label>
          <select name="department" required class="w-full pl-4 pr-4 py-3 border border-gray-200 rounded-2xl bg-white focus:outline-none focus:ring-2 focus:ring-blue-600">
            <option value="">Select your department</option>
            <?php
              try {
                $dstmt = $conn->query("SELECT id, name FROM departments WHERE name != 'Administration' ORDER BY name ASC");
                while ($d = $dstmt->fetch(PDO::FETCH_ASSOC)) {
                  $sel = (isset($_POST['department']) && $_POST['department'] == $d['id']) ? 'selected' : '';
                  echo "<option value='".htmlspecialchars($d['id'])."' $sel>".htmlspecialchars($d['name'])."</option>";
                }
              } catch (PDOException $e) { echo "<option value=''>Error</option>"; }
            ?>
          </select>
        </div>

        <div>
          <label class="block text-sm font-semibold text-gray-700 mb-2">Password</label>
          <div class="relative">
            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5 8V6a5 5 0 0110 0v2a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2zm2-2a3 3 0 016 0v2H7V6z" clip-rule="evenodd"/></svg>
            </span>
            <input id="password" type="password" name="password" required value="<?= htmlspecialchars($_POST['password'] ?? '') ?>" placeholder="Password" class="w-full pl-10 pr-12 py-3 border border-gray-200 rounded-2xl bg-white focus:outline-none focus:ring-2 focus:ring-blue-600">
            <button type="button" onclick="togglePassword('password', 'eyeOpen', 'eyeClosed')" class="absolute inset-y-0 right-0 px-3 flex items-center text-gray-500">
              <svg id="eyeOpen" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor"><path d="M10 3c-5 0-9 4.5-9 7s4 7 9 7 9-4.5 9-7-4-7-9-7zm0 12a5 5 0 110-10 5 5 0 010 10z"/><path d="M10 7a3 3 0 100 6 3 3 0 000-6z"/></svg>
              <svg id="eyeClosed" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 hidden" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M3.172 3.172a.75.75 0 011.06 0l12.596 12.596a.75.75 0 11-1.06 1.06l-2.03-2.03A9.47 9.47 0 0110 17c-5 0-9-4.5-9-7 0-1.44.84-3.19 2.26-4.72l-1.088-1.088a.75.75 0 010-1.06zM6.49 7.55A3 3 0 0010 13a2.99 2.99 0 001.45-.37L6.49 7.55z" clip-rule="evenodd"/></svg>
            </button>
          </div>
        </div>

        <div>
          <div class="relative">
            <input id="password_confirm" type="password" name="password_confirm" required value="<?= htmlspecialchars($_POST['password_confirm'] ?? '') ?>" placeholder="Confirm password" class="w-full pl-10 pr-12 py-3 border border-gray-200 rounded-2xl bg-white focus:outline-none focus:ring-2 focus:ring-blue-600">
            <button type="button" onclick="togglePassword('password_confirm', 'eyeOpenConfirm', 'eyeClosedConfirm')" class="absolute inset-y-0 right-0 px-3 flex items-center text-gray-500">
              <svg id="eyeOpenConfirm" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor"><path d="M10 3c-5 0-9 4.5-9 7s4 7 9 7 9-4.5 9-7-4-7-9-7zm0 12a5 5 0 110-10 5 5 0 010 10z"/><path d="M10 7a3 3 0 100 6 3 3 0 000-6z"/></svg>
              <svg id="eyeClosedConfirm" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 hidden" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M3.172 3.172a.75.75 0 011.06 0l12.596 12.596a.75.75 0 11-1.06 1.06l-2.03-2.03A9.47 9.47 0 0110 17c-5 0-9-4.5-9-7 0-1.44.84-3.19 2.26-4.72l-1.088-1.088a.75.75 0 010-1.06zM6.49 7.55A3 3 0 0010 13a2.99 2.99 0 001.45-.37L6.49 7.55z" clip-rule="evenodd"/></svg>
            </button>
          </div>
          <div class="h-2 w-full bg-gray-200 rounded mt-2 overflow-hidden"><div id="pwBar" class="h-full bg-red-500" style="width:0%"></div></div>
          <div class="flex justify-between text-xs text-gray-600 mt-2"><div id="pwText">Strength: —</div><div id="pwFeedback"></div></div>
          <div id="pwMatch" class="text-xs mt-1 text-red-600" style="display:none;">Passwords do not match.</div>
        </div>

        <div class="verification-section p-4 rounded-2xl bg-blue-50 border border-blue-100">
          <label class="block text-sm font-semibold text-gray-700 mb-2">Verification code</label>
          <div class="flex gap-2">
            <input type="text" name="verification_code" placeholder="123456" value="<?= htmlspecialchars($_POST['verification_code'] ?? '') ?>" maxlength="6" class="w-full p-2 border border-gray-200 rounded-xl bg-white">
            <button type="submit" name="send_code" class="px-4 py-2 bg-blue-600 text-white rounded-xl text-xs font-bold hover:bg-blue-700 transition">Send code</button>
          </div>
        </div>

        <button id="createBtn" type="submit" name="create_account" class="w-full py-3 rounded-2xl font-semibold text-white bg-gradient-to-r from-blue-800 to-blue-600 shadow-lg disabled:opacity-50" disabled>Create Account</button>

        <div class="pt-2 text-center text-sm text-gray-600">
          Already have an account? <a href="login.php" class="font-extrabold text-blue-700 hover:text-blue-900 underline">Sign in</a>
        </div>
      </form>
    </div>
    <p class="text-center text-white/70 text-xs mt-6">© <?= date('Y') ?> PNP Region 4A • Document Tracking System</p>
  </div>

<script>
function togglePassword(inputId, openId, closedId) {
  const p = document.getElementById(inputId);
  const open = document.getElementById(openId);
  const closed = document.getElementById(closedId);
  if (p.type === 'password') {
    p.type = 'text'; open.classList.add('hidden'); closed.classList.remove('hidden');
  } else {
    p.type = 'password'; closed.classList.add('hidden'); open.classList.remove('hidden');
  }
}

const pw = document.getElementById('password');
const pwConfirm = document.getElementById('password_confirm');
const bar = document.getElementById('pwBar');
const text = document.getElementById('pwText');
const fb = document.getElementById('pwFeedback');
const matchEl = document.getElementById('pwMatch');
const createBtn = document.getElementById('createBtn');

function update() {
  try {
    const r = zxcvbn(pw.value || '');
    const pct = Math.round((r.score/4)*100);
    bar.style.width = pct + '%';
    if (r.score <= 1) { bar.style.background = '#ef4444'; text.textContent = 'Strength: Very weak'; }
    else if (r.score === 2) { bar.style.background = '#f59e0b'; text.textContent = 'Strength: Fair'; }
    else if (r.score === 3) { bar.style.background = '#16a34a'; text.textContent = 'Strength: Strong'; }
    else { bar.style.background = '#15803d'; text.textContent = 'Strength: Very strong'; }
    
    const match = pw.value === pwConfirm.value && pw.value.length > 0;
    matchEl.style.display = (pwConfirm.value && !match) ? 'block' : 'none';
    createBtn.disabled = (r.score < 3) || !match;
  } catch (e) { createBtn.disabled = true; }
}

pw.addEventListener('input', update);
pwConfirm.addEventListener('input', update);
update();

// ← SweetAlert2 popup trigger
<?php if (!empty($showSuccessPopup)): ?>
Swal.fire({
    icon: 'success',
    title: 'Account Created!',
    text: 'Your account has been created successfully. Please wait for admin approval before logging in.',
    confirmButtonText: 'Go to Login',
    confirmButtonColor: '#1d4ed8',
    allowOutsideClick: false,
    allowEscapeKey: false
}).then(function() {
    window.location.href = 'login.php';
});
<?php endif; ?>
</script>
</body>
</html>