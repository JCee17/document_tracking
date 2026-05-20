<?php
session_start();
require_once 'db.php'; // Siguraduhin na tama ang path ng db connection mo

$hash = $_GET['hash'] ?? '';

// Kunin ang data sa blockchain_ledger base sa hash
$stmt = $conn->prepare("SELECT * FROM blockchain_ledger WHERE hash_ref = ?");
$stmt->execute([$hash]);
$receipt = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$receipt) {
    die("<h1 style='text-align:center; padding-top:100px;'>Error: Blockchain Record Not Found.</h1>");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Blockchain Digital Receipt</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100 p-6 md:p-12">
    <div class="max-w-3xl mx-auto bg-white shadow-2xl rounded-3xl overflow-hidden border-t-[12px] border-blue-700">
        <div class="p-8 text-center">
            <img src="pnp_logo.png" class="w-20 mx-auto mb-4"> <h1 class="text-2xl font-black text-gray-900">PNP REGION 4A</h1>
            <p class="text-blue-600 font-bold tracking-widest text-sm uppercase">Blockchain Verification Portal</p>
            
            <div class="my-6 py-3 bg-green-100 text-green-800 rounded-2xl font-bold inline-flex items-center px-8 border border-green-200">
                <i class="fas fa-check-circle mr-2"></i> DOCUMENT OFFICIALLY VERIFIED
            </div>

            <div class="text-left space-y-4 bg-gray-50 p-6 rounded-2xl border border-gray-200">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <p class="text-xs text-gray-500 uppercase font-bold">Original Title</p>
                        <p class="text-gray-900 font-semibold"><?= htmlspecialchars($receipt['original_title']) ?></p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500 uppercase font-bold">Reference Number</p>
                        <p class="text-gray-900 font-semibold"><?= htmlspecialchars($receipt['ref_no']) ?></p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500 uppercase font-bold">Origin Department</p>
                        <p class="text-gray-900 font-semibold"><?= htmlspecialchars($receipt['department']) ?></p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500 uppercase font-bold">Date Anchored</p>
                        <p class="text-gray-900 font-semibold"><?= date("F d, Y h:i A", strtotime($receipt['created_at'])) ?></p>
                    </div>
                </div>
                <hr class="border-gray-200">
                <div>
                    <p class="text-xs text-gray-500 uppercase font-bold">Blockchain Transaction Hash</p>
                    <p class="text-[11px] font-mono text-gray-600 break-all leading-relaxed"><?= $receipt['hash_ref'] ?></p>
                </div>
            </div>

            <div class="mt-8">
                <p class="text-sm font-bold text-gray-700 mb-3 text-left">
                    <i class="fas fa-eye mr-1"></i> Original Document Preview:
                </p>
                <iframe src="uploads/<?= $receipt['file_path'] ?>" width="100%" height="450px" class="rounded-2xl border border-gray-200 shadow-sm"></iframe>
            </div>

            <p class="mt-8 text-[10px] text-gray-400 uppercase tracking-widest text-center leading-tight">
                This document is secured by SHA-256 Cryptographic Hashing.<br>
                Any changes to the source file will result in a hash mismatch and invalidation.
            </p>
        </div>
    </div>
</body>
</html>