<?php
// ==========================================
// Login API - Handles QR scan & manual login
// ==========================================
require_once 'config.php';

header('Content-Type: application/json');

$qr_code = '';
$manual_id = '';
$manual_name = '';
$class_id = '';

// Accept both GET (from scanner) and POST (from form)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $qr_code = isset($_POST['qr']) ? trim($_POST['qr']) : '';
    $manual_id = isset($_POST['user_id']) ? trim($_POST['user_id']) : '';
    $manual_name = isset($_POST['user_name']) ? trim($_POST['user_name']) : '';
    $class_id = isset($_POST['class_id']) ? trim($_POST['class_id']) : '';
} else {
    $qr_code = isset($_GET['qr']) ? trim($_GET['qr']) : '';
}

$found = false;
$role = 'Invalid';
$user_id = '';
$user_name = '';
$message = '';

// ==========================================
// STEP 1: Identify who scanned / logged in
// ==========================================

// --- QR Code Login ---
if (!empty($qr_code)) {
    // Check Teachers table first
    $stmt = $conn->prepare("SELECT teacher_id, first_name, last_name FROM Teachers WHERE qr_code = ? LIMIT 1");
    $stmt->bind_param("s", $qr_code);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $found = true;
        $role = 'Teacher';
        $user_id = $row['teacher_id'];
        $user_name = $row['first_name'] . ' ' . $row['last_name'];
    }
    $stmt->close();

    // If not a teacher, check Students table
    if (!$found) {
        $stmt = $conn->prepare("SELECT student_id, first_name, last_name FROM Students WHERE qr_code = ? LIMIT 1");
        $stmt->bind_param("s", $qr_code);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $found = true;
            $role = 'Student';
            $user_id = $row['student_id'];
            $user_name = $row['first_name'] . ' ' . $row['last_name'];
        }
        $stmt->close();
    }
}

// --- Manual Login (ID) ---
if (!$found && !empty($manual_id)) {
    // Check Teachers
    $stmt = $conn->prepare("SELECT teacher_id, first_name, last_name FROM Teachers WHERE teacher_id = ? LIMIT 1");
    $stmt->bind_param("s", $manual_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $found = true;
        $role = 'Teacher';
        $user_id = $row['teacher_id'];
        $user_name = $row['first_name'] . ' ' . $row['last_name'];
    }
    $stmt->close();

    // Check Students
    if (!$found) {
        $stmt = $conn->prepare("SELECT student_id, first_name, last_name FROM Students WHERE student_id = ? LIMIT 1");
        $stmt->bind_param("s", $manual_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $found = true;
            $role = 'Student';
            $user_id = $row['student_id'];
            $user_name = $row['first_name'] . ' ' . $row['last_name'];
        }
        $stmt->close();
    }
}

// ==========================================
// STEP 2: Validate based on role
// ==========================================

if ($found && $role === 'Student') {
    // RULE 1: Students MUST select a class
    if (empty($class_id)) {
        $found = false;
        $message = 'Students must select a classroom before logging in.';
    }

    // RULE 2: Students must be enrolled in the selected class
    if ($found && !empty($class_id)) {
        $stmt = $conn->prepare("SELECT enrollment_id FROM Enrollments WHERE student_id = ? AND class_id = ? LIMIT 1");
        $stmt->bind_param("ss", $user_id, $class_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows === 0) {
            $found = false;
            $message = 'You are not enrolled in this class.';
        }
        $stmt->close();
    }
}

if ($found && $role === 'Teacher') {
    // Teachers should NOT have a class selected (the "Teacher Login" option)
    // If they accidentally select a class, just ignore it
    $class_id = '';
}

// ==========================================
// STEP 3: Log attendance with date AND time
// ==========================================
if ($found && $role === 'Student' && !empty($class_id)) {
    $att_stmt = $conn->prepare("INSERT INTO Attendance (date, status, student_id, class_id) VALUES (NOW(), 'Present', ?, ?)");
    $att_stmt->bind_param("ss", $user_id, $class_id);
    $att_stmt->execute();
    $att_stmt->close();
}

// ==========================================
// STEP 4: Send signal to Arduino (runs in background)
// ==========================================
$script = '"' . __DIR__ . '/send_signal.py"';
if ($found) {
    pclose(popen('start /B py ' . $script . ' 1', 'r'));
} else {
    pclose(popen('start /B py ' . $script . ' 0', 'r'));
}

// ==========================================
// STEP 5: Save session
// ==========================================
if ($found) {
    $_SESSION['user_id'] = $user_id;
    $_SESSION['user_name'] = $user_name;
    $_SESSION['role'] = $role;
    $_SESSION['class_id'] = $class_id;
}

// ==========================================
// STEP 6: Return JSON response
// ==========================================
echo json_encode([
    'success' => $found,
    'role' => $role,
    'user_id' => $user_id,
    'user_name' => $user_name,
    'message' => $message,
    'redirect' => $found ? ($role === 'Teacher' ? 'teacher_dashboard.php' : 'student_dashboard.php') : ''
]);

$conn->close();
?>
