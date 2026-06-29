<?php
include 'config.php';

// Protect page
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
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

$message = "";
$message_type = "";

// ─── Handle DELETE ─────────────────────────────────────────────────────────────
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $del_id = intval($_GET['delete']);
    $photo_stmt = $conn->prepare("SELECT photo FROM students WHERE id = ?");
    $photo_stmt->bind_param("i", $del_id);
    $photo_stmt->execute();
    $photo_row = $photo_stmt->get_result()->fetch_assoc();

    $del_stmt = $conn->prepare("DELETE FROM students WHERE id = ?");
    $del_stmt->bind_param("i", $del_id);
    if ($del_stmt->execute()) {
        if ($photo_row && file_exists($photo_row['photo'])) {
            @unlink($photo_row['photo']);
        }
        $message = "Student record deleted successfully.";
        $message_type = "success";
    } else {
        $message = "Error deleting record: " . $del_stmt->error;
        $message_type = "danger";
    }
}

// ─── Handle EDIT ──────────────────────────────────────────────────────────────
if (isset($_POST['save_edit'])) {
    $edit_id    = intval($_POST['edit_id']);
    $student_id = trim($_POST['student_id']);
    $name       = trim($_POST['name']);
    $pc_serial  = trim($_POST['pc_serial']);
    $pc_brand   = trim($_POST['pc_brand']);
    $department = trim($_POST['department']);
    $year       = trim($_POST['year']);

    // Validate department
    if (!in_array($department, $DEPARTMENTS)) {
        $message = "Invalid department selected.";
        $message_type = "danger";
        goto fetch_students;
    }

    if (empty($student_id) || empty($name)) {
        $message = "Student ID and Name are required!";
        $message_type = "danger";
    } else {
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
            $photo_name  = time() . "_" . basename($_FILES['photo']['name']);
            $target_dir  = __DIR__ . "/uploads/";
            $target_file = $target_dir . $photo_name;
            $photo_path  = "uploads/" . $photo_name;

            if (move_uploaded_file($_FILES['photo']['tmp_name'], $target_file)) {
                $stmt = $conn->prepare("UPDATE students SET student_id=?, name=?, photo=?, pc_serial=?, pc_brand=?, department=?, year=? WHERE id=?");
                $stmt->bind_param("sssssssi", $student_id, $name, $photo_path, $pc_serial, $pc_brand, $department, $year, $edit_id);
            } else {
                $message = "Photo upload failed!";
                $message_type = "danger";
                goto fetch_students;
            }
        } else {
            $stmt = $conn->prepare("UPDATE students SET student_id=?, name=?, pc_serial=?, pc_brand=?, department=?, year=? WHERE id=?");
            $stmt->bind_param("ssssssi", $student_id, $name, $pc_serial, $pc_brand, $department, $year, $edit_id);
        }

        if ($stmt->execute()) {
            $message = "Student record updated successfully!";
            $message_type = "success";
        } else {
            $message = "Update error: " . $stmt->error;
            $message_type = "danger";
        }
    }
}

fetch_students:
// ─── Search / filter ──────────────────────────────────────────────────────────
$search = trim($_GET['search'] ?? '');

if ($search !== '') {
    $like = "%$search%";
    $sql_stmt = $conn->prepare("SELECT * FROM students WHERE name LIKE ? OR student_id LIKE ? OR department LIKE ? OR pc_serial LIKE ? ORDER BY department ASC, name ASC");
    $sql_stmt->bind_param("ssss", $like, $like, $like, $like);
    $sql_stmt->execute();
    $result = $sql_stmt->get_result();
} else {
    $result = $conn->query("SELECT * FROM students ORDER BY department ASC, name ASC");
}

// ─── Group students by department ─────────────────────────────────────────────
$grouped = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $dept = $row['department'] ?: 'Unassigned';
        $grouped[$dept][] = $row;
    }
}

