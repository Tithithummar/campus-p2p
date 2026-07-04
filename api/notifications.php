<?php
// api/notifications.php
// Returns a small JSON list of notifications for the current user.
session_start();
require_once __DIR__ . '/../config/config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    if (!isLoggedIn()) {
        // Return empty array for anonymous users (frontend handles empty state)
        echo json_encode([]);
        exit;
    }

    $db = getDB();
    // Attempt to read notifications table; adjust columns if your schema differs
    $stmt = $db->prepare("SELECT id, title, body, created_at, `read` FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 20");
    $stmt->execute([$_SESSION['user_id']]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $out = array_map(function($r) {
        return [
            'id' => $r['id'],
            'title' => $r['title'] ?? 'Notification',
            'body'  => $r['body'] ?? '',
            'time'  => isset($r['created_at']) ? timeAgo($r['created_at']) : '',
            'unread'=> isset($r['read']) ? ($r['read'] == 0) : false,
        ];
    }, $rows ?: []);

    echo json_encode($out);
    exit;

} catch (Throwable $e) {
    // If the DB/table doesn't exist or any error occurs, return sample data so the UI still works
    $sample = [
        [ 'id' => 1, 'title' => 'Welcome to CampusP2P', 'body' => 'Your account is ready.', 'time' => 'just now', 'unread' => true ],
        [ 'id' => 2, 'title' => 'New message', 'body' => 'You have a reply on your doubt.', 'time' => '1h ago', 'unread' => false ],
    ];
    echo json_encode($sample);
    exit;
}
