<?php
include 'db.php';

// Create table if not exists
$sql = "CREATE TABLE IF NOT EXISTS admin_prompts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)";

if ($conn->query($sql) === TRUE) {
    echo "Table admin_prompts created successfully.<br>";
} else {
    echo "Error creating table: " . $conn->error . "<br>";
}

// Get admin user_id
$admin_username = "admin";
$stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
$stmt->bind_param("s", $admin_username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $admin = $result->fetch_assoc();
    $user_id = $admin['id'];

    // Check if prompt already exists
    $check = $conn->prepare("SELECT id FROM admin_prompts WHERE user_id = ? AND title = ?");
    $title = "Blockchain Prompt for Your Thesis";
    $check->bind_param("is", $user_id, $title);
    $check->execute();
    $check_result = $check->get_result();

    if ($check_result->num_rows == 0) {
        // Insert the prompt
        $content = "“Generate a blockchain-based document tracking system for PNP Region 4A.
The system should use blockchain technology to securely record, track, and verify the movement of official documents between departments.
Each block should contain details like:

Document ID and Title

Timestamp of the transaction

Sender Department and Receiver Department

Status or Action taken

Previous hash and current hash for integrity

The blockchain should:

Prevent unauthorized tampering or alteration of document records.

Allow verification of document history and authenticity.

Be transparent and secure for auditing purposes.";

        $insert = $conn->prepare("INSERT INTO admin_prompts (user_id, title, content) VALUES (?, ?, ?)");
        $insert->bind_param("iss", $user_id, $title, $content);

        if ($insert->execute()) {
            echo "✅ Prompt added successfully to admin account.<br>";
        } else {
            echo "❌ Error adding prompt: " . $insert->error . "<br>";
        }

        $insert->close();
    } else {
        echo "❌ Prompt already exists for admin.<br>";
    }

    $check->close();
} else {
    echo "❌ Admin user not found.<br>";
}

$stmt->close();
$conn->close();
?>
