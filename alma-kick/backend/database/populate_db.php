<?php

try{
    require_once __DIR__ . '/create_users.php';
    require_once __DIR__ . '/create_matches.php';
    require_once __DIR__ . '/create_participations.php';
    echo("Database popolato correttamente");
}
catch (Throwable $e){
    echo "Errore: " . $e->getMessage() . "\n";
}