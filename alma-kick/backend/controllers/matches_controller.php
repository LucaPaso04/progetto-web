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
}