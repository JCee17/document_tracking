<?php
session_start();
require_once 'db.php'; 

$hash = $_GET['hash'] ?? '';

if (empty($hash)) {
    die("Verification hash is missing.");
}

// 1. Updated Query: Ginagamit ang LEFT JOIN para makuha ang pangalan ng uploader
$stmt = $conn->prepare("
    SELECT d.*, u.full_name as uploader_name, u.department_id as uploader_dept 
    FROM documents d
    LEFT JOIN users u ON d.submitted_by = u.id
    WHERE d.ledger_hash = ?
");
$stmt->execute([$hash]);
$doc = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$doc) {
    // Error view kapag walang nahanap na record
    ?>
   <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <script src="https://cdn.tailwindcss.com"></script>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <title>Verification Failed</title>
    </head>
    <body class="bg-slate-50 flex items-center justify-center min-h-screen p-4">
        <div class="text-center p-12 bg-white rounded-[2rem] shadow-xl border border-red-100 max-w-md">
            <div class="w-20 h-20 bg-red-100 text-red-600 rounded-full flex items-center justify-center mx-auto mb-6">
                <i class="fas fa-exclamation-triangle text-4xl"></i>
            </div>
            <h1 class="text-2xl font-black text-gray-900 mb-2">Blockchain Record Not Found</h1>
            <p class="text-gray-500 mb-8 font-medium text-sm">The hash provided does not exist in our secure ledger. This document might not be registered or the link is broken.</p>
            <a href="dashboard.php" class="block w-full py-4 bg-gray-900 text-white rounded-2xl font-bold hover:bg-black transition">Back to Dashboard</a>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// 2. Simple Integrity Check
$is_tampered = false; 
$file_path = 'uploads/' . $doc['file_path'];
if (file_exists($file_path)) {
    $current_file_hash = hash_file('sha256', $file_path);
    if ($current_file_hash !== $doc['ledger_hash']) {
        $is_tampered = true;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blockchain Verification Portal</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-slate-100 flex items-center justify-center min-h-screen p-4 md:p-10">

    <div class="max-w-3xl w-full bg-white rounded-[2.5rem] shadow-2xl overflow-hidden border border-gray-100">
        
        <div class="<?= $is_tampered ? 'bg-red-600' : 'bg-blue-600' ?> p-8 text-center text-white relative">
            <div class="flex flex-col items-center mb-4">
                <img src="assets/image/pnp-logo-new.png" class="w-24 h-24 object-contain mb-4 drop-shadow-md">
                <h1 class="text-2xl font-black uppercase tracking-widest">PNP Region 4A</h1>
                <p class="text-white/80 text-xs font-bold mt-1">BLOCKCHAIN VERIFICATION SYSTEM</p>
            </div>

            <div class="mt-4 inline-flex items-center gap-2 px-6 py-2 <?= $is_tampered ? 'bg-yellow-400 text-red-900' : 'bg-green-500 text-white' ?> rounded-full font-black text-xs uppercase shadow-lg">
                <i class="fas <?= $is_tampered ? 'fa-circle-xmark' : 'fa-check-circle' ?>"></i>
                <?= $is_tampered ? 'Document Integrity Compromised' : 'Document Officially Verified' ?>
            </div>
        </div>

        <div class="p-8">
            
            <div class="mb-8 p-6 bg-blue-50/50 rounded-3xl border border-blue-100 flex items-center gap-5">
                <div class="w-16 h-16 bg-blue-600 rounded-2xl flex items-center justify-center text-white shadow-lg shadow-blue-200">
                    <i class="fas fa-user-shield text-2xl"></i>
                </div>
                <div>
                    <h3 class="text-[10px] font-black text-blue-600 uppercase tracking-widest mb-1">Document Origin</h3>
                    <p class="text-lg font-black text-gray-900 leading-tight">
                        <?= htmlspecialchars($doc['uploader_name'] ?? 'Authorized Personnel') ?>
                    </p>
                    <p class="text-xs font-bold text-gray-500 uppercase tracking-tighter">
                        <?= htmlspecialchars($doc['uploader_dept'] ?? $doc['department']) ?>
                    </p>
                </div>
                <div class="ml-auto text-right">
                    <p class="text-[9px] font-black text-gray-400 uppercase">Verification Date</p>
                    <p class="text-xs font-bold text-gray-800"><?= date('M d, Y') ?></p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                <div class="space-y-4">
                    <h3 class="text-[10px] font-black text-blue-600 uppercase tracking-widest border-b pb-2">Blockchain Record (Original)</h3>
                    <div>
                        <p class="text-[10px] font-bold text-gray-400 uppercase">Title</p>
                        <p class="font-bold text-gray-800"><?= htmlspecialchars($doc['title']) ?></p>
                    </div>
                    <div>
                        <p class="text-[10px] font-bold text-gray-400 uppercase">Reference No</p>
                        <p class="font-bold text-gray-800"><?= htmlspecialchars($doc['reference_no']) ?></p>
                    </div>
                </div>

                <div class="space-y-4">
                    <h3 class="text-[10px] font-black text-gray-500 uppercase tracking-widest border-b pb-2">Current System Data</h3>
                    <div>
                        <p class="text-[10px] font-bold text-gray-400 uppercase">Verification Status</p>
                        <?php if ($is_tampered): ?>
                            <p class="font-bold text-red-600 animate-pulse"><i class="fas fa-warning"></i> DATA MISMATCH</p>
                        <?php else: ?>
                            <p class="font-bold text-green-600"><i class="fas fa-check-circle"></i> CONSISTENT & LINKED</p>
                        <?php endif; ?>
                    </div>
                    <div>
                        <p class="text-[10px] font-bold text-gray-400 uppercase">Submission Date</p>
                        <p class="font-bold text-gray-800"><?= date('F j, Y', strtotime($doc['created_at'])) ?></p>
                    </div>
                </div>
            </div>

            <div class="bg-gray-50 rounded-2xl p-5 border border-gray-200 mb-8">
                <p class="text-[10px] font-black text-gray-400 uppercase mb-2">Security Transaction Hash (SHA-256 Link)</p>
                <p class="font-mono text-[11px] break-all text-blue-700 leading-relaxed bg-blue-50/50 p-3 rounded-xl border border-blue-100/50">
                    <?= $doc['ledger_hash'] ?>
                </p>
            </div>

            <?php if (!$is_tampered && !empty($doc['file_path'])): ?>
                <div class="mb-8">
                    <h3 class="text-[10px] font-black text-gray-400 uppercase mb-3 flex items-center gap-2">
                        <i class="fas fa-eye"></i> Original Document Preview
                    </h3>
                    <div class="rounded-2xl border-2 border-gray-100 overflow-hidden bg-gray-200 h-[400px]">
                        <iframe src="uploads/<?= htmlspecialchars($doc['file_path']) ?>#toolbar=0" class="w-full h-full"></iframe>
                    </div>
                </div>
            <?php endif; ?>

            <div class="text-center">
                <a href="dashboard.php" class="inline-flex items-center gap-2 px-8 py-3 bg-gray-900 text-white rounded-2xl font-bold hover:bg-black transition shadow-lg text-sm">
                    <i class="fas fa-arrow-left"></i> Return to Secure Dashboard
                </a>
                <p class="mt-4 text-[9px] text-gray-400 font-bold uppercase tracking-widest italic">Immutable Ledger Powered by PNP-ODTS Blockchain v3.0</p>
            </div>
        </div>
    </div>

</body>
</html>