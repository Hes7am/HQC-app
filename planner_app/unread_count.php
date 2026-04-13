<?php
require_once 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['count' => 0]);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    // Get user's last_read_at
    $stmt = $pdo->prepare('SELECT last_read_at FROM users WHERE id = ?');
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    $lastRead = $user['last_read_at'] ?? null;

    if ($lastRead) {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) as cnt FROM messages
             WHERE created_at > ? AND user_id != ?'
        );
        $stmt->execute([$lastRead, $user_id]);
    } else {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) as cnt FROM messages WHERE user_id != ?'
        );
        $stmt->execute([$user_id]);
    }

    $row = $stmt->fetch();
    echo json_encode(['count' => (int)($row['cnt'] ?? 0)]);
} catch (Exception $e) {
    echo json_encode(['count' => 0]);
}
?>
