<?php

class AdminController
{
    private AdminRepository $adminRepository;

    public function __construct(AdminRepository $adminRepository)
    {
        $this->adminRepository = $adminRepository;
    }

    // Invia un errore JSON standardizzato
    private function procedureError(int $code, string $message): void
    {
        http_response_code($code);
        echo json_encode(['errore' => $message], JSON_UNESCAPED_UNICODE);
    }

    // Verifica che l'utente sia autenticato e abbia ruolo 'admin'
    private function isAuthorized(): bool
    {
        if (!isset($_SESSION['utente']) || ($_SESSION['utente']['role'] ?? '') !== 'admin') {
            $this->procedureError(403, 'Accesso non autorizzato: permessi admin richiesti');
            return false;
        }
        return true;
    }

    // Restituisce KPI, utenti, segnalazioni e partite con filtri e paginazione
    public function dashboard(): void
    {
        if (!$this->isAuthorized()) return;

        $limit = 10;
        $userPage = max(1, (int)($_GET['page'] ?? 1));
        $reportPage = max(1, (int)($_GET['reports_page'] ?? 1));
        $matchPage = max(1, (int)($_GET['matches_page'] ?? 1));

        $stats = $this->adminRepository->getStats();

        $usersData = $this->adminRepository->getUsers(
            trim($_GET['search'] ?? ''),
            trim($_GET['role'] ?? ''),
            trim($_GET['status'] ?? ''),
            trim($_GET['problematic'] ?? ''),
            trim($_GET['sort'] ?? 'username'),
            $limit,
            ($userPage - 1) * $limit
        );

        $reportsData = $this->adminRepository->getReports(
            trim($_GET['search_report'] ?? ''),
            trim($_GET['status_report'] ?? ''),
            $limit,
            ($reportPage - 1) * $limit
        );

        $matchesData = $this->adminRepository->getMatches(
            trim($_GET['search_match'] ?? ''),
            trim($_GET['status_match'] ?? ''),
            trim($_GET['date_match'] ?? ''),
            trim($_GET['format_match'] ?? ''),
            $limit,
            ($matchPage - 1) * $limit
        );

        echo json_encode([
            'stats' => $stats,
            'users' => $usersData['rows'],
            'totalPagesUsers' => max(1, (int)ceil($usersData['total'] / $limit)),
            'reports' => $reportsData['rows'],
            'totalPagesReports' => max(1, (int)ceil($reportsData['total'] / $limit)),
            'matches' => $matchesData['rows'],
            'totalPagesMatches' => max(1, (int)ceil($matchesData['total'] / $limit))
        ], JSON_UNESCAPED_UNICODE);
    }

    // Banna o riabilita un utente
    public function setBan(int $banned): void
    {
        if (!$this->isAuthorized()) return;

        $data = json_decode(file_get_contents('php://input'), true);
        $username = trim($data['username'] ?? '');

        if ($username === '') {
            $this->procedureError(400, 'Username non valido');
            return;
        }

        // Impedisce all'admin di bannare sé stesso
        if ($username === ($_SESSION['utente']['username'] ?? '')) {
            $this->procedureError(400, 'Non puoi bannare il tuo stesso account');
            return;
        }

        $ok = $this->adminRepository->setUserBanStatus($username, $banned);
        if (!$ok) {
            $this->procedureError(500, 'Errore durante l\'aggiornamento dell\'utente');
            return;
        }

        $msg = ($banned === 1) ? "Utente @$username bannato." : "Utente @$username riabilitato.";
        echo json_encode(['messaggio' => $msg], JSON_UNESCAPED_UNICODE);
    }

    // Risolve o archivia una segnalazione
    public function handleReport(string $newStatus): void
    {
        if (!$this->isAuthorized()) return;

        $data = json_decode(file_get_contents('php://input'), true);
        $idReport = (int)($data['id_report'] ?? 0);
        $adminNotes = trim($data['admin_notes'] ?? '');

        if ($idReport <= 0) {
            $this->procedureError(400, 'ID segnalazione non valido');
            return;
        }

        $ok = $this->adminRepository->updateReportStatus($idReport, $newStatus, $adminNotes);
        if (!$ok) {
            $this->procedureError(500, 'Errore durante l\'aggiornamento della segnalazione');
            return;
        }

        echo json_encode(['messaggio' => 'Segnalazione aggiornata con successo.'], JSON_UNESCAPED_UNICODE);
    }

    // Annulla o elimina una partita
    public function handleMatch(string $action): void
    {
        if (!$this->isAuthorized()) return;

        $data = json_decode(file_get_contents('php://input'), true);
        $idMatch = (int)($data['id_match'] ?? 0);

        if ($idMatch <= 0) {
            $this->procedureError(400, 'ID partita non valido');
            return;
        }

        $ok = ($action === 'cancel')
            ? $this->adminRepository->cancelMatch($idMatch)
            : $this->adminRepository->deleteMatch($idMatch);

        if (!$ok) {
            $this->procedureError(500, 'Errore durante l\'operazione sulla partita');
            return;
        }

        $msg = ($action === 'cancel') ? 'Partita annullata.' : 'Partita eliminata definitivamente.';
        echo json_encode(['messaggio' => $msg], JSON_UNESCAPED_UNICODE);
    }
}