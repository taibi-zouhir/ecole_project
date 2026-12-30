<?php
// insurance/ajax_get_student_class.php
require_once __DIR__ . '/../config/config.php';
session_start();
if (!isset($_SESSION['admin_id'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$studentId = (int)($_GET['student_id'] ?? 0);
if ($studentId <= 0) {
    echo json_encode(['class_name' => '', 'class_id' => null]);
    exit;
}

$db = getDB();
$stmt = $db->prepare("
    SELECT c.id as class_id, c.name as class_name
    FROM students s
    LEFT JOIN classes c ON s.class_id = c.id
    WHERE s.id = :sid
");
$stmt->execute([':sid' => $studentId]);
$result = $stmt->fetch();

echo json_encode([
    'class_id'   => $result['class_id'] ?? null,
    'class_name' => $result['class_name'] ?? 'Non assigné',
]);
