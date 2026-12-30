<?php

// Genera un codice amico unico per un utente
function generateUniqueFriendCode(mysqli $conn): string
{
    do {
        $code = strtoupper(bin2hex(random_bytes(4)));
        $stmt = $conn->prepare("SELECT 1 FROM `user` WHERE friend_code = ? LIMIT 1");
        $stmt->bind_param('s', $code);
        $stmt->execute();
        $exists = $stmt->get_result()->fetch_assoc() !== null;
        $stmt->close();
    } while ($exists);

    return $code;
}

// Ottiene il codice amico dell'utente, generandone uno nuovo se non esiste
function getUserFriendCode(mysqli $conn, int $userId): string
{
    $stmt = $conn->prepare("SELECT friend_code FROM `user` WHERE id_user = ?");
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($row && !empty($row['friend_code'])) {
        return $row['friend_code'];
    }

    $code = generateUniqueFriendCode($conn);
    $update = $conn->prepare("UPDATE `user` SET friend_code = ? WHERE id_user = ?");
    $update->bind_param('si', $code, $userId);
    $update->execute();
    $update->close();

    return $code;
}

// Ottiene la lista di amici dell'utente
function getFriendsByUserId(mysqli $conn, int $userId): array
{
    $sql = "
        SELECT
            u.id_user,
            u.username,
            u.name,
            u.surname,
            u.friend_code,
            f.start_friendship
        FROM `friendship` f
        JOIN `user` u ON (
            (f.id_requester = ? AND f.id_receiver = u.id_user) OR
            (f.id_receiver = ? AND f.id_requester = u.id_user)
        )
        ORDER BY f.start_friendship DESC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param('ii', $userId, $userId);
    $stmt->execute();
    $friends = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $friends;
}

// Aggiunge un amico tramite codice amico
function addFriendByCode(mysqli $conn, int $userId, string $friendCode): array
{
    $friendCode = strtoupper(trim($friendCode));

    // Cerca l'utente tramite codice amico
    $stmt = $conn->prepare("SELECT id_user FROM `user` WHERE friend_code = ?");
    $stmt->bind_param('s', $friendCode);
    $stmt->execute();
    $friend = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$friend) {
        return ['success' => false, 'message' => 'Nessun utente trovato con questo codice amico.'];
    }

    $friendId = (int)$friend['id_user'];

    // Evita che l'utente aggiunga sé stesso
    if ($friendId === $userId) {
        return ['success' => false, 'message' => 'Non puoi aggiungere te stesso come amico.'];
    }

    // Controlla se esiste già un'amicizia tra i due (in entrambi i versi)
    $check = $conn->prepare("
        SELECT 1
        FROM `friendship`
        WHERE (id_requester = ? AND id_receiver = ?)
            OR (id_requester = ? AND id_receiver = ?)
        LIMIT 1
    ");
    $check->bind_param('iiii', $userId, $friendId, $friendId, $userId);
    $check->execute();
    $alreadyFriends = $check->get_result()->fetch_assoc() !== null;
    $check->close();

    if ($alreadyFriends) {
        return ['success' => false, 'message' => 'Questo utente è già nella tua lista amici.'];
    }

    // Crea l'amicizia direttamente come accepted
    $insert = $conn->prepare("
        INSERT INTO `friendship` (id_requester, id_receiver)
        VALUES (?, ?)
    ");
    $insert->bind_param('ii', $userId, $friendId);
    $insert->execute();
    $insert->close();

    return ['success' => true, 'message' => 'Amico aggiunto con successo!'];
}

// Rimuove un amico e rigenera il codice amico dell'utente
function removeFriendAndRotateCode(mysqli $conn, int $userId, int $friendId): array
{
    $conn->begin_transaction();

    try {
        // Rimuove l'amicizia dal DB
        $stmt = $conn->prepare("
            DELETE FROM `friendship`
            WHERE (id_requester = ? AND id_receiver = ?)
                OR (id_requester = ? AND id_receiver = ?)
        ");
        $stmt->bind_param('iiii', $userId, $friendId, $friendId, $userId);
        $stmt->execute();
        $deleted = $stmt->affected_rows;
        $stmt->close();

        if ($deleted === 0) {
            $conn->rollback();
            return ['success' => false, 'new_friend_code' => null];
        }

        // Rigenera automaticamente il codice amico di chi ha tolto l'amicizia
        $newCode = generateUniqueFriendCode($conn);
        $update = $conn->prepare("UPDATE `user` SET friend_code = ? WHERE id_user = ?");
        $update->bind_param('si', $newCode, $userId);
        $update->execute();
        $update->close();

        $conn->commit();
        return ['success' => true, 'new_friend_code' => $newCode];
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
}