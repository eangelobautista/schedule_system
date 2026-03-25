let timers = {};
let notifiedTimers = {};
let resettingTimers = {};
let alertSound = new Audio("sounds/alarm.mp3");

const ACTIVE_TIMER_KEY = "activeReviewTimer";
const FLOATING_TIMER_STATE_KEY = "floatingTimerState";
const TIMER_NOTIFIED_KEY = "reviewTimerNotified";

alertSound.preload = "auto";
alertSound.volume = 1.0;

document.addEventListener("DOMContentLoaded", function () {
    initClock();
    initNavAnimation();
    initLogoutModal();
    initTimerFinishedModal();
    initDeleteModal();
    initKeyboardShortcuts();
    initReviewTimers();
    initFloatingTimer();
    startFloatingTimerWatcher();
    prepareAlertSound();
});

/* ================================================= */
/* ================= AUDIO ========================= */
/* ================================================= */

function prepareAlertSound() {
    function unlockAudio() {
        alertSound.play()
            .then(() => {
                alertSound.pause();
                alertSound.currentTime = 0;
            })
            .catch(() => {});

        document.removeEventListener("click", unlockAudio);
        document.removeEventListener("keydown", unlockAudio);
    }

    document.addEventListener("click", unlockAudio, { once: true });
    document.addEventListener("keydown", unlockAudio, { once: true });
}

function playAlertSound() {
    try {
        let playCount = 0;
        const maxPlays = 3;

        alertSound.pause();
        alertSound.currentTime = 0;

        const playAgain = function () {
            playCount++;

            alertSound.currentTime = 0;
            alertSound.play().catch(() => {});

            if (playCount < maxPlays) {
                alertSound.onended = playAgain;
            } else {
                alertSound.onended = null;
            }
        };

        playAgain();
    } catch (error) {
        console.log("Audio playback failed:", error);
    }
}

/* ================================================= */
/* ================= CLOCK ========================= */
/* ================================================= */

function initClock() {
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

        const timeString = `${hours}:${minutes}:${seconds} ${ampm}`;

        const dateString = now.toLocaleDateString(undefined, {
            weekday: "long",
            year: "numeric",
            month: "long",
            day: "numeric"
        });

        const clock = document.getElementById("clock");
        if (clock) {
            clock.innerHTML = `
                ${timeString}<br>
                <span class="clock-date">${dateString}</span>
            `;
        }
    }

    updateClock();
    setInterval(updateClock, 1000);
}

/* ================================================= */
/* ================= NAV =========================== */
/* ================================================= */

function initNavAnimation() {
    document.querySelectorAll(".nav-link").forEach(link => {
        link.addEventListener("click", function (e) {
            e.preventDefault();
            const targetUrl = this.href;

            this.classList.add("nav-tap");

            setTimeout(() => {
                window.location.href = targetUrl;
            }, 400);
        });
    });
}

/* ================================================= */
/* ================= LOGOUT MODAL ================== */
/* ================================================= */

function initLogoutModal() {
    const logoutModal = document.getElementById("logoutModal");
    const logoutConfirmBtn = document.getElementById("confirmLogoutBtn");
    const logoutCancelBtn = document.getElementById("cancelLogoutBtn");
    const logoutCloseBtn = document.getElementById("closeLogoutModal");

    let logoutTargetUrl = "logout.php";

    function openLogoutModal(targetUrl) {
        if (!logoutModal) return;
        logoutTargetUrl = targetUrl || "logout.php";
        logoutModal.classList.add("show");
        document.body.classList.add("modal-open");
    }

    function closeLogoutModal() {
        if (!logoutModal) return;
        logoutModal.classList.remove("show");
        document.body.classList.remove("modal-open");
    }

    document.querySelectorAll(".logout-btn").forEach(btn => {
        btn.addEventListener("click", function (e) {
            e.preventDefault();
            openLogoutModal(this.getAttribute("href"));
        });
    });

    if (logoutConfirmBtn) {
        logoutConfirmBtn.addEventListener("click", function () {
            window.location.href = logoutTargetUrl;
        });
    }

    if (logoutCancelBtn) logoutCancelBtn.addEventListener("click", closeLogoutModal);
    if (logoutCloseBtn) logoutCloseBtn.addEventListener("click", closeLogoutModal);

    if (logoutModal) {
        logoutModal.addEventListener("click", function (e) {
            if (e.target === logoutModal) closeLogoutModal();
        });
    }

    window.closeLogoutModal = closeLogoutModal;
}

