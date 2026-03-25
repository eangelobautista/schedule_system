<?php
session_start();

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

include "db.php";

/* =========================
   MARK AS DONE
========================= */
if (isset($_POST['mark_done'])) {
    $id = (int)$_POST['review_id'];

    $stmt = $conn->prepare("UPDATE review_schedule SET status='done' WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    header("Location: review.php");
    exit();
}

/* =========================
   ADD REVIEW
========================= */
if (isset($_POST['add'])) {

    $subject = trim($_POST['subject']);
    $hours = isset($_POST['hours']) ? (int)$_POST['hours'] : 0;
    $minutes = isset($_POST['minutes']) ? (int)$_POST['minutes'] : 0;

    if ($hours < 0) $hours = 0;
    if ($minutes < 0) $minutes = 0;
    if ($minutes > 59) $minutes = 59;

    $seconds = ($hours * 3600) + ($minutes * 60);

    if ($seconds <= 0) {
        echo "<script>alert('Please enter a valid timer.');</script>";
    } else {

        if (isset($_FILES['pdf']) && $_FILES['pdf']['error'] === 0) {

            $fileName = $_FILES['pdf']['name'];
            $fileTmp = $_FILES['pdf']['tmp_name'];
            $fileType = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

            if ($fileType !== "pdf") {
                echo "<script>alert('Only PDF files allowed');</script>";
            } else {

                if (!is_dir("uploads")) {
                    mkdir("uploads", 0777, true);
                }

                $safeFileName = preg_replace("/[^a-zA-Z0-9._-]/", "", $fileName);
                $newFileName = time() . "_" . $safeFileName;

                if (move_uploaded_file($fileTmp, "uploads/" . $newFileName)) {

                    $stmt = $conn->prepare("
                        INSERT INTO review_schedule 
                        (subject, remaining_seconds, original_seconds, status, pdf_file)
                        VALUES (?, ?, ?, 'stopped', ?)
                    ");

                    $stmt->bind_param("siis", $subject, $seconds, $seconds, $newFileName);
                    $stmt->execute();

                    header("Location: review.php");
                    exit();
                } else {
                    echo "<script>alert('Failed to upload PDF file.');</script>";
                }
            }
        } else {
            echo "<script>alert('Please upload a PDF file.');</script>";
        }
    }
}

/* =========================
   PAGINATION
========================= */
$limit = 5;

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) {
    $page = 1;
}

$totalResult = $conn->query("SELECT COUNT(*) AS total FROM review_schedule");
$totalRow = $totalResult->fetch_assoc();
$totalReviews = (int)$totalRow['total'];

$totalPages = ($totalReviews > 0) ? (int)ceil($totalReviews / $limit) : 1;

if ($page > $totalPages) {
    $page = $totalPages;
}

$start = ($page - 1) * $limit;

$result = $conn->query("
    SELECT * FROM review_schedule
    ORDER BY id DESC
    LIMIT $start, $limit
");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Review Schedule</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" type="image/png" href="logo1.png">
</head>
<body>

<header class="main-header">
    <div class="header-left">
        <a href="index.php" class="logo-link">
            <h1 class="logo">📚 EduPro</h1>
        </a>
    </div>

    <div class="header-center">
        <a href="review.php" class="nav-link nav-pill nav-review active">Review</a>
        <a href="class.php" class="nav-link nav-pill nav-classes">Classes</a>
    </div>

    <div class="header-right">
        <span class="welcome">
            Hi, <?php echo htmlspecialchars($_SESSION['username']); ?>
        </span>
        <a href="logout.php" class="logout-btn">Logout</a>
    </div>
</header>

<div class="container review-container">

    <div class="card fade-in review-card add-review-card">
        <h2 class="section-title">➕ Add Review</h2>

        <form method="POST" enctype="multipart/form-data" class="review-form modern-form improved-form">

            <div class="input-group">
                <label>Subject</label>
                <input type="text" name="subject" placeholder="Enter subject" required>
            </div>

            <div class="input-group timer-input-group">
                <label>Timer Duration</label>
                <div class="timer-fields">
                    <input type="number" name="hours" placeholder="Hours" min="0" value="0" required>
                    <input type="number" name="minutes" placeholder="Minutes" min="0" max="59" value="0" required>
                </div>
                <small class="timer-help-text">Set hours and/or minutes</small>
            </div>

            <div class="input-group file-group">
                <label>Upload PDF</label>
                <input type="file" name="pdf" accept="application/pdf" required>
            </div>

            <div class="input-group btn-group">
                <button type="submit" name="add" class="add-btn">Add Review</button>
            </div>

        </form>
    </div>

    <div class="card fade-in review-card table-card">
        <h2 class="section-title">📚 Your Reviews</h2>

        <div class="table-wrapper">
            <table class="modern-table">
                <tr>
                    <th>Subject</th>
                    <th>Timer</th>
                    <th>PDF</th>
                    <th>Actions</th>
                </tr>

                <?php if ($result && $result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <?php $startUnix = isset($row['start_time_unix']) ? (int)$row['start_time_unix'] : 0; ?>
                        <tr>
                            <td class="subject-cell"><?php echo htmlspecialchars($row['subject']); ?></td>

                            <td class="timer"
                                data-id="<?php echo (int)$row['id']; ?>"
                                data-seconds="<?php echo (int)$row['remaining_seconds']; ?>"
                                data-original-seconds="<?php echo (int)$row['original_seconds']; ?>"
                                data-status="<?php echo htmlspecialchars($row['status']); ?>"
                                data-start-unix="<?php echo $startUnix; ?>">
                            </td>

                            <td>
                                <a class="pdf-link"
                                   href="uploads/<?php echo htmlspecialchars($row['pdf_file']); ?>"
                                   target="_blank">
                                   View PDF
                                </a>
                            </td>

                            <td class="action-buttons">
                                <button type="button" onclick="startTimer(<?php echo (int)$row['id']; ?>)">Start</button>
                                <button type="button" onclick="stopTimer(<?php echo (int)$row['id']; ?>)">Stop</button>
                                <button type="button" onclick="resetTimer(<?php echo (int)$row['id']; ?>)">Reset</button>

                                <?php if ($row['status'] == 'done'): ?>
                                    <span class="done-label">✔ Done</span>
                                <?php else: ?>
                                    <button
                                        type="button"
                                        class="done-btn open-done-modal"
                                        data-review-id="<?php echo (int)$row['id']; ?>">
                                        Done
                                    </button>
                                <?php endif; ?>

                                <a class="delete-btn delete-review-btn"
                                   href="delete_review.php?id=<?php echo (int)$row['id']; ?>">
                                   Delete
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" class="empty-reviews">No reviews found.</td>
                    </tr>
                <?php endif; ?>
            </table>
        </div>

        <?php if ($totalReviews > 0): ?>
            <div class="pagination-wrap">
                <div class="pagination-info">
                    Showing <?php echo $start + 1; ?>-<?php echo min($start + $limit, $totalReviews); ?> of <?php echo $totalReviews; ?> reviews
                </div>

                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="review.php?page=<?php echo $page - 1; ?>" class="page-btn">Prev</a>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a href="review.php?page=<?php echo $i; ?>" class="page-btn <?php echo ($i == $page) ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <a href="review.php?page=<?php echo $page + 1; ?>" class="page-btn">Next</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

</div>

<!-- LOGOUT MODAL -->
<div id="logoutModal" class="logout-modal-overlay">
    <div class="logout-modal">
        <button type="button" class="logout-modal-close" id="closeLogoutModal">&times;</button>

        <div class="logout-modal-icon">🔒</div>
        <h3>Confirm Logout</h3>
        <p>Are you sure you want to logout from your account?</p>

        <div class="logout-modal-actions">
            <button type="button" class="logout-cancel-btn" id="cancelLogoutBtn">Cancel</button>
            <button type="button" class="logout-confirm-btn" id="confirmLogoutBtn">Yes, Logout</button>
        </div>
    </div>
</div>

<!-- TIMER FINISHED MODAL -->
<div id="timerFinishedModal" class="timer-finished-overlay">
    <div class="timer-finished-modal">
        <div class="timer-finished-icon">⏰</div>
        <h3>Time's Up!</h3>
        <p id="timerFinishedText">Your review timer has finished.</p>
        <button type="button" id="closeTimerFinishedModal" class="timer-finished-btn">OK</button>
    </div>
</div>

<!-- DELETE MODAL -->
<div id="deleteModal" class="logout-modal-overlay">
    <div class="logout-modal">
        <button type="button" class="logout-modal-close" id="closeDeleteModal">&times;</button>

        <div class="logout-modal-icon">🗑️</div>
        <h3>Confirm Delete</h3>
        <p>Are you sure you want to delete this review?</p>

        <div class="logout-modal-actions">
            <button type="button" class="logout-cancel-btn" id="cancelDeleteBtn">Cancel</button>
            <button type="button" class="logout-confirm-btn" id="confirmDeleteBtn">Yes, Delete</button>
        </div>
    </div>
</div>

<!-- DONE MODAL -->
<div id="doneModal" class="logout-modal-overlay">
    <div class="logout-modal">
        <button type="button" class="logout-modal-close" id="closeDoneModal">&times;</button>

        <div class="logout-modal-icon">✅</div>
        <h3>Confirm Done</h3>
        <p>Are you sure you're done with this review?</p>

        <div class="logout-modal-actions">
            <button type="button" class="logout-cancel-btn" id="cancelDoneBtn">Cancel</button>

            <form method="POST" id="doneForm" style="display:inline;">
                <input type="hidden" name="review_id" id="doneReviewId">
                <button type="submit" name="mark_done" class="logout-confirm-btn">Yes, I'm Done</button>
            </form>
        </div>
    </div>
</div>

<!-- FLOATING TIMER -->
<div id="floatingTimer" class="floating-timer hidden">
    <div id="floatingTimerHeader" class="floating-timer-header">
        <div class="floating-timer-title-wrap">
            <span class="floating-timer-dot"></span>
            <span class="floating-timer-title" id="floatingTimerTitle">Active Review Timer</span>
        </div>

        <div class="floating-timer-header-actions">
            <button type="button" id="floatingMinimizeBtn" class="floating-timer-icon-btn">—</button>
            <button type="button" id="floatingCloseBtn" class="floating-timer-icon-btn">×</button>
        </div>
    </div>

    <div id="floatingTimerBody" class="floating-timer-body">
        <div class="floating-timer-subject-label">Subject</div>
        <div id="floatingTimerSubject" class="floating-timer-subject">No active timer</div>

        <div id="floatingTimerDisplay" class="floating-timer-display">0m 0s</div>

        <div class="floating-timer-actions floating-timer-actions-3">
            <button type="button" id="floatingStopBtn" class="floating-stop-btn">Stop</button>
            <button type="button" id="floatingResumeBtn" class="floating-resume-btn">Resume</button>
            <button type="button" id="floatingResetBtn" class="floating-reset-btn">Reset</button>
        </div>
    </div>
</div>

<footer id="dashboardFooter" class="dashboard-footer">
    <div class="dashboard-footer-content">
        <div>
            <div class="footer-logo">🎓 EduPro</div>
            <div class="footer-text">
                Angelo B.
            </div>

            <a href="https://mail.google.com/mail/?view=cm&fs=1&to=edwinangelobautista7@gmail.com"
                target="_blank"
               class="footer-email">
                📧 edwinangelobautista7@gmail.com
            </a>
        </div>

        <div style="text-align:right">
            <div class="footer-copy">
                © <?php echo date("Y"); ?> EduPro
            </div>
            <div class="footer-credit">
                Made for you to focus with love.
            </div>
        </div>
    </div>
</footer>

<script src="script.js"></script>

<script>
document.addEventListener("DOMContentLoaded", function () {

    const footer = document.getElementById("dashboardFooter");

    function checkFooter() {
        if (window.scrollY > 120) {
            footer.classList.add("show-footer");
        } else {
            footer.classList.remove("show-footer");
        }
    }

    window.addEventListener("scroll", checkFooter);
    checkFooter();

    const doneModal = document.getElementById("doneModal");
    const closeDoneModal = document.getElementById("closeDoneModal");
    const cancelDoneBtn = document.getElementById("cancelDoneBtn");
    const doneReviewId = document.getElementById("doneReviewId");
    const openDoneButtons = document.querySelectorAll(".open-done-modal");

    function openDoneModal(reviewId) {
        doneReviewId.value = reviewId;
        doneModal.classList.add("show");
        document.body.classList.add("modal-open");
    }

    function hideDoneModal() {
        doneModal.classList.remove("show");
        document.body.classList.remove("modal-open");
    }

    openDoneButtons.forEach(function (button) {
        button.addEventListener("click", function () {
            const reviewId = this.getAttribute("data-review-id");
            openDoneModal(reviewId);
        });
    });

    if (closeDoneModal) {
        closeDoneModal.addEventListener("click", hideDoneModal);
    }

    if (cancelDoneBtn) {
        cancelDoneBtn.addEventListener("click", hideDoneModal);
    }

    if (doneModal) {
        doneModal.addEventListener("click", function (e) {
            if (e.target === doneModal) {
                hideDoneModal();
            }
        });
    }

});
</script>
</body>
</html>