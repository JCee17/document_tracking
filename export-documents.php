<?php
// export-documents.php  (NO TCPDF VERSION)
// - excel: downloads .xls (tab-separated)
// - pdf: opens printable HTML page (user saves as PDF via browser print dialog)

session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
  header("Location: login.php");
  exit;
}

$format = strtolower($_GET['format'] ?? 'excel');
$search = trim($_GET['search'] ?? '');
$like = "%{$search}%";

// Pull rows
$stmt = $conn->prepare("
  SELECT 
    reference_no,
    title,
    COALESCE(department, '') AS department,
    priority,
    status,
    DATE_FORMAT(updated_at, '%b %d, %Y %h:%i %p') AS last_updated
  FROM documents
  WHERE reference_no LIKE ? OR title LIKE ?
  ORDER BY updated_at DESC
");
$stmt->execute([$like, $like]);
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);
$stmt->closeCursor();

if ($format === 'excel') {
  header("Content-Type: application/vnd.ms-excel; charset=utf-8");
  header("Content-Disposition: attachment; filename=tracked_documents.xls");

  echo "Reference No\tTitle\tDepartment\tPriority\tStatus\tLast Updated\n";
  foreach ($data as $row) {
    // replace tabs/newlines para di masira layout
    $safe = function($v) {
      $v = (string)$v;
      $v = str_replace(["\t", "\r", "\n"], " ", $v);
      return $v;
    };

    echo
      $safe($row['reference_no']) . "\t" .
      $safe($row['title']) . "\t" .
      $safe($row['department']) . "\t" .
      $safe($row['priority']) . "\t" .
      $safe($row['status']) . "\t" .
      $safe($row['last_updated']) . "\n";
  }
  exit;
}

if ($format === 'pdf') {
  // Printable HTML (user saves as PDF)
  header("Content-Type: text/html; charset=utf-8");

  $escapedSearch = htmlspecialchars($search);
  $now = date("M d, Y h:i A");

  ?>
  <!DOCTYPE html>
  <html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Tracked Documents (Printable)</title>
    <style>
      body { font-family: Arial, sans-serif; color: #111; margin: 18px; }
      .topbar { display:flex; justify-content:space-between; align-items:flex-end; gap:16px; margin-bottom: 14px; }
      h1 { margin: 0; font-size: 18px; }
      .meta { font-size: 12px; color: #444; }
      .actions { display:flex; gap: 8px; }
      .btn {
        border: 1px solid #111;
        padding: 8px 10px;
        font-size: 12px;
        border-radius: 8px;
        background: #fff;
        cursor: pointer;
      }
      .btn.primary { background:#111; color:#fff; }
      .hint { font-size: 12px; color: #555; margin: 8px 0 14px; }
      table { width: 100%; border-collapse: collapse; }
      th, td { border: 1px solid #ddd; padding: 8px; font-size: 12px; vertical-align: top; }
      th { background: #f3f4f6; text-align: left; }
      .badge { padding: 2px 8px; border-radius: 999px; font-weight: 700; font-size: 11px; display: inline-block; }
      .b-green { background:#dcfce7; color:#14532d; }
      .b-red { background:#fee2e2; color:#7f1d1d; }
      .b-yellow { background:#fef9c3; color:#713f12; }
      .b-amber { background:#ffedd5; color:#7c2d12; }
      .b-blue { background:#dbeafe; color:#1e3a8a; }
      .b-gray { background:#f3f4f6; color:#374151; }

      @media print {
        .actions, .hint { display: none; }
        body { margin: 0; }
        .topbar { margin-bottom: 8px; }
      }
    </style>
  </head>
  <body>
    <div class="topbar">
      <div>
        <h1>PNP Region 4A — Tracked Documents</h1>
        <div class="meta">Generated: <?= htmlspecialchars($now) ?> | Search: <b><?= $escapedSearch !== '' ? $escapedSearch : '—' ?></b></div>
      </div>

      <div class="actions">
        <button class="btn" onclick="window.close()">Close</button>
        <button class="btn primary" onclick="window.print()">Print / Save as PDF</button>
      </div>
    </div>

    <div class="hint">
      Tip: Click <b>Print / Save as PDF</b>, then select <b>Save as PDF</b> sa printer options.
    </div>

    <table>
      <thead>
        <tr>
          <th style="width: 14%;">Reference No</th>
          <th style="width: 28%;">Title</th>
          <th style="width: 16%;">Department</th>
          <th style="width: 10%;">Priority</th>
          <th style="width: 14%;">Status</th>
          <th style="width: 18%;">Last Updated</th>
        </tr>
      </thead>
      <tbody>
      <?php if (empty($data)): ?>
        <tr>
          <td colspan="6" style="text-align:center; padding: 18px; color:#555;">No results.</td>
        </tr>
      <?php else: ?>
        <?php foreach ($data as $row): ?>
          <?php
            $status = (string)$row['status'];
            $badge = "b-gray";
            if ($status === "Approved") $badge = "b-green";
            else if ($status === "Rejected") $badge = "b-red";
            else if ($status === "Pending Department Approval") $badge = "b-yellow";
            else if ($status === "Pending Admin Approval") $badge = "b-amber";
            else if ($status === "Released") $badge = "b-blue";
          ?>
          <tr>
            <td><?= htmlspecialchars($row['reference_no']) ?></td>
            <td><?= htmlspecialchars($row['title']) ?></td>
            <td><?= htmlspecialchars($row['department']) ?></td>
            <td><?= htmlspecialchars($row['priority']) ?></td>
            <td><span class="badge <?= $badge ?>"><?= htmlspecialchars($status) ?></span></td>
            <td><?= htmlspecialchars($row['last_updated']) ?></td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
      </tbody>
    </table>

    <script>
      // optional auto-open print dialog
      // window.onload = () => window.print();
    </script>
  </body>
  </html>
  <?php
  exit;
}

http_response_code(400);
echo "Invalid export format.";
