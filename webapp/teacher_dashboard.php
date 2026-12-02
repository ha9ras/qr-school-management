<?php
// ==========================================
// Teacher Dashboard
// ==========================================
require_once 'config.php';

// Check if logged in as Teacher
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Teacher') {
    header('Location: index.php');
    exit;
}

$teacher_id = $_SESSION['user_id'];
$teacher_name = $_SESSION['user_name'];

// --- Fetch teacher's classes ---
$classes = [];
$stmt = $conn->prepare("
    SELECT c.class_id, c.semester, sub.subject_name
    FROM Classes c
    JOIN Subjects sub ON c.subject_id = sub.subject_id
    WHERE c.teacher_id = ?
");
$stmt->bind_param("s", $teacher_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $classes[] = $row;
}
$stmt->close();

// --- Fetch all students in this teacher's classes ---
$students = [];
$stmt = $conn->prepare("
    SELECT DISTINCT s.student_id, s.first_name, s.last_name, s.final_grade
    FROM Students s
    JOIN Enrollments e ON s.student_id = e.student_id
    JOIN Classes c ON e.class_id = c.class_id
    WHERE c.teacher_id = ?
    ORDER BY s.last_name, s.first_name
");
$stmt->bind_param("s", $teacher_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $students[] = $row;
}
$stmt->close();

// --- Fetch all exams for this teacher's classes ---
$exams = [];
$stmt = $conn->prepare("
    SELECT ex.exam_id, ex.exam_name, ex.exam_date, c.class_id, sub.subject_name
    FROM Exams ex
    JOIN Classes c ON ex.class_id = c.class_id
    JOIN Subjects sub ON c.subject_id = sub.subject_id
    WHERE c.teacher_id = ?
    ORDER BY ex.exam_date DESC
");
$stmt->bind_param("s", $teacher_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $exams[] = $row;
}
$stmt->close();

// --- Fetch recent grades entered ---
$recent_grades = [];
$stmt = $conn->prepare("
    SELECT g.grade_id, s.first_name, s.last_name, g.score, ex.exam_name, sub.subject_name
    FROM Grades g
    JOIN Students s ON g.student_id = s.student_id
    JOIN Exams ex ON g.exam_id = ex.exam_id
    JOIN Classes c ON ex.class_id = c.class_id
    JOIN Subjects sub ON c.subject_id = sub.subject_id
    WHERE c.teacher_id = ?
    ORDER BY g.grade_id DESC
    LIMIT 10
");
$stmt->bind_param("s", $teacher_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $recent_grades[] = $row;
}
$stmt->close();

// --- Fetch recent attendance ---
$recent_attendance = [];
$stmt = $conn->prepare("
    SELECT s.first_name, s.last_name, DATE_FORMAT(a.date, '%Y-%m-%d') as att_date, DATE_FORMAT(a.date, '%h:%i %p') as att_time, a.status, sub.subject_name
    FROM Attendance a
    JOIN Students s ON a.student_id = s.student_id
    JOIN Classes c ON a.class_id = c.class_id
    JOIN Subjects sub ON c.subject_id = sub.subject_id
    WHERE c.teacher_id = ?
    ORDER BY a.attendance_id DESC
    LIMIT 10
");
$stmt->bind_param("s", $teacher_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $recent_attendance[] = $row;
}
$stmt->close();

// --- Stats ---
$total_students = count($students);
$total_classes = count($classes);
$total_exams = count($exams);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard - School Management System</title>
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
            <span class="role-badge teacher">Teacher</span>
            <span class="user-name"><?php echo htmlspecialchars($teacher_name); ?></span>
            <a href="logout.php" class="btn-logout">Sign Out</a>
        </div>
    </nav>

    <!-- Dashboard Content -->
    <div class="dashboard">

        <div class="dashboard-header">
            <h2>Welcome, <?php echo htmlspecialchars(explode(' ', $teacher_name)[0]); ?> 👋</h2>
            <p>Manage your classes, enter grades, and track student performance</p>
        </div>

        <!-- Stats Row -->
        <div class="stats-row">
            <div class="stat-card blue">
                <div class="stat-icon">👨‍🎓</div>
                <div class="stat-value"><?php echo $total_students; ?></div>
                <div class="stat-label">My Students</div>
            </div>
            <div class="stat-card purple">
                <div class="stat-icon">📚</div>
                <div class="stat-value"><?php echo $total_classes; ?></div>
                <div class="stat-label">My Classes</div>
            </div>
            <div class="stat-card amber">
                <div class="stat-icon">📝</div>
                <div class="stat-value"><?php echo $total_exams; ?></div>
                <div class="stat-label">Total Exams</div>
            </div>
        </div>

        <!-- Grade Entry Form -->
        <div class="data-section">
            <h3>📝 Enter New Grade</h3>
            <form class="grade-form" id="grade-form" onsubmit="submitGrade(event)">
                <div class="form-group">
                    <label for="grade-student">Student</label>
                    <select id="grade-student" name="student_id" required>
                        <option value="">Select Student...</option>
                        <?php foreach ($students as $s): ?>
                        <option value="<?php echo $s['student_id']; ?>">
                            <?php echo htmlspecialchars($s['first_name'] . ' ' . $s['last_name'] . ' (' . $s['student_id'] . ')'); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="grade-exam">Exam</label>
                    <select id="grade-exam" name="exam_id" required>
                        <option value="">Select Exam...</option>
                        <?php foreach ($exams as $e): ?>
                        <option value="<?php echo $e['exam_id']; ?>">
                            <?php echo htmlspecialchars($e['exam_name'] . ' - ' . $e['subject_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="grade-score">Score</label>
                    <input type="number" id="grade-score" name="score" min="0" max="100" step="0.01" placeholder="85.00" required>
                </div>
                <button type="submit" class="btn-submit" id="grade-btn">Add Grade</button>
            </form>
        </div>

        <!-- My Classes -->
        <div class="data-section">
            <h3>📚 My Classes</h3>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Class ID</th>
                        <th>Subject</th>
                        <th>Semester</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($classes as $c): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($c['class_id']); ?></td>
                        <td><?php echo htmlspecialchars($c['subject_name']); ?></td>
                        <td><?php echo htmlspecialchars($c['semester']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- My Students -->
        <div class="data-section">
            <h3>👨‍🎓 My Students</h3>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Final Grade</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $s): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($s['student_id']); ?></td>
                        <td><?php echo htmlspecialchars($s['first_name'] . ' ' . $s['last_name']); ?></td>
                        <td>
                            <?php if ($s['final_grade'] !== null):
                                $score = $s['final_grade'];
                                $class = $score >= 85 ? 'high' : ($score >= 60 ? 'mid' : 'low');
                            ?>
                                <span class="score-badge <?php echo $class; ?>"><?php echo $score; ?>%</span>
                            <?php else: ?>
                                <span style="color: var(--text-muted);">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Recent Grades -->
        <div class="data-section">
            <h3>📊 Recent Grades</h3>
            <table class="data-table" id="grades-table">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Subject</th>
                        <th>Exam</th>
                        <th>Score</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_grades as $g): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($g['first_name'] . ' ' . $g['last_name']); ?></td>
                        <td><?php echo htmlspecialchars($g['subject_name']); ?></td>
                        <td><?php echo htmlspecialchars($g['exam_name']); ?></td>
                        <td>
                            <?php
                                $score = $g['score'];
                                $class = $score >= 85 ? 'high' : ($score >= 60 ? 'mid' : 'low');
                            ?>
                            <span class="score-badge <?php echo $class; ?>" id="score-<?php echo $g['grade_id']; ?>"><?php echo $score; ?></span>
                        </td>
                        <td>
                            <button onclick="editGrade(<?php echo $g['grade_id']; ?>, <?php echo $score; ?>)" style="background:none; border:none; cursor:pointer; font-size:16px; transition: 0.2s;" onmouseover="this.style.transform='scale(1.2)'" onmouseout="this.style.transform='scale(1)'" title="Edit">✏️</button>
                            <button onclick="deleteGrade(<?php echo $g['grade_id']; ?>)" style="background:none; border:none; cursor:pointer; font-size:16px; margin-left:12px; transition: 0.2s;" onmouseover="this.style.transform='scale(1.2)'" onmouseout="this.style.transform='scale(1)'" title="Delete">🗑️</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Recent Attendance -->
        <div class="data-section">
            <h3>📅 Recent Attendance</h3>
            <?php if (count($recent_attendance) > 0): ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Subject</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_attendance as $a): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($a['first_name'] . ' ' . $a['last_name']); ?></td>
                        <td><?php echo htmlspecialchars($a['subject_name']); ?></td>
                        <td><?php echo $a['att_date']; ?></td>
                        <td><?php echo $a['att_time']; ?></td>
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
                <p style="color: var(--text-muted); text-align: center; padding: 24px;">No attendance records found.</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Toast Notification -->
    <div class="toast" id="toast"></div>

    <script>
        function submitGrade(event) {
            event.preventDefault();
            const form = document.getElementById('grade-form');
            const btn = document.getElementById('grade-btn');
            const formData = new FormData(form);

            btn.textContent = 'Saving...';
            btn.disabled = true;

            fetch('enter_grade.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    showToast('✅ Grade added successfully!', 'success');
                    form.reset();
                    // Reload to refresh the tables
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showToast('❌ ' + data.message, 'error');
                }
                btn.textContent = 'Add Grade';
                btn.disabled = false;
            })
            .catch(err => {
                showToast('❌ Server error.', 'error');
                btn.textContent = 'Add Grade';
                btn.disabled = false;
            });
        }

        function showToast(message, type) {
            const toast = document.getElementById('toast');
            toast.textContent = message;
            toast.className = 'toast ' + type;
            setTimeout(() => { toast.className = 'toast'; }, 3000);
        }

        function editGrade(gradeId, currentScore) {
            const newScore = prompt("Enter new score (0-100):", currentScore);
            if (newScore === null || newScore.trim() === '') return;
            
            const parsedScore = parseFloat(newScore);
            if (isNaN(parsedScore) || parsedScore < 0 || parsedScore > 100) {
                showToast('❌ Invalid score. Must be between 0 and 100.', 'error');
                return;
            }

            const formData = new FormData();
            formData.append('action', 'edit');
            formData.append('grade_id', gradeId);
            formData.append('new_score', parsedScore);

            fetch('edit_grade.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    showToast('✅ ' + data.message, 'success');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showToast('❌ ' + data.message, 'error');
                }
            });
        }

        function deleteGrade(gradeId) {
            if (!confirm("Are you sure you want to delete this grade? This will recalculate the student's final average.")) return;

            const formData = new FormData();
            formData.append('action', 'delete');
            formData.append('grade_id', gradeId);

            fetch('edit_grade.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    showToast('✅ ' + data.message, 'success');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showToast('❌ ' + data.message, 'error');
                }
            });
        }
    </script>
</body>
</html>