/* ================================================= */
/* ============ TIMER FINISHED MODAL =============== */
/* ================================================= */

function initTimerFinishedModal() {
    const timerFinishedModal = document.getElementById("timerFinishedModal");
    const closeTimerFinishedModalBtn = document.getElementById("closeTimerFinishedModal");
    const timerFinishedText = document.getElementById("timerFinishedText");

    function showTimerFinishedModal(subject) {
        if (!timerFinishedModal) return;

        if (timerFinishedText) {
            timerFinishedText.textContent = `"${subject}" timer has finished.`;
        }

        timerFinishedModal.classList.add("show");
        document.body.classList.add("modal-open");
    }

    function closeTimerFinishedModal() {
        if (!timerFinishedModal) return;
        timerFinishedModal.classList.remove("show");
        document.body.classList.remove("modal-open");
    }

    if (closeTimerFinishedModalBtn) {
        closeTimerFinishedModalBtn.addEventListener("click", closeTimerFinishedModal);
    }

    if (timerFinishedModal) {
        timerFinishedModal.addEventListener("click", function (e) {
            if (e.target === timerFinishedModal) {
                closeTimerFinishedModal();
            }
        });
    }

    window.showTimerFinishedModal = showTimerFinishedModal;
    window.closeTimerFinishedModal = closeTimerFinishedModal;
}

/* ================================================= */
/* ================= DELETE MODAL ================== */
/* ================================================= */

function initDeleteModal() {
    const deleteModal = document.getElementById("deleteModal");
    const confirmDeleteBtn = document.getElementById("confirmDeleteBtn");
    const cancelDeleteBtn = document.getElementById("cancelDeleteBtn");
    const closeDeleteModalBtn = document.getElementById("closeDeleteModal");

    let deleteTargetUrl = "";

    function openDeleteModal(targetUrl) {
        if (!deleteModal) return;
        deleteTargetUrl = targetUrl;
        deleteModal.classList.add("show");
        document.body.classList.add("modal-open");
    }

    function closeDeleteModal() {
        if (!deleteModal) return;
        deleteModal.classList.remove("show");
        document.body.classList.remove("modal-open");
    }

    document.querySelectorAll(".delete-review-btn").forEach(btn => {
        btn.addEventListener("click", function (e) {
            e.preventDefault();
            openDeleteModal(this.getAttribute("href"));
        });
    });

    if (confirmDeleteBtn) {
        confirmDeleteBtn.addEventListener("click", function () {
            if (deleteTargetUrl) {
                window.location.href = deleteTargetUrl;
            }
        });
    }

    if (cancelDeleteBtn) {
        cancelDeleteBtn.addEventListener("click", closeDeleteModal);
    }

    if (closeDeleteModalBtn) {
        closeDeleteModalBtn.addEventListener("click", closeDeleteModal);
    }

    if (deleteModal) {
        deleteModal.addEventListener("click", function (e) {
            if (e.target === deleteModal) {
                closeDeleteModal();
            }
        });
    }

    window.closeDeleteModal = closeDeleteModal;
}

/* ================================================= */
/* ============== KEYBOARD SHORTCUTS =============== */
/* ================================================= */

function initKeyboardShortcuts() {
    document.addEventListener("keydown", function (e) {
        if (e.key === "Escape") {
            const logoutModal = document.getElementById("logoutModal");
            const timerFinishedModal = document.getElementById("timerFinishedModal");
            const deleteModal = document.getElementById("deleteModal");

            if (logoutModal && logoutModal.classList.contains("show") && typeof window.closeLogoutModal === "function") {
                window.closeLogoutModal();
            }

            if (timerFinishedModal && timerFinishedModal.classList.contains("show") && typeof window.closeTimerFinishedModal === "function") {
                window.closeTimerFinishedModal();
            }

            if (deleteModal && deleteModal.classList.contains("show") && typeof window.closeDeleteModal === "function") {
                window.closeDeleteModal();
            }
        }
    });
}

/* ================================================= */
/* ================ FINISHED STATE ================= */
/* ================================================= */

