<?php
require_once 'db.php';

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM departments WHERE id=$id");
    header("Location: manage-departments.php?deleted=1");
    exit;
}
