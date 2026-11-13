<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';
header('Content-Type: application/json; charset=utf-8');
Auth::require();

$submissionId = (int)($_GET['submission_id'] ?? 0);

$stmt = getDB()->prepare("SELECT sender, message FROM chat_history WHERE submission_id = ? ORDER BY id ASC");
$stmt->execute([$submissionId]);
$history = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(['success' => true, 'history' => $history]);