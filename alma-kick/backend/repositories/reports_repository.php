<?php

class ReportsRepository
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function createReport(int $idReporter, int $idReportedUser, string $reason, ?string $description): void
    {
        // Verifica che l'utente segnalato esista
        $stmtCheck = $this->conn->prepare("SELECT 1 FROM `user` WHERE id_user = ? LIMIT 1");
        $stmtCheck->bind_param('i', $idReportedUser);
        $stmtCheck->execute();
        $exists = $stmtCheck->get_result()->fetch_assoc() !== null;
        $stmtCheck->close();

        if (!$exists) {
            throw new RuntimeException('Utente da segnalare non trovato', 404);
        }

        // Inserisce la segnalazione nel database
        $stmt = $this->conn->prepare("
            INSERT INTO `report` (id_reporter, id_reported_user, reason, description)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->bind_param('iiss', $idReporter, $idReportedUser, $reason, $description);
        $stmt->execute();
        $stmt->close();
    }
}