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

//Rotte per admin
require_once __DIR__ . '/../repositories/admin_repository.php';
require_once __DIR__ . '/../controllers/admin_controller.php';

//Rotte per profilo utente
require_once __DIR__ . '/../repositories/user_repository.php';
require_once __DIR__ . '/../controllers/user_controller.php';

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
        //Statistiche dashboad admin
        case 'admin/data':
             if ($method !== 'GET') {
                methodNotAllowed();
                break;
            }
            $controller = new AdminController(new AdminRepository($conn));
            $controller->dashboard();
            break;
        //Ban user
        case 'admin/ban':
            if ($method !== 'POST') {
                methodNotAllowed();
                break;
            }
            $controller = new AdminController(new AdminRepository($conn));
            $controller->setBan(1);
            break;
        //Sbanna utente
        case 'admin/unban':
            if ($method !== 'POST') {
                methodNotAllowed();
                break;
            }
            $controller = new AdminController(new AdminRepository($conn));
            $controller->setBan(0);
            break;
        //Risolvi segnalazione
        case 'admin/reports/resolve':
            if ($method !== 'POST') {
                methodNotAllowed();
                break;
            }
            $controller = new AdminController(new AdminRepository($conn));
            $controller->handleReport('resolved');
            break;
        //Archivia segnalazione
        case 'admin/reports/dismiss':
            if ($method !== 'POST') {
                methodNotAllowed();
                break;
            }
            $controller = new AdminController(new AdminRepository($conn));
            $controller->handleReport('dismissed');
            break;
        //Annulla partita
        case 'admin/matches/cancel':
            if ($method !== 'POST') {
                methodNotAllowed();
                break;
            }
            $controller = new AdminController(new AdminRepository($conn));
            $controller->handleMatch('cancel');
            break;
        //Elimina partita
        case 'admin/matches/delete':
            if ($method !== 'POST') {
                methodNotAllowed();
                break;
            }
            $controller = new AdminController(new AdminRepository($conn));
            $controller->handleMatch('delete');
            break;
        //Profilo utente autenticato
        case 'user/profile':
            if ($method !== 'GET') {
                methodNotAllowed();
                break;
            }
            $controller = new UserController(new UserRepository($conn));
            $controller->profile();
            break;

        //Aggiornamento credenziali utente
        case 'user/credentials':
            if ($method !== 'POST') {
                methodNotAllowed();
                break;
            }
            $controller = new UserController(new UserRepository($conn));
            $controller->updateCredentials();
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