function getNotifiedTimers() {
    try {
        const raw = localStorage.getItem(TIMER_NOTIFIED_KEY);
        return raw ? JSON.parse(raw) : {};
    } catch (error) {
        return {};
    }
}

function isTimerNotified(id) {
    const notified = getNotifiedTimers();
    return !!notified[String(id)];
}

function setTimerNotified(id, value) {
    const notified = getNotifiedTimers();

    if (value) {
        notified[String(id)] = true;
    } else {
        delete notified[String(id)];
    }

    localStorage.setItem(TIMER_NOTIFIED_KEY, JSON.stringify(notified));
}

/* ================================================= */
/* ================ REVIEW TIMERS ================== */
/* ================================================= */

function initReviewTimers() {
    document.querySelectorAll(".timer").forEach(td => {
        const id = String(td.dataset.id || "");
        let seconds = parseInt(td.dataset.seconds, 10) || 0;

        const originalSecondsAttr =
            td.getAttribute("data-original-seconds") ||
            td.dataset.originalSeconds ||
            td.dataset.originalseconds ||
            "0";

        const originalSeconds = parseInt(originalSecondsAttr, 10) || 0;
        const status = td.dataset.status || "stopped";
        const startUnix = parseInt(td.dataset.startUnix, 10) || 0;

        let subject = "Your review";
        const row = td.closest("tr");
        if (row) {
            const subjectCell = row.querySelector(".subject-cell");
            if (subjectCell) {
                subject = subjectCell.textContent.trim();
            }
        }

        if (status === "running" && startUnix > 0) {
            const nowUnix = Math.floor(Date.now() / 1000);
            const elapsed = nowUnix - startUnix;
            seconds = seconds - elapsed;
            if (seconds < 0) seconds = 0;
        }

        timers[id] = {
            id: id,
            subject: subject,
            seconds: seconds,
            originalSeconds: originalSeconds,
            interval: null,
            element: td
        };

        updateDisplay(id);

        if (status === "running" && seconds > 0) {
            setActiveFloatingTimer(id, seconds, "running");
            runTimer(id);
        }
    });

    restoreFloatingTimerFromStorage();
}

/* ================================================= */
/* ================= DISPLAY ======================= */
/* ================================================= */

function updateDisplay(id) {
    if (!timers[id]) return;

    let sec = timers[id].seconds;
    let el = timers[id].element;

    if (el) {
        if (sec <= 0) {
            timers[id].seconds = 0;
            el.innerHTML = "<span class='time-up'>⛔ TIME UP</span>";
            el.style.color = "#ff4b5c";
            el.style.fontWeight = "bold";
        } else {
            el.innerHTML = `<span class="time-display">${formatTime(sec)}</span>`;
            el.style.color = "";
            el.style.fontWeight = "";
        }
    }

    if (sec <= 0) {
        if (timers[id].interval) {
            clearInterval(timers[id].interval);
            timers[id].interval = null;
        }

        if (!isTimerNotified(id) && !resettingTimers[id]) {
            notifiedTimers[id] = true;
            setTimerNotified(id, true);

            playAlertSound();

            if (typeof window.showTimerFinishedModal === "function") {
                window.showTimerFinishedModal(timers[id].subject || "Your review");
            }
        }
    } else {
        notifiedTimers[id] = false;
        setTimerNotified(id, false);
    }

    updateFloatingTimerUI();
}

function formatTime(sec) {
    sec = Math.max(0, parseInt(sec, 10) || 0);

    let h = Math.floor(sec / 3600);
    let m = Math.floor((sec % 3600) / 60);
    let s = sec % 60;

    if (h > 0) {
        return `${h}h ${m}m ${s}s`;
    }
    return `${m}m ${s}s`;
}

/* ================================================= */
/* ================= RUN TIMER ===================== */
/* ================================================= */

function runTimer(id) {
    if (!timers[id]) return;
    if (timers[id].interval) return;

    timers[id].interval = setInterval(() => {
        if (!timers[id]) return;

        const stored = getActiveFloatingTimer();
        if (stored && String(stored.id) === String(id) && stored.status === "running") {
            const remaining = getRemainingFromStorage(stored);
            timers[id].seconds = remaining;
        }

        if (timers[id].seconds <= 0) {
            timers[id].seconds = 0;
            clearInterval(timers[id].interval);
            timers[id].interval = null;
            updateDisplay(id);
            saveTimer(id, 0, "stopped");
            clearActiveFloatingTimerIfMatches(id);
            return;
        }

        updateDisplay(id);
    }, 1000);
}

