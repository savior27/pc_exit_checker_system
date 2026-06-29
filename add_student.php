<?php
include 'config.php';

// 🔒 PROTECT PAGE
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit();
}

// ─── Department List ───────────────────────────────────────────────────────────
$DEPARTMENTS = [
    'Freshman',
    'Architecture',
    'Aerospace Engineering',
    'Biomedical Engineering',
    'Chemical Engineering',
    'Civil Engineering',
    'Computer Science',
    'Electrical and Computer Engineering',
    'Hydraulics & Water Resources Engineering',
    'Information Science',
    'Information Technology',
    'Material Science & Engineering',
    'Mechanical Engineering',
    'Software Engineering',
    'Water Supply & Environmental Engineering',
];

// ─── Secret key required to submit the form ───────────────────────────────────
// This must be entered every time to add a new student (an extra layer of protection).
// Change this value to whatever password you want.
define('ADD_STUDENT_PASSWORD', '166008');

$message = "";
$message_type = "";

// Preserve submitted values on error
$sv_student_id  = '';
$sv_name        = '';
$sv_pc_serial   = '';
$sv_pc_brand    = '';
$sv_department  = '';
$sv_year        = '';

if (isset($_POST['submit'])) {

    $sv_student_id  = trim($_POST['student_id'] ?? '');
    $sv_name        = trim($_POST['name'] ?? '');
    $sv_pc_serial   = trim($_POST['pc_serial'] ?? '');
    $sv_pc_brand    = trim($_POST['pc_brand'] ?? '');
    $sv_department  = trim($_POST['department'] ?? '');
    $sv_year        = trim($_POST['year'] ?? '');
    $entered_pass   = $_POST['add_password'] ?? '';

    // ── 1. Password check ────────────────────────────────────────────────────
    if (empty($entered_pass)) {
        $message = "Access denied: You must enter the secret key to add a student.";
        $message_type = "error";
    } elseif ($entered_pass !== ADD_STUDENT_PASSWORD) {
        $message = "Access denied: Incorrect secret key. Contact the system administrator.";
        $message_type = "error";
    }
    // ── 2. Required fields ───────────────────────────────────────────────────
    elseif (empty($sv_student_id) || empty($sv_name)) {
        $message = "Student ID and Full Name are required!";
        $message_type = "error";
    }
    // ── 3. Valid department ──────────────────────────────────────────────────
    elseif (!in_array($sv_department, $DEPARTMENTS)) {
        $message = "Please select a valid department from the list.";
        $message_type = "error";
    }
    // ── 4. Photo required ────────────────────────────────────────────────────
    elseif (!isset($_FILES['photo']) || $_FILES['photo']['error'] !== 0) {
        $message = "A student photo is required!";
        $message_type = "error";
    } else {
        $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $ftype   = $_FILES['photo']['type'];

        if (!in_array($ftype, $allowed)) {
            $message = "Only JPG, PNG, GIF, WEBP images are allowed!";
            $message_type = "error";
        } else {
            $photo_name  = time() . "_" . basename($_FILES['photo']['name']);
            $target_dir  = __DIR__ . "/uploads/";
            $target_file = $target_dir . $photo_name;
            $photo_path  = "uploads/" . $photo_name;

            if (!is_dir($target_dir)) mkdir($target_dir, 0755, true);

            if (move_uploaded_file($_FILES['photo']['tmp_name'], $target_file)) {

                $stmt = $conn->prepare("INSERT INTO students (student_id, name, photo, pc_serial, pc_brand, department, year) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("sssssss", $sv_student_id, $sv_name, $photo_path, $sv_pc_serial, $sv_pc_brand, $sv_department, $sv_year);

                if ($stmt->execute()) {
                    $message = "Student added successfully!";
                    $message_type = "success";
                    // Clear saved values on success
                    $sv_student_id = $sv_name = $sv_pc_serial = $sv_pc_brand = $sv_department = $sv_year = '';
                } else {
                    $message = "Database Error: " . $stmt->error;
                    $message_type = "error";
                }

            } else {
                $message = "Upload failed! Check folder permissions.";
                $message_type = "error";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Student — ID Checker Pro</title>
    <meta name="description" content="Add a new student and PC record to the verification system.">
    <link rel="stylesheet" href="./css/add_student.css">
    <style>
        /* ── Department select styling ── */
        .form-select {
            width: 100%;
            padding: 12px 36px 12px 14px;
            background: rgba(255,255,255,0.04) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%235c5c80' stroke-width='1.5' fill='none' stroke-linecap='round'/%3E%3C/svg%3E") no-repeat right 14px center;
            border: 1px solid rgba(255,255,255,0.09);
            border-radius: 10px;
            color: #f0f0ff;
            font-family: 'Inter', sans-serif;
            font-size: 14px;
            outline: none;
            transition: 0.25s;
            cursor: pointer;
            -webkit-appearance: none;
            appearance: none;
        }
        .form-select:focus {
            border-color: #6c63ff;
            background-color: rgba(108,99,255,0.07);
            box-shadow: 0 0 0 3px rgba(108,99,255,0.12);
        }
        .form-select option {
            background: #1a1c30;
            color: #f0f0ff;
        }

        /* ── Password / Secret Key section ── */
        .secret-section {
            margin-top: 24px;
            padding: 20px;
            background: rgba(255,165,2,0.06);
            border: 1px solid rgba(255,165,2,0.2);
            border-radius: 14px;
        }
        .secret-section .secret-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 14px;
        }
        .secret-section .secret-header .lock-icon {
            width: 36px; height: 36px;
            background: rgba(255,165,2,0.15);
            border-radius: 9px;
            display: flex; align-items: center; justify-content: center;
            font-size: 18px;
        }
        .secret-section .secret-header div h4 {
            font-size: 14px;
            font-weight: 700;
            color: #ffa502;
            margin-bottom: 2px;
        }
        .secret-section .secret-header div p {
            font-size: 12px;
            color: #5c5c80;
            margin: 0;
        }
        .password-input-wrap {
            position: relative;
        }
        .password-input-wrap input {
            width: 100%;
            padding: 12px 44px 12px 14px;
            background: rgba(255,255,255,0.04);
            border: 1px solid rgba(255,165,2,0.25);
            border-radius: 10px;
            color: #f0f0ff;
            font-family: 'Inter', sans-serif;
            font-size: 14px;
            outline: none;
            transition: 0.25s;
            letter-spacing: 2px;
        }
        .password-input-wrap input::placeholder { color: #3d3d60; letter-spacing:0; }
        .password-input-wrap input:focus {
            border-color: #ffa502;
            background: rgba(255,165,2,0.06);
            box-shadow: 0 0 0 3px rgba(255,165,2,0.12);
        }
        .toggle-pw-btn {
            position: absolute;
            right: 12px; top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #5c5c80;
            cursor: pointer;
            font-size: 16px;
            padding: 4px;
            transition: 0.2s;
        }
        .toggle-pw-btn:hover { color: #ffa502; }
    </style>
</head>
<body>

<div class="page-wrapper">

    <!-- Breadcrumb -->
    <div class="breadcrumb">
        <a href="admin.php">← Admin Panel</a>
        <span>/</span>
        <span style="color:#9d97ff;font-size:13px;font-weight:600;">Add Student</span>
    </div>

    <!-- Header -->
    <div class="form-header">
        <h1>Add New Student</h1>
        <p>Register a student and their PC details for exit verification</p>
    </div>

    <!-- Alert -->
    <?php if ($message): ?>
    <div class="alert <?= $message_type === 'success' ? 'alert-success' : 'alert-error' ?>" id="formAlert">
        <span><?= $message_type === 'success' ? '✅' : '❌' ?></span>
        <?= htmlspecialchars($message) ?>
    </div>
    <?php endif; ?>

    <!-- Form Card -->
    <div class="form-card">
        <form method="post" enctype="multipart/form-data" id="addForm" novalidate>

            <!-- ── Student Info ── -->
            <span class="section-label">👤 Student Information</span>
            <div class="form-grid">
                <div class="form-group">
                    <label for="student_id">Student ID *</label>
                    <input
                        type="text"
                        id="student_id"
                        name="student_id"
                        placeholder="e.g. STU-2024-001"
                        value="<?= htmlspecialchars($sv_student_id) ?>"
                        required
                    >
                </div>
                <div class="form-group">
                    <label for="name">Full Name *</label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        placeholder="Student's full name"
                        value="<?= htmlspecialchars($sv_name) ?>"
                        required
                    >
                </div>

                <!-- Department dropdown (full width) -->
                <div class="form-group full">
                    <label for="department">Department *</label>
                    <select id="department" name="department" class="form-select" required>
                        <option value="" disabled <?= $sv_department === '' ? 'selected' : '' ?>>— Select Department —</option>
                        <?php foreach ($DEPARTMENTS as $d): ?>
                        <option value="<?= htmlspecialchars($d) ?>" <?= $sv_department === $d ? 'selected' : '' ?>>
                            <?= htmlspecialchars($d) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="year">Academic Year</label>
                    <input
                        type="text"
                        id="year"
                        name="year"
                        placeholder="e.g. 2024-2025"
                        value="<?= htmlspecialchars($sv_year) ?>"
                    >
                </div>
                <div class="form-group" style="display:flex;align-items:flex-end;">
                    <!-- spacer -->
                </div>
            </div>

            <!-- ── PC Info ── -->
            <span class="section-label">💻 PC Details</span>
            <div class="form-grid">
                <div class="form-group">
                    <label for="pc_serial">PC Serial Number *</label>
                    <input
                        type="text"
                        id="pc_serial"
                        name="pc_serial"
                        placeholder="Serial number"
                        value="<?= htmlspecialchars($sv_pc_serial) ?>"
                        required
                    >
                </div>
                <div class="form-group">
                    <label for="pc_brand">PC Brand *</label>
                    <input
                        type="text"
                        id="pc_brand"
                        name="pc_brand"
                        placeholder="e.g. Dell, HP, Lenovo"
                        value="<?= htmlspecialchars($sv_pc_brand) ?>"
                        required
                    >
                </div>
            </div>

            <!-- ── Photo Upload ── -->
            <span class="section-label">📸 Student Photo</span>
            <div class="form-group">
                <div class="file-upload-wrap" id="dropZone">
                    <input type="file" name="photo" id="photo" accept="image/*" required>
                    <span class="file-upload-icon" id="uploadIcon">📤</span>
                    <div class="file-upload-text">
                        <strong>Click to upload</strong> or drag &amp; drop<br>
                        <small style="color:#3d3d60;">JPG, PNG, GIF, WEBP — max 5MB</small>
                    </div>
                    <div class="file-name-display" id="fileName"></div>
                </div>
            </div>

            <!-- ── Secret Key (Password) Section ── -->
            <div class="secret-section">
                <div class="secret-header">
                    <div class="lock-icon">🔑</div>
                    <div>
                        <h4>Secret Key Required</h4>
                        <p>You must enter the authorized key to submit this form</p>
                    </div>
                </div>
                <div class="password-input-wrap">
                    <input
                        type="password"
                        id="add_password"
                        name="add_password"
                        placeholder="Enter secret key..."
                        autocomplete="off"
                        required
                    >
                    <button type="button" class="toggle-pw-btn" id="togglePw" title="Show/hide">👁️</button>
                </div>
            </div>

            <button type="submit" name="submit" class="btn-submit" id="submitBtn">
                <span>➕</span> Add Student
            </button>

        </form>
    </div>

</div>

<script>
// ── File name display ──
document.getElementById('photo').addEventListener('change', function() {
    const display = document.getElementById('fileName');
    const icon    = document.getElementById('uploadIcon');
    if (this.files[0]) {
        display.textContent = '📎 ' + this.files[0].name;
        icon.textContent = '✅';
    } else {
        display.textContent = '';
        icon.textContent = '📤';
    }
});

// ── Drag & drop feedback ──
const dropZone = document.getElementById('dropZone');
['dragover','dragenter'].forEach(e => dropZone.addEventListener(e, () => dropZone.classList.add('drag-over')));
['dragleave','drop'].forEach(e => dropZone.addEventListener(e, () => dropZone.classList.remove('drag-over')));

// ── Toggle password visibility ──
document.getElementById('togglePw').addEventListener('click', function() {
    const inp = document.getElementById('add_password');
    if (inp.type === 'password') {
        inp.type = 'text';
        this.textContent = '🙈';
    } else {
        inp.type = 'password';
        this.textContent = '👁️';
    }
});

// ── Submit loading state ──
document.getElementById('addForm').addEventListener('submit', function(e) {
    // Client-side guard: password field must not be empty
    const pw = document.getElementById('add_password').value.trim();
    if (!pw) {
        e.preventDefault();
        document.getElementById('add_password').focus();
        document.getElementById('add_password').style.borderColor = '#ff4757';
        return;
    }
    const btn = document.getElementById('submitBtn');
    btn.innerHTML = '<span>⏳</span> Adding...';
    btn.style.opacity = '0.8';
});

// ── Auto dismiss alert ──
const alertEl = document.getElementById('formAlert');
if (alertEl) {
    setTimeout(() => {
        alertEl.style.transition = 'opacity 0.5s ease';
        alertEl.style.opacity = '0';
        setTimeout(() => alertEl.remove(), 500);
    }, 6000);
}

// ── Select color fix ──
const sel = document.getElementById('department');
sel.style.color = sel.value ? '#f0f0ff' : '#3d3d60';
sel.addEventListener('change', function() {
    this.style.color = this.value ? '#f0f0ff' : '#3d3d60';
});
</script>
</body>
</html>