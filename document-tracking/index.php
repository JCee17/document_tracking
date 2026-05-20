<?php include("config.php"); ?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Document Tracking System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="container py-4">

    <h2 class="mb-4">📄 Document Tracking System</h2>

    <!-- Upload Form -->
    <form action="upload.php" method="post" enctype="multipart/form-data" class="mb-4">
        <div class="input-group">
            <input type="file" name="file" class="form-control" required>
            <button type="submit" class="btn btn-primary">Upload</button>
        </div>
    </form>

    <!-- Documents Table -->
    <table class="table table-bordered">
        <thead class="table-dark">
            <tr>
                <th>ID</th>
                <th>Filename</th>
                <th>Status</th>
                <th>Uploaded At</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $result = $conn->query("SELECT * FROM documents ORDER BY uploaded_at DESC");
            while ($row = $result->fetch_assoc()):
            ?>
            <tr>
                <td><?= $row['id'] ?></td>
                <td><a href="uploads/<?= $row['filename'] ?>" download><?= $row['filename'] ?></a></td>
                <td><?= $row['status'] ?></td>
                <td><?= $row['uploaded_at'] ?></td>
                <td>
                    <a href="update.php?id=<?= $row['id'] ?>&status=Pending" class="btn btn-sm btn-warning">Pending</a>
                    <a href="update.php?id=<?= $row['id'] ?>&status=Reviewed" class="btn btn-sm btn-info">Reviewed</a>
                    <a href="update.php?id=<?= $row['id'] ?>&status=Approved" class="btn btn-sm btn-success">Approved</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

</body>
</html>