/* ================================================= */
/* ================= ACTIONS ======================= */
/* ================================================= */

function startTimer(id) {
    resumeTimer(id);
}

function resumeTimer(id) {
    if (timers[id]) {
        if (timers[id].seconds <= 0) return;

        Object.keys(timers).forEach(timerId => {
            if (timers[timerId] && timerId !== String(id)) {
                clearInterval(timers[timerId].interval);
                timers[timerId].interval = null;
            }
        });

        clearInterval(timers[id].interval);
        timers[id].interval = null;

        notifiedTimers[id] = false;
        setTimerNotified(id, false);
        setActiveFloatingTimer(id, timers[id].seconds, "running");
        setFloatingTimerHiddenState(false);
        saveTimer(id, timers[id].seconds, "running");
        runTimer(id);
        updateFloatingTimerUI();
        return;
    }

    const stored = getActiveFloatingTimer();
    if (stored && String(stored.id) === String(id)) {
        const remaining = getRemainingFromStorage(stored);
        stored.seconds = remaining;
        stored.status = "running";
        stored.endTime = Date.now() + (remaining * 1000);
        localStorage.setItem(ACTIVE_TIMER_KEY, JSON.stringify(stored));
        setTimerNotified(id, false);
        setFloatingTimerHiddenState(false);
        saveTimer(id, remaining, "running");
        updateFloatingTimerUI();
    }
}

function stopTimer(id) {
    const stored = getActiveFloatingTimer();

    if (timers[id]) {
        clearInterval(timers[id].interval);
        timers[id].interval = null;

        setActiveFloatingTimer(id, timers[id].seconds, "stopped");
        saveTimer(id, timers[id].seconds, "stopped");
        updateDisplay(id);
        updateFloatingTimerUI();
        return;
    }

    if (stored && String(stored.id) === String(id)) {
        const remaining = stored.status === "running"
            ? getRemainingFromStorage(stored)
            : (parseInt(stored.seconds, 10) || 0);

        setStoredFloatingTimerSeconds(id, remaining, "stopped");
        saveTimer(id, remaining, "stopped");
        updateFloatingTimerUI();
    }
}

function resetTimer(id) {
    resettingTimers[id] = true;

    if (timers[id]) {
        clearInterval(timers[id].interval);
        timers[id].interval = null;
    }

    notifiedTimers[id] = false;
    setTimerNotified(id, false);

    try {
        alertSound.pause();
        alertSound.currentTime = 0;
        alertSound.onended = null;
    } catch (error) {}

    if (typeof window.closeTimerFinishedModal === "function") {
        window.closeTimerFinishedModal();
    }

    fetch("reset_timer.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },
        body: "id=" + encodeURIComponent(id)
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === "success") {
            const originalSeconds = parseInt(data.original_seconds, 10) || 0;

            if (timers[id]) {
                timers[id].seconds = originalSeconds;
                timers[id].originalSeconds = originalSeconds;

                if (timers[id].element) {
                    timers[id].element.innerHTML = `<span class="time-display">${formatTime(originalSeconds)}</span>`;
                    timers[id].element.style.color = "";
                    timers[id].element.style.fontWeight = "";
                    timers[id].element.dataset.seconds = String(originalSeconds);
                    timers[id].element.dataset.status = "stopped";
                    timers[id].element.setAttribute("data-original-seconds", String(originalSeconds));
                    timers[id].element.dataset.originalSeconds = String(originalSeconds);
                    timers[id].element.dataset.startUnix = "0";
                }
            }

            const stored = getActiveFloatingTimer();
            if (stored && String(stored.id) === String(id)) {
                stored.seconds = originalSeconds;
                stored.originalSeconds = originalSeconds;
                stored.status = "stopped";
                stored.endTime = null;
                localStorage.setItem(ACTIVE_TIMER_KEY, JSON.stringify(stored));
            }

            updateDisplay(id);
            updateFloatingTimerUI();
        } else {
            alert("Reset failed: " + (data.status || "unknown_error"));
        }
    })
    .catch(error => {
        console.error("Reset failed:", error);
        alert("Reset failed");
    })
    .finally(() => {
        setTimeout(() => {
            delete resettingTimers[id];
        }, 150);
    });
}

