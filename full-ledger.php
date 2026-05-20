<?php
/**
 * full-ledger.php — TRUE BLOCKCHAIN EXPLORER
 * Shows each block, verifies chain integrity, flags tampered blocks
 * Department-based access control: ALL users (including admin) only see their own department's blocks
 *
 * FIX 1: Timestamp normalized via date('Y-m-d H:i:s', strtotime(...)) before hashing.
 * FIX 2: Clicking the current hash opens the uploaded file in a modal viewer.
 *         Change 'file_path' below to match your actual column name if different.
 *         Common alternatives: 'file_url', 'document_path', 'attachment', 'filepath'
 */
if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'db.php';

$dashboard_link = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin')
                  ? "admin_dashboard.php" : "dashboard.php";

// ── DEPARTMENT ACCESS CONTROL ─────────────────────────────────────────────────
$role      = $_SESSION['role']            ?? 'user';
$user_dept = $_SESSION['department_name'] ?? '';

$stmt = $conn->prepare(
    "SELECT * FROM blockchain_ledger
     WHERE department = ?
     ORDER BY id ASC"
);
$stmt->execute([$user_dept]);
$trail = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($trail)) {
    echo "<!DOCTYPE html>
    <html lang='en'>
    <head>
      <meta charset='UTF-8'>
      <title>Blockchain Explorer | PNP Secured Ledger</title>
      <script src='https://cdn.tailwindcss.com'></script>
      <link rel='stylesheet' href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css'>
      <link href='https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;700;900&display=swap' rel='stylesheet'>
      <style>body { font-family: 'Plus Jakarta Sans', sans-serif; }</style>
    </head>
    <body class='bg-slate-50 min-h-screen flex items-center justify-center'>
      <div class='text-center p-10'>
        <div class='w-20 h-20 rounded-3xl bg-slate-100 flex items-center justify-center mx-auto mb-5'>
          <i class='fas fa-inbox text-3xl text-slate-400'></i>
        </div>
        <h1 class='text-2xl font-black text-slate-800 mb-2'>No Records Found</h1>
        <p class='text-slate-500 mb-6'>
          No documents found for <strong>" . htmlspecialchars($user_dept ?: 'your department') . "</strong>.
        </p>
        <a href='" . $dashboard_link . "'
           class='inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white font-bold px-6 py-3 rounded-2xl transition'>
          <i class='fas fa-arrow-left'></i> Back to Dashboard
        </a>
      </div>
    </body>
    </html>";
    exit;
}

// ── TRUE BLOCKCHAIN VERIFICATION ─────────────────────────────────────────────
foreach ($trail as $i => &$node) {
    $node['tampered']      = false;
    $node['prev_broken']   = false;
    $node['is_genesis']    = ($i === 0);
    $node['recomputed_ok'] = true;

    $stored_prev = $node['previous_hash'] ?? str_repeat('0', 64);

    // Check 1: Previous hash linkage
    if ($i > 0) {
        $expected_prev = $trail[$i - 1]['hash_ref'];
        if ($stored_prev !== $expected_prev) {
            $node['prev_broken'] = true;
            $node['tampered']    = true;
        }
    }

    // Normalize timestamp — must match format used in submit-document.php
    $stored_timestamp = !empty($node['created_at'])
        ? date('Y-m-d H:i:s', strtotime($node['created_at']))
        : '';

    // Check 2: Recompute current_hash
    $recomputed_current_hash = hash('sha256',
        ($node['title']       ?? '') .
        ($node['department']  ?? '') .
        ($node['description'] ?? '') .
        ($node['priority']    ?? '') .
        $stored_timestamp .
        $stored_prev
    );

    // Check 3: Recompute hash_ref
    $recomputed_hash_ref = hash('sha256',
        ($node['reference_no'] ?? '') .
        $recomputed_current_hash .
        $stored_prev
    );

    if (($node['current_hash'] ?? '') !== $recomputed_current_hash) {
        $node['recomputed_ok'] = false;
        $node['tampered']      = true;
    }

    if (($node['hash_ref'] ?? '') !== $recomputed_hash_ref) {
        $node['recomputed_ok'] = false;
        $node['tampered']      = true;
    }
}
unset($node);

