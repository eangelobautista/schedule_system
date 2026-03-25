<?php
session_start();

if(!isset($_SESSION['username'])){
    header("Location: login.php");
    exit();
}

include "db.php";

// --- ADD CLASS LOGIC ---
if(isset($_POST['add'])){
    $subject = trim($_POST['subject']);
    $day = $_POST['day'];
    $start = $_POST['start_time'];
    $end = $_POST['end_time'];

    if(strtolower($subject) == "vacant" || ($start == "00:00" && $end == "00:00")){
        $conn->query("INSERT INTO class_schedule (subject, class_day, start_time, end_time)
                      VALUES ('Vacant','$day','00:00:00','00:00:00')");
        header("Location: class.php");
        exit();
    }

    if($end <= $start){
        echo "<script>alert('End time must be later than start time');</script>";
    } else {
        $conn->query("INSERT INTO class_schedule (subject, class_day, start_time, end_time)
                      VALUES ('$subject','$day','$start','$end')");
        header("Location: class.php");
        exit();
    }
}

// --- FETCH SCHEDULE DATA ---
$days = ["Monday","Tuesday","Wednesday","Thursday","Friday","Saturday","Sunday"];
$result = $conn->query("SELECT * FROM class_schedule ORDER BY start_time ASC");
$schedule = [];

while($row = $result->fetch_assoc()){
    $day = $row['class_day'];
    $isVacant = (strtolower($row['subject']) == "vacant" || ($row['start_time'] == "00:00:00" && $row['end_time'] == "00:00:00"));

    if($isVacant){
        $schedule[$day][] = "
        <div style='margin: 8px; padding: 10px; text-align: center; background: #f8f9fa; border-left: 3px solid #ccc; border-radius: 6px; box-shadow: 0 1px 4px rgba(0,0,0,0.05);'>
            <strong style='display: block; margin-bottom: 4px; color: #95a5a6; font-size: 0.85em; text-transform: uppercase; letter-spacing: 0.5px;'>Vacant</strong>
            <a href='delete_class.php?id=".$row['id']."' style='color: #e74c3c; text-decoration: none; font-weight: bold; font-size: 0.75em; display: inline-block; padding: 2px 8px; border-radius: 4px; background: #fff5f5; border: 1px solid #ff000022;'>Delete</a>
        </div>";
    } else {
        $schedule[$day][] = "
        <div style='margin: 8px; padding: 10px; background: #ffffff; border-left: 3px solid #3498db; border-radius: 6px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); position: relative; text-align: center;'>
            <strong style='display: block; margin-bottom: 2px; color: #2c3e50; font-size: 0.9em; text-transform: uppercase;'>".htmlspecialchars($row['subject'])."</strong>
            <div style='font-size: 0.75em; color: #5dade2; font-weight: 600; margin-bottom: 6px;'>
                🕒 ".date("g:i A", strtotime($row['start_time']))." - ".date("g:i A", strtotime($row['end_time']))."
            </div>
            <a href='delete_class.php?id=".$row['id']."' style='color: #e74c3c; text-decoration: none; font-weight: bold; font-size: 0.75em; display: inline-block; padding: 2px 8px; border-radius: 4px; background: #fff5f5; border: 1px solid #ff000022;'>Delete</a>
        </div>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Class Schedule</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" type="image/png" href="logo1.png">
    <style>
        .modern-form select {
            background-color: #fff;
            border: 1px solid #ddd;
            border-radius: 10px; 
            padding: 12px 15px;
            font-size: 14px;
            color: #333;
            outline: none;
            width: 100%;
            height: 45px;
            appearance: none; 
            cursor: pointer;
            background-image: url('data:image/svg+xml;charset=US-ASCII,<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="%23333" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>');
            background-repeat: no-repeat;
            background-position: right 10px center;
            background-size: 14px;
            transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
        }

        .modern-form select:focus {
            border-color: #3498db;
            box-shadow: 0 0 10px rgba(52, 152, 219, 0.3);
            transform: translateY(-2px);
            background-color: #fcfdff;
        }

        .modern-form input[type="text"] {
            height: 45px;
            border-radius: 10px;
            border: 1px solid #ddd;
            padding: 12px 15px;
            width: 100%;
            box-sizing: border-box;
            transition: all 0.3s ease;
        }

        .modern-form input[type="text"]:focus {
            border-color: #3498db;
            outline: none;
        }

        .input-label {
            display: block;
            color: #ffffff; 
            font-size: 0.85em;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .input-group {
            display: flex;
            flex-direction: column;
            flex: 1;
        }

        .modern-form {
            display: flex;
            align-items: flex-end;
            gap: 15px;
            width: 100%;
        }

        .add-btn {
            height: 45px;
            margin: 0;
            white-space: nowrap;
            transition: transform 0.2s ease;
        }

        .add-btn:active {
            transform: scale(0.95);
        }
    </style>
</head>
<body style="background-color: #f0f2f5;">

<header class="main-header">
    <div class="header-left">
        <a href="index.php" class="logo-link">
            <h1 class="logo">🎓 EduPro</h1>
        </a>
    </div>

    <div class="header-center">
        <a href="review.php" class="nav-link nav-pill nav-review">Review</a>
        <a href="class.php" class="nav-link nav-pill nav-classes active">Classes</a>
    </div>

    <div class="header-right">
        <span class="welcome">Hi, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
        <a href="logout.php" class="logout-btn">Logout</a>
    </div>
</header>

<div class="container review-container">

    <div class="card fade-in review-card add-review-card">
        <h2 class="section-title">➕ Add Class</h2>
        <form method="POST" class="review-form modern-form">
            
            <div class="input-group">
                <label class="input-label">Subject</label>
                <input type="text" name="subject" placeholder="Enter Subject" required>
            </div>

            <div class="input-group">
                <label class="input-label">Day</label>
                <select name="day" required>
                    <option value="" disabled selected>Select Day</option>
                    <?php foreach($days as $d): ?>
                        <option value="<?php echo $d; ?>"><?php echo $d; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="input-group">
                <label class="input-label">Start Time</label>
                <select name="start_time" required>
                    <option value="" disabled selected>---</option>
                    <?php
                    for ($h = 6; $h <= 21; $h++) {
                        foreach (['00', '30'] as $m) {
                            $time = sprintf("%02d:%s", $h, $m);
                            echo "<option value='$time'>" . date("g:i A", strtotime($time)) . "</option>";
                        }
                    }
                    ?>
                </select>
            </div>
            
            <div class="input-group">
                <label class="input-label">End Time</label>
                <select name="end_time" required>
                    <option value="" disabled selected>---</option>
                    <?php
                    for ($h = 6; $h <= 21; $h++) {
                        foreach (['00', '30'] as $m) {
                            $time = sprintf("%02d:%s", $h, $m);
                            echo "<option value='$time'>" . date("g:i A", strtotime($time)) . "</option>";
                        }
                    }
                    ?>
                </select>
            </div>

            <button type="submit" name="add" class="add-btn">Add Class</button>
        </form>
    </div>

    <div class="card fade-in review-card table-card">
        <h2 class="section-title">📅 Weekly Schedule</h2>

        <div class="table-wrapper">
            <table class="modern-table" style="width:100%; border-collapse: separate; border-spacing: 5px;">
                <thead>
                    <tr>
                        <?php foreach($days as $d): ?>
                            <th style="background-color: #2c3e50; color: #ecf0f1; padding: 15px; border-radius: 6px; font-weight: 600; text-transform: uppercase; font-size: 0.85em; letter-spacing: 0.5px;"><?php echo $d; ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                    <?php
                    foreach($days as $d){
                        echo "<td valign='top' style='min-width:160px; background: #fdfdfd; border-radius: 8px; border: 1px solid #eee; padding: 6px;'>";
                        if(isset($schedule[$d])){
                            foreach($schedule[$d] as $class_html){
                                echo $class_html;
                            }
                        } else {
                            echo "<div style='text-align:center; color:#ccd1d1; padding: 25px; font-style: italic; font-size: 0.8em;'>Free</div>";
                        }
                        echo "</td>";
                    }
                    ?>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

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

<footer id="dashboardFooter" class="dashboard-footer">
    <div class="dashboard-footer-content">
        <div>
            <div class="footer-logo">🎓 EduPro</div>
            <div class="footer-text">
                Angelo B.
            </div>

            <a href="https://mail.google.com/mail/?view=cm&fs=1&to=edwinangelobautista7@gmail.com," 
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

    function checkFooter(){
        if(window.scrollY > 120){
            footer.classList.add("show-footer");
        }else{
            footer.classList.remove("show-footer");
        }
    }

    window.addEventListener("scroll", checkFooter);
    checkFooter();

});
</script>
</body>
</html>