function saveTimer(id, seconds, status) {
    const numericSeconds = Math.max(0, parseInt(seconds, 10) || 0);

    fetch("update_timer.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body:
            "id=" + encodeURIComponent(id) +
            "&seconds=" + encodeURIComponent(numericSeconds) +
            "&status=" + encodeURIComponent(status)
    })
    .catch(error => {
        console.error("Save timer failed:", error);
    });
}

/* ================================================= */
/* ============= FLOATING TIMER STORAGE ============ */
/* ================================================= */

function setActiveFloatingTimer(id, secondsOverride = null, statusOverride = "running") {
    if (!timers[id]) {
        const stored = getActiveFloatingTimer();
        if (stored && String(stored.id) === String(id)) {
            const seconds = secondsOverride !== null ? secondsOverride : (parseInt(stored.seconds, 10) || 0);
            const status = statusOverride || stored.status || "running";

            stored.seconds = Math.max(0, parseInt(seconds, 10) || 0);
            stored.status = status;
            stored.endTime = status === "running" ? Date.now() + (stored.seconds * 1000) : null;

            localStorage.setItem(ACTIVE_TIMER_KEY, JSON.stringify(stored));
        }
        return;
    }

    const seconds = secondsOverride !== null ? secondsOverride : timers[id].seconds;
    const status = statusOverride || "running";

    const data = {
        id: String(id),
        subject: timers[id].subject || "Your review",
        originalSeconds: timers[id].originalSeconds,
        seconds: Math.max(0, parseInt(seconds, 10) || 0),
        status: status,
        endTime: status === "running"
            ? Date.now() + (Math.max(0, parseInt(seconds, 10) || 0) * 1000)
            : null
    };

    localStorage.setItem(ACTIVE_TIMER_KEY, JSON.stringify(data));
}

function setStoredFloatingTimerSeconds(id, seconds, status = "stopped") {
    const stored = getActiveFloatingTimer();
    if (!stored || String(stored.id) !== String(id)) return;

    stored.seconds = Math.max(0, parseInt(seconds, 10) || 0);
    stored.status = status;

    if (status === "running") {
        stored.endTime = Date.now() + (stored.seconds * 1000);
    } else {
        stored.endTime = null;
    }

    localStorage.setItem(ACTIVE_TIMER_KEY, JSON.stringify(stored));
}

function getActiveFloatingTimer() {
    try {
        const raw = localStorage.getItem(ACTIVE_TIMER_KEY);
        if (!raw) return null;
        return JSON.parse(raw);
    } catch (error) {
        return null;
    }
}

function getFloatingTimerWindowState() {
    try {
        const raw = localStorage.getItem(FLOATING_TIMER_STATE_KEY);
        return raw ? JSON.parse(raw) : {};
    } catch (error) {
        return {};
    }
}

function setFloatingTimerHiddenState(isHidden) {
    const state = getFloatingTimerWindowState();
    state.hidden = !!isHidden;

    const floatingTimer = document.getElementById("floatingTimer");
    if (floatingTimer) {
        if (isHidden) {
            floatingTimer.classList.add("hidden");
        } else {
            floatingTimer.classList.remove("hidden");
        }
    }

    localStorage.setItem(FLOATING_TIMER_STATE_KEY, JSON.stringify(state));
}

function getRemainingFromStorage(stored) {
    if (!stored) return 0;

    if (stored.status === "stopped") {
        return Math.max(0, parseInt(stored.seconds, 10) || 0);
    }

    if (!stored.endTime) return Math.max(0, parseInt(stored.seconds, 10) || 0);

    return Math.max(0, Math.ceil((stored.endTime - Date.now()) / 1000));
}

function clearActiveFloatingTimer() {
    localStorage.removeItem(ACTIVE_TIMER_KEY);
    updateFloatingTimerUI();
}

function clearActiveFloatingTimerIfMatches(id) {
    const stored = getActiveFloatingTimer();
    if (stored && String(stored.id) === String(id)) {
        clearActiveFloatingTimer();
    }
}

/* ================================================= */
/* ============= FLOATING TIMER UI ================= */
/* ================================================= */

