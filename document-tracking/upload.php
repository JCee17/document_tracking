<?php
include("config.php");

$targetDir = "uploads/";
if (!is_dir($targetDir)) {
    mkdir($targetDir, 0777, true);
}

if (isset($_FILES["file"])) {
    $fileName = basename($_FILES["file"]["name"]);
    $targetFile = $targetDir . $fileName;

    if (move_uploaded_file($_FILES["file"]["tmp_name"], $targetFile)) {
        $stmt = $conn->prepare("INSERT INTO documents (filename) VALUES (?)");
        $stmt->bind_param("s", $fileName);
        $stmt->execute();
        $stmt->close();
    }
}
header("Location: index.php");
exit();
?>
