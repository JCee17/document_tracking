<?php include 'db.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>User Registration</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css">
</head>
<body class="bg-gray-100 flex items-center justify-center h-screen">

<div class="w-full max-w-md bg-white p-6 rounded-lg shadow-md">
    <h2 class="text-2xl font-bold mb-4 text-center">Register</h2>

    <!-- This form is deprecated. Please use register.php for new user registration -->

    <form method="POST" action="register.php" class="space-y-4">
        <input type="text" name="fullname" placeholder="Full Name" class="w-full p-2 border rounded" required>
        <input type="text" name="department" placeholder="Department" class="w-full p-2 border rounded" required>
        <input type="text" name="username" placeholder="Username" class="w-full p-2 border rounded" required>
        <input type="email" name="email" placeholder="Email" class="w-full p-2 border rounded" required>
        <input type="password" name="password" placeholder="Password" class="w-full p-2 border rounded" required>

        <button type="submit" class="w-full bg-blue-600 text-white p-2 rounded hover:bg-blue-700">Register</button>
    </form>

    <!-- Login button -->
    <div class="mt-4 text-center">
        <a href="login.php" class="inline-block bg-gray-600 text-white px-4 py-2 rounded hover:bg-gray-700">Go to Login</a>
    </div>
</div>

</body>
</html>