function initFloatingTimer() {
    const floatingTimer = document.getElementById("floatingTimer");
    if (!floatingTimer) return;

    const minimizeBtn = document.getElementById("floatingMinimizeBtn");
    const closeBtn = document.getElementById("floatingCloseBtn");
    const stopBtn = document.getElementById("floatingStopBtn");
    const resumeBtn = document.getElementById("floatingResumeBtn");
    const resetBtn = document.getElementById("floatingResetBtn");
    const header = document.getElementById("floatingTimerHeader");

    if (minimizeBtn) {
        minimizeBtn.addEventListener("click", function (e) {
            e.stopPropagation();
            floatingTimer.classList.toggle("minimized");
            saveFloatingTimerWindowState();
            updateFloatingTimerUI();
        });
    }

    if (closeBtn) {
        closeBtn.addEventListener("click", function (e) {
            e.preventDefault();
            e.stopPropagation();
            setFloatingTimerHiddenState(true);
        });
    }

    if (stopBtn) {
        stopBtn.addEventListener("click", function () {
            const stored = getActiveFloatingTimer();
            if (!stored) return;
            stopTimer(stored.id);
        });
    }

    if (resumeBtn) {
        resumeBtn.addEventListener("click", function () {
            const stored = getActiveFloatingTimer();
            if (!stored) return;
            resumeTimer(stored.id);
        });
    }

    if (resetBtn) {
        resetBtn.addEventListener("click", function () {
            const stored = getActiveFloatingTimer();
            if (!stored) return;
            resetTimer(stored.id);
        });
    }

    if (header) {
        makeFloatingTimerDraggable(floatingTimer, header);
    }

    restoreFloatingTimerWindowState();
    updateFloatingTimerUI();
}

function restoreFloatingTimerFromStorage() {
    const stored = getActiveFloatingTimer();
    if (!stored) {
        updateFloatingTimerUI();
        return;
    }

    const remaining = getRemainingFromStorage(stored);

    if (remaining <= 0) {
        saveTimer(stored.id, 0, "stopped");
        clearActiveFloatingTimer();
        return;
    }

    if (timers[stored.id]) {
        timers[stored.id].seconds = remaining;
        updateDisplay(stored.id);
    }

    updateFloatingTimerUI();
}

function updateFloatingTimerUI() {
    const floatingTimer = document.getElementById("floatingTimer");
    const subjectEl = document.getElementById("floatingTimerSubject");
    const displayEl = document.getElementById("floatingTimerDisplay");
    const stopBtn = document.getElementById("floatingStopBtn");
    const resumeBtn = document.getElementById("floatingResumeBtn");
    const titleEl = document.getElementById("floatingTimerTitle");

    if (!floatingTimer || !subjectEl || !displayEl) return;

    const stored = getActiveFloatingTimer();
    const windowState = getFloatingTimerWindowState();

    if (!stored) {
        floatingTimer.classList.add("hidden");
        if (titleEl) {
            titleEl.textContent = "Active Review Timer";
        }
        return;
    }

    const remaining = getRemainingFromStorage(stored);

    if (remaining <= 0) {
        saveTimer(stored.id, 0, "stopped");
        clearActiveFloatingTimer();
        floatingTimer.classList.add("hidden");
        if (titleEl) {
            titleEl.textContent = "Active Review Timer";
        }
        return;
    }

    subjectEl.textContent = stored.subject || "Your review";
    displayEl.textContent = formatTime(remaining);

    if (stopBtn && resumeBtn) {
        if (stored.status === "stopped") {
            stopBtn.style.display = "none";
            resumeBtn.style.display = "inline-flex";
        } else {
            stopBtn.style.display = "inline-flex";
            resumeBtn.style.display = "inline-flex";
        }
    }

    if (timers[stored.id]) {
        timers[stored.id].seconds = remaining;
        if (timers[stored.id].element) {
            timers[stored.id].element.innerHTML = `<span class="time-display">${formatTime(remaining)}</span>`;
            timers[stored.id].element.style.color = "";
            timers[stored.id].element.style.fontWeight = "";
        }
    }

    if (titleEl) {
        if (floatingTimer.classList.contains("minimized")) {
            titleEl.textContent = formatTime(remaining);
        } else {
            titleEl.textContent = "Active Review Timer";
        }
    }

    if (windowState.hidden) {
        floatingTimer.classList.add("hidden");
        return;
    }

    floatingTimer.classList.remove("hidden");
}

