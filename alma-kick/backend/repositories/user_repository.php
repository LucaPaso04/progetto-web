<?php

class UserRepository
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    // Recupera i dati base dell'utente tramite ID
    public function getUserById(int $idUser): ?array
    {
        $stmt = $this->conn->prepare(
            "SELECT
                id_user,
                friend_code,
                username,
                name,
                surname,
                mail,
                phone,
                role,
                is_banned,
                canceled_matches,
                register_date
             FROM `user`
             WHERE id_user = ?"
        );
        $stmt->bind_param('i', $idUser);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $user ?: null;
    }

    // Recupera le statistiche dell'utente (presenze/partecipazioni, partite organizzate, gol)
    public function getUserStats(int $idUser): array
    {
        $stmt = $this->conn->prepare(
            "SELECT
                (SELECT COUNT(*)
                 FROM `participation` p
                 JOIN `match` m ON m.id_match = p.id_match
                 WHERE p.id_user = ?
                   AND (p.status = 'played' OR m.status = 'ended')) AS appearances,
                (SELECT COUNT(*)
                 FROM `match`
                 WHERE id_host = ?) AS organized_matches,
                (SELECT COALESCE(SUM(p.goals), 0)
                 FROM `participation` p
                 JOIN `match` m ON m.id_match = p.id_match
                 WHERE p.id_user = ?
                   AND (p.status = 'played' OR m.status = 'ended')) AS total_goals"
        );
        $stmt->bind_param('iii', $idUser, $idUser, $idUser);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc() ?: [];
        $stmt->close();

        return [
            'appearances' => (int)($row['appearances'] ?? 0),
            'organized_matches' => (int)($row['organized_matches'] ?? 0),
            'total_goals' => (int)($row['total_goals'] ?? 0),
        ];
    }

    // Recupera lo storico partite dell'utente con squadra, gol e risultato
    public function getUserMatches(int $idUser): array
    {
        $stmt = $this->conn->prepare(
            "SELECT
                m.id_match,
                m.date,
                m.hour,
                m.place,
                m.format,
                m.status AS match_status,
                m.result_team_a,
                m.result_team_b,
                p.team,
                p.status AS participation_status,
                p.goals
             FROM `participation` p
             JOIN `match` m ON m.id_match = p.id_match
             WHERE p.id_user = ?
             ORDER BY m.date DESC, m.hour DESC"
        );
        $stmt->bind_param('i', $idUser);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $rows;
    }

    // Controlla se l'email è già usata da un altro utente
    public function emailUsedByOtherUser(string $mail, int $idUser): bool
    {
        $stmt = $this->conn->prepare("SELECT id_user FROM `user` WHERE mail = ? AND id_user <> ?");
        $stmt->bind_param('si', $mail, $idUser);
        $stmt->execute();
        $exists = $stmt->get_result()->fetch_assoc() !== null;
        $stmt->close();

        return $exists;
    }

    // Aggiorna l'email dell'utente
    public function updateEmail(int $idUser, string $mail): bool
    {
        $stmt = $this->conn->prepare("UPDATE `user` SET mail = ? WHERE id_user = ?");
        $stmt->bind_param('si', $mail, $idUser);
        $ok = $stmt->execute();
        $stmt->close();

        return $ok;
    }

    // Aggiorna email e password (già hashata) dell'utente
    public function updateEmailAndPassword(int $idUser, string $mail, string $passwordHash): bool
    {
        $stmt = $this->conn->prepare("UPDATE `user` SET mail = ?, password = ? WHERE id_user = ?");
        $stmt->bind_param('ssi', $mail, $passwordHash, $idUser);
        $ok = $stmt->execute();
        $stmt->close();

        return $ok;
    }
}