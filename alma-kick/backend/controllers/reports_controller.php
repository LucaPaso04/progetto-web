<?php

class ReportsController
{
    private ReportsRepository $reportsRepository;

    public function __construct(ReportsRepository $reportsRepository)
    {
        $this->reportsRepository = $reportsRepository;
    }

    // Crea una nuova segnalazione
    public function create(): void
    {
        // Verifica se l'utente è autenticato
        $idReporter = (int)($_SESSION['utente']['id_user'] ?? 0);
        if ($idReporter <= 0) {
            http_response_code(401);
            echo json_encode(['errore' => 'Utente non autenticato'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $data = json_decode(file_get_contents('php://input'), true);
        $idReported = (int)($data['id_reported_user'] ?? 0);
        $reason = trim($data['reason'] ?? '');
        $description = trim($data['description'] ?? '');
        $description = ($description === '') ? null : $description;

        // Validazione dei dati
        if ($idReported <= 0 || $reason === '') {
            http_response_code(400);
            echo json_encode(['errore' => 'Inserisci il motivo della segnalazione'], JSON_UNESCAPED_UNICODE);
            return;
        }

        if ($idReported === $idReporter) {
            http_response_code(400);
            echo json_encode(['errore' => 'Non puoi segnalare te stesso'], JSON_UNESCAPED_UNICODE);
            return;
        }

        if (mb_strlen($reason) > 100) {
            http_response_code(400);
            echo json_encode(['errore' => 'Il motivo non può superare 100 caratteri'], JSON_UNESCAPED_UNICODE);
            return;
        }
        
        try {
            $this->reportsRepository->createReport($idReporter, $idReported, $reason, $description);
            http_response_code(201);
            echo json_encode(['messaggio' => 'Segnalazione inviata agli admin'], JSON_UNESCAPED_UNICODE);
        } catch (RuntimeException $e) {
            $code = $e->getCode() === 404 ? 404 : 400;
            http_response_code($code);
            echo json_encode(['errore' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
    }
}