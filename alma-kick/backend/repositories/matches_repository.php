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
                    u.username AS host_username,
                    (m.id_host != ? AND TIMESTAMP(m.date, m.hour) > NOW()) AS can_leave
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
                WHERE (
                    m.visibility = 'public'
                    OR (
                        m.visibility = 'private'
                        AND EXISTS (
                            SELECT 1
                            FROM `friendship` f
                            WHERE (
                                (f.id_requester = ? AND f.id_receiver = m.id_host)
                                OR (f.id_requester = m.id_host AND f.id_receiver = ?)
                            )
                        )
                    )
                )
                AND m.status = 'programmed'
                AND m.date >= CURDATE()
                AND p.id_participation IS NULL
                ORDER BY m.date ASC, m.hour ASC
                LIMIT ? OFFSET ?
            ";
        }

        $stmt = $this->conn->prepare($sql);
        // Bind dei parametri in base al tipo di query
        if ($enrolled) {
            $stmt->bind_param('iiii', $idUser, $idUser, $limit, $offset);
        } else {
            $stmt->bind_param('iiiii', $idUser, $idUser, $idUser, $limit, $offset);
        }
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
                WHERE (
                    m.visibility = 'public'
                    OR (
                        m.visibility = 'private'
                            AND EXISTS (
                                SELECT 1
                                FROM `friendship` f
                                WHERE (
                                    (f.id_requester = ? AND f.id_receiver = m.id_host)
                                    OR (f.id_requester = m.id_host AND f.id_receiver = ?)
                                )
                            )
                        )
                    )
                    AND m.status = 'programmed'
                    AND m.date >= CURDATE()
                    AND p.id_participation IS NULL
            ";
        }

        $stmt = $this->conn->prepare($sql);
        // Bind dei parametri in base al tipo di query
        if ($enrolled) {
            $stmt->bind_param('i', $idUser);
        } else {
            $stmt->bind_param('iii', $idUser, $idUser, $idUser);
        }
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
                m.id_host,
                m.status,
                m.date,
                m.ended_at,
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

    // Permette a un utente di unirsi a una partita, specificando la squadra desiderata
    // Modificato con parametro per inserire utenti anche se la partita è già stata giocata se sono nella fase di popolamento db
    // Aggiunto passaggio come parametro dei goal e status
    public function joinMatch(int $idMatch, int $idUser, string $team, bool $seed, int $goals, string $status): void
    {
        $this->conn->begin_transaction();

        try {
            // Verifica che la partita esista e sia aperta
            $stmtMatch = $this->conn->prepare("
                SELECT id_host, max_players, status, visibility, date, hour
                FROM `match`
                WHERE id_match = ?
                FOR UPDATE
            ");
            $stmtMatch->bind_param('i', $idMatch);
            $stmtMatch->execute();
            $match = $stmtMatch->get_result()->fetch_assoc();
            $stmtMatch->close();

            // Controlla se la partita è disponibile per l'iscrizione
            // Aggiunto controllo sopra descritto
            if (!$match || (!$seed && ($match['status'] !== 'programmed' || strtotime("{$match['date']} {$match['hour']}") <= time()))) {
                throw new RuntimeException('Partita non disponibile', 404);
            }

            // Controlla la visibilità della partita e se l'utente è autorizzato a unirsi
            // Bypasso se sto creando le partecipazioni MOMENTANEO DA TOGLIERE DOPO AVER FATTO CREAZIONE AMICIZIE
            if (!$seed && $match['visibility'] === 'private' && (int)$match['id_host'] !== $idUser && !$this->areFriends($idUser, (int)$match['id_host'])) {
                throw new RuntimeException('Non sei autorizzato a unirti a questa partita privata', 403);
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

            // Controlla se la squadra scelta è al completo
            $maxPerTeam = (int)$match['max_players'] / 2;
            $selectedCount = ($team === 'A') ? $countA : $countB;

            if ($selectedCount >= $maxPerTeam) {
                throw new RuntimeException("Squadra $team al completo", 409);
            }

            //Cambiato con status e goal passato al metodo
            $stmtInsert = $this->conn->prepare("
                INSERT INTO `participation` (id_match, id_user, team, status, goals)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmtInsert->bind_param('iissi', $idMatch, $idUser, $team, $status, $goals);
            $stmtInsert->execute();
            $stmtInsert->close();

            $this->conn->commit();
        } catch (Throwable $e) {
            $this->conn->rollback();
            throw $e;
        }
    }

    // Permette all'host di terminare la partita e registrare i risultati
    public function finishMatch(int $idMatch, int $idHost, int $resultA, int $resultB, array $goalsByUser): void
    {
        // Inizia una transazione per garantire l'integrità dei dati
        $this->conn->begin_transaction();

        try {
            $stmt = $this->conn->prepare("
                SELECT id_host, status, date, hour, ended_at
                FROM `match`
                WHERE id_match = ?
                FOR UPDATE
            ");

            $stmt->bind_param('i', $idMatch);
            $stmt->execute();
            $match = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            // Controllo dei permessi per chiudere la partita
            if(!$match || (int)$match['id_host'] !== $idHost || $match['status'] === 'canceled') {
                throw new RuntimeException('Partita non modificabile o non autorizzato', 403);
            }

            // Controllo che la partita non venga chiusa prima dell'orario d'inizio
            $matchStart = strtotime("{$match['date']} {$match['hour']}");
            if ($matchStart > time()) {
                throw new RuntimeException('Non puoi concludere una partita prima che inizi', 400);
            }

            // Controllo che la partita non venga più modificata dopo 24h dalla sua chiusura
            if($match['status'] === 'ended' && $match['ended_at'] !== null) {
                if(strtotime($match['ended_at']) + 86400 < time()) {
                    throw new RuntimeException('Non puoi modificare il tabellino dopo 24h dalla sua chiusura', 403);
                }
            }

            // Controllo che la somma dei goal dei giocatori sia uguale a quella del risultato
            $stmtParts = $this->conn->prepare("
                SELECT id_user, team
                FROM `participation`
                WHERE id_match = ? AND status != 'refused'
            ");
            $stmtParts->bind_param('i', $idMatch);
            $stmtParts->execute();
            $participants = $stmtParts->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmtParts->close();

            $sumA = 0;
            $sumB = 0;
            foreach($participants as $p) {
                $uid = (int)$p['id_user'];
                $g = (int)($goalsByUser[$uid] ?? 0);

                if ($g < 0) {
                    throw new RuntimeException('I gol non possono essere negativi', 400);
                }
                if ($p['team'] === 'A') {
                    $sumA += $g;
                } else {
                    $sumB += $g;
                }
            }

            if ($sumA !== $resultA || $sumB !== $resultB) {
                throw new RuntimeException(
                    "La somma dei gol dei giocatori ($sumA - $sumB) non corrisponde al risultato ($resultA - $resultB)",
                    400
                );
            }

            // Aggiorna la partita (se è una modifica viene mantenuto il primo ended_at)
            $stmtUpd = $this->conn->prepare("
                UPDATE `match`
                SET result_team_a = ?,
                    result_team_b = ?,
                    status = 'ended',
                    ended_at = COALESCE(ended_at, NOW())
                WHERE id_match = ?
            ");
            $stmtUpd->bind_param('iii', $resultA, $resultB, $idMatch);
            $stmtUpd->execute();
            $stmtUpd->close();

            // Aggiorna goal e stato per i partecipanti
            $stmtGoal = $this->conn->prepare("
                UPDATE `participation`
                SET goals = ?, status = 'played'
                WHERE id_match = ? AND id_user = ? AND status != 'refused'
            ");

            foreach ($participants as $p) {
                $uid = (int)$p['id_user'];
                $g = (int)($goalsByUser[$uid] ?? 0);
                $stmtGoal->bind_param('iii', $g, $idMatch, $uid);
                $stmtGoal->execute();
            }
            $stmtGoal->close();

            $this->conn->commit();
        }
        catch (Throwable $e) {
            $this->conn->rollback();
            throw $e;
        }
    }

    // Permette all'host di annullare la partita
    public function cancelMatch(int $idMatch, int $idHost): void
    {
        $this->conn->begin_transaction();

        try {
            $stmt = $this->conn->prepare("
                UPDATE `match`
                SET status = 'canceled'
                WHERE id_match = ?
                    AND id_host = ?
                    AND status = 'programmed'
                    AND TIMESTAMP(date, hour) > NOW()
            ");
            $stmt->bind_param('ii', $idMatch, $idHost);
            $stmt->execute();
            $updated = $stmt->affected_rows;
            $stmt->close();

            // Se non è stata aggiornata nessuna riga, significa che la partita non può essere annullata
            if ($updated === 0) {
                throw new RuntimeException('Partita non annullabile (già iniziata, chiusa o non autorizzato)', 403);
            }

            $stmtUser = $this->conn->prepare("
                UPDATE `user`
                SET canceled_matches = canceled_matches + 1
                WHERE id_user = ?
            ");
            $stmtUser->bind_param('i', $idHost);
            $stmtUser->execute();
            $stmtUser->close();

            $this->conn->commit();
        } catch (Throwable $e) {
            $this->conn->rollback();
            throw $e;
        }
    }

    // Annulla automaticamente le partite programmate che sono scadute da più di 7 giorni
    public function cancelExpiredMatches(): void
    {
        $this->conn->query("
            UPDATE `match`
            SET status = 'canceled'
            WHERE status = 'programmed'
                AND TIMESTAMP(date, hour) < NOW() - INTERVAL 7 DAY
        ");
    }

     // Permette a un partecipante (non host) di uscire da una partita non ancora iniziata
    public function leaveMatch(int $idMatch, int $idUser): void
    {
        $stmtMatch = $this->conn->prepare("
            SELECT id_host, status, date, hour
            FROM `match`
            WHERE id_match = ?
        ");
        $stmtMatch->bind_param('i', $idMatch);
        $stmtMatch->execute();
        $match = $stmtMatch->get_result()->fetch_assoc();
        $stmtMatch->close();

        if (!$match || $match['status'] !== 'programmed' || strtotime("{$match['date']} {$match['hour']}") <= time()) {
            throw new RuntimeException('Non puoi più uscire da questa partita', 400);
        }

        if ((int)$match['id_host'] === $idUser) {
            throw new RuntimeException("L'organizzatore non può uscire: può solo annullare la partita", 403);
        }

        $stmtDel = $this->conn->prepare("
            DELETE FROM `participation`
            WHERE id_match = ? AND id_user = ?
        ");
        $stmtDel->bind_param('ii', $idMatch, $idUser);
        $stmtDel->execute();
        $deleted = $stmtDel->affected_rows;
        $stmtDel->close();

        if ($deleted === 0) {
            throw new RuntimeException('Non risulti iscritto a questa partita', 404);
        }
    }

    /*
        METODI HELPER
    */
    
    // Verifica se due utenti sono amici
    public function areFriends(int $idUserA, int $idUserB): bool
    {
        if ($idUserA <= 0 || $idUserB <= 0) {
            return false;
        }

        $sql = "
            SELECT 1
            FROM `friendship`
            WHERE (
                    (id_requester = ? AND id_receiver = ?)
                    OR (id_requester = ? AND id_receiver = ?)
                )
            LIMIT 1
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('iiii', $idUserA, $idUserB, $idUserB, $idUserA);
        $stmt->execute();
        $found = $stmt->get_result()->fetch_assoc() !== null;
        $stmt->close();

        return $found;
    }
}