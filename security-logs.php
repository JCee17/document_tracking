<?php
session_start();
require_once 'db.php';
require_once 'lib/security_logger.php';

if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
    header("Location: dashboard.php");
    exit;
}

$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

if ($filter === 'password_resets') {
    $logs = SecurityLogger::getLogs(100, 'Password Change');
} else {
    $logs = SecurityLogger::getLogs(100);
}

$searchQuery = trim($_GET['search'] ?? '');
if ($searchQuery) {
    $logs = array_filter($logs, function ($log) use ($searchQuery) {
        return str_contains(strtolower($log['username']), strtolower($searchQuery)) ||
               str_contains(strtolower($log['action']), strtolower($searchQuery)) ||
               str_contains(strtolower($log['ip_address']), strtolower($searchQuery));
    });
}

// Count by action
$totalLogs = count($logs);
$loginSuccess = count(array_filter($logs, fn($l) => $l['action'] === 'Login Success'));
$failedLogin  = count(array_filter($logs, fn($l) => str_contains(strtolower($l['action']), 'failed')));
$passwordChange = count(array_filter($logs, fn($l) => $l['action'] === 'Password Change'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Security & Logs</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50 font-sans">
<div class="flex min-h-screen">

    <?php include 'sidebar.php'; ?>

    <main class="flex-1 ml-64 p-8">

        <!-- Header -->
        <div class="flex justify-between items-center mb-8">
            <div class="flex items-start gap-4">
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-red-600 to-red-400 text-white flex items-center justify-center shadow-lg">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <div>
                    <h1 class="text-3xl font-extrabold text-gray-900 leading-tight">
                        Security <span class="text-red-600">&amp; Logs</span>
                    </h1>
                    <p class="text-gray-500 text-sm mt-1">
                        <?= $filter === 'password_resets' ? 'Password Reset Activity' : 'All System Activity Logs' ?>
                    </p>
                </div>
            </div>
            <a href="settings.php"
               class="inline-flex items-center gap-2 bg-white border border-gray-200 text-gray-700 px-4 py-2.5 rounded-2xl shadow-sm hover:bg-gray-50 transition font-semibold text-sm">
                <i class="fas fa-arrow-left"></i> Back to Settings
            </a>
        </div>

        <!-- Quick Stats -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
            <div class="bg-white rounded-2xl shadow border border-gray-100 p-5 flex items-center gap-4">
                <div class="w-11 h-11 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-list text-lg"></i>
                </div>
                <div>
                    <div class="text-2xl font-extrabold text-gray-900"><?= $totalLogs ?></div>
                    <div class="text-xs text-gray-500 font-semibold">Total Logs</div>
                </div>
            </div>
            <div class="bg-white rounded-2xl shadow border border-gray-100 p-5 flex items-center gap-4">
                <div class="w-11 h-11 rounded-xl bg-green-100 text-green-600 flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-check-circle text-lg"></i>
                </div>
                <div>
                    <div class="text-2xl font-extrabold text-gray-900"><?= $loginSuccess ?></div>
                    <div class="text-xs text-gray-500 font-semibold">Successful Logins</div>
                </div>
            </div>
            <div class="bg-white rounded-2xl shadow border border-gray-100 p-5 flex items-center gap-4">
                <div class="w-11 h-11 rounded-xl bg-red-100 text-red-600 flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-times-circle text-lg"></i>
                </div>
                <div>
                    <div class="text-2xl font-extrabold text-gray-900"><?= $failedLogin ?></div>
                    <div class="text-xs text-gray-500 font-semibold">Failed Logins</div>
                </div>
            </div>
            <div class="bg-white rounded-2xl shadow border border-gray-100 p-5 flex items-center gap-4">
                <div class="w-11 h-11 rounded-xl bg-yellow-100 text-yellow-600 flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-key text-lg"></i>
                </div>
                <div>
                    <div class="text-2xl font-extrabold text-gray-900"><?= $passwordChange ?></div>
                    <div class="text-xs text-gray-500 font-semibold">Password Changes</div>
                </div>
            </div>
        </div>

        <!-- Filter + Search -->
        <div class="bg-white rounded-2xl shadow border border-gray-100 p-5 mb-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex gap-2">
                    <a href="?filter=all"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl font-bold text-sm transition
                              <?= $filter === 'all' ? 'bg-blue-600 text-white shadow-sm' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' ?>">
                        <i class="fas fa-list"></i> All Activity Logs
                    </a>
                    <a href="?filter=password_resets"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl font-bold text-sm transition
                              <?= $filter === 'password_resets' ? 'bg-blue-600 text-white shadow-sm' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' ?>">
                        <i class="fas fa-key"></i> Password Resets
                    </a>
                </div>

                <form method="GET" class="flex items-center gap-2">
                    <input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>">
                    <div class="relative">
                        <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                        <input type="text" name="search" placeholder="Search user, action, IP..."
                               value="<?= htmlspecialchars($searchQuery) ?>"
                               class="pl-9 pr-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-400 w-64">
                    </div>
                    <button type="submit"
                            class="inline-flex items-center gap-2 px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm rounded-xl transition">
                        Search
                    </button>
                    <?php if ($searchQuery): ?>
                        <a href="?filter=<?= urlencode($filter) ?>"
                           class="px-4 py-2.5 bg-gray-200 hover:bg-gray-300 text-gray-700 font-bold text-sm rounded-xl transition">
                            Clear
                        </a>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <!-- Logs Table -->
        <div class="bg-white rounded-2xl shadow border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 bg-gray-50 flex items-center justify-between">
                <h2 class="font-extrabold text-gray-800">
                    <?= $filter === 'password_resets' ? 'Password Reset Logs' : 'Activity Logs' ?>
                </h2>
                <span class="text-xs font-bold text-gray-500 bg-gray-200 px-3 py-1 rounded-full">
                    <?= $totalLogs ?> records
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-gray-600 uppercase text-xs border-b border-gray-100">
                        <tr>
                            <th class="px-5 py-4 text-left">#</th>
                            <th class="px-5 py-4 text-left">User</th>
                            <th class="px-5 py-4 text-left">Action</th>
                            <th class="px-5 py-4 text-left">IP Address</th>
                            <th class="px-5 py-4 text-left">Timestamp</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <?php if (empty($logs)): ?>
                            <tr>
                                <td colspan="5" class="px-5 py-14 text-center text-gray-400">
                                    <i class="fas fa-shield-alt text-4xl mb-3 block text-gray-300"></i>
                                    No security logs found.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php $i = 1; foreach ($logs as $log): ?>
                                <?php
                                $action = $log['action'] ?? '';
                                $badgeClass = match(true) {
                                    str_contains($action, 'Login Success') => 'bg-green-100 text-green-700 border-green-200',
                                    str_contains(strtolower($action), 'failed') => 'bg-red-100 text-red-700 border-red-200',
                                    str_contains($action, 'Password Change') => 'bg-yellow-100 text-yellow-700 border-yellow-200',
                                    str_contains($action, 'Logout') => 'bg-blue-100 text-blue-700 border-blue-200',
                                    str_contains($action, 'Modified') => 'bg-purple-100 text-purple-700 border-purple-200',
                                    default => 'bg-gray-100 text-gray-700 border-gray-200'
                                };
                                $badgeIcon = match(true) {
                                    str_contains($action, 'Login Success') => 'fa-check-circle',
                                    str_contains(strtolower($action), 'failed') => 'fa-times-circle',
                                    str_contains($action, 'Password Change') => 'fa-key',
                                    str_contains($action, 'Logout') => 'fa-sign-out-alt',
                                    str_contains($action, 'Modified') => 'fa-pen',
                                    default => 'fa-circle-info'
                                };
                                ?>
                                <tr class="hover:bg-gray-50 transition">
                                    <td class="px-5 py-4 text-gray-400 font-bold text-xs"><?= $i++ ?></td>
                                    <td class="px-5 py-4">
                                        <div class="flex items-center gap-3">
                                            <div class="w-8 h-8 rounded-full bg-blue-100 text-blue-700 flex items-center justify-center font-extrabold text-xs flex-shrink-0">
                                                <?= strtoupper(substr($log['username'] ?? '?', 0, 1)) ?>
                                            </div>
                                            <span class="font-bold text-gray-900"><?= htmlspecialchars($log['username'] ?? 'Unknown') ?></span>
                                        </div>
                                    </td>
                                    <td class="px-5 py-4">
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full border text-xs font-extrabold <?= $badgeClass ?>">
                                            <i class="fas <?= $badgeIcon ?>"></i>
                                            <?= htmlspecialchars($action) ?>
                                        </span>
                                    </td>
                                    <td class="px-5 py-4">
                                        <span class="font-mono text-xs bg-gray-100 px-2 py-1 rounded-lg text-gray-700">
                                            <?= htmlspecialchars($log['ip_address'] ?? 'N/A') ?>
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-gray-500 text-xs">
                                        <i class="fas fa-clock mr-1 text-gray-400"></i>
                                        <?= htmlspecialchars($log['timestamp']) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </main>
</div>
</body>
</html>