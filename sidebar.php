<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
$current_page = basename($_SERVER['PHP_SELF']);
$is_admin = isset($_SESSION['role']) && strtolower($_SESSION['role']) === 'admin';
$dashboard_link = $is_admin ? 'admin_dashboard.php' : 'dashboard.php';
$dashboard_active = in_array($current_page, ['admin_dashboard.php', 'dashboard.php']);
?>

<aside class="w-64 bg-blue-900 text-white sidebar-transition flex flex-col fixed h-full">
    <div class="p-4 border-b border-blue-800">
        <div class="flex items-center justify-center mb-4">
            <div class="w-20 h-20 bg-white rounded-full flex items-center justify-center p-2">
                <img src="assets/image/pnp-logo-new.png" alt="PNP Logo" class="w-full h-full object-contain rounded-full">
            </div>
        </div>
        <h1 class="text-xl font-bold text-center">
            PNP Region 4A<br>
            <span class="text-sm font-normal">Document Tracking System</span>
        </h1>
    </div>

    <!-- Navigation -->
    <nav class="p-4 space-y-2 flex-1">
        <a href="<?= $dashboard_link ?>"
           class="flex items-center gap-3 p-3 rounded-lg text-white <?= $dashboard_active ? 'bg-blue-800' : 'hover:bg-blue-800' ?>">
            <i class="fas fa-tachometer-alt text-xl w-5"></i><span>Dashboard</span>
        </a>

        <a href="submit.php"
           class="flex items-center gap-3 p-3 rounded-lg text-white <?= $current_page == 'submit.php' ? 'bg-blue-800' : 'hover:bg-blue-800' ?>">
            <i class="fas fa-upload text-xl w-5"></i><span>Submit Document</span>
        </a>

        <a href="track.php"
           class="flex items-center gap-3 p-3 rounded-lg text-white <?= $current_page == 'track.php' ? 'bg-blue-800' : 'hover:bg-blue-800' ?>">
            <i class="fas fa-search text-xl w-5"></i><span>Track Documents</span>
        </a>

        <a href="reports.php"
           class="flex items-center gap-3 p-3 rounded-lg text-white <?= $current_page == 'reports.php' ? 'bg-blue-800' : 'hover:bg-blue-800' ?>">
            <i class="fas fa-chart-bar text-xl w-5"></i><span>Reports</span>
        </a>

        <a href="full-ledger.php"
           class="flex items-center gap-3 p-3 rounded-lg text-white <?= $current_page == 'full-ledger.php' ? 'bg-blue-800' : 'hover:bg-blue-800' ?>">
            <i class="fas fa-history text-xl w-5"></i><span>Audit Trail</span>
        </a>

        <?php if ($is_admin): ?>
        <a href="settings.php"
           class="flex items-center gap-3 p-3 rounded-lg text-white <?= $current_page == 'settings.php' ? 'bg-blue-800' : 'hover:bg-blue-800' ?>">
            <i class="fas fa-cog text-xl w-5"></i><span>Settings</span>
        </a>
        <?php endif; ?>
    </nav>

    <!-- Sidebar Footer with User Info -->
    <div class="p-4 border-t border-blue-800">
        <div class="flex items-center gap-3 p-3 bg-blue-800 rounded-lg">
            <div class="w-8 h-8 bg-blue-700 rounded-full flex items-center justify-center">
                <i class="fas fa-user text-white text-sm"></i>
            </div>
            <div class="flex-1">
                <p class="text-sm font-medium"><?= isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'Guest User' ?></p>
                <p class="text-xs text-blue-200"><?= isset($_SESSION['department_name']) ? htmlspecialchars($_SESSION['department_name']) : ($is_admin ? 'Administrator' : 'Regional Office') ?></p>
            </div>
            <a href="logout.php" class="text-blue-200 hover:text-white">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>

        <div class="mt-3 text-center text-xs text-blue-300">
            <p class="text-center text-white/70 text-xs mt-6">
                © <?= date('Y') ?> PNP Region 4A • Document Tracking System
            </p>
        </div>
    </div>
</aside>

<!-- Logout Modal -->
<div id="logoutModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white p-6 rounded-lg shadow-lg w-80 text-center">
        <h2 class="text-lg font-bold mb-4">Confirm Logout</h2>
        <p class="text-gray-600 mb-6">Are you sure you want to log out?</p>
        <div class="flex justify-center gap-4">
            <button onclick="closeLogoutModal()" class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">
                Cancel
            </button>
            <button onclick="logout()" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">
                Log Out
            </button>
        </div>
    </div>
</div>

<script>
function openLogoutModal() {
    document.getElementById('logoutModal').classList.remove('hidden');
    document.getElementById('logoutModal').classList.add('flex');
}

function closeLogoutModal() {
    document.getElementById('logoutModal').classList.add('hidden');
    document.getElementById('logoutModal').classList.remove('flex');
}

function logout() {
    window.location.href = 'logout.php';
}
</script>