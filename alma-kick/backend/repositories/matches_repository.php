<?php

class MatchesRepository
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    // Recupera tutte le partite pubbliche programmate a partire dalla data odierna
    public function getPublicUpcomingMatches(): array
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
                u.username AS host_username
            FROM `match` m
            JOIN `user` u ON u.id_user = m.id_host
            WHERE m.visibility = 'public'
              AND m.status = 'programmed'
              AND m.date >= CURDATE()
            ORDER BY m.date ASC, m.hour ASC
        ";

        // Esegue la query e recupera i risultati
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        $matches = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $matches;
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
}