function startFloatingTimerWatcher() {
    setInterval(() => {
        const stored = getActiveFloatingTimer();
        if (!stored) return;

        if (stored.status !== "running") {
            updateFloatingTimerUI();
            return;
        }

        const remaining = getRemainingFromStorage(stored);

        if (remaining <= 0) {
            saveTimer(stored.id, 0, "stopped");
            clearActiveFloatingTimer();

            if (timers[stored.id]) {
                timers[stored.id].seconds = 0;
                updateDisplay(stored.id);
            } else if (!isTimerNotified(stored.id) && !resettingTimers[stored.id]) {
                notifiedTimers[stored.id] = true;
                setTimerNotified(stored.id, true);
                playAlertSound();
            }

            return;
        }

        updateFloatingTimerUI();
    }, 1000);
}

function makeFloatingTimerDraggable(box, handle) {
    if (!box || !handle) return;

    let isDragging = false;
    let startX = 0;
    let startY = 0;
    let initialLeft = 0;
    let initialTop = 0;

    function onPointerDown(e) {
        if (
            e.target.closest("#floatingMinimizeBtn") ||
            e.target.closest("#floatingCloseBtn")
        ) {
            return;
        }

        isDragging = true;
        box.classList.add("dragging");

        const rect = box.getBoundingClientRect();

        if (!box.dataset.positioned) {
            box.style.left = rect.left + "px";
            box.style.top = rect.top + "px";
            box.style.right = "auto";
            box.style.bottom = "auto";
            box.dataset.positioned = "true";
        }

        startX = e.clientX;
        startY = e.clientY;
        initialLeft = parseFloat(box.style.left) || rect.left;
        initialTop = parseFloat(box.style.top) || rect.top;

        document.addEventListener("pointermove", onPointerMove);
        document.addEventListener("pointerup", onPointerUp);
    }

    function onPointerMove(e) {
        if (!isDragging) return;

        let newLeft = initialLeft + (e.clientX - startX);
        let newTop = initialTop + (e.clientY - startY);

        const maxLeft = window.innerWidth - box.offsetWidth;
        const maxTop = window.innerHeight - box.offsetHeight;

        newLeft = Math.max(8, Math.min(newLeft, maxLeft - 8));
        newTop = Math.max(8, Math.min(newTop, maxTop - 8));

        box.style.left = newLeft + "px";
        box.style.top = newTop + "px";
    }

    function onPointerUp() {
        if (!isDragging) return;

        isDragging = false;
        box.classList.remove("dragging");
        saveFloatingTimerWindowState();

        document.removeEventListener("pointermove", onPointerMove);
        document.removeEventListener("pointerup", onPointerUp);
    }

    handle.addEventListener("pointerdown", onPointerDown);
}

function saveFloatingTimerWindowState() {
    const floatingTimer = document.getElementById("floatingTimer");
    if (!floatingTimer) return;

    const oldState = getFloatingTimerWindowState();

    const state = {
        minimized: floatingTimer.classList.contains("minimized"),
        hidden: typeof oldState.hidden === "boolean"
            ? oldState.hidden
            : floatingTimer.classList.contains("hidden"),
        left: floatingTimer.style.left || "",
        top: floatingTimer.style.top || "",
        right: floatingTimer.style.right || "",
        bottom: floatingTimer.style.bottom || "",
        positioned: floatingTimer.dataset.positioned || ""
    };

    localStorage.setItem(FLOATING_TIMER_STATE_KEY, JSON.stringify(state));
}

function restoreFloatingTimerWindowState() {
    const floatingTimer = document.getElementById("floatingTimer");
    if (!floatingTimer) return;

    try {
        const raw = localStorage.getItem(FLOATING_TIMER_STATE_KEY);
        if (!raw) return;

        const state = JSON.parse(raw);

        if (state.minimized) {
            floatingTimer.classList.add("minimized");
        }

        if (state.hidden) {
            floatingTimer.classList.add("hidden");
        }

        if (state.left) floatingTimer.style.left = state.left;
        if (state.top) floatingTimer.style.top = state.top;
        if (state.right) floatingTimer.style.right = state.right;
        if (state.bottom) floatingTimer.style.bottom = state.bottom;
        if (state.positioned) floatingTimer.dataset.positioned = state.positioned;
    } catch (error) {
        console.error("Failed to restore floating timer state:", error);
    }
}