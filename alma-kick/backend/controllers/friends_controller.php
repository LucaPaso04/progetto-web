<?php
// backend/controllers/friends_controller.php
require_once __DIR__ . '/../repositories/friends_repository.php';

// Gestisce la richiesta GET per ottenere la lista di amici e il codice amico dell'utente
function handleGetFriends($conn) {
    $userId = (int)($_SESSION['utente']['id_user'] ?? 0);

    if ($userId <= 0) {
        http_response_code(401);
        echo json_encode(['errore' => 'Utente non autenticato'], JSON_UNESCAPED_UNICODE);
        return;
    }

    $friendCode = getUserFriendCode($conn, $userId);
    $friends = getFriendsByUserId($conn, $userId);

    echo json_encode([
        'friend_code' => $friendCode,
        'friends' => $friends
    ]);
}

// Gestisce la richiesta POST per aggiungere un amico tramite codice amico
function handleAddFriend($conn) {
    $userId = (int)($_SESSION['utente']['id_user'] ?? 0);

    if ($userId <= 0) {
        http_response_code(401);
        echo json_encode(['errore' => 'Utente non autenticato'], JSON_UNESCAPED_UNICODE);
        return;
    }

    $data = json_decode(file_get_contents('php://input'), true);
    $code = $data['friend_code'] ?? '';

    if (empty(trim($code))) {
        http_response_code(400);
        echo json_encode(['errore' => 'Inserisci un codice amico valido.']);
        return;
    }

    $result = addFriendByCode($conn, $userId, $code);

    if (!$result['success']) {
        http_response_code(400);
        echo json_encode(['errore' => $result['message']]);
        return;
    }

    echo json_encode(['message' => $result['message']]);
}

// Gestisce la richiesta DELETE per rimuovere un amico e rigenerare il codice amico dell'utente
function handleRemoveFriend($conn, $friendId) {
    $userId = (int)($_SESSION['utente']['id_user'] ?? 0);

    if ($userId <= 0) {
        http_response_code(401);
        echo json_encode(['errore' => 'Utente non autenticato'], JSON_UNESCAPED_UNICODE);
        return;
    }

    $result = removeFriendAndRotateCode($conn, $userId, (int)$friendId);

    if (!$result['success']) {
        http_response_code(404);
        echo json_encode(['errore' => 'Amicizia non trovata.']);
        return;
    }

    echo json_encode([
        'message' => 'Amico rimosso. Il tuo codice amico è stato aggiornato.',
        'friend_code' => $result['new_friend_code']
    ]);
}