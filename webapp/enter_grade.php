<?php
// ==========================================
// Enter Grade API (called by teacher dashboard)
// ==========================================
require_once 'config.php';

header('Content-Type: application/json');

// Must be logged in as Teacher
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Teacher') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$student_id = isset($_POST['student_id']) ? trim($_POST['student_id']) : '';
$exam_id = isset($_POST['exam_id']) ? trim($_POST['exam_id']) : '';
$score = isset($_POST['score']) ? floatval($_POST['score']) : -1;

// Validate inputs
if (empty($student_id) || empty($exam_id) || $score < 0 || $score > 100) {
    echo json_encode(['success' => false, 'message' => 'Please fill in all fields with valid data.']);
    exit;
}

// Use the stored procedure to insert the grade
// This will also trigger trg_CalcFinalGrade to update final_grade!
$stmt = $conn->prepare("CALL sp_EnterGrade(?, ?, ?)");
$stmt->bind_param("dss", $score, $student_id, $exam_id);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Grade recorded successfully!']);
} else {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $stmt->error]);
}

$stmt->close();
$conn->close();
?>
