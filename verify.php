<?php
include 'config.php';
$student = null;
$searched = false;

if (isset($_POST['student_id'])) {
    $searched = true;
    $id = trim($_POST['student_id']);
    if ($id !== '') {
        $stmt = $conn->prepare("SELECT * FROM students WHERE student_id=?");
        $stmt->bind_param("s", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $student = $result->fetch_assoc();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Student ID — ID Checker Pro</title>
    <meta name="description" content="Verify a student's identity and PC details for exit clearance.">
    <link rel="stylesheet" href="./css/verify.css">
</head>
<body>

<div class="wrapper">

    <!-- Top nav for admin link -->
    <?php if (isset($_SESSION['admin_logged_in'])): ?>
    <div class="top-nav">
        <a href="admin.php">⚙️ Admin Panel</a>
    </div>
    <?php endif; ?>

    <!-- Header -->
    <div class="verify-header">
        <div class="verify-icon">🔍</div>
        <h1>PC Exit Verification</h1>
        <p>Enter a student ID to verify identity and PC ownership</p>
    </div>

    <!-- Search Card -->
    <div class="search-card">
        <form method="post" id="verifyForm">
            <div class="search-form">
                <div class="search-input-wrap">
                    <span class="search-icon">🎓</span>
                    <input
                        type="text"
                        class="search-input"
                        name="student_id"
                        id="studentIdInput"
                        placeholder="Enter Student ID (e.g. STU-001)"
                        value="<?= htmlspecialchars($_POST['student_id'] ?? '') ?>"
                        required
                        autocomplete="off"
                        autofocus
                    >
                </div>
                <button type="submit" class="btn-verify" id="verifyBtn">
                    <span>🔍</span> Verify
                </button>
            </div>
        </form>
    </div>

    <!-- Result -->
    <?php if ($searched): ?>

        <?php if ($student): ?>
        <!-- FOUND -->
        <div class="result-card">
            <div class="result-card-header">
                <img
                    src="<?= htmlspecialchars($student['photo']) ?>"
                    alt="<?= htmlspecialchars($student['name']) ?>"
                    class="result-photo"
                    onerror="this.src='data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%2280%22 height=%2280%22><rect width=%2280%22 height=%2280%22 rx=%2216%22 fill=%22%236c63ff22%22/><text x=%2250%%25%22 y=%2256%%25%22 font-size=%2240%22 text-anchor=%22middle%22 fill=%22%239d97ff%22>👤</text></svg>'"
                >
                <div class="result-name-info">
                    <h2><?= htmlspecialchars($student['name']) ?></h2>
                    <span class="result-id"><?= htmlspecialchars($student['student_id']) ?></span>
                </div>
            </div>

            <div class="result-body">
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">🏛️ Department</div>
                        <div class="info-value"><?= htmlspecialchars($student['department'] ?: 'N/A') ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">📅 Academic Year</div>
                        <div class="info-value"><?= htmlspecialchars($student['year'] ?: 'N/A') ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">💻 PC Brand</div>
                        <div class="info-value"><?= htmlspecialchars($student['pc_brand'] ?: 'N/A') ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">🔢 PC Serial</div>
                        <div class="info-value" style="font-family:'Courier New',monospace;font-size:13px;">
                            <?= htmlspecialchars($student['pc_serial'] ?: 'N/A') ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php else: ?>
        <!-- NOT FOUND -->
        <div class="not-found-card">
            <span class="not-found-icon">❌</span>
            <h3>Student Not Found</h3>
            <p>No record found for ID <strong style="color:#ff6b7a;">"<?= htmlspecialchars($_POST['student_id']) ?>"</strong>.<br>
            Please check the ID and try again.</p>
        </div>
        <?php endif; ?>

    <?php endif; ?>

</div>

<script>
document.getElementById('verifyForm').addEventListener('submit', function() {
    const btn = document.getElementById('verifyBtn');
    btn.innerHTML = '<span>⏳</span> Verifying...';
    btn.style.opacity = '0.8';
});
</script>
</body>
</html>