// ─── Count stats ──────────────────────────────────────────────────────────────
$total_count = $conn->query("SELECT COUNT(*) as c FROM students")->fetch_assoc()['c'];
$dept_count  = $conn->query("SELECT COUNT(DISTINCT department) as c FROM students")->fetch_assoc()['c'];
$admin_name  = $_SESSION['admin_username'] ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel — ID Checker Pro</title>
    <meta name="description" content="Admin panel for managing student PC exit verification records.">
    <link rel="stylesheet" href="./css/admin.css">
    <style>
        /* ── Department Group Header ── */
        .dept-group { margin-bottom: 32px; }

        .dept-group-header {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 14px 20px;
            background: linear-gradient(135deg, rgba(108,99,255,0.12), rgba(0,212,255,0.06));
            border-left: 4px solid #6c63ff;
            border-radius: 0 12px 12px 0;
            margin-bottom: 0;
            cursor: pointer;
            user-select: none;
            transition: background 0.25s;
        }
        .dept-group-header:hover {
            background: linear-gradient(135deg, rgba(108,99,255,0.18), rgba(0,212,255,0.1));
        }
        .dept-group-header .dept-icon { font-size: 20px; }
        .dept-group-header h4 {
            flex: 1;
            font-size: 15px;
            font-weight: 700;
            color: #c8c8ff;
            letter-spacing: 0.2px;
        }
        .dept-count {
            background: rgba(108,99,255,0.2);
            border: 1px solid rgba(108,99,255,0.35);
            color: #9d97ff;
            font-size: 12px;
            font-weight: 700;
            padding: 3px 11px;
            border-radius: 50px;
        }
        .dept-chevron {
            color: #5c5c80;
            font-size: 13px;
            transition: transform 0.25s;
        }
        .dept-group.collapsed .dept-chevron { transform: rotate(-90deg); }
        .dept-group.collapsed .dept-table-wrap { display: none; }

        .dept-table-wrap {
            border: 1px solid rgba(255,255,255,0.06);
            border-top: none;
            border-radius: 0 0 12px 12px;
            overflow: hidden;
        }

        /* ── Photo Toggle ── */
        .photo-cell { position: relative; }

        .student-photo {
            width: 42px; height: 42px;
            border-radius: 9px;
            object-fit: cover;
            border: 2px solid rgba(108,99,255,0.35);
            cursor: pointer;
            transition: border-color 0.2s, box-shadow 0.2s;
            display: block;
        }
        .student-photo:hover {
            border-color: #6c63ff;
            box-shadow: 0 0 12px rgba(108,99,255,0.4);
        }
        .student-photo.expanded {
            border-color: #00d4ff;
            box-shadow: 0 0 16px rgba(0,212,255,0.4);
        }

        .photo-popup {
            display: none;
            position: fixed;
            z-index: 500;
            pointer-events: none;
        }
        .photo-popup.visible {
            display: block;
            pointer-events: none;
        }
        .photo-popup img {
            width: 160px;
            height: 160px;
            object-fit: cover;
            border-radius: 14px;
            border: 3px solid rgba(0,212,255,0.6);
            box-shadow:
                0 12px 40px rgba(0,0,0,0.7),
                0 0 30px rgba(0,212,255,0.25),
                0 0 60px rgba(108,99,255,0.15);
            animation: popIn 0.2s cubic-bezier(0.34,1.56,0.64,1);
        }
        @keyframes popIn {
            from { transform: scale(0.7); opacity: 0; }
            to   { transform: scale(1);   opacity: 1; }
        }

        /* ── Dept Color Accents per dept type ── */
        .dept-group:nth-child(1)  .dept-group-header { border-left-color: #ff6b9d; }
        .dept-group:nth-child(2)  .dept-group-header { border-left-color: #ffa502; }
        .dept-group:nth-child(3)  .dept-group-header { border-left-color: #00d4ff; }
        .dept-group:nth-child(4)  .dept-group-header { border-left-color: #00e676; }
        .dept-group:nth-child(5)  .dept-group-header { border-left-color: #ff4757; }
        .dept-group:nth-child(6)  .dept-group-header { border-left-color: #6c63ff; }
        .dept-group:nth-child(7)  .dept-group-header { border-left-color: #00cec9; }
        .dept-group:nth-child(8)  .dept-group-header { border-left-color: #fdcb6e; }
        .dept-group:nth-child(9)  .dept-group-header { border-left-color: #a29bfe; }
        .dept-group:nth-child(10) .dept-group-header { border-left-color: #fd79a8; }
        .dept-group:nth-child(11) .dept-group-header { border-left-color: #55efc4; }
        .dept-group:nth-child(12) .dept-group-header { border-left-color: #e17055; }
        .dept-group:nth-child(13) .dept-group-header { border-left-color: #74b9ff; }
        .dept-group:nth-child(14) .dept-group-header { border-left-color: #b2bec3; }
    </style>
</head>
<body>

<!-- ===== SIDEBAR ===== -->
<aside class="sidebar">
    <div class="sidebar-logo">
        <div class="logo-icon">🎓</div>
        <div class="brand-name">ID Checker</div>
    </div>

    <nav class="sidebar-nav">
        <span class="nav-label">Menu</span>

        <a href="admin.php" class="nav-item active">
            <span class="nav-icon">📋</span>
            <span>All Students</span>
        </a>

        <a href="add_student.php" class="nav-item">
            <span class="nav-icon">➕</span>
            <span>Add Student</span>
        </a>

        <a href="verify.php" class="nav-item">
            <span class="nav-icon">🔍</span>
            <span>Verify ID</span>
        </a>

        <span class="nav-label">Account</span>

        <a href="logout.php" class="nav-item" style="color:#ff6b7a;">
            <span class="nav-icon">🚪</span>
            <span>Logout</span>
        </a>
    </nav>

    <div class="sidebar-footer">
        <div class="admin-badge">
            <div class="admin-avatar">👤</div>
            <div class="admin-info">
                <div class="admin-name"><?= htmlspecialchars($admin_name) ?></div>
                <div class="admin-role">Administrator</div>
            </div>
        </div>
    </div>
</aside>

<!-- ===== MAIN CONTENT ===== -->
<div class="main-content">

    <!-- Top Bar -->
    <header class="topbar">
        <div class="page-title">
            Students
            <span>/ Grouped by Department</span>
        </div>
        <div class="topbar-actions">
            <form method="GET" action="admin.php" class="search-bar">
                <span class="search-icon">🔍</span>
                <input
                    type="text"
                    name="search"
                    id="searchInput"
                    placeholder="Search students..."
                    value="<?= htmlspecialchars($search) ?>"
                    autocomplete="off"
                >
            </form>
            <a href="add_student.php" class="btn btn-primary">
                <span>➕</span> Add Student
            </a>
        </div>
    </header>

    <!-- Page Body -->
    <main class="page-body">

        <!-- Flash message -->
        <?php if ($message): ?>
        <div class="alert alert-<?= $message_type ?>">
            <span><?= $message_type === 'success' ? '✅' : '❌' ?></span>
            <?= htmlspecialchars($message) ?>
        </div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon purple">👥</div>
                <div class="stat-info">
                    <div class="stat-label">Total Students</div>
                    <div class="stat-value"><?= $total_count ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon cyan">🏛️</div>
                <div class="stat-info">
                    <div class="stat-label">Departments</div>
                    <div class="stat-value"><?= $dept_count ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green">📂</div>
                <div class="stat-info">
                    <div class="stat-label">Groups Shown</div>
                    <div class="stat-value"><?= count($grouped) ?></div>
                </div>
            </div>
        </div>

        <!-- Search result hint -->
        <?php if ($search): ?>
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:16px;">
            <span style="color:#5c5c80;font-size:14px;">
                Results for <strong style="color:#9d97ff;">"<?= htmlspecialchars($search) ?>"</strong>
                — <?= array_sum(array_map('count', $grouped)) ?> student(s) found
            </span>
            <a href="admin.php" class="btn btn-ghost" style="font-size:12px;padding:5px 12px;">✕ Clear</a>
        </div>
        <?php endif; ?>

        <!-- ── DEPARTMENT GROUPS ── -->
        <?php if (empty($grouped)): ?>
        <div class="table-container">
            <div style="text-align:center;padding:56px 20px;">
                <div style="font-size:48px;margin-bottom:12px;opacity:0.4;">📭</div>
                <p style="color:#3d3d60;font-size:14px;">
                    <?= $search ? 'No students matched your search.' : 'No student records found. Add one!' ?>
                </p>
            </div>
        </div>
        <?php else: ?>

        <!-- Collapse All / Expand All controls -->
        <div style="display:flex;gap:10px;margin-bottom:16px;">
            <button class="btn btn-ghost" style="font-size:12px;padding:6px 14px;" onclick="toggleAllGroups(true)">
                📂 Expand All
            </button>
            <button class="btn btn-ghost" style="font-size:12px;padding:6px 14px;" onclick="toggleAllGroups(false)">
                📁 Collapse All
            </button>
        </div>

        <?php foreach ($grouped as $dept => $students): ?>
        <div class="dept-group table-container" id="group-<?= htmlspecialchars(preg_replace('/[^a-z0-9]/i','_',$dept)) ?>">

            <!-- Department Header (clickable to collapse) -->
            <div class="dept-group-header" onclick="toggleGroup(this.closest('.dept-group'))">
                <span class="dept-icon"><?= getDeptIcon($dept) ?></span>
                <h4><?= htmlspecialchars($dept) ?></h4>
                <span class="dept-count"><?= count($students) ?> student<?= count($students) !== 1 ? 's' : '' ?></span>
                <span class="dept-chevron">▼</span>
            </div>

            <div class="dept-table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Photo</th>
                            <th>Name</th>
                            <th>Student ID</th>
                            <th>PC Serial</th>
                            <th>PC Brand</th>
                            <th>Year</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($students as $i => $row): ?>
                        <tr id="row-<?= $row['id'] ?>">
                            <td><?= $i + 1 ?></td>
                            <td class="photo-cell">
                                <img
                                    src="<?= htmlspecialchars($row['photo']) ?>"
                                    alt="<?= htmlspecialchars($row['name']) ?>"
                                    class="student-photo"
                                    data-id="<?= $row['id'] ?>"
                                    onclick="togglePhoto(this, event)"
                                    title="Click to preview"
                                    onerror="this.src='data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%2242%22 height=%2242%22><rect width=%2242%22 height=%2242%22 rx=%228%22 fill=%22%236c63ff22%22/><text x=%2250%%25%22 y=%2256%%25%22 font-size=%2220%22 text-anchor=%22middle%22 fill=%22%239d97ff%22>👤</text></svg>'"
                                >
                                <!-- Floating popup for this photo -->
                                <div class="photo-popup" id="popup-<?= $row['id'] ?>">
                                    <img
                                        src="<?= htmlspecialchars($row['photo']) ?>"
                                        alt="<?= htmlspecialchars($row['name']) ?>"
                                        onerror="this.src='data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%22160%22 height=%22160%22><rect width=%22160%22 height=%22160%22 rx=%2214%22 fill=%22%236c63ff22%22/><text x=%2250%%25%22 y=%2256%%25%22 font-size=%2270%22 text-anchor=%22middle%22 fill=%22%239d97ff%22>👤</text></svg>'"
                                    >
                                </div>
                            </td>
                            <td><span class="student-name"><?= htmlspecialchars($row['name']) ?></span></td>
                            <td><span class="student-id-badge"><?= htmlspecialchars($row['student_id']) ?></span></td>
                            <td><?= htmlspecialchars($row['pc_serial']) ?></td>
                            <td><?= htmlspecialchars($row['pc_brand']) ?></td>
                            <td><span class="year-badge"><?= htmlspecialchars($row['year']) ?></span></td>
                            <td>
                                <div class="action-btns">
                                    <button
                                        class="btn-edit"
                                        onclick="openEdit(
                                            <?= $row['id'] ?>,
                                            '<?= addslashes($row['student_id']) ?>',
                                            '<?= addslashes($row['name']) ?>',
                                            '<?= addslashes($row['pc_serial']) ?>',
                                            '<?= addslashes($row['pc_brand']) ?>',
                                            '<?= addslashes($row['department']) ?>',
                                            '<?= addslashes($row['year']) ?>'
                                        )"
                                        title="Edit Student"
                                    >✏️ Edit</button>
                                    <button
                                        class="btn-delete"
                                        onclick="confirmDelete(<?= $row['id'] ?>, '<?= addslashes($row['name']) ?>')"
                                        title="Delete Student"
                                    >🗑️ Delete</button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endforeach; ?>

        <?php endif; ?>

    </main>
</div>

<!-- ===================================================
     EDIT MODAL
     =================================================== -->
<div class="modal-overlay" id="editModal">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title">✏️ Edit Student</span>
            <button class="modal-close" onclick="closeEdit()">✕</button>
        </div>

        <form method="POST" action="admin.php<?= $search ? '?search='.urlencode($search) : '' ?>" enctype="multipart/form-data" id="editForm">
            <input type="hidden" name="save_edit" value="1">
            <input type="hidden" name="edit_id" id="edit_id">

            <div class="modal-grid">
                <div class="form-group">
                    <label for="edit_student_id">Student ID</label>
                    <input type="text" id="edit_student_id" name="student_id" required placeholder="e.g. STU-001">
                </div>
                <div class="form-group">
                    <label for="edit_name">Full Name</label>
                    <input type="text" id="edit_name" name="name" required placeholder="Full name">
                </div>
                <div class="form-group">
                    <label for="edit_pc_serial">PC Serial</label>
                    <input type="text" id="edit_pc_serial" name="pc_serial" placeholder="PC serial number">
                </div>
                <div class="form-group">
                    <label for="edit_pc_brand">PC Brand</label>
                    <input type="text" id="edit_pc_brand" name="pc_brand" placeholder="e.g. Dell, HP">
                </div>

                <!-- Department dropdown -->
                <div class="form-group">
                    <label for="edit_department">Department</label>
                    <select id="edit_department" name="department" required
                        style="width:100%;padding:11px 14px;background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.09);border-radius:9px;color:#f0f0ff;font-family:'Inter',sans-serif;font-size:14px;outline:none;transition:0.25s;cursor:pointer;-webkit-appearance:none;appearance:none;">
                        <option value="" disabled>— Select Department —</option>
                        <?php foreach ($DEPARTMENTS as $d): ?>
                        <option value="<?= htmlspecialchars($d) ?>"><?= htmlspecialchars($d) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="edit_year">Academic Year</label>
                    <input type="text" id="edit_year" name="year" placeholder="e.g. 2024-2025">
                </div>
            </div>

            <div class="form-group" style="margin-top:12px;">
                <label for="edit_photo">New Photo (optional)</label>
                <input type="file" id="edit_photo" name="photo" accept="image/*"
                    style="width:100%;padding:10px 12px;background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.09);border-radius:9px;color:#f0f0ff;font-family:inherit;font-size:13px;outline:none;cursor:pointer;">
                <small style="color:#3d3d60;font-size:12px;margin-top:4px;display:block;">Leave blank to keep current photo</small>
            </div>

            <div class="modal-actions">
                <button type="button" class="btn btn-ghost" onclick="closeEdit()">Cancel</button>
                <button type="submit" class="btn btn-primary">💾 Save Changes</button>
            </div>
        </form>
    </div>
</div>

<!-- ===================================================
     DELETE CONFIRM MODAL
     =================================================== -->
<div class="modal-overlay" id="deleteModal">
    <div class="modal" style="max-width:420px;">
        <div class="confirm-body">
            <span class="confirm-icon">🗑️</span>
            <h3>Delete Student?</h3>
            <p id="deleteStudentName">Are you sure you want to delete this student?</p>
            <div class="confirm-actions">
                <button class="btn btn-ghost" onclick="closeDelete()">Cancel</button>
                <a id="deleteConfirmLink" href="#" class="btn btn-danger">Yes, Delete</a>
            </div>
        </div>
    </div>
</div>

<!-- Photo Popup (global floating element) -->
<div class="photo-popup" id="globalPhotoPopup">
    <img id="globalPhotoImg" src="" alt="">
</div>

<script>
// =====================================================
// DEPARTMENT GROUP COLLAPSE / EXPAND
// =====================================================
function toggleGroup(groupEl) {
    groupEl.classList.toggle('collapsed');
}

function toggleAllGroups(expand) {
    document.querySelectorAll('.dept-group').forEach(g => {
        if (expand) g.classList.remove('collapsed');
        else g.classList.add('collapsed');
    });
}

// =====================================================
// PHOTO CLICK TOGGLE
// =====================================================
let activePhoto = null; // currently expanded thumb
const popup = document.getElementById('globalPhotoPopup');
const popupImg = document.getElementById('globalPhotoImg');

function togglePhoto(imgEl, event) {
    event.stopPropagation();

    // If clicking the already-active photo → close
    if (activePhoto === imgEl) {
        hidePhotoPopup();
        return;
    }

    // Close any previous
    if (activePhoto) {
        activePhoto.classList.remove('expanded');
    }

    activePhoto = imgEl;
    imgEl.classList.add('expanded');

    // Set popup image source
    popupImg.src  = imgEl.src;
    popupImg.alt  = imgEl.alt;

    // Position popup near the thumbnail
    positionPopup(imgEl);
    popup.classList.add('visible');
}

function positionPopup(imgEl) {
    const rect = imgEl.getBoundingClientRect();
    const popW = 170, popH = 170;
    let top  = rect.top + window.scrollY - popH - 12;
    let left = rect.left + window.scrollX + rect.width / 2 - popW / 2;

    // Clamp to viewport
    if (top < window.scrollY + 10) top = rect.bottom + window.scrollY + 12;
    if (left < 10) left = 10;
    if (left + popW > window.innerWidth - 10) left = window.innerWidth - popW - 10;

    popup.style.top  = top  + 'px';
    popup.style.left = left + 'px';
}

function hidePhotoPopup() {
    popup.classList.remove('visible');
    if (activePhoto) {
        activePhoto.classList.remove('expanded');
        activePhoto = null;
    }
}

// Click anywhere else → close popup
document.addEventListener('click', function(e) {
    if (!e.target.classList.contains('student-photo')) {
        hidePhotoPopup();
    }
});

// Scroll → reposition
window.addEventListener('scroll', function() {
    if (activePhoto) positionPopup(activePhoto);
}, { passive: true });

// =====================================================
// EDIT MODAL
// =====================================================
function openEdit(id, student_id, name, pc_serial, pc_brand, department, year) {
    hidePhotoPopup();
    document.getElementById('edit_id').value         = id;
    document.getElementById('edit_student_id').value = student_id;
    document.getElementById('edit_name').value        = name;
    document.getElementById('edit_pc_serial').value   = pc_serial;
    document.getElementById('edit_pc_brand').value    = pc_brand;
    document.getElementById('edit_year').value        = year;

    // Set department select
    const sel = document.getElementById('edit_department');
    for (let opt of sel.options) {
        opt.selected = opt.value === department;
    }

    document.getElementById('editModal').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeEdit() {
    document.getElementById('editModal').classList.remove('active');
    document.body.style.overflow = '';
}

// =====================================================
// DELETE MODAL
// =====================================================
function confirmDelete(id, name) {
    hidePhotoPopup();
    document.getElementById('deleteStudentName').textContent =
        'Are you sure you want to permanently delete "' + name + '"? This cannot be undone.';
    document.getElementById('deleteConfirmLink').href =
        'admin.php?delete=' + id + (<?= json_encode($search) ?> ? '&search=<?= urlencode($search) ?>' : '');
    document.getElementById('deleteModal').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeDelete() {
    document.getElementById('deleteModal').classList.remove('active');
    document.body.style.overflow = '';
}

// Overlay click → close
document.getElementById('editModal').addEventListener('click', function(e) {
    if (e.target === this) closeEdit();
});
document.getElementById('deleteModal').addEventListener('click', function(e) {
    if (e.target === this) closeDelete();
});

// Escape → close
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') { closeEdit(); closeDelete(); hidePhotoPopup(); }
});

// =====================================================
// LIVE SEARCH
// =====================================================
let searchTimeout;
document.getElementById('searchInput').addEventListener('input', function() {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => { this.closest('form').submit(); }, 500);
});

// =====================================================
// AUTO-DISMISS ALERT
// =====================================================
const alertEl = document.querySelector('.alert');
if (alertEl) {
    setTimeout(() => {
        alertEl.style.transition = 'opacity 0.5s ease';
        alertEl.style.opacity = '0';
        setTimeout(() => alertEl.remove(), 500);
    }, 4000);
}

// =====================================================
// SELECT DARK STYLING FIX
// =====================================================
document.querySelectorAll('select').forEach(sel => {
    sel.addEventListener('change', function() {
        this.style.color = this.value ? '#f0f0ff' : '#3d3d60';
    });
    sel.style.color = sel.value ? '#f0f0ff' : '#3d3d60';
});
</script>
</body>
</html>
<?php
// ─── Helper: dept icon ────────────────────────────────────────────────────────
function getDeptIcon(string $dept): string {
    $icons = [
        'Freshman'                              => '🌱',
        'Architecture'                          => '🏛️',
        'Aerospace Engineering'                 => '✈️',
        'Biomedical Engineering'                => '🧬',
        'Chemical Engineering'                  => '⚗️',
        'Civil Engineering'                     => '🏗️',
        'Computer Science'                      => '💻',
        'Electrical and Computer Engineering'   => '⚡',
        'Hydraulics & Water Resources Engineering' => '💧',
        'Information Science'                   => '📊',
        'Information Technology'                => '🖥️',
        'Material Science & Engineering'        => '🔩',
        'Mechanical Engineering'                => '⚙️',
        'Software Engineering'                  => '🛠️',
        'Water Supply & Environmental Engineering' => '🌊',
    ];
    return $icons[$dept] ?? '📁';
}
?>