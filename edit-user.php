<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'db.php';
require_once __DIR__ . '/lib/passwords.php';
require_once __DIR__ . '/lib/PHPMailer/verification_mailer.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: manage-users.php");
    exit;
}

$id = intval($_GET['id']);

// Fetch user data
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    $_SESSION['flash_error'] = "❌ User not found.";
    header("Location: manage-users.php");
    exit;
}

// Fetch departments for the dropdown
$departments = $conn->query("SELECT id, name FROM departments ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username   = trim($_POST['username']);
    $role       = trim($_POST['role']);
    $status     = trim($_POST['status']);
    $department = intval($_POST['department_id']);
    $password   = trim($_POST['password']);

    if ($username !== '' && $department > 0) {
        try {
            if (!empty($password)) {
                $hashedPassword = password_hash_strong($password);
                $stmt = $conn->prepare("UPDATE users SET username = ?, password = ?, role = ?, status = ?, department_id = ? WHERE id = ?");
                $stmt->execute([$username, $hashedPassword, $role, $status, $department, $id]);
            } else {
                $stmt = $conn->prepare("UPDATE users SET username = ?, role = ?, status = ?, department_id = ? WHERE id = ?");
                $stmt->execute([$username, $role, $status, $department, $id]);
            }

            // ← SEND APPROVAL EMAIL kung na-change to active from pending
            if ($status === 'active' && $user['status'] === 'pending') {
                sendApprovalEmail($user['email'], $user['full_name'] ?? $user['username']);
            }

            $_SESSION['flash_success'] = "✅ Changes saved successfully!";
            header("Location: edit-user.php?id=" . $id);
            exit;
        } catch (Exception $e) {
            $_SESSION['flash_error'] = "❌ Error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit User Account</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background-color: #3b82f6;
        }
        .form-container {
            background-color: #f8fafc;
            border-radius: 1.5rem;
        }
        .input-icon {
            color: #94a3b8;
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">

    <div class="w-full max-w-xl">
        <div class="mb-4 text-right">
            <a href="manage-users.php" class="text-white text-sm hover:underline">
                <i class="fa-solid fa-arrow-left mr-1"></i> Back to Manage Users
            </a>
        </div>

        <div class="form-container shadow-2xl p-8 md:p-12">
            <div class="text-center mb-8">
                <h1 class="text-2xl font-extrabold text-gray-800">Edit User Account</h1>
                <p class="text-gray-500 text-sm mt-1">Update information for <span class="text-blue-600 font-semibold"><?= htmlspecialchars($user['full_name'] ?? $user['username']) ?></span></p>
            </div>

            <?php if (isset($_SESSION['flash_success'])): ?>
                <div class="bg-green-100 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-6 text-sm">
                    <?= $_SESSION['flash_success']; unset($_SESSION['flash_success']); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['flash_error'])): ?>
                <div class="bg-red-100 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-6 text-sm">
                    <?= $_SESSION['flash_error']; unset($_SESSION['flash_error']); ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-6">
                
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Username</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-4 flex items-center input-icon">
                            <i class="fa-solid fa-user text-xs"></i>
                        </span>
                        <input type="text" name="username" value="<?= htmlspecialchars($user['username']) ?>" required
                               class="block w-full pl-11 pr-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-400 focus:border-transparent outline-none transition text-gray-700">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Email Address</label>
                    <div class="relative">
                        <input type="text" value="<?= htmlspecialchars($user['email']) ?>" readonly
                               class="block w-full px-4 py-3 bg-gray-100 border border-gray-200 rounded-xl text-gray-400 cursor-not-allowed">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">New Password (Optional)</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-4 flex items-center input-icon">
                            <i class="fa-solid fa-lock text-xs"></i>
                        </span>
                        <input type="password" name="password" placeholder="Leave blank to keep current"
                               class="block w-full pl-11 pr-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-400 focus:border-transparent outline-none transition">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Department</label>
                        <select name="department_id" class="block w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-400 outline-none transition text-gray-700">
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?= $dept['id'] ?>" <?= ($dept['id'] == $user['department_id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($dept['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Role</label>
                        <select name="role" class="block w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-400 outline-none transition text-gray-700">
                            <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                            <option value="officer" <?= $user['role'] === 'officer' ? 'selected' : '' ?>>Officer</option>
                            <option value="staff" <?= $user['role'] === 'staff' ? 'selected' : '' ?>>Staff</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Account Status</label>
                    <select name="status" class="block w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-400 outline-none transition text-gray-700">
                        <option value="pending" <?= $user['status'] === 'pending' ? 'selected' : '' ?>>Pending Approval</option>
                        <option value="active" <?= $user['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= $user['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>

                <div class="pt-4">
                    <button type="submit" 
                            class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-4 rounded-xl shadow-lg transition-all transform hover:-translate-y-1 flex items-center justify-center">
                        <i class="fa-solid fa-floppy-disk mr-2"></i> Save Changes
                    </button>
                </div>
            </form>
            
            <p class="text-center text-gray-400 text-[10px] mt-8 uppercase tracking-widest">
                PNP Region 4A - Internal Management System &copy; 2026
            </p>
        </div>
    </div>

</body>
</html>