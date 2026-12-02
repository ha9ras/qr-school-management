<?php
// ==========================================
// Student Dashboard
// ==========================================
require_once 'config.php';

// Check if logged in as Student
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Student') {
    header('Location: index.php');
    exit;
}

$student_id = $_SESSION['user_id'];
$student_name = $_SESSION['user_name'];
$class_id = isset($_SESSION['class_id']) ? $_SESSION['class_id'] : '';

// --- Fetch the selected class name ---
$selected_class_name = '';
if (!empty($class_id)) {
    $stmt = $conn->prepare("SELECT sub.subject_name FROM Classes c JOIN Subjects sub ON c.subject_id = sub.subject_id WHERE c.class_id = ?");
    $stmt->bind_param("s", $class_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()) {
        $selected_class_name = $row['subject_name'];
    }
    $stmt->close();
}

// --- Fetch student info ---
$stmt = $conn->prepare("SELECT final_grade FROM Students WHERE student_id = ?");
$stmt->bind_param("s", $student_id);
$stmt->execute();
$result = $stmt->get_result();
$student_info = $result->fetch_assoc();
$final_grade = $student_info['final_grade'];
$stmt->close();

// --- Fetch enrolled classes ---
$classes = [];
$stmt = $conn->prepare("
    SELECT c.class_id, c.semester, sub.subject_name, 
           t.first_name AS teacher_first, t.last_name AS teacher_last
    FROM Enrollments e
    JOIN Classes c ON e.class_id = c.class_id
    JOIN Subjects sub ON c.subject_id = sub.subject_id
    JOIN Teachers t ON c.teacher_id = t.teacher_id
    WHERE e.student_id = ?
");
$stmt->bind_param("s", $student_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $classes[] = $row;
}
$stmt->close();

// --- Fetch grades (filtered by class if selected) ---
$grades = [];
if (!empty($class_id)) {
    $stmt = $conn->prepare("
        SELECT g.score, ex.exam_name, ex.exam_date, sub.subject_name
        FROM Grades g
        JOIN Exams ex ON g.exam_id = ex.exam_id
        JOIN Classes c ON ex.class_id = c.class_id
        JOIN Subjects sub ON c.subject_id = sub.subject_id
        WHERE g.student_id = ? AND c.class_id = ?
        ORDER BY ex.exam_date DESC
    ");
    $stmt->bind_param("ss", $student_id, $class_id);
} else {
    $stmt = $conn->prepare("
        SELECT g.score, ex.exam_name, ex.exam_date, sub.subject_name
        FROM Grades g
        JOIN Exams ex ON g.exam_id = ex.exam_id
        JOIN Classes c ON ex.class_id = c.class_id
        JOIN Subjects sub ON c.subject_id = sub.subject_id
        WHERE g.student_id = ?
        ORDER BY ex.exam_date DESC
    ");
    $stmt->bind_param("s", $student_id);
}
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $grades[] = $row;
}
$stmt->close();

// --- Fetch attendance records (filtered by class if selected) ---
$attendance = [];
if (!empty($class_id)) {
    $stmt = $conn->prepare("
        SELECT DATE_FORMAT(a.date, '%Y-%m-%d') as att_date, DATE_FORMAT(a.date, '%h:%i %p') as att_time, a.status, sub.subject_name
        FROM Attendance a
        JOIN Classes c ON a.class_id = c.class_id
        JOIN Subjects sub ON c.subject_id = sub.subject_id
        WHERE a.student_id = ? AND a.class_id = ?
        ORDER BY a.date DESC
        LIMIT 20
    ");
    $stmt->bind_param("ss", $student_id, $class_id);
} else {
    $stmt = $conn->prepare("
        SELECT DATE_FORMAT(a.date, '%Y-%m-%d') as att_date, DATE_FORMAT(a.date, '%h:%i %p') as att_time, a.status, sub.subject_name
        FROM Attendance a
        JOIN Classes c ON a.class_id = c.class_id
        JOIN Subjects sub ON c.subject_id = sub.subject_id
        WHERE a.student_id = ?
        ORDER BY a.date DESC
        LIMIT 20
    ");
    $stmt->bind_param("s", $student_id);
}
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $attendance[] = $row;
}
$stmt->close();

// --- Stats ---
$total_classes = count($classes);
$total_exams = count($grades);
$present_count = 0;
$absent_count = 0;
foreach ($attendance as $a) {
    if ($a['status'] === 'Present') $present_count++;
    if ($a['status'] === 'Absent') $absent_count++;
}
$total_attendance = count($attendance);
$attendance_rate = $total_attendance > 0 ? round(($present_count / $total_attendance) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - School Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <!-- Navigation Bar -->
    <nav class="navbar">
        <a href="#" class="navbar-brand">
            <div class="logo-icon">🎓</div>
            <h1>School Management</h1>
        </a>
        <div class="navbar-user">
            <span class="role-badge student">Student</span>
            <span class="user-name"><?php echo htmlspecialchars($student_name); ?></span>
            <a href="logout.php" class="btn-logout">Sign Out</a>
        </div>
    </nav>

    <!-- Dashboard Content -->
    <div class="dashboard">

        <div class="dashboard-header">
            <h2>Welcome, <?php echo htmlspecialchars(explode(' ', $student_name)[0]); ?> 👋</h2>
            <p>View your academic progress, grades, and attendance records
                <?php if (!empty($selected_class_name)): ?>
                    for <strong style="color: var(--accent-blue);"><?php echo htmlspecialchars($selected_class_name); ?></strong>
                <?php endif; ?>
            </p>
        </div>

        <?php if (!empty($class_id)): ?>
        <div class="attendance-banner">
            <div class="banner-icon">✅</div>
            <div>
                <div class="banner-text">Attendance logged for <?php echo htmlspecialchars($selected_class_name); ?> today!</div>
                <div class="banner-sub">Your presence has been automatically recorded for this class.</div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Stats Row -->
        <div class="stats-row">
            <div class="stat-card blue">
                <div class="stat-icon">📚</div>
                <div class="stat-value"><?php echo $total_classes; ?></div>
                <div class="stat-label">Enrolled Classes</div>
            </div>
            <div class="stat-card green">
                <div class="stat-icon">📊</div>
                <div class="stat-value">
                    <?php if ($final_grade !== null): ?>
                        <?php echo $final_grade; ?>%
                    <?php else: ?>
                        —
                    <?php endif; ?>
                </div>
                <div class="stat-label">Overall Grade</div>
            </div>
            <div class="stat-card purple">
                <div class="stat-icon">📝</div>
                <div class="stat-value"><?php echo $total_exams; ?></div>
                <div class="stat-label">Exams Taken</div>
            </div>
            <div class="stat-card amber">
                <div class="stat-icon">📅</div>
                <div class="stat-value"><?php echo $attendance_rate; ?>%</div>
                <div class="stat-label">Attendance Rate</div>
            </div>
        </div>

        <!-- Grades Table -->
        <div class="data-section">
            <h3>📊 My Grades</h3>
            <?php if (count($grades) > 0): ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Subject</th>
                        <th>Exam</th>
                        <th>Date</th>
                        <th>Score</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($grades as $g): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($g['subject_name']); ?></td>
                        <td><?php echo htmlspecialchars($g['exam_name']); ?></td>
                        <td><?php echo $g['exam_date']; ?></td>
                        <td>
                            <?php
                                $score = $g['score'];
                                $class = $score >= 85 ? 'high' : ($score >= 60 ? 'mid' : 'low');
                            ?>
                            <span class="score-badge <?php echo $class; ?>"><?php echo $score; ?></span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
                <p style="color: var(--text-muted); text-align: center; padding: 24px;">No grades recorded yet.</p>
            <?php endif; ?>
        </div>

        <!-- Enrolled Classes -->
        <div class="data-section">
            <h3>📚 My Classes</h3>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Subject</th>
                        <th>Teacher</th>
                        <th>Semester</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($classes as $c): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($c['subject_name']); ?></td>
                        <td><?php echo htmlspecialchars($c['teacher_first'] . ' ' . $c['teacher_last']); ?></td>
                        <td><?php echo htmlspecialchars($c['semester']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Attendance History -->
        <div class="data-section">
            <h3>📅 Attendance History</h3>
            <?php if (count($attendance) > 0): ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Subject</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($attendance as $a): ?>
                    <tr>
                        <td><?php echo $a['att_date']; ?></td>
                        <td><?php echo $a['att_time']; ?></td>
                        <td><?php echo htmlspecialchars($a['subject_name']); ?></td>
                        <td>
                            <?php
                                $status = $a['status'];
                                $badge = strtolower($status);
                            ?>
                            <span class="status-badge <?php echo $badge; ?>"><?php echo $status; ?></span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
                <p style="color: var(--text-muted); text-align: center; padding: 24px;">No attendance records yet.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
