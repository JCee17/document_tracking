<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
    header("Location: dashboard.php");
    exit;
}

// Quick stats
$total_users = $conn->query("SELECT COUNT(*) FROM users")->fetchColumn();
$total_departments = $conn->query("SELECT COUNT(*) FROM departments")->fetchColumn();
$total_documents = $conn->query("SELECT COUNT(*) FROM documents")->fetchColumn();
$pending_users = $conn->query("SELECT COUNT(*) FROM users WHERE status = 'pending'")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Settings - PNP Region 4A</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50 font-sans">
    <div class="flex min-h-screen">
        <?php include 'sidebar.php'; ?>

        <main class="flex-1 ml-64 p-8">

            <!-- Header -->
            <div class="mb-8">
                <div class="flex items-start gap-4">
                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-blue-700 to-blue-500 text-white flex items-center justify-center shadow-lg">
                        <i class="fas fa-cog"></i>
                    </div>
                    <div>
                        <h1 class="text-3xl font-extrabold text-gray-900 leading-tight">
                            Admin <span class="text-blue-700">Settings</span>
                        </h1>
                        <p class="text-gray-500 text-sm mt-1">Manage system configuration and user access.</p>
                    </div>
                </div>
            </div>

            <!-- Quick Stats -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
                <div class="bg-white rounded-2xl shadow border border-gray-100 p-5 flex items-center gap-4">
                    <div class="w-11 h-11 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center flex-shrink-0">
                        <i class="fas fa-users text-lg"></i>
                    </div>
                    <div>
                        <div class="text-2xl font-extrabold text-gray-900"><?= $total_users ?></div>
                        <div class="text-xs text-gray-500 font-semibold">Total Users</div>
                    </div>
                </div>
                <div class="bg-white rounded-2xl shadow border border-gray-100 p-5 flex items-center gap-4">
                    <div class="w-11 h-11 rounded-xl bg-green-100 text-green-600 flex items-center justify-center flex-shrink-0">
                        <i class="fas fa-building text-lg"></i>
                    </div>
                    <div>
                        <div class="text-2xl font-extrabold text-gray-900"><?= $total_departments ?></div>
                        <div class="text-xs text-gray-500 font-semibold">Departments</div>
                    </div>
                </div>
                <div class="bg-white rounded-2xl shadow border border-gray-100 p-5 flex items-center gap-4">
                    <div class="w-11 h-11 rounded-xl bg-purple-100 text-purple-600 flex items-center justify-center flex-shrink-0">
                        <i class="fas fa-file-alt text-lg"></i>
                    </div>
                    <div>
                        <div class="text-2xl font-extrabold text-gray-900"><?= $total_documents ?></div>
                        <div class="text-xs text-gray-500 font-semibold">Documents</div>
                    </div>
                </div>
                <div class="bg-white rounded-2xl shadow border border-gray-100 p-5 flex items-center gap-4">
                    <div class="w-11 h-11 rounded-xl bg-yellow-100 text-yellow-600 flex items-center justify-center flex-shrink-0">
                        <i class="fas fa-clock text-lg"></i>
                    </div>
                    <div>
                        <div class="text-2xl font-extrabold text-gray-900"><?= $pending_users ?></div>
                        <div class="text-xs text-gray-500 font-semibold">Pending Users</div>
                    </div>
                </div>
            </div>

            <!-- Settings Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">

                <!-- User Management -->
                <div class="bg-white rounded-2xl shadow border border-gray-100 p-6 hover:shadow-lg transition group">
                    <div class="flex items-center gap-4 mb-4">
                        <div class="w-12 h-12 rounded-2xl bg-blue-100 text-blue-600 flex items-center justify-center group-hover:bg-blue-600 group-hover:text-white transition">
                            <i class="fas fa-users text-xl"></i>
                        </div>
                        <div>
                            <h2 class="text-lg font-extrabold text-gray-900">User Management</h2>
                            <p class="text-xs text-gray-400 font-semibold"><?= $total_users ?> users total</p>
                        </div>
                    </div>
                    <p class="text-gray-500 text-sm mb-5">
                        Add, edit, enable/disable, and manage system users and their roles.
                    </p>
                    <a href="manage-users.php"
                       class="inline-flex items-center gap-2 px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold rounded-xl transition shadow-sm">
                        <i class="fas fa-arrow-right"></i> Manage Users
                    </a>
                </div>

                <!-- Department Management -->
                <div class="bg-white rounded-2xl shadow border border-gray-100 p-6 hover:shadow-lg transition group">
                    <div class="flex items-center gap-4 mb-4">
                        <div class="w-12 h-12 rounded-2xl bg-green-100 text-green-600 flex items-center justify-center group-hover:bg-green-600 group-hover:text-white transition">
                            <i class="fas fa-building text-xl"></i>
                        </div>
                        <div>
                            <h2 class="text-lg font-extrabold text-gray-900">Department Management</h2>
                            <p class="text-xs text-gray-400 font-semibold"><?= $total_departments ?> departments total</p>
                        </div>
                    </div>
                    <p class="text-gray-500 text-sm mb-5">
                        Configure departments and assign responsible personnel for document routing.
                    </p>
                    <a href="manage-departments.php"
                       class="inline-flex items-center gap-2 px-4 py-2.5 bg-green-600 hover:bg-green-700 text-white text-sm font-bold rounded-xl transition shadow-sm">
                        <i class="fas fa-arrow-right"></i> Manage Departments
                    </a>
                </div>

                <!-- Document Settings -->
                <div class="bg-white rounded-2xl shadow border border-gray-100 p-6 hover:shadow-lg transition group">
                    <div class="flex items-center gap-4 mb-4">
                        <div class="w-12 h-12 rounded-2xl bg-purple-100 text-purple-600 flex items-center justify-center group-hover:bg-purple-600 group-hover:text-white transition">
                            <i class="fas fa-file-alt text-xl"></i>
                        </div>
                        <div>
                            <h2 class="text-lg font-extrabold text-gray-900">Document Settings</h2>
                            <p class="text-xs text-gray-400 font-semibold"><?= $total_documents ?> documents total</p>
                        </div>
                    </div>
                    <p class="text-gray-500 text-sm mb-5">
                        Set priority levels, statuses, and reference number formats for documents.
                    </p>
                    <a href="document-settings.php"
                       class="inline-flex items-center gap-2 px-4 py-2.5 bg-purple-600 hover:bg-purple-700 text-white text-sm font-bold rounded-xl transition shadow-sm">
                        <i class="fas fa-arrow-right"></i> Configure
                    </a>
                </div>

                <!-- Reports & Analytics -->
                <div class="bg-white rounded-2xl shadow border border-gray-100 p-6 hover:shadow-lg transition group">
                    <div class="flex items-center gap-4 mb-4">
                        <div class="w-12 h-12 rounded-2xl bg-yellow-100 text-yellow-600 flex items-center justify-center group-hover:bg-yellow-500 group-hover:text-white transition">
                            <i class="fas fa-chart-bar text-xl"></i>
                        </div>
                        <div>
                            <h2 class="text-lg font-extrabold text-gray-900">Reports & Analytics</h2>
                            <p class="text-xs text-gray-400 font-semibold">Document tracking overview</p>
                        </div>
                    </div>
                    <p class="text-gray-500 text-sm mb-5">
                        View document trends, pending items, completed, and export data reports.
                    </p>
                    <a href="reports.php"
                       class="inline-flex items-center gap-2 px-4 py-2.5 bg-yellow-500 hover:bg-yellow-600 text-white text-sm font-bold rounded-xl transition shadow-sm">
                        <i class="fas fa-arrow-right"></i> View Reports
                    </a>
                </div>

                <!-- Notifications -->
                <div class="bg-white rounded-2xl shadow border border-gray-100 p-6 hover:shadow-lg transition group">
                    <div class="flex items-center gap-4 mb-4">
                        <div class="w-12 h-12 rounded-2xl bg-orange-100 text-orange-600 flex items-center justify-center group-hover:bg-orange-500 group-hover:text-white transition">
                            <i class="fas fa-bell text-xl"></i>
                        </div>
                        <div>
                            <h2 class="text-lg font-extrabold text-gray-900">Notifications</h2>
                            <p class="text-xs text-gray-400 font-semibold">Email alerts & updates</p>
                        </div>
                    </div>
                    <p class="text-gray-500 text-sm mb-5">
                        Configure email alerts for document approvals, rejections, and releases.
                    </p>
                    <a href="notifications.php"
                       class="inline-flex items-center gap-2 px-4 py-2.5 bg-orange-500 hover:bg-orange-600 text-white text-sm font-bold rounded-xl transition shadow-sm">
                        <i class="fas fa-arrow-right"></i> Manage Notifications
                    </a>
                </div>

                <!-- Security & Logs -->
                <div class="bg-white rounded-2xl shadow border border-gray-100 p-6 hover:shadow-lg transition group">
                    <div class="flex items-center gap-4 mb-4">
                        <div class="w-12 h-12 rounded-2xl bg-red-100 text-red-600 flex items-center justify-center group-hover:bg-red-600 group-hover:text-white transition">
                            <i class="fas fa-shield-alt text-xl"></i>
                        </div>
                        <div>
                            <h2 class="text-lg font-extrabold text-gray-900">Security & Logs</h2>
                            <p class="text-xs text-gray-400 font-semibold">Activity monitoring</p>
                        </div>
                    </div>
                    <p class="text-gray-500 text-sm mb-5">
                        Monitor activity logs, reset passwords, and review security events.
                    </p>
                    <a href="security-logs.php"
                       class="inline-flex items-center gap-2 px-4 py-2.5 bg-red-600 hover:bg-red-700 text-white text-sm font-bold rounded-xl transition shadow-sm">
                        <i class="fas fa-arrow-right"></i> View Logs
                    </a>
                </div>

            </div>
        </main>
    </div>
</body>
</html>