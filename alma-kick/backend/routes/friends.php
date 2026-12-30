<?php
// backend/routes/friends.php
require_once __DIR__ . '/../controllers/friends_controller.php';

return [
    'GET /friends' => function () use ($conn) {
        handleGetFriends($conn);
    },
    'POST /friends' => function () use ($conn) {
        handleAddFriend($conn);
    },
    'DELETE /friends' => function () use ($conn) {
        $friendId = $_GET['id'] ?? null;
        if (!$friendId) {
            $data = json_decode(file_get_contents('php://input'), true);
            $friendId = $data['friend_id'] ?? null;
        }

        if (!$friendId) {
            http_response_code(400);
            echo json_encode(['errore' => 'ID amico mancante.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        handleRemoveFriend($conn, (int)$friendId);
    },
];