// Reverse for display (newest first)
$display_trail = array_reverse($trail);

// Selected hash highlight
$selected_hash  = trim($_GET['hash_ref'] ?? '');
$selected_found = false;
if ($selected_hash !== '') {
    foreach ($display_trail as $node) {
        if (!empty($node['hash_ref']) && hash_equals($node['hash_ref'], $selected_hash)) {
            $selected_found = true;
            break;
        }
    }
}

// Overall chain status
$total_blocks   = count($trail);
$tampered_count = count(array_filter($trail, fn($n) => $n['tampered']));
$chain_intact   = $tampered_count === 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Blockchain Explorer | PNP Secured Ledger</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;700;900&family=JetBrains+Mono:wght@400;700&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Plus Jakarta Sans', sans-serif; }
    code, .mono { font-family: 'JetBrains Mono', monospace; }
    .block-card { transition: transform 0.2s, box-shadow 0.2s; }
    .block-card:hover { transform: translateY(-2px); box-shadow: 0 20px 60px -15px rgba(0,0,0,0.15); }
    .hash-text { font-size: 0.7rem; word-break: break-all; }
    .pulse-green { animation: pulseGreen 2s infinite; }
    @keyframes pulseGreen { 0%,100%{opacity:1} 50%{opacity:0.6} }
    .tamper-glow { box-shadow: 0 0 0 3px rgba(239,68,68,0.3), 0 20px 60px -15px rgba(239,68,68,0.2); }
    .valid-glow  { box-shadow: 0 0 0 2px rgba(34,197,94,0.2), 0 20px 60px -15px rgba(0,0,0,0.08); }
    .chain-line {
      width: 2px;
      background: linear-gradient(to bottom, #22c55e, #16a34a);
      margin: 0 auto;
      height: 40px;
    }
    .chain-line.broken { background: linear-gradient(to bottom, #ef4444, #dc2626); }

    /* Clickable hash box */
    .hash-box-clickable {
      cursor: pointer;
      transition: background 0.15s, border-color 0.15s, box-shadow 0.15s;
    }
    .hash-box-clickable:hover {
      background: rgba(219,234,254,0.9) !important;
      border-color: #93c5fd !important;
      box-shadow: 0 0 0 3px rgba(147,197,253,0.3);
    }
    .view-file-hint {
      opacity: 0;
      transition: opacity 0.15s;
    }
    .hash-box-clickable:hover .view-file-hint { opacity: 1; }

    /* Modal backdrop */
    #file-modal {
      display: none;
      position: fixed;
      inset: 0;
      z-index: 9999;
      background: rgba(0,0,0,0.78);
      backdrop-filter: blur(6px);
      -webkit-backdrop-filter: blur(6px);
      align-items: center;
      justify-content: center;
      padding: 20px;
    }
    #file-modal.open { display: flex; }

    #modal-inner {
      background: #fff;
      border-radius: 24px;
      width: 100%;
      max-width: 960px;
      max-height: 92vh;
      display: flex;
      flex-direction: column;
      overflow: hidden;
      box-shadow: 0 40px 120px -20px rgba(0,0,0,0.6);
      animation: modalIn 0.2s ease;
    }
    @keyframes modalIn {
      from { transform: scale(0.96) translateY(8px); opacity: 0; }
      to   { transform: scale(1) translateY(0);      opacity: 1; }
    }
    #modal-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      padding: 18px 24px;
      border-bottom: 1px solid #e2e8f0;
      flex-shrink: 0;
    }
    #modal-body {
      flex: 1;
      overflow: auto;
      display: flex;
      align-items: center;
      justify-content: center;
      background: #f8fafc;
      min-height: 300px;
    }
    #modal-body iframe {
      width: 100%;
      height: 100%;
      min-height: 65vh;
      border: none;
      background: white;
    }
    #modal-body img {
      max-width: 100%;
      max-height: 72vh;
      object-fit: contain;
      padding: 16px;
    }
  </style>
