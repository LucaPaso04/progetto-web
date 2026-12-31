<?php

require_once __DIR__ . '/../repositories/matches_repository.php';
require_once __DIR__ . '/../controllers/matches_controller.php';

return [
    // Rotta per ottenere tutte le partite
    'GET /matches'         => fn() => (new MatchesController(new MatchesRepository($conn)))->execute(),
    // Rotta per creare una nuova partita
    'POST /matches/create' => fn() => (new MatchesController(new MatchesRepository($conn)))->create(),
    // Rotta per ottenere i dettagli di una partita specifica
    'GET /match'           => function () use ($conn) {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if (!$id) {
            http_response_code(400);
            echo json_encode(['errore' => 'ID partita non valido'], JSON_UNESCAPED_UNICODE);
            return;
        }
        (new MatchesController(new MatchesRepository($conn)))->show($id);
    },
    // Rotta per iscriversi a una partita
    'POST /matches/join' => fn() => (new MatchesController(new MatchesRepository($conn)))->join(),
    // Rotta per terminare una partita
    'POST /matches/finish' => fn() => (new MatchesController(new MatchesRepository($conn)))->finish(),
    // Rotta per annullare una partita
    'POST /matches/cancel' => fn() => (new MatchesController(new MatchesRepository($conn)))->cancel(),
    // Rotta per popolare il DB (Evitando il login)
    'POST /matches/populate' => fn() => (new MatchesController(new MatchesRepository($conn)))->populate(),
    // Rotta per popolare le partecipazioni
    'POST /matches/populateParticipations' => fn() => (new MatchesController(new MatchesRepository($conn)))->populateParticipations(),
    // Rotta per lasciare una partita
    'POST /matches/leave' => fn() => (new MatchesController(new MatchesRepository($conn)))->leave(),
];