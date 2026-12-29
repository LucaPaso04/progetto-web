<?php

class MatchesRepository
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    // Recupera le partite future paginate (iscritte o disponibili)
    public function getUpcomingMatches(int $idUser, bool $enrolled, int $limit, int $offset): array
    {
        if ($enrolled) {
            $sql = "
                SELECT
                    m.id_match, m.status, m.date, m.hour, m.visibility,
                    m.format, m.place, m.max_players, m.total_cost,
                    u.username AS host_username
                FROM `match` m
                JOIN `user` u ON u.id_user = m.id_host
                JOIN `participation` p ON p.id_match = m.id_match AND p.id_user = ?
                WHERE m.status = 'programmed'
                    AND m.date >= CURDATE()
                    AND p.status != 'refused'
                ORDER BY m.date ASC, m.hour ASC
                LIMIT ? OFFSET ?
            ";
        } else {
            $sql = "
                SELECT
                    m.id_match, m.status, m.date, m.hour, m.visibility,
                    m.format, m.place, m.max_players, m.total_cost,
                    u.username AS host_username
                FROM `match` m
                JOIN `user` u ON u.id_user = m.id_host
                LEFT JOIN `participation` p ON p.id_match = m.id_match AND p.id_user = ?
                WHERE m.visibility = 'public'
                    AND m.status = 'programmed'
                    AND m.date >= CURDATE()
                    AND p.id_participation IS NULL
                ORDER BY m.date ASC, m.hour ASC
                LIMIT ? OFFSET ?
            ";
        }

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('iii', $idUser, $limit, $offset);
        $stmt->execute();
        $matches = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $matches;
    }

    // Conta il totale delle partite per calcolare il numero di pagine
    public function countUpcomingMatches(int $idUser, bool $enrolled): int
    {
        if ($enrolled) {
            $sql = "
                SELECT COUNT(*) AS total
                FROM `match` m
                JOIN `participation` p ON p.id_match = m.id_match AND p.id_user = ?
                WHERE m.status = 'programmed'
                    AND m.date >= CURDATE()
                    AND p.status != 'refused'
            ";
        } else {
            $sql = "
                SELECT COUNT(*) AS total
                FROM `match` m
                LEFT JOIN `participation` p ON p.id_match = m.id_match AND p.id_user = ?
                WHERE m.visibility = 'public'
                    AND m.status = 'programmed'
                    AND m.date >= CURDATE()
                    AND p.id_participation IS NULL
            ";
        }

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('i', $idUser);
        $stmt->execute();
        $total = (int)$stmt->get_result()->fetch_assoc()['total'];
        $stmt->close();

        return $total;
    }

    // Recupera i dettagli di una singola partita tramite ID
    public function getMatchById(int $idMatch): ?array
    {
        $sql = "
            SELECT
                m.id_match,
                m.status,
                m.date,
                m.hour,
                m.visibility,
                m.format,
                m.place,
                m.max_players,
                m.total_cost,
                m.result_team_a,
                m.result_team_b,
                u.username AS host_username
            FROM `match` m
            JOIN `user` u ON u.id_user = m.id_host
            WHERE m.id_match = ?
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('i', $idMatch);
        $stmt->execute();
        $match = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $match ?: null;
    }

    // Recupera i partecipanti di una partita con squadra, stato e gol
    public function getMatchParticipants(int $idMatch): array
    {
        $sql = "
            SELECT
                u.id_user,
                u.username,
                p.team,
                p.status,
                p.goals
            FROM `participation` p
            JOIN `user` u ON u.id_user = p.id_user
            WHERE p.id_match = ?
            ORDER BY p.team ASC, u.username ASC
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('i', $idMatch);
        $stmt->execute();
        $participants = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $participants;
    }

    // Crea una nuova partita e aggiunge l'host come partecipante nella squadra A
    public function createMatch(int $idHost, string $date, string $hour, string $visibility, string $format,
    string $place, int $maxPlayers, int $totalCost): int 
    {
        $this->conn->begin_transaction();

        try {
            // Inserisce la nuova partita nel database
            $sql = "
                INSERT INTO `match`
                    (id_host, status, date, hour, visibility, format, place, max_players, total_cost)
                VALUES
                    (?, 'programmed', ?, ?, ?, ?, ?, ?, ?)
            ";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param(
                'isssssii',
                $idHost,
                $date,
                $hour,
                $visibility,
                $format,
                $place,
                $maxPlayers,
                $totalCost
            );
            $stmt->execute();
            $idMatch = $this->conn->insert_id;
            $stmt->close();

            // Aggiunge l'host come partecipante nella squadra A
            $sqlPart = "
                INSERT INTO `participation` (id_match, id_user, team, status, goals)
                VALUES (?, ?, 'A', 'waiting', 0)
            ";
            $stmtPart = $this->conn->prepare($sqlPart);
            $stmtPart->bind_param('ii', $idMatch, $idHost);
            $stmtPart->execute();
            $stmtPart->close();

            $this->conn->commit();
            return $idMatch;
        } catch (Throwable $e) {
            $this->conn->rollback();
            throw $e;
        }
    }

    // Permette a un utente di unirsi a una partita, bilanciando automaticamente le squadre
    public function joinMatch(int $idMatch, int $idUser): void
    {
        $this->conn->begin_transaction();

        try {
            // Verifica che la partita esista e sia aperta
            $stmtMatch = $this->conn->prepare("
                SELECT max_players, status, visibility, date
                FROM `match`
                WHERE id_match = ?
                FOR UPDATE
            ");
            $stmtMatch->bind_param('i', $idMatch);
            $stmtMatch->execute();
            $match = $stmtMatch->get_result()->fetch_assoc();
            $stmtMatch->close();

            if (!$match || $match['status'] !== 'programmed' || $match['visibility'] !== 'public' || $match['date'] < date('Y-m-d')) {
                throw new RuntimeException('Partita non disponibile', 404);
            }

            // Controlla se l'utente è già iscritto
            $stmtCheck = $this->conn->prepare("
                SELECT id_participation
                FROM `participation`
                WHERE id_match = ? AND id_user = ?
            ");
            $stmtCheck->bind_param('ii', $idMatch, $idUser);
            $stmtCheck->execute();
            $alreadyEnrolled = $stmtCheck->get_result()->fetch_assoc() !== null;
            $stmtCheck->close();

            if ($alreadyEnrolled) {
                throw new RuntimeException('Sei già iscritto a questa partita', 409);
            }

            // Conta i partecipanti per squadra
            $stmtCount = $this->conn->prepare("
                SELECT
                    SUM(team = 'A') AS count_a,
                    SUM(team = 'B') AS count_b
                FROM `participation`
                WHERE id_match = ? AND status != 'refused'
            ");
            $stmtCount->bind_param('i', $idMatch);
            $stmtCount->execute();
            $counts = $stmtCount->get_result()->fetch_assoc();
            $stmtCount->close();

            $countA = (int)($counts['count_a'] ?? 0);
            $countB = (int)($counts['count_b'] ?? 0);

            if (($countA + $countB) >= (int)$match['max_players']) {
                throw new RuntimeException('Partita al completo', 409);
            }

            // Bilancia le squadre automaticamente in base al numero di partecipanti
            $team = ($countA <= $countB) ? 'A' : 'B';

            $stmtInsert = $this->conn->prepare("
                INSERT INTO `participation` (id_match, id_user, team, status, goals)
                VALUES (?, ?, ?, 'waiting', 0)
            ");
            $stmtInsert->bind_param('iis', $idMatch, $idUser, $team);
            $stmtInsert->execute();
            $stmtInsert->close();

            $this->conn->commit();
        } catch (Throwable $e) {
            $this->conn->rollback();
            throw $e;
        }
    }
}