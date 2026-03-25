<?php
session_start();

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

include "db.php";

/* =========================
   COUNTS
========================= */
$review_count = $conn->query("SELECT * FROM review_schedule")->num_rows;
$class_count  = $conn->query("SELECT * FROM class_schedule")->num_rows;

$done_result = $conn->query("SELECT COUNT(*) as total FROM review_schedule WHERE status='done'");
$done = $done_result->fetch_assoc()['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" type="image/png" href="logo1.png">
</head>
<body>

<header class="main-header">
    <div class="header-left">
        <a href="index.php" class="logo-link">
            <h1 class="logo">🎓 EduPro</h1>
        </a>
    </div>

    <div class="header-right">
        <span class="welcome">Hi, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
        <a href="logout.php" class="logout-btn">Logout</a>
    </div>
</header>

<div class="container dashboard-container">

    <section class="dashboard-hero fade-in">
        <div class="dashboard-hero-left">
            <p class="dashboard-badge">STUDENT PORTAL</p>
            <h2 class="dashboard-main-title">
                Welcome back, <?php echo htmlspecialchars($_SESSION['username']); ?> 👋
            </h2>

            <p class="dashboard-subtitle">
                Goodluck Love ❤ magaral ka mabuti.
            </p>

            <div class="dashboard-hero-actions">
                <a href="review.php" class="hero-btn primary-hero-btn">Open Review</a>
                <a href="class.php" class="hero-btn secondary-hero-btn">Open Classes</a>
            </div>
        </div>

        <div class="dashboard-hero-right">
            <div class="clock-card">
                <div class="clock-label">Current Time</div>
                <h3 id="clock" class="clock">--:--:--</h3>
                <p id="clockDate" class="clock-date"></p>
                <p class="clock-note">
                    Manage your school schedule better every day
                </p>
            </div>
        </div>
    </section>

    <section class="dashboard-overview card fade-in">

        <div class="section-top">
            <div>
                <p class="section-kicker">OVERVIEW</p>
                <h2 class="dashboard-title">📊 Dashboard Overview</h2>
            </div>
        </div>

        <div class="stats-grid">

            <div class="stat-card review-card">
                <div class="stat-glow"></div>
                <div class="stat-icon">📝</div>
                <div class="stat-info">
                    <h3>Review Schedules</h3>
                    <p><?php echo $review_count; ?></p>
                    <span class="stat-desc">Total review plans saved</span>
                </div>
            </div>

            <div class="stat-card class-card">
                <div class="stat-glow"></div>
                <div class="stat-icon">📚</div>
                <div class="stat-info">
                    <h3>Class Schedules</h3>
                    <p><?php echo $class_count; ?></p>
                    <span class="stat-desc">Total class entries available</span>
                </div>
            </div>

            <div class="stat-card done-card">
                <div class="stat-glow"></div>
                <div class="stat-icon">✅</div>
                <div class="stat-info">
                    <h3>Done Reviews</h3>
                    <p><?php echo $done; ?></p>
                    <span class="stat-desc">Completed reviews</span>
                </div>
            </div>

        </div>

    </section>

    <footer id="dashboardFooter" class="dashboard-footer">
        <div class="dashboard-footer-content">
            <div class="footer-left">
                <h3 class="footer-logo">🎓 EduPro</h3>
                <p class="footer-text">
                    Angelo B.
                </p>

                <a href="https://mail.google.com/mail/?view=cm&fs=1&to=edwinangelobautista7@gmail.com" 
                   target="_blank" 
                   rel="noopener noreferrer"
                   class="footer-email">
                    📧 edwinangelobautista7@gmail.com
                </a>
            </div>

            <div class="footer-right">
                <p class="footer-copy">
                    © <?php echo date("Y"); ?> EduPro. All rights reserved.
                </p>
                <p class="footer-credit">
                    Made for you to focus with love.
                </p>
            </div>
        </div>
    </footer>
</div>

<div class="bg-layer">
    <div class="mountain m1"></div>
    <div class="mountain m2"></div>
    <div class="mountain m3"></div>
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

<script>
document.addEventListener("DOMContentLoaded", function () {
    const footer = document.getElementById("dashboardFooter");
    const clock = document.getElementById("clock");
    const clockDate = document.getElementById("clockDate");

    function toggleFooterOnScroll() {
        if (window.scrollY > 120) {
            footer.classList.add("show-footer");
        } else {
            footer.classList.remove("show-footer");
        }
    }

    function updateClock() {
        const now = new Date();

        let hours = now.getHours();
        let minutes = now.getMinutes();
        let seconds = now.getSeconds();

        let ampm = hours >= 12 ? "PM" : "AM";
        hours = hours % 12;
        hours = hours ? hours : 12;

        hours = hours < 10 ? "0" + hours : hours;
        minutes = minutes < 10 ? "0" + minutes : minutes;
        seconds = seconds < 10 ? "0" + seconds : seconds;

        if (clock) {
            clock.textContent = hours + ":" + minutes + ":" + seconds + " " + ampm;
        }

        if (clockDate) {
            clockDate.textContent = now.toLocaleDateString("en-US", {
                weekday: "long",
                year: "numeric",
                month: "long",
                day: "numeric"
            });
        }
    }

    window.addEventListener("scroll", toggleFooterOnScroll);
    toggleFooterOnScroll();

    updateClock();
    setInterval(updateClock, 1000);

    /* DASHBOARD LOGOUT MODAL */
    const logoutBtn = document.querySelector(".logout-btn");
    const logoutModal = document.getElementById("logoutModal");
    const closeLogoutModal = document.getElementById("closeLogoutModal");
    const cancelLogoutBtn = document.getElementById("cancelLogoutBtn");
    const confirmLogoutBtn = document.getElementById("confirmLogoutBtn");

    function openLogoutModal() {
        if (logoutModal) {
            logoutModal.classList.add("show");
            document.body.classList.add("modal-open");
        }
    }

    function hideLogoutModal() {
        if (logoutModal) {
            logoutModal.classList.remove("show");
            document.body.classList.remove("modal-open");
        }
    }

    if (logoutBtn) {
        logoutBtn.addEventListener("click", function (e) {
            e.preventDefault();
            openLogoutModal();
        });
    }

    if (closeLogoutModal) {
        closeLogoutModal.addEventListener("click", hideLogoutModal);
    }

    if (cancelLogoutBtn) {
        cancelLogoutBtn.addEventListener("click", hideLogoutModal);
    }

    if (confirmLogoutBtn) {
        confirmLogoutBtn.addEventListener("click", function () {
            window.location.href = "logout.php";
        });
    }

    if (logoutModal) {
        logoutModal.addEventListener("click", function (e) {
            if (e.target === logoutModal) {
                hideLogoutModal();
            }
        });
    }
});
</script>

<script src="script.js"></script>
</body>
</html>