<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();

require_once __DIR__ . '/db.php';

$error = "";

/* ================= REDIRECT IF ALREADY VERIFIED ================= */
if (isset($_SESSION['recaptcha_verified']) && $_SESSION['recaptcha_verified'] === true) {
    header("Location: login.php");
    exit;
}

/* ================= RECAPTCHA VERIFICATION ================= */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $recaptcha_response = $_POST['g-recaptcha-response'] ?? '';

    if (empty($recaptcha_response)) {
        $error = "⚠ Please complete the reCAPTCHA verification.";
    } else {
        // Verify with Google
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
        $result = file_get_contents($url, false, $context);
        $result_json = json_decode($result, true);

        if ($result_json['success']) {
            $_SESSION['recaptcha_verified'] = true;
            header("Location: login.php");
            exit;
        } else {
            $error = "⚠ reCAPTCHA verification failed. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>PNP Region 4A - Verification</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://www.google.com/recaptcha/api.js" async defer></script>
</head>

<body class="min-h-screen flex items-center justify-center bg-gradient-to-br from-blue-950 via-blue-700 to-blue-600 px-4">

  <!-- Soft background blobs -->
  <div class="absolute inset-0 overflow-hidden pointer-events-none">
    <div class="absolute -top-24 -left-24 w-72 h-72 bg-white/10 rounded-full blur-3xl"></div>
    <div class="absolute top-40 -right-24 w-80 h-80 bg-white/10 rounded-full blur-3xl"></div>
    <div class="absolute -bottom-24 left-1/3 w-96 h-96 bg-white/10 rounded-full blur-3xl"></div>
  </div>

  <div class="relative w-full max-w-md">
    <!-- Header -->
    <div class="text-center mb-6">
      <div class="mx-auto w-16 h-16 rounded-2xl bg-white/15 backdrop-blur flex items-center justify-center shadow-lg border border-white/20">
        <span class="text-2xl">🛡️</span>
      </div>
      <h1 class="text-white text-3xl font-extrabold mt-4 tracking-tight">PNP Region 4A</h1>
      <p class="text-white/80 text-sm mt-1">Document Tracking System</p>

      <div class="mt-4 inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/15 border border-white/20 text-white/90 text-xs">
        <span class="w-2 h-2 rounded-full bg-green-400"></span>
        Security Verification • Authorized Access Only
      </div>
    </div>

    <!-- Card -->
    <div class="bg-white/95 backdrop-blur-xl p-8 rounded-3xl shadow-2xl border border-white/40">

      <?php if (!empty($error)): ?>
        <div class="mb-5 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 flex gap-3 items-start">
          <div class="mt-0.5">⚠️</div>
          <div>
            <div class="font-semibold">Verification failed</div>
            <div><?= htmlspecialchars($error) ?></div>
          </div>
        </div>
      <?php endif; ?>

      <form method="POST" action="recaptcha_verify.php" class="space-y-5">

        <div class="text-center">
          <p class="text-gray-700 mb-4">Please complete the security verification to proceed to login.</p>
        </div>

        <div class="flex justify-center">
          <div class="g-recaptcha" data-sitekey="<?= RECAPTCHA_SITE_KEY ?>"></div>
        </div>

        <button
          type="submit"
          class="w-full py-3 rounded-2xl font-semibold text-white bg-gradient-to-r from-blue-800 to-blue-600 hover:from-blue-900 hover:to-blue-700 shadow-lg hover:shadow-xl transition-all duration-300 transform hover:-translate-y-0.5"
        >
          Verify & Continue
        </button>

        <div class="text-center text-xs text-gray-500 leading-relaxed">
          This helps protect our system from automated attacks.<br>
          <span class="text-gray-400">Authorized personnel only.</span>
        </div>
      </form>
    </div>

    <p class="text-center text-white/70 text-xs mt-6">
      © <?= date('Y') ?> PNP Region 4A • Document Tracking System
    </p>
  </div>

</body>
</html>