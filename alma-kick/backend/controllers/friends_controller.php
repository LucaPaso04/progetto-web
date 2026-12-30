<?php
// backend/controllers/friends_controller.php
require_once __DIR__ . '/../repositories/friends_repository.php';

function handleGetFriends($pdo) {
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Utente non autenticato']);
        return;
    }

    $userId = $_SESSION['user_id'];
    $friendCode = getUserFriendCode($pdo, $userId);
    $friends = getFriendsByUserId($pdo, $userId);

    echo json_encode([
        'friend_code' => $friendCode,
        'friends' => $friends
    ]);
}

function handleAddFriend($pdo) {
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Utente non autenticato']);
        return;
    }

    $data = json_decode(file_get_contents('php://input'), true);
    $code = $data['friend_code'] ?? '';

    if (empty(trim($code))) {
        http_response_code(400);
        echo json_encode(['error' => 'Inserisci un codice amico valido.']);
        return;
    }

    $result = addFriendByCode($pdo, $_SESSION['user_id'], $code);

    if (!$result['success']) {
        http_response_code(400);
        echo json_encode(['error' => $result['message']]);
        return;
    }

    echo json_encode(['message' => $result['message']]);
}

function handleRemoveFriend($pdo, $friendId) {
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Utente non autenticato']);
        return;
    }

    $result = removeFriendAndRotateCode($pdo, $_SESSION['user_id'], (int)$friendId);

    if (!$result['success']) {
        http_response_code(404);
        echo json_encode(['error' => 'Amicizia non trovata.']);
        return;
    }

    echo json_encode([
        'message' => 'Amico rimosso. Il tuo codice amico è stato aggiornato.',
        'friend_code' => $result['new_friend_code']
    ]);
}