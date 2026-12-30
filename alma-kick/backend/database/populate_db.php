<?php

try{
    require_once __DIR__ . '/create_users.php';
    echo("Database popolato correttamente");
}
catch (Throwable $e){
    echo "Errore: " . $e->getMessage() . "\n";
}