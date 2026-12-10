<?php

/*
In questo file vengono definite le varie rotte dell'applicativo
*/

function methodNotAllowed() : void{
    http_response_code(405);
    echo json_encode(['errore' => 'Metodo non consentito'], JSON_UNESCAPED_UNICODE);
}

session_start();
//definisce che la risposta è sempre JSON
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/database.php';

// Rotte per la registrazione
require_once __DIR__ . '/../repositories/register_repository.php';
require_once __DIR__ . '/../controllers/register_controller.php';

//Rotte per il login
require_once __DIR__ . '/../repositories/login_repository.php';
require_once __DIR__ . '/../controllers/login_controller.php';

//Rotte per le partite
require_once __DIR__ . '/../repositories/matches_repository.php';
require_once __DIR__ . '/../controllers/matches_controller.php';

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
        //Registrazione
        case 'register':
            if($method !== 'POST') {
                methodNotAllowed();
                break;
            }
            $controller = new RegisterController(new RegisterRepository($conn));
            $controller->execute();
            break;
        //Login
        case 'login':
            if($method !== 'POST') {
                methodNotAllowed();
                break;
            }
            $controller = new LoginController(new LoginRepository($conn));
            $controller->execute();
            break;
        //Incontri
        case 'matches':
            if ($method !== 'GET') {
                methodNotAllowed();
                break;
            }
            $controller = new MatchesController(new MatchesRepository($conn));
            $controller->execute();
            break;
        //Incontro
        case 'match':
            if ($method !== 'GET') {
                methodNotAllowed();
                break;
            }
            // Recupera l'ID della partita dai parametri della query string
            $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
            if (!$id) {
                methodNotAllowed();
                break;
            }
            $controller = new MatchesController(new MatchesRepository($conn));
            $controller->show($id);
            break; 
        default: 
            http_response_code(404);
            echo json_encode(['errore' => 'Metodo non esistente']);
            break;
    }
} catch (Throwable $e){
    $status = ($e->getCode() === 1062) ? 409 : 500;
    http_response_code($status);
    echo json_encode(['errore' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
?>