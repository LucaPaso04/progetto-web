<?php

/*
In questo file vengono definite le varie rotte dell'applicativo
*/

session_start();
//definisce che la risposta è sempre JSON
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/database.php';

//prende POST,GET,PUT o DELETE dalla richiesta del server
$method = $_SERVER['REQUEST_METHOD'];
//prende l'indirizzo chiamato dal client
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
//cartella dove si trova questo file rispetto alla root
$scriptDir = dirname($_SERVER['SCRIPT_NAME']);
//estrae la route dall'url
$route = trim(substr($uri, strlen($scriptDir)), '/');

try{
    switch ($route) {
        case 'register':
            if($method !== 'POST') {
                http_response_code(405);
                echo json_encode(['errore' => 'Metodo non consentito']);
                break;
            }
            require __DIR__ . '/register.php';
            break;
        default: 
            http_response_code(404);
            echo json_encode(['errore' => 'Metodo non esistente']);
            break;
    }
} catch (Throwable $e){
    echo json_encode(['errore' => $e->getMessage()->getcode()]);
}
?>