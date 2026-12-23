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
        // Recupera tutte le partite pubbliche programmate a partire dalla data odierna
        $matches = $this->matchesRepository->getPublicUpcomingMatches();

        echo json_encode($matches, JSON_UNESCAPED_UNICODE);
    }

    public function show(int $idMatch): void
    {
        // Recupera i dettagli di una singola partita tramite ID
        $match = $this->matchesRepository->getMatchById($idMatch);

        if (!$match) {
            http_response_code(404);
            echo json_encode(['errore' => 'Partita non trovata'], JSON_UNESCAPED_UNICODE);
            return;
        }

        // Recupera i partecipanti della partita
        $match['participants'] = $this->matchesRepository->getMatchParticipants($idMatch);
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
}