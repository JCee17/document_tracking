<?php
session_start();
require_once 'db.php';
require_once __DIR__ . '/lib/PHPMailer/verification_mailer.php';

$user_role = $_SESSION['role'] ?? '';
$user_department = $_SESSION['department_name'] ?? '';

if (strtolower($user_role) !== 'admin' && empty($user_department)) {
    $_SESSION['flash_error'] = "Access denied.";
    header("Location: dashboard.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['flash_error'] = "Invalid request method.";
    header("Location: dashboard.php");
    exit;
}

$document_id = (int)($_POST['document_id'] ?? 0);
$action = trim($_POST['status'] ?? '');

if ($document_id <= 0 || !in_array($action, ['Approved', 'Rejected', 'Released'], true)) {
    $_SESSION['flash_error'] = "Invalid input.";
    header("Location: dashboard.php");
    exit;
}

$doc_stmt = $conn->prepare("SELECT id, status, submitted_by, title, department, reference_no, description, priority, file_path, ledger_hash FROM documents WHERE id = ? LIMIT 1");
$doc_stmt->execute([$document_id]);
$doc_data = $doc_stmt->fetch(PDO::FETCH_ASSOC);

if (!$doc_data) {
    $_SESSION['flash_error'] = "Document not found.";
    header("Location: dashboard.php");
    exit;
}

$current_status = $doc_data['status'];
$uploaded_by    = (int)$doc_data['submitted_by'];
$doc_title      = (string)$doc_data['title'];
$referenceNo    = (string)$doc_data['reference_no'];
$description    = (string)$doc_data['description'];
$priority       = (string)$doc_data['priority'];
$file_path      = (string)$doc_data['file_path'];
$file_hash      = (string)$doc_data['ledger_hash'];

$current_dept_stmt = $conn->prepare("
    SELECT seq.department AS department_name
    FROM document_department_sequence seq
    WHERE seq.document_id = ? AND seq.approval_status = 'Pending'
    ORDER BY seq.sequence_order ASC
    LIMIT 1
");
$current_dept_stmt->execute([$document_id]);
$current_dept_data = $current_dept_stmt->fetch(PDO::FETCH_ASSOC);
$doc_department = $current_dept_data ? $current_dept_data['department_name'] : null;

$new_status = '';

try {
    // -----------------------
    // REJECT
    // -----------------------
    if ($action === 'Rejected') {
        $new_status = 'Rejected';

        if ($doc_department) {
            $update_seq = $conn->prepare("
                UPDATE document_department_sequence
                SET approval_status = 'Rejected', rejected_at = NOW()
                WHERE document_id = ? AND sequence_order >= (
                    SELECT sequence_order FROM document_department_sequence
                    WHERE document_id = ? AND department = ?
                )
            ");
            $update_seq->execute([$document_id, $document_id, $doc_department]);
        } else {
            $update_seq = $conn->prepare("
                UPDATE document_department_sequence
                SET approval_status = 'Rejected', rejected_at = NOW()
                WHERE document_id = ? AND approval_status = 'Pending'
            ");
            $update_seq->execute([$document_id]);
        }

        if (strtolower($user_role) === 'admin') {
            $originator_stmt = $conn->prepare("
                SELECT u.department_id, d.name AS dept_name
                FROM users u
                JOIN departments d ON u.department_id = d.id
                WHERE u.id = (SELECT submitted_by FROM documents WHERE id = ?)
            ");
            $originator_stmt->execute([$document_id]);
            $originator_data = $originator_stmt->fetch(PDO::FETCH_ASSOC);

            if ($originator_data) {
                $originator_dept = $originator_data['dept_name'];
                $originator_folder = "uploads/departments/" . preg_replace("/[^A-Za-z0-9_\-]/", "_", $originator_dept);
                if (!is_dir($originator_folder)) mkdir($originator_folder, 0777, true);

                $files_stmt = $conn->prepare("SELECT filename FROM document_files WHERE document_id = ?");
                $files_stmt->execute([$document_id]);
                $files = $files_stmt->fetchAll(PDO::FETCH_ASSOC);
                foreach ($files as $file) {
                    $original_path = "uploads/" . $file['filename'];
                    $originator_copy_path = $originator_folder . "/" . $file['filename'];
                    if (file_exists($original_path)) copy($original_path, $originator_copy_path);
                }
            }
        }
    }

    // -----------------------
    // APPROVE
    // -----------------------
    if ($action === 'Approved') {

        if (strtolower($user_role) === 'admin' && in_array($current_status, [
            'Pending Admin Approval',
            'Pending Department Approval',
            'For Review'
        ], true)) {
            $new_status = 'Approved';

            $update_seq = $conn->prepare("
                UPDATE document_department_sequence
                SET approval_status = 'Approved', approved_at = NOW()
                WHERE document_id = ? AND approval_status = 'Pending'
            ");
            $update_seq->execute([$document_id]);

            $originator_stmt = $conn->prepare("
                SELECT u.department_id, d.name AS dept_name
                FROM users u
                JOIN departments d ON u.department_id = d.id
                WHERE u.id = (SELECT submitted_by FROM documents WHERE id = ?)
            ");
            $originator_stmt->execute([$document_id]);
            $originator_data = $originator_stmt->fetch(PDO::FETCH_ASSOC);

            if ($originator_data) {
                $originator_dept = $originator_data['dept_name'];
                $originator_folder = "uploads/departments/" . preg_replace("/[^A-Za-z0-9_\-]/", "_", $originator_dept);
                if (!is_dir($originator_folder)) mkdir($originator_folder, 0777, true);

                $files_stmt = $conn->prepare("SELECT filename FROM document_files WHERE document_id = ?");
                $files_stmt->execute([$document_id]);
                $files = $files_stmt->fetchAll(PDO::FETCH_ASSOC);
                foreach ($files as $file) {
                    $original_path = "uploads/" . $file['filename'];
                    $originator_copy_path = $originator_folder . "/" . $file['filename'];
                    if (file_exists($original_path)) copy($original_path, $originator_copy_path);
                }
            }

        } elseif (strtolower($user_role) !== 'admin'
            && $user_department === $doc_department
            && in_array($current_status, ['Pending Department Approval', 'For Review'], true)
        ) {
            $update_seq = $conn->prepare("
                UPDATE document_department_sequence
                SET approval_status = 'Approved', approved_at = NOW()
                WHERE document_id = ? AND department = ?
            ");
            $update_seq->execute([$document_id, $doc_department]);

            $dept_folder = "uploads/departments/" . preg_replace("/[^A-Za-z0-9_\-]/", "_", $user_department);
            if (!is_dir($dept_folder)) mkdir($dept_folder, 0777, true);

            $files_stmt = $conn->prepare("SELECT filename FROM document_files WHERE document_id = ?");
            $files_stmt->execute([$document_id]);
            $files = $files_stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($files as $file) {
                $original_path = "uploads/" . $file['filename'];
                $dept_copy_path = $dept_folder . "/" . $file['filename'];
                if (file_exists($original_path)) copy($original_path, $dept_copy_path);
            }

            $next_seq = $conn->prepare("
                SELECT department
                FROM document_department_sequence
                WHERE document_id = ?
                AND sequence_order = (
                    SELECT sequence_order + 1
                    FROM document_department_sequence
                    WHERE document_id = ? AND department = ?
                )
                LIMIT 1
            ");
            $next_seq->execute([$document_id, $document_id, $doc_department]);
            $next_row = $next_seq->fetch(PDO::FETCH_ASSOC);

            if ($next_row) {
                $new_status = 'Pending Department Approval';
                $update_dept = $conn->prepare("UPDATE documents SET department = ? WHERE id = ?");
                $update_dept->execute([$next_row['department'], $document_id]);
            } else {
                $dept_count_stmt = $conn->prepare("SELECT COUNT(*) FROM document_department_sequence WHERE document_id = ?");
                $dept_count_stmt->execute([$document_id]);
                $dept_count = (int)$dept_count_stmt->fetchColumn();
                $new_status = $dept_count > 1 ? 'Pending Admin Approval' : 'Approved';
            }

        } else {
            $_SESSION['flash_error'] = "Unauthorized action.";
            header("Location: dashboard.php");
            exit;
        }
    }

    // -----------------------
    // RELEASED
    // -----------------------
    if ($action === 'Released') {
        if (strtolower($user_role) !== 'admin') {
            $_SESSION['flash_error'] = "Only admin can release documents.";
            header("Location: dashboard.php");
            exit;
        }
        if ($current_status !== 'Approved') {
            $_SESSION['flash_error'] = "Only approved documents can be released.";
            header("Location: dashboard.php");
            exit;
        }
        $new_status = 'Released';
    }

    // -----------------------
    // Update documents status
    // -----------------------
    $timestamp_field = '';
    if ($new_status === 'Approved') {
        $timestamp_field = 'approved_at = NOW(), rejected_at = NULL';
    } elseif ($new_status === 'Rejected') {
        $timestamp_field = 'rejected_at = NOW(), approved_at = NULL';
    } elseif ($new_status === 'Released') {
        $timestamp_field = 'released_at = NOW()';
    }

    $sql = "UPDATE documents SET status = ?, last_updated = NOW()" . ($timestamp_field ? ", $timestamp_field" : "") . " WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$new_status, $document_id]);

    // -----------------------
    // INSERT SA BLOCKCHAIN LEDGER — APPROVED LANG
    // -----------------------
    if ($new_status === 'Approved') {

        $last_block = $conn->query("SELECT hash_ref FROM blockchain_ledger ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $previous_hash = $last_block ? $last_block['hash_ref'] : str_repeat('0', 64);
        $block_timestamp = date('Y-m-d H:i:s');

        $current_hash = hash('sha256',
            $doc_title .
            $doc_data['department'] .
            $description .
            $priority .
            $block_timestamp .
            $previous_hash
        );

        $hash_ref = hash('sha256',
            $referenceNo .
            $current_hash .
            $previous_hash
        );

        // ← Updated INSERT to match actual blockchain_ledger columns
        $ledger_stmt = $conn->prepare("
            INSERT INTO blockchain_ledger (
                document_id, action, hash_ref, current_hash, previous_hash,
                title, reference_no, department, description, priority,
                file_path, ledger_hash, status, submitted_by, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $ledger_stmt->execute([
            $document_id,
            'approved',
            $hash_ref,
            $current_hash,
            $previous_hash,
            $doc_title,
            $referenceNo,
            $doc_data['department'],
            $description,
            $priority,
            $file_path,
            $file_hash,
            'Approved',
            $uploaded_by,
            $block_timestamp,
        ]);
    }

    // -----------------------
    // Notifications + Email
    // -----------------------
    if ($uploaded_by > 0) {
        if ($new_status === 'Approved') {
            $message = "Great news! Your document '{$doc_title}' has been approved.";
        } elseif ($new_status === 'Rejected') {
            $message = "Your document '{$doc_title}' has been rejected. Please review and resubmit if necessary.";
        } elseif ($new_status === 'Released') {
            $message = "Your document '{$doc_title}' has been released and is ready for pick-up.";
        } else {
            $message = "";
        }

        if ($message !== "") {
            $notif_stmt = $conn->prepare("
                INSERT INTO notifications (user_id, document_id, message, is_read, created_at)
                VALUES (?, ?, ?, 0, NOW())
            ");
            $notif_stmt->execute([$uploaded_by, $document_id, $message]);

            if (in_array($new_status, ['Approved', 'Rejected', 'Released'], true)) {
                $uploader_stmt = $conn->prepare("SELECT email, full_name FROM users WHERE id = ? LIMIT 1");
                $uploader_stmt->execute([$uploaded_by]);
                $uploader = $uploader_stmt->fetch(PDO::FETCH_ASSOC);

                if ($uploader && !empty($uploader['email'])) {
                    if ($new_status === 'Released') {
                        sendReleasedEmail(
                            $uploader['email'],
                            $uploader['full_name'] ?? 'User',
                            $doc_title,
                            $referenceNo
                        );
                    } else {
                        sendDocumentStatusEmail(
                            $uploader['email'],
                            $uploader['full_name'] ?? 'User',
                            $doc_title,
                            $referenceNo,
                            $new_status
                        );
                    }
                }
            }
        }
    }

    $_SESSION['popup_message'] = match($new_status) {
        'Approved' => "Document approved successfully! The uploader has been notified.",
        'Rejected' => "Document rejected successfully! The uploader has been notified.",
        'Released' => "Document released successfully! The uploader has been notified.",
        default    => "Document forwarded successfully."
    };

    $_SESSION['popup_type'] = match($new_status) {
        'Approved' => 'success',
        'Rejected' => 'warning',
        'Released' => 'info',
        default    => 'info'
    };

    // HANAPIN SA DULO:
header("Location: reports.php");
exit;

// PALITAN NG:
$redirect_tab = $_POST['redirect_tab'] ?? '';
$redirect_url = $redirect_tab === 'approval'
    ? "reports.php?tab=approval&action_done=1&action_status=" . urlencode($new_status)
    : "reports.php";
header("Location: " . $redirect_url);
exit;
} catch (Exception $e) {
    error_log("save-document-status.php error: " . $e->getMessage());
    // ← TEMPORARY: show actual error para malaman ang problema
    $_SESSION['flash_error'] = "Error: " . $e->getMessage();
    header("Location: dashboard.php");
    exit;
}