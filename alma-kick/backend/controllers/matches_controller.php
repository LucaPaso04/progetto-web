<?php

class MatchesController
{
    private MatchesRepository $matchesRepository;

    public function __construct(MatchesRepository $matchesRepository)
    {
        $this->matchesRepository = $matchesRepository;
    }

    public function execute(): void
    {
        // Recupera l'ID dell'utente dalla sessione
        $idUser = (int)($_SESSION['utente']['id_user'] ?? 0);

        // Controlla se qualche partita è scaduta e in caso le annulla
        $this->matchesRepository->cancelExpiredMatches();

        // Recupera se l'utente è iscritto o meno alla partite
        $enrolled = ($_GET['enrolled'] ?? '0') === '1';
        //Recupera la pagina corrente
        $page = max(1, (int)($_GET['page'] ?? 1));
        // Imposta un limite massimo di 24 partite per pagina e un minimo di 1
        $limit = max(1, min(24, (int)($_GET['limit'] ?? 6)));
        // Calcola l'offset per la paginazione
        $offset = ($page - 1) * $limit;

        // Recupera le partite future (iscritte o disponibili) e il totale delle partite
        $matches = $this->matchesRepository->getUpcomingMatches($idUser, $enrolled, $limit, $offset);
        $total = $this->matchesRepository->countUpcomingMatches($idUser, $enrolled);
        $totalPages = max(1, (int)ceil($total / $limit));

        // Restituisce la risposta JSON con le partite, la pagina corrente e il numero totale di pagine
        echo json_encode([
            'matches' => $matches,
            'page' => $page,
            'total_pages' => $totalPages,
        ], JSON_UNESCAPED_UNICODE);
    }

    public function show(int $idMatch): void
    {
        // Recupera l'ID dell'utente dalla sessione
        $idUser = (int)($_SESSION['utente']['id_user'] ?? 0);

        // Controlla se qualche partita è scaduta e in caso le annulla
        $this->matchesRepository->cancelExpiredMatches();

        // Recupera i dettagli di una singola partita tramite ID
        $match = $this->matchesRepository->getMatchById($idMatch);

        if (!$match) {
            http_response_code(404);
            echo json_encode(['errore' => 'Partita non trovata'], JSON_UNESCAPED_UNICODE);
            return;
        }

        // Verifica se l'utente è l'host della partita
        $isHost = ($idUser > 0 && $idUser === (int)$match['id_host']);

        // Controlla la visibilità della partita e se l'utente è autorizzato a visualizzarla
        if ($match['visibility'] === 'private' && !$isHost && !$this->matchesRepository->areFriends($idUser, (int)$match['id_host']))
        {
            http_response_code(403);
            echo json_encode(['errore' => 'Non sei autorizzato a visualizzare questa partita privata'], JSON_UNESCAPED_UNICODE);
            return;
        }

        // Campo per indicare se l'utente è l'host della partita
        $match['is_host'] = $isHost;
        // Recupera i partecipanti della partita
        $match['participants'] = $this->matchesRepository->getMatchParticipants($idMatch);

        // Controlla se la partita è iniziata e se l'utente può modificare il risultato
        $started = strtotime("{$match['date']} {$match['hour']}") <= time();
        $withinEditWindow = ($match['status'] !== 'ended') || ($match['ended_at'] !== null && strtotime($match['ended_at']) + 86400 >= time());
        $match['can_edit_result'] = $isHost && $match['status'] !== 'canceled' && $started && $withinEditWindow;

        // Controlla se l'utente può lasciare la partita
        $isEnrolled = false;
        foreach ($match['participants'] as $p) {
            if ((int)$p['id_user'] === $idUser && $p['status'] !== 'refused') {
                $isEnrolled = true;
                break;
            }
        }
        $match['can_leave'] = $isEnrolled && !$isHost && $match['status'] === 'programmed' && !$started;
        $match['current_user_id'] = $idUser;

        echo json_encode($match, JSON_UNESCAPED_UNICODE);
    }

