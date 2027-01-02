<?php

/*
    In questo file vengono definite le varie rotte dell'applicativo
*/

function methodNotAllowed(): void
{
    http_response_code(405);
    echo json_encode(['errore' => 'Metodo non consentito'], JSON_UNESCAPED_UNICODE);
}

session_start();
//Definisce l'intestazione della risposta come JSON
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/database.php';

// Definisce le rotte dell'API
$routes = array_merge(
    require __DIR__ . '/../routes/auth.php',
    require __DIR__ . '/../routes/matches.php',
    require __DIR__ . '/../routes/user.php',
    require __DIR__ . '/../routes/admin.php',
    require __DIR__ . '/../routes/friends.php',
    require __DIR__ . '/../routes/logout.php',
    require __DIR__ . '/../routes/reports.php'
);

$method = $_SERVER['REQUEST_METHOD'];
// Prende l'indirizzo chiamato dal client
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
// Rimuove eventuali slash iniziali e finali
$scriptDir = dirname($_SERVER['SCRIPT_NAME']);
// Estrae la route dalla URI
$route = trim(substr($uri, strlen($scriptDir)), '/');

try {
    // Controlla se la route esiste e se il metodo è consentito
    $key = "$method /$route";

    // Se la route esiste, esegue la funzione corrispondente
    if (isset($routes[$key])) {
        $routes[$key]();
    } else {
        // Se la route non esiste, controlla se il metodo è consentito per quella route
        $routeExists = false;
        foreach (array_keys($routes) as $r) {
            if (explode(' ', $r, 2)[1] === "/$route") {
                $routeExists = true;
                break;
            }
        }

        if ($routeExists) {
            methodNotAllowed();
        } else {
            http_response_code(404);
            echo json_encode(['errore' => 'Metodo non esistente'], JSON_UNESCAPED_UNICODE);
        }
    }
} catch (Throwable $e) {
    $status = ($e->getCode() === 1062) ? 409 : 500;
    http_response_code($status);
    echo json_encode(['errore' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}