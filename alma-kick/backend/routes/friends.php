<?php
// backend/routes/friends.php
require_once __DIR__ . '/../controllers/friends_controller.php';

function routeFriends($pdo, $method, $uri) {
    // GET /api/friends -> restituisce il proprio codice amico e la lista amici
    if ($method === 'GET' && $uri === '/friends') {
        handleGetFriends($pdo);
        return true;
    }

    // POST /api/friends -> aggiunge un amico tramite friend_code
    if ($method === 'POST' && $uri === '/friends') {
        handleAddFriend($pdo);
        return true;
    }

    // DELETE /api/friends/{id} -> rimuove un amico e cambia il proprio friend_code
    if ($method === 'DELETE' && preg_match('#^/friends/(\d+)$#', $uri, $matches)) {
        handleRemoveFriend($pdo, $matches[1]);
        return true;
    }

    return false;
}