</head>

<body class="bg-slate-50 min-h-screen">

  <!-- ── FILE VIEWER MODAL ──────────────────────────────────────────────────── -->
  <div id="file-modal" onclick="closeModal(event)">
    <div id="modal-inner">

      <!-- Modal header -->
      <div id="modal-header">
        <div class="flex items-center gap-3 min-w-0">
          <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0" id="modal-icon-wrap" style="background:#eff6ff">
            <i class="fas fa-file text-blue-600" id="modal-file-icon"></i>
          </div>
          <div class="min-w-0">
            <div class="font-black text-slate-800 text-sm truncate" id="modal-title">Document</div>
            <div class="text-[10px] text-slate-400 font-bold font-mono tracking-wide truncate" id="modal-hash-label"></div>
          </div>
        </div>
        <div class="flex items-center gap-2 flex-shrink-0">
          <a id="modal-open-link" href="#" target="_blank" rel="noopener"
             class="flex items-center gap-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold px-4 py-2 rounded-xl transition">
            <i class="fas fa-external-link-alt"></i> Open in New Tab
          </a>
          <button onclick="closeModalDirect()"
                  class="w-9 h-9 rounded-xl bg-slate-100 hover:bg-red-50 hover:text-red-600 flex items-center justify-center transition text-slate-500">
            <i class="fas fa-times text-sm"></i>
          </button>
        </div>
      </div>

      <!-- Modal body -->
      <div id="modal-body">
        <!-- Loading -->
        <div id="modal-loading" class="flex flex-col items-center gap-3 text-slate-400 text-sm font-bold p-12">
          <i class="fas fa-spinner fa-spin text-3xl text-blue-400"></i>
          Loading document…
        </div>
        <!-- iframe for PDF / other -->
        <iframe id="modal-iframe" src="" style="display:none" title="Document preview"></iframe>
        <!-- img for images -->
        <img id="modal-img" src="" alt="Document preview" style="display:none">
        <!-- No-preview fallback -->
        <div id="modal-no-preview" style="display:none" class="flex flex-col items-center gap-4 p-12 text-center">
          <div class="w-16 h-16 bg-slate-100 rounded-2xl flex items-center justify-center">
            <i class="fas fa-file-alt text-3xl text-slate-400"></i>
          </div>
          <p class="text-slate-500 font-bold text-sm">Preview unavailable for this file type.</p>
          <a id="modal-download-link" href="#" target="_blank" rel="noopener"
             class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white font-bold px-5 py-2.5 rounded-xl text-sm transition">
            <i class="fas fa-download"></i> Download File
          </a>
        </div>
      </div>

    </div>
  </div><!-- /modal -->

  <!-- ── TOP BAR ────────────────────────────────────────────────────────────── -->
  <div class="sticky top-0 z-50 bg-slate-900/95 backdrop-blur border-b border-slate-700 px-6 py-4">
    <div class="max-w-4xl mx-auto flex items-center justify-between gap-4 flex-wrap">
      <div class="flex items-center gap-3">
        <div class="w-9 h-9 rounded-xl bg-blue-600 flex items-center justify-center">
          <i class="fas fa-link text-white text-sm"></i>
        </div>
        <div>
          <div class="text-white font-black text-lg leading-tight">Blockchain Explorer</div>
          <div class="text-slate-400 text-[11px] font-bold uppercase tracking-widest">Immutable Document Trail</div>
        </div>
      </div>

      <div class="flex items-center gap-3 flex-wrap">
        <?php if ($user_dept !== ''): ?>
          <div class="flex items-center gap-2 bg-blue-500/20 border border-blue-500/40 text-blue-300 text-xs font-black px-4 py-2 rounded-full uppercase tracking-wider">
            <i class="fas fa-building"></i>
            <?= htmlspecialchars($user_dept) ?>
          </div>
        <?php endif; ?>

        <?php if ($chain_intact): ?>
          <div class="flex items-center gap-2 bg-green-500/20 border border-green-500/40 text-green-400 text-xs font-black px-4 py-2 rounded-full uppercase tracking-wider">
            <span class="w-2 h-2 rounded-full bg-green-400 pulse-green"></span>
            Chain Intact — <?= $total_blocks ?> Block<?= $total_blocks !== 1 ? 's' : '' ?>
          </div>
        <?php else: ?>
          <div class="flex items-center gap-2 bg-red-500/20 border border-red-500/40 text-red-400 text-xs font-black px-4 py-2 rounded-full uppercase tracking-wider">
            <i class="fas fa-triangle-exclamation"></i>
            <?= $tampered_count ?> Block<?= $tampered_count > 1 ? 's' : '' ?> Tampered!
          </div>
        <?php endif; ?>

        <a href="<?= $dashboard_link ?>"
           class="flex items-center gap-2 bg-slate-700 hover:bg-slate-600 text-white text-xs font-bold px-4 py-2 rounded-xl transition">
          <i class="fas fa-arrow-left"></i> Dashboard
        </a>
      </div>
    </div>
  </div>

  <div class="max-w-4xl mx-auto px-4 py-10">

    <!-- Stats row -->
    <div class="grid grid-cols-3 gap-4 mb-10">
      <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5 text-center">
        <div class="text-3xl font-black text-slate-800"><?= $total_blocks ?></div>
        <div class="text-xs font-bold text-slate-400 uppercase tracking-widest mt-1">Total Blocks</div>
      </div>
      <div class="bg-white rounded-2xl border border-<?= $chain_intact ? 'green' : 'red' ?>-100 shadow-sm p-5 text-center">
        <div class="text-3xl font-black text-<?= $chain_intact ? 'green' : 'red' ?>-600">
          <?= $chain_intact ? '✓' : $tampered_count ?>
        </div>
        <div class="text-xs font-bold text-slate-400 uppercase tracking-widest mt-1">
          <?= $chain_intact ? 'Chain Valid' : 'Tampered' ?>
        </div>
      </div>
      <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5 text-center">
        <div class="text-3xl font-black text-blue-600"><?= $total_blocks - $tampered_count ?></div>
        <div class="text-xs font-bold text-slate-400 uppercase tracking-widest mt-1">Verified Blocks</div>
      </div>
    </div>

    <!-- Block chain display -->
    <div class="space-y-0">
      <?php foreach ($display_trail as $i => $node):
        $tampered   = $node['tampered'];
        $is_genesis = $node['is_genesis'];
        $block_num  = $total_blocks - $i;

        $next_node     = $display_trail[$i + 1] ?? null;
        $next_tampered = $next_node ? $next_node['tampered'] : false;

        // ── Change 'file_path' to match your actual DB column name ──
        $file_path = $node['file_path'] ?? '';
        $has_file  = !empty($file_path);
        $file_ext  = $has_file ? strtolower(pathinfo($file_path, PATHINFO_EXTENSION)) : '';
        $is_image  = in_array($file_ext, ['jpg','jpeg','png','gif','webp','svg','bmp']);
        $is_pdf    = ($file_ext === 'pdf');
        $file_type = $is_image ? 'image' : ($is_pdf ? 'pdf' : 'other');

        // Escape values for JS onclick attributes
        $js_file_path = htmlspecialchars(addslashes($file_path), ENT_QUOTES);
        $js_title     = htmlspecialchars(addslashes($node['title'] ?? 'Document'), ENT_QUOTES);
        $js_hash      = htmlspecialchars(addslashes($node['hash_ref'] ?? ''), ENT_QUOTES);
      ?>

        <!-- Block card -->
        <div class="block-card bg-white rounded-3xl border-2 <?= $tampered ? 'border-red-300 tamper-glow' : 'border-slate-100 valid-glow' ?> p-6 md:p-8 relative">

          <!-- Block header -->
          <div class="flex items-start justify-between mb-6 gap-4">
            <div class="flex items-center gap-3">
              <div class="w-10 h-10 rounded-2xl <?= $tampered ? 'bg-red-100' : 'bg-blue-50' ?> flex items-center justify-center flex-shrink-0">
                <span class="text-sm font-black <?= $tampered ? 'text-red-600' : 'text-blue-600' ?>">#<?= $block_num ?></span>
              </div>
              <div>
                <div class="text-[10px] font-black uppercase tracking-widest <?= $tampered ? 'text-red-400' : 'text-blue-400' ?>">
                  <?= $is_genesis ? 'Genesis Block' : 'Block Node #' . $block_num ?>
                </div>
                <div class="text-lg font-black text-slate-800 mt-0.5">
                  <?= htmlspecialchars($node['title'] ?? 'UNTITLED') ?>
                </div>
              </div>
            </div>

            <!-- Status badge -->
            <?php if ($tampered): ?>
              <div class="flex items-center gap-2 bg-red-50 border border-red-200 text-red-700 text-[10px] font-black px-3 py-1.5 rounded-full uppercase tracking-wide flex-shrink-0">
                <i class="fas fa-triangle-exclamation"></i> TAMPERED
              </div>
            <?php else: ?>
              <div class="flex items-center gap-2 bg-green-50 border border-green-200 text-green-700 text-[10px] font-black px-3 py-1.5 rounded-full uppercase tracking-wide flex-shrink-0">
                <span class="w-1.5 h-1.5 rounded-full bg-green-500 pulse-green"></span> VERIFIED
              </div>
            <?php endif; ?>
          </div>

          <!-- Tamper alert -->
          <?php if ($tampered): ?>
            <div class="mb-5 rounded-2xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700">
              <div class="font-black flex items-center gap-2 mb-1">
                <i class="fas fa-shield-exclamation"></i>
                Blockchain Integrity Violation Detected
              </div>
              <ul class="text-xs space-y-1 list-disc list-inside text-red-600">
                <?php if (!$node['recomputed_ok']): ?>
                  <li>Block data was modified after logging — hash_ref does not match recomputed value.</li>
                <?php endif; ?>
                <?php if ($node['prev_broken']): ?>
                  <li>Previous block link is broken — chain has been severed at this point.</li>
                <?php endif; ?>
              </ul>
            </div>
          <?php endif; ?>

          <!-- Hash section -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-5">

            <!-- CURRENT HASH — clickable if file exists -->
            <?php if ($has_file): ?>
              <div class="hash-box-clickable bg-blue-50/60 rounded-2xl border border-blue-100 p-4"
                   onclick="openFile('<?= $js_file_path ?>', '<?= $js_title ?>', '<?= $js_hash ?>', '<?= $file_type ?>')">

                <div class="text-[9px] font-black text-blue-400 uppercase tracking-widest mb-2 flex items-center justify-between">
                  <span><i class="fas fa-fingerprint mr-1"></i> Current Hash (Block Seal)</span>
                  <span class="view-file-hint flex items-center gap-1 text-blue-600 text-[9px] font-black">
                    <i class="fas fa-<?= $is_pdf ? 'file-pdf' : ($is_image ? 'file-image' : 'file-alt') ?>"></i>
                    View File <i class="fas fa-arrow-right ml-0.5"></i>
                  </span>
                </div>

                <code class="hash-text text-blue-700 mono block">
                  <?= htmlspecialchars($node['hash_ref'] ?? 'N/A') ?>
                </code>

                <div class="mt-2.5 flex items-center gap-1.5 text-[9px] font-bold text-blue-500">
                  <i class="fas fa-paperclip"></i>
                  <span>Click hash to view attached document</span>
                </div>
              </div>

            <?php else: ?>
              <!-- No file attached -->
              <div class="bg-blue-50/60 rounded-2xl border border-blue-100 p-4">
                <div class="text-[9px] font-black text-blue-400 uppercase tracking-widest mb-2">
                  <i class="fas fa-fingerprint mr-1"></i> Current Hash (Block Seal)
                </div>
                <code class="hash-text text-blue-700 mono block">
                  <?= htmlspecialchars($node['hash_ref'] ?? 'N/A') ?>
                </code>
                <div class="mt-2 flex items-center gap-1 text-[9px] text-slate-400">
                  <i class="fas fa-minus-circle"></i> No file attached
                </div>
              </div>
            <?php endif; ?>

            <!-- PREVIOUS HASH -->
            <div class="<?= $node['prev_broken'] ? 'bg-red-50 border-red-200' : 'bg-slate-50 border-slate-200' ?> rounded-2xl border p-4">
              <div class="text-[9px] font-black <?= $node['prev_broken'] ? 'text-red-400' : 'text-slate-400' ?> uppercase tracking-widest mb-2">
                <i class="fas fa-link mr-1"></i> Previous Hash Link
                <?= $node['prev_broken'] ? '<span class="text-red-500 ml-1">⚠ BROKEN</span>' : '' ?>
              </div>
              <code class="hash-text <?= $node['prev_broken'] ? 'text-red-600' : 'text-slate-500' ?> mono block">
                <?= $is_genesis
                    ? str_repeat('0', 64) . ' (Genesis)'
                    : htmlspecialchars($node['previous_hash'] ?? 'N/A') ?>
              </code>
            </div>
          </div>

          <!-- Metadata -->
          <div class="bg-slate-50 rounded-2xl border border-slate-100 p-4">
            <div class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-3">
              <i class="fas fa-database mr-1"></i> Block Metadata
            </div>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-[11px]">
              <div>
                <div class="text-slate-400 font-bold uppercase text-[9px]">Ref No.</div>
                <div class="font-black text-slate-700 mono mt-0.5"><?= htmlspecialchars($node['reference_no'] ?? 'N/A') ?></div>
              </div>
              <div>
                <div class="text-slate-400 font-bold uppercase text-[9px]">Department</div>
                <div class="font-black text-slate-700 mt-0.5"><?= htmlspecialchars($node['department'] ?? 'N/A') ?></div>
              </div>
              <div>
                <div class="text-slate-400 font-bold uppercase text-[9px]">Status</div>
                <div class="font-black mt-0.5 <?= str_contains($node['status'] ?? '', 'Approved') ? 'text-green-600' : (str_contains($node['status'] ?? '', 'Rejected') ? 'text-red-600' : 'text-amber-600') ?>">
                  <?= htmlspecialchars($node['status'] ?? 'Pending') ?>
                </div>
              </div>
              <div>
                <div class="text-slate-400 font-bold uppercase text-[9px]">Timestamp</div>
                <div class="font-black text-slate-700 mt-0.5">
                  <?= !empty($node['created_at']) ? date("M d, Y", strtotime($node['created_at'])) : '-' ?>
                </div>
              </div>
            </div>
          </div>

        </div>

        <!-- Chain connector between blocks -->
        <?php if ($next_node): ?>
          <div class="flex flex-col items-center py-1">
            <div class="chain-line <?= $node['prev_broken'] || $next_tampered ? 'broken' : '' ?>"></div>
            <div class="text-[9px] font-black uppercase tracking-widest <?= $node['prev_broken'] || $next_tampered ? 'text-red-400' : 'text-green-500' ?>">
              <?= $node['prev_broken'] || $next_tampered ? '⚠ CHAIN BROKEN' : '⛓ LINKED' ?>
            </div>
            <div class="chain-line <?= $node['prev_broken'] || $next_tampered ? 'broken' : '' ?>"></div>
          </div>
        <?php endif; ?>

      <?php endforeach; ?>
    </div>

    <div class="text-center mt-12 mb-6">
      <p class="text-slate-300 text-[10px] font-black uppercase tracking-[0.5em]">
        <?= $chain_intact ? '✓ End of Verified Ledger' : '⚠ Ledger Contains Integrity Violations' ?>
      </p>
    </div>

  </div><!-- /max-w-4xl -->

  <!-- ── MODAL JAVASCRIPT ───────────────────────────────────────────────────── -->
  <script>
    const modal          = document.getElementById('file-modal');
    const modalIframe    = document.getElementById('modal-iframe');
    const modalImg       = document.getElementById('modal-img');
    const modalLoading   = document.getElementById('modal-loading');
    const modalNoPreview = document.getElementById('modal-no-preview');
    const modalTitle     = document.getElementById('modal-title');
    const modalHashLabel = document.getElementById('modal-hash-label');
    const modalOpenLink  = document.getElementById('modal-open-link');
    const modalDlLink    = document.getElementById('modal-download-link');
    const modalFileIcon  = document.getElementById('modal-file-icon');
    const modalIconWrap  = document.getElementById('modal-icon-wrap');

    function openFile(filePath, title, hashRef, fileType) {
      // Reset state
      modalIframe.style.display    = 'none';
      modalImg.style.display       = 'none';
      modalNoPreview.style.display = 'none';
      modalLoading.style.display   = 'flex';
      modalIframe.src = '';
      modalImg.src    = '';

      // Populate header
      modalTitle.textContent    = title  || 'Document';
      modalHashLabel.textContent = hashRef ? hashRef.substring(0, 24) + '…' : '';
      modalOpenLink.href = filePath;
      modalDlLink.href   = filePath;

      // Icon + accent colour by type
      if (fileType === 'pdf') {
        modalFileIcon.className    = 'fas fa-file-pdf';
        modalFileIcon.style.color  = '#dc2626';
        modalIconWrap.style.background = '#fef2f2';
      } else if (fileType === 'image') {
        modalFileIcon.className    = 'fas fa-file-image';
        modalFileIcon.style.color  = '#7c3aed';
        modalIconWrap.style.background = '#f5f3ff';
      } else {
        modalFileIcon.className    = 'fas fa-file-alt';
        modalFileIcon.style.color  = '#2563eb';
        modalIconWrap.style.background = '#eff6ff';
      }

      // Show modal
      modal.classList.add('open');
      document.body.style.overflow = 'hidden';

      // Load content
      if (fileType === 'image') {
        const img = new Image();
        img.onload = () => {
          modalLoading.style.display = 'none';
          modalImg.src = filePath;
          modalImg.style.display = 'block';
        };
        img.onerror = () => {
          modalLoading.style.display   = 'none';
          modalNoPreview.style.display = 'block';
        };
        img.src = filePath;

      } else if (fileType === 'pdf') {
        modalIframe.src = filePath;
        modalIframe.onload = () => {
          modalLoading.style.display = 'none';
          modalIframe.style.display  = 'block';
        };
        // Safety fallback — some browsers don't fire onload for PDFs
        setTimeout(() => {
          if (modalLoading.style.display !== 'none') {
            modalLoading.style.display = 'none';
            modalIframe.style.display  = 'block';
          }
        }, 2500);

      } else {
        // No preview available — show download
        modalLoading.style.display   = 'none';
        modalNoPreview.style.display = 'block';
      }
    }

    function closeModal(e) {
      if (e.target === modal) closeModalDirect();
    }

    function closeModalDirect() {
      modal.classList.remove('open');
      document.body.style.overflow = '';
      setTimeout(() => {
        modalIframe.src = '';
        modalImg.src    = '';
      }, 250);
    }

    document.addEventListener('keydown', e => {
      if (e.key === 'Escape') closeModalDirect();
    });
  </script>

</body>
</html>