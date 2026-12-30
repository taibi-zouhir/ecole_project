<?php
// schedule/api/check_conflict.php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/functions.php';

header('Content-Type: application/json');

$db = getDB();

$day = $_GET['day'] ?? '';
$start = $_GET['start'] ?? '';
$end = $_GET['end'] ?? '';
$teacherId = (int)($_GET['teacher_id'] ?? 0);
$classId = (int)($_GET['class_id'] ?? 0);
$roomId = (int)($_GET['room_id'] ?? 0);
$excludeId = (int)($_GET['exclude_id'] ?? 0);

if (!$day || !$start || !$end) {
    echo json_encode(['error' => 'Missing parameters']);
    exit;
}

$conflicts = [];

// Base query pattern: 
// Overlap condition: (new_start < exist_end AND new_end > exist_start)
$overlapSql = "(start_time < :end AND end_time > :start) AND day_of_week = :day";
$params = [
    ':start' => $start,
    ':end' => $end,
    ':day' => $day
];

if ($excludeId > 0) {
    $overlapSql .= " AND id != :exclude";
    $params[':exclude'] = $excludeId;
}

// 1. Check Teacher Conflict
if ($teacherId > 0) {
    $stmtT = $db->prepare("SELECT id, class_id FROM schedules WHERE teacher_id = :tid AND $overlapSql");
    $pT = $params;
    $pT[':tid'] = $teacherId;
    $stmtT->execute($pT);
    if ($stmtT->fetch()) {
        $conflicts[] = "Le professeur est déjà occupé sur ce créneau.";
    }
}

// 2. Check Class Conflict
if ($classId > 0) {
    $stmtC = $db->prepare("SELECT id FROM schedules WHERE class_id = :cid AND $overlapSql");
    $pC = $params;
    $pC[':cid'] = $classId;
    $stmtC->execute($pC);
    if ($stmtC->fetch()) {
        $conflicts[] = "La classe a déjà un cours programmé sur ce créneau.";
    }
}

// 3. Check Room Conflict
if ($roomId > 0) {
    $stmtR = $db->prepare("SELECT id FROM schedules WHERE room_id = :rid AND $overlapSql");
    $pR = $params;
    $pR[':rid'] = $roomId;
    $stmtR->execute($pR);
    if ($stmtR->fetch()) {
        $conflicts[] = "La salle est déjà réservée sur ce créneau.";
    }
}

if (count($conflicts) > 0) {
    echo json_encode(['has_conflict' => true, 'messages' => $conflicts]);
} else {
    echo json_encode(['has_conflict' => false]);
}
