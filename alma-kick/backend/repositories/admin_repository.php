<?php

class AdminRepository
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    // Recupera i contatori principali per le KPI card della dashboard
    public function getStats(): array
    {
        $sql = "
            SELECT
                (SELECT COUNT(*) FROM `user`) AS total_users,
                (SELECT COUNT(*) FROM `user` WHERE is_banned = 1) AS banned_users,
                (SELECT COUNT(*) FROM `match`) AS total_matches,
                (SELECT COUNT(*) FROM `match` WHERE status IN ('programmed', 'playing')) AS active_matches,
                (SELECT COUNT(*) FROM `match` WHERE status = 'ended') AS finished_matches,
                (SELECT COUNT(*) FROM `match` WHERE status = 'canceled') AS cancelled_matches,
                (SELECT COUNT(*) FROM `report` WHERE status = 'pending') AS pending_reports,
                (SELECT COUNT(*) FROM `report` WHERE status = 'resolved') AS resolved_reports,
                (SELECT COUNT(*) FROM `report` WHERE status = 'dismissed') AS dismissed_reports
        ";

        $res = $this->conn->query($sql);
        return $res ? ($res->fetch_assoc() ?: []) : [];
    }

    // Recupera gli utenti filtrati e paginati
    public function getUsers(
        string $search,
        string $role,
        string $status,
        string $problematic,
        string $sort,
        int $limit,
        int $offset
    ): array {
        $where = ["1=1"];
        $types = "";
        $params = [];

        if ($search !== '') {
            $where[] = "(username LIKE ? OR name LIKE ? OR surname LIKE ? OR mail LIKE ?)";
            $like = "%$search%";
            $types .= "ssss";
            array_push($params, $like, $like, $like, $like);
        }

        if ($role !== '') {
            $where[] = "role = ?";
            $types .= "s";
            $params[] = $role;
        }

        if ($status === 'banned') {
            $where[] = "is_banned = 1";
        } elseif ($status === 'active') {
            $where[] = "is_banned = 0";
        }

        //Cambiato con cancellati in generale
        if ($problematic === 'canceled_matches') {
            $where[] = "canceled_matches >= 3";
        }

        // Whitelist sull'ordinamento per evitare SQL injection
        $orderBy = ($sort === 'canceled_matches')
            ? "canceled_matches DESC, username ASC"
            : "username ASC";

        $whereClause = implode(" AND ", $where);

        // Conta il totale dei record filtrati per la paginazione
        $countSql = "SELECT COUNT(*) AS total FROM `user` WHERE $whereClause";
        $stmtCount = $this->conn->prepare($countSql);
        if ($types !== '') {
            $stmtCount->bind_param($types, ...$params);
        }
        $stmtCount->execute();
        $total = (int)$stmtCount->get_result()->fetch_assoc()['total'];
        $stmtCount->close();

        // Recupera la pagina corrente
        $sql = "
            SELECT
                id_user,
                username,
                name,
                surname,
                mail,
                role,
                is_banned,
                canceled_matches
            FROM `user`
            WHERE $whereClause
            ORDER BY $orderBy
            LIMIT ? OFFSET ?
        ";

        $types .= "ii";
        $params[] = $limit;
        $params[] = $offset;

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return ['rows' => $rows, 'total' => $total];
    }

    // Imposta lo stato ban (1 = bannato, 0 = attivo) per un utente
    public function setUserBanStatus(string $username, int $banned): bool
    {
        $stmt = $this->conn->prepare("UPDATE `user` SET is_banned = ? WHERE username = ?");
        $stmt->bind_param('is', $banned, $username);
        $ok = $stmt->execute();
        $stmt->close();

        return $ok;
    }

    // Recupera le segnalazioni filtrate e paginate
    public function getReports(string $search, string $status, int $limit, int $offset): array
    {
        $where = ["1=1"];
        $types = "";
        $params = [];

        if ($search !== '') {
            $where[] = "(r.reason LIKE ? OR r.description LIKE ? OR u_rep.username LIKE ? OR u_src.username LIKE ?)";
            $like = "%$search%";
            $types .= "ssss";
            array_push($params, $like, $like, $like, $like);
        }

        if ($status !== '') {
            $where[] = "r.status = ?";
            $types .= "s";
            $params[] = $status;
        }

        $whereClause = implode(" AND ", $where);

        // Conta il totale delle segnalazioni filtrate
        $countSql = "
            SELECT COUNT(*) AS total
            FROM `report` r
            JOIN `user` u_rep ON u_rep.id_user = r.id_reported_user
            JOIN `user` u_src ON u_src.id_user = r.id_reporter
            WHERE $whereClause
        ";
        $stmtCount = $this->conn->prepare($countSql);
        if ($types !== '') {
            $stmtCount->bind_param($types, ...$params);
        }
        $stmtCount->execute();
        $total = (int)$stmtCount->get_result()->fetch_assoc()['total'];
        $stmtCount->close();

        // Recupera le segnalazioni con username del segnalato e del segnalante
        $sql = "
            SELECT
                r.id_report,
                r.reason,
                r.description,
                r.status,
                r.admin_notes,
                r.report_date,
                u_rep.username AS reported_username,
                u_src.username AS reporter_username
            FROM `report` r
            JOIN `user` u_rep ON u_rep.id_user = r.id_reported_user
            JOIN `user` u_src ON u_src.id_user = r.id_reporter
            WHERE $whereClause
            ORDER BY r.report_date DESC
            LIMIT ? OFFSET ?
        ";

        $types .= "ii";
        $params[] = $limit;
        $params[] = $offset;

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return ['rows' => $rows, 'total' => $total];
    }

    // Aggiorna stato e note admin di una segnalazione
    public function updateReportStatus(int $idReport, string $status, string $adminNotes): bool
    {
        $stmt = $this->conn->prepare(
            "UPDATE `report` SET status = ?, admin_notes = ? WHERE id_report = ?"
        );
        $stmt->bind_param('ssi', $status, $adminNotes, $idReport);
        $ok = $stmt->execute();
        $stmt->close();

        return $ok;
    }

    // Recupera tutte le partite filtrate e paginate
    public function getMatches(
        string $search,
        string $status,
        string $date,
        string $format,
        int $limit,
        int $offset
    ): array {
        $where = ["1=1"];
        $types = "";
        $params = [];

        if ($search !== '') {
            $where[] = "(m.place LIKE ? OR u.username LIKE ?)";
            $like = "%$search%";
            $types .= "ss";
            array_push($params, $like, $like);
        }

        if ($status !== '') {
            $where[] = "m.status = ?";
            $types .= "s";
            $params[] = $status;
        }

        if ($date !== '') {
            $where[] = "m.date = ?";
            $types .= "s";
            $params[] = $date;
        }

        if ($format !== '') {
            $where[] = "m.format = ?";
            $types .= "s";
            $params[] = $format;
        }

        $whereClause = implode(" AND ", $where);

        // Conta il totale delle partite filtrate
        $countSql = "
            SELECT COUNT(*) AS total
            FROM `match` m
            JOIN `user` u ON u.id_user = m.id_host
            WHERE $whereClause
        ";
        $stmtCount = $this->conn->prepare($countSql);
        if ($types !== '') {
            $stmtCount->bind_param($types, ...$params);
        }
        $stmtCount->execute();
        $total = (int)$stmtCount->get_result()->fetch_assoc()['total'];
        $stmtCount->close();

        // Recupera le partite della pagina corrente
        $sql = "
            SELECT
                m.id_match,
                m.place,
                m.date,
                m.hour,
                m.format,
                m.status,
                u.username AS host_username
            FROM `match` m
            JOIN `user` u ON u.id_user = m.id_host
            WHERE $whereClause
            ORDER BY m.date DESC, m.hour DESC
            LIMIT ? OFFSET ?
        ";

        $types .= "ii";
        $params[] = $limit;
        $params[] = $offset;

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return ['rows' => $rows, 'total' => $total];
    }

    // Imposta lo stato della partita su 'canceled'
    public function cancelMatch(int $idMatch): bool
    {
        $stmt = $this->conn->prepare("UPDATE `match` SET status = 'canceled' WHERE id_match = ?");
        $stmt->bind_param('i', $idMatch);
        $ok = $stmt->execute();
        $stmt->close();

        return $ok;
    }

    // Elimina definitivamente una partita dal database
    public function deleteMatch(int $idMatch): bool
    {
        $stmt = $this->conn->prepare("DELETE FROM `match` WHERE id_match = ?");
        $stmt->bind_param('i', $idMatch);
        $ok = $stmt->execute();
        $stmt->close();

        return $ok;
    }
}