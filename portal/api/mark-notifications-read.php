<?php
require_once __DIR__ . '/../../includes/config.php';
requireClientLogin();
$db = getDB();
$userId = $_SESSION['user_id'];
$role = $_SESSION['role'];
$stmt = $db->prepare("UPDATE notifications SET is_read=1 WHERE for_user_id=? OR (for_user_id IS NULL AND for_role=?)");
$stmt->execute([$userId, $role]);
echo json_encode(['success' => true]);
