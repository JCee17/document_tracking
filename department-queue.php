<?php
session_start();
require_once 'db.php';
require_once __DIR__ . '/lib/blockchain.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Get user's department
$user_id = (int)$_SESSION['user_id'];
$user_department = $_SESSION['department_name'] ?? '';

if (empty($user_department)) {
    $_SESSION['flash_error'] = "Department not assigned.";
    header("Location: dashboard.php");
    exit;
}

// Get all documents pending this department's approval
$stmt = $conn->prepare("
    SELECT d.id, d.title, d.reference_no, d.status, d.created_at,
           GROUP_CONCAT(df.filename SEPARATOR '||') AS filenames
    FROM documents d
    LEFT JOIN document_files df ON d.id = df.document_id
    LEFT JOIN document_department_sequence ds ON d.id = ds.document_id
    WHERE ds.department = ? 
    AND ds.approval_status = 'Pending'
    GROUP BY d.id
    ORDER BY d.created_at DESC
");
$stmt->execute([$user_department]);
$pending_documents = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Department Approval Queue - PNP Document Tracking</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .focus-ring:focus { outline: none; box-shadow: 0 0 0 3px rgba(37,99,235,.25); border-color: rgb(59 130 246); }
        .card-hover { transition: transform .2s ease, box-shadow .2s ease; }
        .card-hover:hover { transform: translateY(-2px); box-shadow: 0 16px 30px -18px rgba(0,0,0,.25); }
        @media (max-width: 768px) {
            .table-responsive { display:block; width:100%; overflow-x:auto; }
            #documentsTable { display:block; width:100%; }
            #documentsTable thead { display:none; }
            #documentsTable tbody tr {
                display:block;
                border:1px solid #e2e8f0;
                border-radius:16px;
                margin-bottom:1rem;
                padding:1rem;
                background:white;
                box-shadow: 0 10px 25px -20px rgba(0,0,0,.25);
            }
            #documentsTable tbody td {
                display:block;
                text-align:left;
                padding:.55rem 0;
                border:none;
            }
            #documentsTable tbody td:before {
                content: attr(data-label) ": ";
                font-weight: 700;
                color: #374151;
                display: inline-block;
                min-width: 130px;
            }
        }
    </style>
</head>

<body class="bg-gray-50 font-sans">
<?php include 'flash-message.php'; ?>

<div class="flex min-h-screen">
    <?php include 'sidebar.php'; ?>

    <main class="flex-1 ml-64 p-6">
        <!-- Header -->
        <div class="mb-8">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div class="flex items-start gap-4">
                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-orange-600 to-orange-500 text-white flex items-center justify-center shadow-lg">
                        <i class="fas fa-inbox"></i>
                    </div>
                    <div>
                        <h1 class="text-3xl font-extrabold text-gray-900 leading-tight">
                            Department <span class="text-orange-600">Approval Queue</span>
                        </h1>
                        <p class="text-gray-600 mt-1">
                            <?= htmlspecialchars($user_department) ?> - Documents pending your approval
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Documents Table -->
        <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
            <div class="p-6 border-b">
                <h2 class="text-xl font-semibold text-gray-800">
                    Pending Documents <span class="text-gray-500 text-sm">(<?= count($pending_documents) ?>)</span>
                </h2>
            </div>

            <div class="overflow-x-auto table-responsive">
                <table class="min-w-full text-left" id="documentsTable">
                    <thead class="bg-gradient-to-r from-gray-50 to-gray-100 text-gray-700 text-sm uppercase">
                        <tr>
                            <th class="px-6 py-4">Title</th>
                            <th class="px-6 py-4">Reference No.</th>
                            <th class="px-6 py-4">Submitted</th>
                            <th class="px-6 py-4">File Hash</th>
                            <th class="px-6 py-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="text-gray-700">
                        <?php if (!empty($pending_documents)): ?>
                            <?php foreach ($pending_documents as $doc): ?>
                                <?php
                                    $doc_id = (int)$doc['id'];
                                    $title = htmlspecialchars($doc['title']);
                                    $ref = htmlspecialchars($doc['reference_no']);
                                    $submitted = date("M d, Y h:i A", strtotime($doc['created_at']));
                                    
                                    // Compute file hash
                                    $filenames = [];
                                    if (!empty($doc['filenames'])) {
                                        $filenames = explode('||', $doc['filenames']);
                                    }
                                    $file_hash = !empty($filenames) ? bt_compute_files_aggregate_hash($filenames) : '';
                                ?>
                                <tr class="border-t hover:bg-gray-50 transition-colors">
                                    <td class="px-6 py-4 font-medium text-gray-900" data-label="Title"><?= $title ?></td>
                                    <td class="px-6 py-4 text-gray-600" data-label="Reference No."><?= $ref ?></td>
                                    <td class="px-6 py-4 text-gray-600" data-label="Submitted"><?= $submitted ?></td>
                                    <td class="px-6 py-4" data-label="File Hash">
                                        <?php if ($file_hash !== ''): ?>
                                            <a href="view-document.php?id=<?= $doc_id ?>&verify_hash=<?= urlencode($file_hash) ?>"
                                               class="text-blue-600 hover:text-blue-800 font-semibold break-words"
                                               title="Click to verify this document is authentic">
                                                <?= htmlspecialchars(substr($file_hash, 0, 20)) ?>...
                                            </a>
                                            <div class="text-[11px] text-gray-500 mt-1">Click to verify</div>
                                        <?php else: ?>
                                            <span class="text-gray-400 text-sm">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4" data-label="Actions">
                                        <a href="view-document.php?id=<?= $doc_id ?>"
                                           class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold transition">
                                            <i class="fas fa-eye"></i>
                                            Review
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center py-12 text-gray-500">
                                    <i class="fas fa-check-circle text-4xl text-gray-300 mb-3"></i>
                                    <div class="text-lg font-semibold">No pending documents</div>
                                    <div class="text-sm">All documents for your department have been approved.</div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </main>
</div>

</body>
</html>
