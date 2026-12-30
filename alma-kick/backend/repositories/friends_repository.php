<?php
// backend/repositories/friends_repository.php

function generateUniqueFriendCode($pdo) {
    do {
        $code = strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
        $stmt = $pdo->prepare("SELECT 1 FROM users WHERE friend_code = ?");
        $stmt->execute([$code]);
    } while ($stmt->fetch());

    return $code;
}

function getUserFriendCode($pdo, $userId) {
    $stmt = $pdo->prepare("SELECT friend_code FROM users WHERE id_user = ?");
    $stmt->execute([$userId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row && !empty($row['friend_code'])) {
        return $row['friend_code'];
    }

    $code = generateUniqueFriendCode($pdo);
    $update = $pdo->prepare("UPDATE users SET friend_code = ? WHERE id_user = ?");
    $update->execute([$code, $userId]);

    return $code;
}

function getFriendsByUserId($pdo, $userId) {
    $sql = "
        SELECT 
            u.id_user, 
            u.username, 
            u.name, 
            u.surname, 
            u.friend_code, 
            f.start_friendship
        FROM friendships f
        JOIN users u ON (
            (f.user_id_1 = ? AND f.user_id_2 = u.id_user) OR
            (f.user_id_2 = ? AND f.user_id_1 = u.id_user)
        )
        ORDER BY f.start_friendship DESC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$userId, $userId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function addFriendByCode($pdo, $userId, $friendCode) {
    $friendCode = strtoupper(trim($friendCode));

    // 1. Cerca l'utente tramite codice amico
    $stmt = $pdo->prepare("SELECT id_user FROM users WHERE friend_code = ?");
    $stmt->execute([$friendCode]);
    $friend = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$friend) {
        return ['success' => false, 'message' => 'Nessun utente trovato con questo codice amico.'];
    }

    $friendId = (int)$friend['id_user'];

    // 2. Evita che l'utente aggiunga sé stesso
    if ($friendId === (int)$userId) {
        return ['success' => false, 'message' => 'Non puoi aggiungere te stesso come amico.'];
    }

    // 3. Controlla se siete già amici
    $id1 = min((int)$userId, $friendId);
    $id2 = max((int)$userId, $friendId);

    $check = $pdo->prepare("SELECT 1 FROM friendships WHERE user_id_1 = ? AND user_id_2 = ?");
    $check->execute([$id1, $id2]);
    if ($check->fetch()) {
        return ['success' => false, 'message' => 'Questo utente è già nella tua lista amici.'];
    }

    // 4. Crea subito l'amicizia con start_friendship
    $insert = $pdo->prepare("
        INSERT INTO friendships (user_id_1, user_id_2, start_friendship) 
        VALUES (?, ?, NOW())
    ");
    $insert->execute([$id1, $id2]);

    return ['success' => true, 'message' => 'Amico aggiunto con successo!'];
}

function removeFriendAndRotateCode($pdo, $userId, $friendId) {
    $id1 = min((int)$userId, (int)$friendId);
    $id2 = max((int)$userId, (int)$friendId);

    $pdo->beginTransaction();
    try {
        // 1. Rimuove l'amicizia dal DB
        $stmt = $pdo->prepare("DELETE FROM friendships WHERE user_id_1 = ? AND user_id_2 = ?");
        $stmt->execute([$id1, $id2]);

        if ($stmt->rowCount() === 0) {
            $pdo->rollBack();
            return ['success' => false, 'new_friend_code' => null];
        }

        // 2. Rigenera automaticamente il codice amico di chi ha tolto l'amicizia
        $newCode = generateUniqueFriendCode($pdo);
        $update = $pdo->prepare("UPDATE users SET friend_code = ? WHERE id_user = ?");
        $update->execute([$newCode, (int)$userId]);

        $pdo->commit();
        return ['success' => true, 'new_friend_code' => $newCode];
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}