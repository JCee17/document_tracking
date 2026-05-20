<?php
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['type'];
    $value = trim($_POST['value']);
    $stmt = $conn->prepare("INSERT INTO document_settings (type, value) VALUES (?, ?)");
    $stmt->bind_param("ss", $type, $value);
    $stmt->execute();
    header("Location: document-settings.php?success=1");
    exit;
}

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM document_settings WHERE id=$id");
    header("Location: document-settings.php?deleted=1");
    exit;
}
