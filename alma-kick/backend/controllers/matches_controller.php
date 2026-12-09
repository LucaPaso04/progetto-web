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
}