    public function create(): void
    {
        // Verifica se l'utente è autenticato
        $idHost = (int)($_SESSION['utente']['id_user'] ?? 0);
        if ($idHost <= 0) {
            http_response_code(401);
            echo json_encode(['errore' => 'Utente non autenticato'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $data = json_decode(file_get_contents('php://input'), true);

        $place = trim($data['place'] ?? '');
        $date = trim($data['date'] ?? '');
        $hour = trim($data['hour'] ?? '');
        $visibility = $data['visibility'] ?? 'public';
        $format = $data['format'] ?? '5v5';
        $maxPlayers = match ($format) {
            '5v5'   => 10,
            '7v7'   => 14,
            '11v11' => 22,
            default => 0,
        };
        $totalCost = (int)($data['total_cost'] ?? -1);

        // Validazione dei dati
        if ($place === '' || $date === '' || $hour === '') {
            http_response_code(400);
            echo json_encode(['errore' => 'Compila tutti i campi obbligatori'], JSON_UNESCAPED_UNICODE);
            return;
        }

        if (mb_strlen($place) > 100) {
            http_response_code(400);
            echo json_encode(['errore' => 'Il luogo non può superare 100 caratteri'], JSON_UNESCAPED_UNICODE);
            return;
        }

        if ($date < date('Y-m-d')) {
            http_response_code(400);
            echo json_encode(['errore' => 'La data non può essere nel passato'], JSON_UNESCAPED_UNICODE);
            return;
        }

        if (!in_array($visibility, ['public', 'private'], true)) {
            http_response_code(400);
            echo json_encode(['errore' => 'Visibilità non valida'], JSON_UNESCAPED_UNICODE);
            return;
        }

        if ($maxPlayers === 0) {
            http_response_code(400);
            echo json_encode(['errore' => 'Formato non valido'], JSON_UNESCAPED_UNICODE);
            return;
        }

        if ($totalCost < 0) {
            http_response_code(400);
            echo json_encode(['errore' => 'Costo non valido'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $idMatch = $this->matchesRepository->createMatch(
            $idHost,
            $date,
            $hour,
            $visibility,
            $format,
            $place,
            $maxPlayers,
            $totalCost
        );

        http_response_code(201);
        echo json_encode(['id_match' => $idMatch], JSON_UNESCAPED_UNICODE);
    }

    // Permette a un utente di unirsi a una partita, bilanciando automaticamente le squadre
    public function join(): void
    {
        $idUser = (int)($_SESSION['utente']['id_user'] ?? 0);
        if ($idUser <= 0) {
            http_response_code(401);
            echo json_encode(['errore' => 'Utente non autenticato'], JSON_UNESCAPED_UNICODE);
            return;
        }

        // Recupera l'ID della partita e la squadra dal corpo della richiesta JSON
        $data = json_decode(file_get_contents('php://input'), true);
        $idMatch = (int)($data['id_match'] ?? 0);
        $team = $data['team'] ?? null;

        if ($idMatch <= 0 || !in_array($team, ['A', 'B'], true)) {
            http_response_code(400);
            echo json_encode(['errore' => 'Dati non validi'], JSON_UNESCAPED_UNICODE);
            return;
        }

        try {
            // Chiama il metodo del repository per far unire l'utente alla partita
            $this->matchesRepository->joinMatch($idMatch, $idUser, $team, false, 0, 'waiting');
            http_response_code(201);
            echo json_encode(['messaggio' => 'Iscrizione completata'], JSON_UNESCAPED_UNICODE);
        } catch (RuntimeException $e) {
            $code = in_array($e->getCode(), [403, 404, 409], true) ? $e->getCode() : 400;
            http_response_code($code);
            echo json_encode(['errore' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
    }

    // Permette all'host di una partita di terminarla e salvare il risultato
    public function finish(): void
    {
        $idHost = (int)($_SESSION['utente']['id_user'] ?? 0);
        if ($idHost <= 0) {
            http_response_code(401);
            echo json_encode(['errore' => 'Utente non autenticato'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $data = json_decode(file_get_contents('php://input'), true);
        $idMatch = (int)($data['id_match'] ?? 0);
        $resultA = $data['result_team_a'] ?? null;
        $resultB = $data['result_team_b'] ?? null;
        $goals = is_array($data['goals'] ?? null) ? $data['goals'] : [];

        if ($idMatch <= 0 || !is_numeric($resultA) || !is_numeric($resultB) || (int)$resultA < 0 || (int)$resultB < 0) {
            http_response_code(400);
            echo json_encode(['errore' => 'Dati risultato non validi'], JSON_UNESCAPED_UNICODE);
            return;
        }

        try {
            $this->matchesRepository->finishMatch($idMatch, $idHost, (int)$resultA, (int)$resultB, $goals);
            echo json_encode(['messaggio' => 'Tabellino salvato'], JSON_UNESCAPED_UNICODE);
        } catch (RuntimeException $e) {
            $code = in_array($e->getCode(), [400, 403], true) ? $e->getCode() : 400;
            http_response_code($code);
            echo json_encode(['errore' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
    }

    // Permette all'host di una partita di annullarla
    public function cancel(): void
    {
        $idHost = (int)($_SESSION['utente']['id_user'] ?? 0);
        if ($idHost <= 0) {
            http_response_code(401);
            echo json_encode(['errore' => 'Utente non autenticato'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $data = json_decode(file_get_contents('php://input'), true);
        $idMatch = (int)($data['id_match'] ?? 0);

        if ($idMatch <= 0) {
            http_response_code(400);
            echo json_encode(['errore' => 'ID partita non valido'], JSON_UNESCAPED_UNICODE);
            return;
        }

        try {
            $this->matchesRepository->cancelMatch($idMatch, $idHost);
            echo json_encode(['messaggio' => 'Partita annullata'], JSON_UNESCAPED_UNICODE);
        } catch (RuntimeException $e) {
            http_response_code(403);
            echo json_encode(['errore' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
    }

    // Permette a un utente di lasciare una partita a cui è iscritto
    public function leave(): void
    {
        $idUser = (int)($_SESSION['utente']['id_user'] ?? 0);
        if ($idUser <= 0) {
            http_response_code(401);
            echo json_encode(['errore' => 'Utente non autenticato'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $data = json_decode(file_get_contents('php://input'), true);
        $idMatch = (int)($data['id_match'] ?? 0);

        if ($idMatch <= 0) {
            http_response_code(400);
            echo json_encode(['errore' => 'ID partita non valido'], JSON_UNESCAPED_UNICODE);
            return;
        }

        try {
            $this->matchesRepository->leaveMatch($idMatch, $idUser);
            echo json_encode(['messaggio' => 'Sei uscito dalla partita'], JSON_UNESCAPED_UNICODE);
        } catch (RuntimeException $e) {
            $code = in_array($e->getCode(), [400, 403, 404], true) ? $e->getCode() : 400;
            http_response_code($code);
            echo json_encode(['errore' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
    }

    //Controllo se ip server
    private function isLocalHost() :bool{
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        if ($ip !== '127.0.0.1' && $ip !== '::1') {
            http_response_code(403);
            echo json_encode(['errore' => 'Non autorizzato'], JSON_UNESCAPED_UNICODE);
            return false;
        }
        return true;
    }

    //Popolazione DB solo in locale (Evita il login e sessione)
    public function populate(): void{
        //Controllo se ip server
        if(!$this->isLocalHost()){
            return;
        }

        $data = json_decode(file_get_contents('php://input'), true);

        $idHost = (int)($data['id_host'] ?? 0);
        $place = trim($data['place'] ?? '');
        $date = trim($data['date'] ?? '');
        $hour = trim($data['hour'] ?? '');
        $visibility = $data['visibility'] ?? 'public';
        $format = $data['format'] ?? '5v5';
        $maxPlayers = match ($format) {
            '5v5'   => 10,
            '7v7'   => 14,
            '11v11' => 22,
            default => 0,
        };
        $totalCost = (int)($data['total_cost'] ?? -1);

        /* Presuppongo che i dati siano corretti
        if ($idHost <= 0 || $place === '' || $date === '' || $hour === '' || $maxPlayers === 0 || $totalCost < 0) {
            http_response_code(400);
            echo json_encode(['errore' => 'Dati non validi'], JSON_UNESCAPED_UNICODE);
            return;
        }
        */

        $idMatch = $this->matchesRepository->createMatch(
            $idHost,
            $date,
            $hour,
            $visibility,
            $format,
            $place,
            $maxPlayers,
            $totalCost
        );

        http_response_code(201);
        echo json_encode(['id_match' => $idMatch], JSON_UNESCAPED_UNICODE);
    }

    //Popolazione DB partecipazioni
    public function populateParticipations(): void{
        if(!$this->isLocalHost()){
            return;
        }

        $data = json_decode(file_get_contents('php://input'), true);

        $idMatch = (int)($data['id_match'] ?? 0);
        $idUser  = (int)($data['id_user'] ?? 0);
        $team    = $data['team'] ?? '';
        $status  = $data['status'] ?? 'waiting';
        $goals   = (int)($data['goals'] ?? 0);

        $this->matchesRepository->joinMatch($idMatch, $idUser, $team, true, $goals, $status);

        http_response_code(201);
        echo json_encode(['messaggio' => 'Partecipazione inserita'], JSON_UNESCAPED_UNICODE);
    }
}