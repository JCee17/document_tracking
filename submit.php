<?php
ob_start();
session_start();
require_once 'db.php';

$is_ajax = ($_SERVER['REQUEST_METHOD'] === 'POST');

if (!isset($_SESSION['user_id'])) {
    if ($is_ajax) {
        ob_end_clean();
        header("Content-Type: application/json");
        echo json_encode(['success' => false, 'error' => 'Not authenticated.']);
        exit;
    }
    header("Location: login.php");
    exit;
}

$user_dept_id = $_SESSION['department_id'] ?? 0;
$departments = [];
$dept_query = $conn->prepare("SELECT id, name FROM departments " . ($user_dept_id > 0 ? "WHERE id != ?" : "") . " ORDER BY name ASC");
if ($user_dept_id > 0) $dept_query->execute([$user_dept_id]); else $dept_query->execute();
$departments = $dept_query->fetchAll(PDO::FETCH_ASSOC);

if ($is_ajax) {
    $title = trim($_POST['title'] ?? '');
    $department_ids = $_POST['department'] ?? [];
    $priority = $_POST['priority'] ?? 'medium';
    $description = trim($_POST['description'] ?? '');
    $submitted_by = $_SESSION['user_id'] ?? 0;

    $errors = [];
    if ($title === '') $errors[] = "Document title is required.";
    if (empty($department_ids)) $errors[] = "Please select at least one department.";

    $file_paths = [];
    if (!empty($_FILES['document_files']['name'][0])) {
        $upload_dir = "uploads/";
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

        foreach ($_FILES['document_files']['name'] as $key => $original_name) {
            $tmp_name = $_FILES['document_files']['tmp_name'][$key];
            $ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
            if ($ext !== 'pdf') continue;

            $new_filename = "doc_" . uniqid() . "_" . time() . ".pdf";
            $destination = $upload_dir . $new_filename;

            if (move_uploaded_file($tmp_name, $destination)) {
                $file_paths[] = $destination;
            }
        }
    }

    if (empty($errors) && !empty($file_paths)) {
        try {
            $conn->beginTransaction();

            $referenceNo = strtoupper(uniqid("REF-"));
            $status = "For Review";
            $main_file = basename($file_paths[0]);
            $file_size = $_FILES['document_files']['size'][0];
            $file_hash = hash_file('sha256', $file_paths[0]);

            $name_stmt = $conn->prepare("SELECT name FROM departments WHERE id = ?");
            $name_stmt->execute([$department_ids[0]]);
            $first_dept_name = $name_stmt->fetchColumn();

            $stmt = $conn->prepare("
                INSERT INTO documents (
                    title, reference_no, description, file_path,
                    department, file_type, file_size, submitted_by,
                    status, priority, ledger_hash
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $title, $referenceNo, $description, $main_file,
                $first_dept_name, 'pdf', $file_size, $submitted_by,
                $status, $priority, $file_hash
            ]);

            $document_id = $conn->lastInsertId();

            $seq_stmt = $conn->prepare("INSERT INTO document_department_sequence (document_id, department, sequence_order) VALUES (?, ?, ?)");
            foreach ($department_ids as $idx => $dept_id) {
                $name_stmt->execute([$dept_id]);
                $d_name = $name_stmt->fetchColumn();
                $seq_stmt->execute([$document_id, $d_name, $idx + 1]);
            }

            $conn->commit();

            $_SESSION['show_success_popup'] = true;
            $_SESSION['submitted_title'] = $title;
            $_SESSION['submitted_refno'] = $referenceNo;

            $role = $_SESSION['role'] ?? 'user';
            $redirect = ($role === 'admin') ? 'admin_dashboard.php' : 'dashboard.php';
            $_SESSION['redirect_after_popup'] = $redirect;

            ob_end_clean();
            header("Content-Type: application/json");
            echo json_encode([
                'success' => true,
                'title'   => $title,
                'refno'   => $referenceNo,
                'redirect'=> $redirect
            ]);
            exit;

        } catch (Exception $e) {
            $conn->rollBack();
            ob_end_clean();
            header("Content-Type: application/json");
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            exit;
        }
    } else {
        ob_end_clean();
        header("Content-Type: application/json");
        echo json_encode(['success' => false, 'errors' => $errors, 'no_file' => empty($file_paths)]);
        exit;
    }
}
?>
<?php ob_end_flush(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Submit Document</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    .focus-ring:focus { outline: none; box-shadow: 0 0 0 3px rgba(37,99,235,.25); border-color: rgb(59 130 246); }
    .glass { background: rgba(255,255,255,.9); backdrop-filter: blur(10px); }
  </style>
</head>

<body class="bg-gray-50">
<div class="flex min-h-screen">

  <?php include 'sidebar.php'; ?>

  <main class="flex-1 ml-64 p-4 md:p-8">
    <div class="max-w-5xl mx-auto">

      <div class="mb-6">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
          <div class="flex items-start gap-4">
            <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-blue-700 to-blue-500 text-white flex items-center justify-center shadow-lg">
              <i class="fas fa-file-arrow-up text-xl"></i>
            </div>
            <div>
              <h1 class="text-2xl md:text-3xl font-extrabold text-gray-900 leading-tight">
                Submit Document
              </h1>
              <p class="text-gray-600 mt-1 text-sm md:text-base">
                Fill up the form then upload your files. Required fields are marked (*).
              </p>
              <div class="mt-3 inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-50 text-blue-700 text-xs font-semibold border border-blue-100">
                <span class="w-2 h-2 rounded-full bg-green-500"></span>
                Secure Upload • Authorized Use Only
              </div>
            </div>
          </div>

          <div class="flex items-center gap-2 justify-end">
            <a href="<?= ($_SESSION['role'] ?? 'user') === 'admin' ? 'admin_dashboard.php' : 'dashboard.php' ?>"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-gray-900 hover:bg-gray-800 text-white font-semibold shadow-sm transition">
              <i class="fas fa-arrow-left"></i>
              Back
            </a>
          </div>
        </div>
      </div>

      <div class="bg-white rounded-3xl shadow-lg border border-gray-100 overflow-hidden">
        <div class="p-6 md:p-8 border-b bg-gradient-to-r from-gray-50 to-white">
          <h2 class="text-lg md:text-xl font-extrabold text-gray-900 flex items-center gap-2">
            <i class="fas fa-pen-to-square text-blue-600"></i>
            Document Submission Form
          </h2>
          <p class="text-sm text-gray-600 mt-1">Make sure your title and department order are correct.</p>
        </div>

        <div class="p-6 md:p-8">

          <div id="errorBox" class="hidden mb-5 rounded-2xl border border-red-200 bg-red-50 p-4 text-red-800">
            <div class="font-extrabold flex items-center gap-2">
              <i class="fas fa-triangle-exclamation"></i>
              Please fix the following:
            </div>
            <div class="mt-2 text-sm leading-relaxed" id="errorList"></div>
          </div>

          <form id="submitForm" class="space-y-6">

            <!-- Title -->
            <div>
              <label class="block text-sm font-extrabold text-gray-800 mb-2">
                Title <span class="text-red-500">*</span>
              </label>
              <div class="relative">
                <i class="fas fa-heading absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                <input type="text" name="title" required
                       placeholder="e.g. Incident Report / Memorandum / Request Letter"
                       class="focus-ring w-full border border-gray-200 rounded-2xl pl-10 pr-4 py-3 bg-white shadow-sm">
              </div>
              <p class="text-xs text-gray-500 mt-2">Tip: keep it short and descriptive.</p>
            </div>

            <!-- Department Selector -->
            <div>
              <label class="block text-sm font-extrabold text-gray-800 mb-2">
                Select Departments <span class="text-red-500">*</span>
              </label>

              <div class="relative">
                <button type="button" id="dropdownButton"
                        class="w-full border border-gray-200 rounded-2xl px-4 py-3 text-left bg-white shadow-sm flex justify-between items-center hover:bg-gray-50 transition focus-ring">
                  <span class="flex items-center gap-2">
                    <i class="fas fa-building text-gray-400"></i>
                    <span id="selectedText" class="font-semibold text-gray-800">Select Departments</span>
                  </span>
                  <i id="dropdownChevron" class="fas fa-chevron-down text-gray-400"></i>
                </button>

                <div id="dropdownMenu"
                     class="absolute z-20 w-full mt-2 hidden rounded-2xl border border-gray-100 shadow-xl bg-white overflow-hidden">

                  <div class="p-3 border-b bg-gray-50">
                    <div class="relative">
                      <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                      <input type="text" id="deptSearch" placeholder="Search department..."
                             class="focus-ring w-full border border-gray-200 rounded-2xl pl-9 pr-3 py-2.5 text-sm bg-white">
                    </div>
                    <div class="mt-2 text-[11px] text-gray-500">
                      Selected order = approval sequence.
                    </div>
                  </div>

                  <div class="max-h-64 overflow-y-auto" id="deptList">
                    <?php foreach ($departments as $dept): ?>
                      <label class="flex items-center gap-3 px-4 py-3 hover:bg-gray-50 cursor-pointer border-b last:border-b-0">
                        <input type="checkbox" value="<?= $dept['id'] ?>"
                               class="department-checkbox w-4 h-4 accent-blue-600">
                        <div class="flex-1">
                          <div class="font-semibold text-gray-800 dept-name">
                            <?= htmlspecialchars($dept['name']) ?>
                          </div>
                          <div class="text-[11px] text-gray-500">Click to add/remove</div>
                        </div>
                      </label>
                    <?php endforeach; ?>
                  </div>

                  <div class="p-3 bg-gray-50 flex items-center justify-between">
                    <button type="button" id="clearDepts"
                            class="text-xs font-extrabold text-gray-700 hover:text-gray-900">
                      Clear
                    </button>
                    <button type="button" id="doneDepts"
                            class="px-4 py-2 rounded-2xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-extrabold transition">
                      Done
                    </button>
                  </div>
                </div>
              </div>

              <div class="mt-3 flex flex-wrap gap-2" id="selectedPills"></div>
            </div>

            <!-- Priority + Description -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <div>
                <label class="block text-sm font-extrabold text-gray-800 mb-2">Priority</label>
                <div class="relative">
                  <i class="fas fa-flag absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                  <select name="priority"
                          class="focus-ring w-full border border-gray-200 rounded-2xl pl-10 pr-4 py-3 bg-white shadow-sm">
                    <option value="medium">Normal</option>
                    <option value="high">High</option>
                    <option value="urgent">Urgent</option>
                  </select>
                </div>
                <p class="text-xs text-gray-500 mt-2">Use urgent only when needed.</p>
              </div>

              <div>
                <label class="block text-sm font-extrabold text-gray-800 mb-2">Description</label>
                <textarea name="description"
                          placeholder="Optional notes / brief context..."
                          class="focus-ring w-full border border-gray-200 rounded-2xl px-4 py-3 bg-white shadow-sm min-h-[120px]"></textarea>
              </div>
            </div>

            <!-- File Upload -->
            <div>
              <label class="block text-sm font-extrabold text-gray-800 mb-2">
                Upload Documents <span class="text-red-500">*</span>
              </label>

              <div class="rounded-3xl border border-dashed border-gray-200 bg-gray-50 p-5 hover:bg-gray-100 transition">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                  <div class="flex items-start gap-3">
                    <div class="w-11 h-11 rounded-2xl bg-white border border-gray-200 shadow-sm flex items-center justify-center">
                      <i class="fas fa-cloud-arrow-up text-gray-700"></i>
                    </div>
                    <div>
                      <div class="font-extrabold text-gray-900">Choose files to upload</div>
                      <div class="text-sm text-gray-600 mt-1">
                        Requirement: <span class="text-red-600 font-bold">PDF ONLY</span> • Multiple files allowed.
                      </div>
                    </div>
                  </div>

                  <label class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-blue-600 hover:bg-blue-700 text-white font-extrabold text-sm cursor-pointer shadow-sm transition">
                    <i class="fas fa-folder-open"></i>
                    Browse files
                    <input type="file" name="document_files[]" id="fileInput" multiple
                           accept="application/pdf" class="hidden">
                  </label>
                </div>

                <div class="mt-4">
                  <div class="text-xs font-bold text-gray-500 mb-2">Selected files:</div>
                  <ul id="fileList" class="text-sm text-gray-700 space-y-1">
                    <li class="text-gray-400 italic">No files selected yet.</li>
                  </ul>
                </div>
              </div>
            </div>

            <!-- Footer Buttons -->
            <div class="pt-6 border-t flex flex-col sm:flex-row justify-end gap-3">
              <button type="reset" id="resetBtn"
                      class="px-5 py-3 rounded-2xl bg-gray-100 hover:bg-gray-200 text-gray-800 font-extrabold transition">
                <i class="fas fa-rotate-left mr-2"></i>
                Reset
              </button>

              <button type="submit" id="submitBtn"
                      class="px-6 py-3 rounded-2xl bg-gradient-to-r from-blue-700 to-blue-600 hover:from-blue-800 hover:to-blue-700 text-white font-extrabold shadow-lg hover:shadow-xl transition">
                <i class="fas fa-paper-plane mr-2"></i>
                Submit
              </button>
            </div>

          </form>
        </div>
      </div>

      <div class="mt-6 text-center text-xs text-gray-500">
        PNP Region 4A • Document Tracking System
      </div>

    </div>
  </main>
</div>

<script>
  function formatBytes(bytes) {
    if (!bytes) return '0 B';
    const k = 1024, units = ['B', 'KB', 'MB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + units[i];
  }

  function escapeHtml(str) {
    return String(str).replace(/[&<>"']/g, m =>
      ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":"&#039;"}[m]));
  }

  const dropdownButton  = document.getElementById('dropdownButton');
  const dropdownMenu    = document.getElementById('dropdownMenu');
  const selectedText    = document.getElementById('selectedText');
  const dropdownChevron = document.getElementById('dropdownChevron');
  const deptSearch      = document.getElementById('deptSearch');
  const selectedPills   = document.getElementById('selectedPills');
  const clearDeptsBtn   = document.getElementById('clearDepts');
  const doneDeptsBtn    = document.getElementById('doneDepts');
  const fileInput       = document.getElementById('fileInput');
  const fileList        = document.getElementById('fileList');
  const submitBtn       = document.getElementById('submitBtn');
  const resetBtn        = document.getElementById('resetBtn');
  const errorBox        = document.getElementById('errorBox');
  const errorList       = document.getElementById('errorList');

  let checkedOrder = [];

  dropdownButton.addEventListener('click', () => {
    dropdownMenu.classList.toggle('hidden');
    dropdownChevron.classList.toggle('fa-chevron-down');
    dropdownChevron.classList.toggle('fa-chevron-up');
    if (!dropdownMenu.classList.contains('hidden')) {
      setTimeout(() => deptSearch.focus(), 50);
    }
  });

  document.addEventListener('click', (e) => {
    if (!dropdownButton.contains(e.target) && !dropdownMenu.contains(e.target)) {
      dropdownMenu.classList.add('hidden');
      dropdownChevron.className = 'fas fa-chevron-down text-gray-400';
    }
  });

  document.querySelectorAll('.department-checkbox').forEach(checkbox => {
    checkbox.addEventListener('change', function () {
      const deptId = this.value;
      if (this.checked) {
        if (!checkedOrder.includes(deptId)) checkedOrder.push(deptId);
      } else {
        checkedOrder = checkedOrder.filter(id => id !== deptId);
      }
      updateUI();
    });
  });

  function updateUI() {
    const count = checkedOrder.length;
    if (count === 0) {
      selectedText.textContent = 'Select Departments';
    } else if (count === 1) {
      const cb = document.querySelector(`.department-checkbox[value="${checkedOrder[0]}"]`);
      selectedText.textContent = cb.closest('label').querySelector('.dept-name').textContent.trim();
    } else {
      selectedText.textContent = count + ' departments selected';
    }

    selectedPills.innerHTML = '';
    checkedOrder.forEach((id, idx) => {
      const cb = document.querySelector(`.department-checkbox[value="${id}"]`);
      const name = cb ? cb.closest('label').querySelector('.dept-name').textContent.trim() : 'Dept ' + id;
      const pill = document.createElement('div');
      pill.className = "inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-blue-50 border border-blue-100 text-blue-800 text-xs font-extrabold";
      pill.innerHTML = `
        <span class="w-5 h-5 rounded-full bg-blue-600 text-white inline-flex items-center justify-center text-[10px]">${idx+1}</span>
        <span>${escapeHtml(name)}</span>
      `;
      selectedPills.appendChild(pill);
    });
  }

  deptSearch.addEventListener('input', () => {
    const q = deptSearch.value.toLowerCase().trim();
    document.querySelectorAll('#deptList label').forEach(label => {
      const name = label.querySelector('.dept-name')?.textContent.toLowerCase() || '';
      label.style.display = name.includes(q) ? 'flex' : 'none';
    });
  });

  clearDeptsBtn.addEventListener('click', () => {
    document.querySelectorAll('.department-checkbox').forEach(cb => cb.checked = false);
    checkedOrder = [];
    updateUI();
    deptSearch.value = '';
    deptSearch.dispatchEvent(new Event('input'));
  });

  doneDeptsBtn.addEventListener('click', () => dropdownButton.click());

  fileInput.addEventListener('change', function () {
    fileList.innerHTML = '';
    const files = Array.from(this.files || []);

    if (files.length === 0) {
      fileList.innerHTML = `<li class="text-gray-400 italic">No files selected yet.</li>`;
      return;
    }

    let totalSize = 0;
    for (const file of files) {
      if (file.type !== "application/pdf") {
        Swal.fire({
          icon: 'error',
          title: 'Invalid File Format',
          text: `"${file.name}" is not a PDF.`,
          confirmButtonColor: '#2563eb'
        });
        this.value = "";
        fileList.innerHTML = '<li class="text-gray-400 italic">No files selected yet.</li>';
        return;
      }
      totalSize += file.size;

      const li = document.createElement('li');
      li.className = "flex items-center justify-between gap-3 rounded-xl bg-white border border-gray-100 px-3 py-2";
      li.innerHTML = `
        <div class="flex items-center gap-2 min-w-0">
          <i class="fas fa-file-pdf text-red-500"></i>
          <span class="truncate font-semibold text-gray-800">${escapeHtml(file.name)}</span>
        </div>
        <span class="text-xs text-gray-500 font-bold shrink-0">${formatBytes(file.size)}</span>
      `;
      fileList.appendChild(li);
    }

    const summary = document.createElement('div');
    summary.className = "mt-3 p-3 bg-blue-50 rounded-xl text-blue-700 text-xs font-bold flex justify-between";
    summary.innerHTML = `<span>Total Files: ${files.length}</span><span>Total Size: ${formatBytes(totalSize)}</span>`;
    fileList.appendChild(summary);
  });

  resetBtn.addEventListener('click', () => {
    checkedOrder = [];
    updateUI();
    fileList.innerHTML = '<li class="text-gray-400 italic">No files selected yet.</li>';
    errorBox.classList.add('hidden');
    document.querySelectorAll('.department-checkbox').forEach(cb => cb.checked = false);
  });

  document.getElementById('submitForm').addEventListener('submit', async function (e) {
    e.preventDefault();

    const titleVal = this.querySelector('[name="title"]').value.trim();
    if (!titleVal) {
      Swal.fire({ icon: 'warning', title: 'Missing Title', text: 'Please enter a document title.', confirmButtonColor: '#2563eb' });
      return;
    }
    if (checkedOrder.length === 0) {
      Swal.fire({ icon: 'warning', title: 'No Department Selected', text: 'Please select at least one department.', confirmButtonColor: '#2563eb' });
      return;
    }
    if (!fileInput.files || fileInput.files.length === 0) {
      Swal.fire({ icon: 'warning', title: 'No File Uploaded', text: 'Please upload at least one PDF file.', confirmButtonColor: '#2563eb' });
      return;
    }

    const formData = new FormData(this);
    formData.delete('department[]');
    checkedOrder.forEach(id => formData.append('department[]', id));
    Array.from(fileInput.files).forEach(f => formData.append('document_files[]', f));

    Swal.fire({
      title: 'Submitting...',
      text: 'Please wait while we process your document.',
      allowOutsideClick: false,
      allowEscapeKey: false,
      didOpen: () => Swal.showLoading()
    });

    submitBtn.disabled = true;

    try {
      // ← FIXED: same file name as this file (submit.php)
      const response = await fetch('submit.php', {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        body: formData
      });

      const contentType = response.headers.get('content-type') || '';
      if (!contentType.includes('application/json')) {
        const rawText = await response.text();
        console.error('Non-JSON response from server:', rawText);
        Swal.fire({ icon: 'error', title: 'Server Error', text: 'Unexpected response from server. Check console for details.', confirmButtonColor: '#2563eb' });
        submitBtn.disabled = false;
        return;
      }

      const result = await response.json();

      if (result.success) {
        await Swal.fire({
          icon: 'success',
          title: '<span style="color:#1e40af;font-weight:800;">Document Submitted!</span>',
          html: `
            <div style="text-align:center;padding:8px 0;">
              <div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:16px;padding:16px 20px;margin-bottom:12px;">
                <div style="font-size:13px;color:#6b7280;font-weight:700;margin-bottom:4px;">DOCUMENT TITLE</div>
                <div style="font-size:16px;color:#1e293b;font-weight:800;">${escapeHtml(result.title)}</div>
              </div>
              <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:16px;padding:12px 20px;">
                <div style="font-size:12px;color:#6b7280;font-weight:700;margin-bottom:4px;">REFERENCE NO.</div>
                <div style="font-size:14px;color:#166534;font-weight:800;letter-spacing:1px;">${escapeHtml(result.refno)}</div>
              </div>
              <p style="margin-top:14px;font-size:13px;color:#6b7280;">
                Your document has been submitted successfully and is now <strong>For Review</strong>.
              </p>
            </div>
          `,
          confirmButtonText: '<i class="fas fa-arrow-right" style="margin-right:6px;"></i> Go to Dashboard',
          confirmButtonColor: '#1d4ed8',
          allowOutsideClick: false,
          allowEscapeKey: false,
          customClass: {
            popup: 'rounded-3xl',
            confirmButton: 'rounded-2xl px-6 py-3 font-bold'
          }
        });

        window.location.href = result.redirect;

      } else {
        Swal.close();
        if (result.errors && result.errors.length > 0) {
          errorBox.classList.remove('hidden');
          errorList.innerHTML = result.errors.join('<br>');
          errorBox.scrollIntoView({ behavior: 'smooth' });
        }
        if (result.no_file) {
          Swal.fire({ icon: 'warning', title: 'No Valid PDF', text: 'Please upload at least one PDF file.', confirmButtonColor: '#2563eb' });
        }
        if (result.error) {
          Swal.fire({ icon: 'error', title: 'Server Error', text: result.error, confirmButtonColor: '#2563eb' });
        }
        submitBtn.disabled = false;
      }

    } catch (err) {
      Swal.fire({ icon: 'error', title: 'Connection Error', text: 'Something went wrong. Please try again.', confirmButtonColor: '#2563eb' });
      submitBtn.disabled = false;
    }
  });
</script>
</body>
</html>