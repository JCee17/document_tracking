<?php
session_start();

// Only process actual logout when confirmed
if (isset($_GET['confirm']) && $_GET['confirm'] === 'yes') {
    if (isset($_SESSION['user_id'])) {
        require_once 'lib/security_logger.php';
        SecurityLogger::log('Logout', $_SESSION['user_id'], $_SESSION['username']);
    }

    session_unset();
    session_destroy();

    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }

    header("Location: login.php");
    exit;
}

// Get username for display
$username = $_SESSION['username'] ?? 'User';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Logout - PNP Region 4A</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    body {
      background: linear-gradient(135deg, #1e3a5f 0%, #2563eb 100%);
      min-height: 100vh;
    }

    .modal-box {
      animation: popIn 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
    }

    @keyframes popIn {
      0%   { transform: scale(0.5); opacity: 0; }
      100% { transform: scale(1);   opacity: 1; }
    }

    .logout-overlay {
      animation: fadeIn 0.3s ease forwards;
    }

    @keyframes fadeIn {
      from { opacity: 0; }
      to   { opacity: 1; }
    }

    /* Loading animation */
    .loading-screen {
      display: none;
      position: fixed;
      inset: 0;
      background: linear-gradient(135deg, #1e3a5f 0%, #2563eb 100%);
      z-index: 9999;
      flex-direction: column;
      align-items: center;
      justify-content: center;
    }

    .loading-screen.active {
      display: flex;
      animation: fadeIn 0.3s ease forwards;
    }

    .spinner {
      width: 60px;
      height: 60px;
      border: 5px solid rgba(255,255,255,0.3);
      border-top-color: #ffffff;
      border-radius: 50%;
      animation: spin 0.8s linear infinite;
    }

    @keyframes spin {
      to { transform: rotate(360deg); }
    }

    .goodbye-text {
      animation: slideUp 0.5s ease 0.3s both;
    }

    @keyframes slideUp {
      from { transform: translateY(20px); opacity: 0; }
      to   { transform: translateY(0);    opacity: 1; }
    }

    .btn-logout {
      transition: all 0.2s ease;
    }

    .btn-logout:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 20px rgba(239, 68, 68, 0.4);
    }

    .btn-cancel:hover {
      transform: translateY(-2px);
    }
  </style>
</head>
<body class="logout-overlay flex items-center justify-center min-h-screen p-4">

  <!-- Loading Screen (shown after confirm) -->
  <div class="loading-screen" id="loadingScreen">
    <div class="spinner mb-6"></div>
    <div class="goodbye-text text-center">
      <p class="text-white text-2xl font-bold mb-2">Logging out...</p>
      <p class="text-blue-200 text-sm">Goodbye, <span class="font-semibold"><?= htmlspecialchars($username) ?></span>! Stay safe.</p>
    </div>
  </div>

  <!-- Confirmation Modal -->
  <div class="modal-box bg-white rounded-3xl shadow-2xl w-full max-w-md p-8 text-center" id="confirmModal">

    <!-- Icon -->
    <div class="w-20 h-20 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-6">
      <i class="fas fa-sign-out-alt text-red-500 text-3xl"></i>
    </div>

    <!-- Title -->
    <h2 class="text-2xl font-extrabold text-gray-800 mb-2">Leaving so soon?</h2>
    <p class="text-gray-500 mb-2">
      Hello, <span class="font-semibold text-blue-600"><?= htmlspecialchars($username) ?></span>!
    </p>
    <p class="text-gray-500 mb-8 text-sm">
      Are you sure you want to logout from<br>
      <span class="font-semibold text-gray-700">PNP Region 4A Document Tracking System</span>?
    </p>

    <!-- Buttons -->
    <div class="flex gap-4 justify-center">

      <!-- Cancel Button -->
      <button onclick="goBack()"
              class="btn-cancel flex-1 px-6 py-3 rounded-xl border-2 border-gray-200 text-gray-700 font-semibold hover:bg-gray-50 transition-all">
        <i class="fas fa-arrow-left mr-2"></i> Stay
      </button>

      <!-- Confirm Logout Button -->
      <button onclick="confirmLogout()"
              class="btn-logout flex-1 px-6 py-3 rounded-xl bg-red-500 text-white font-semibold hover:bg-red-600 transition-all">
        <i class="fas fa-sign-out-alt mr-2"></i> Yes, Logout
      </button>

    </div>

    <!-- PNP Branding -->
    <div class="mt-8 pt-6 border-t border-gray-100">
      <p class="text-xs text-gray-400">
        <i class="fas fa-shield-alt mr-1 text-blue-400"></i>
        PNP Region 4A &bull; Document Tracking System &bull; © 2026
      </p>
    </div>

  </div>

</body>

<script>
  function confirmLogout() {
    // Hide modal with animation
    const modal = document.getElementById('confirmModal');
    modal.style.transition = 'all 0.3s ease';
    modal.style.transform = 'scale(0.8)';
    modal.style.opacity = '0';

    // Show loading screen
    setTimeout(() => {
      document.getElementById('loadingScreen').classList.add('active');

      // Redirect after loading animation
      setTimeout(() => {
        window.location.href = 'logout.php?confirm=yes';
      }, 1500);
    }, 300);
  }

  function goBack() {
    // Animate out then go back
    const modal = document.getElementById('confirmModal');
    modal.style.transition = 'all 0.3s ease';
    modal.style.transform = 'scale(0.8) translateY(20px)';
    modal.style.opacity = '0';

    setTimeout(() => {
      window.history.back();
    }, 300);
  }
</script>
</html>