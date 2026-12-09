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
}