<?php
session_start();
require_once 'db.php';

// Check if logged-in user is admin
if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
    header("Location: dashboard.php");
    exit;
}

// Fetch prompts for the current user
$user_id = $_SESSION['user_id'];
$prompts = $conn->prepare("SELECT * FROM admin_prompts WHERE user_id = ? ORDER BY created_at DESC");
$prompts->bind_param("i", $user_id);
$prompts->execute();
$result = $prompts->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thesis Prompts - PNP Region 4A</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100 font-sans">
    <div class="flex">
        <!-- Include Sidebar -->
        <?php include 'sidebar.php'; ?>

        <!-- Main Content -->
        <main class="flex-1 ml-64 p-6">
            <h1 class="text-2xl font-bold text-gray-800 mb-6">Thesis Prompts</h1>

            <?php if ($result->num_rows > 0): ?>
                <?php while ($prompt = $result->fetch_assoc()): ?>
                    <div class="bg-white shadow rounded-xl p-5 mb-6">
                        <h2 class="text-lg font-semibold mb-3"><?php echo htmlspecialchars($prompt['title']); ?></h2>
                        <p class="text-gray-700 whitespace-pre-wrap"><?php echo htmlspecialchars($prompt['content']); ?></p>
                        <p class="text-sm text-gray-500 mt-3">Created: <?php echo date("M d, Y h:i A", strtotime($prompt['created_at'])); ?></p>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p class="text-gray-600">No prompts found.</p>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>

<?php
$prompts->close();
$conn->close();
?>
