<?php
// ==========================================
// Edit / Delete Grade API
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

$action = isset($_POST['action']) ? $_POST['action'] : '';
$grade_id = isset($_POST['grade_id']) ? intval($_POST['grade_id']) : 0;

if ($grade_id <= 0 || !in_array($action, ['edit', 'delete'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters.']);
    exit;
}

// Get the student_id associated with this grade so we can recalculate their average
$student_id = '';
$stmt = $conn->prepare("SELECT student_id FROM Grades WHERE grade_id = ?");
$stmt->bind_param("i", $grade_id);
$stmt->execute();
$res = $stmt->get_result();
if ($row = $res->fetch_assoc()) {
    $student_id = $row['student_id'];
}
$stmt->close();

if (empty($student_id)) {
    echo json_encode(['success' => false, 'message' => 'Grade record not found.']);
    exit;
}

if ($action === 'delete') {
    $stmt = $conn->prepare("DELETE FROM Grades WHERE grade_id = ?");
    $stmt->bind_param("i", $grade_id);
    if ($stmt->execute()) {
        $message = "Grade deleted successfully!";
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to delete grade.']);
        exit;
    }
    $stmt->close();
} 
else if ($action === 'edit') {
    $new_score = isset($_POST['new_score']) ? floatval($_POST['new_score']) : -1;
    if ($new_score < 0 || $new_score > 100) {
        echo json_encode(['success' => false, 'message' => 'Score must be between 0 and 100.']);
        exit;
    }
    
    $stmt = $conn->prepare("UPDATE Grades SET score = ? WHERE grade_id = ?");
    $stmt->bind_param("di", $new_score, $grade_id);
    if ($stmt->execute()) {
        $message = "Grade updated successfully!";
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update grade.']);
        exit;
    }
    $stmt->close();
}

// RECALCULATE FINAL GRADE (Since the trigger only fires on INSERT)
$new_avg = 0;
$stmt = $conn->prepare("SELECT AVG(score) as new_avg FROM Grades WHERE student_id = ?");
$stmt->bind_param("s", $student_id);
$stmt->execute();
$res = $stmt->get_result();
if ($row = $res->fetch_assoc()) {
    $new_avg = $row['new_avg'] !== null ? $row['new_avg'] : NULL;
}
$stmt->close();

$stmt = $conn->prepare("UPDATE Students SET final_grade = ? WHERE student_id = ?");
$stmt->bind_param("ds", $new_avg, $student_id);
$stmt->execute();
$stmt->close();

echo json_encode(['success' => true, 'message' => $message]);
$conn->close();
?>
