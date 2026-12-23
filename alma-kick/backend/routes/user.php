<?php

require_once __DIR__ . '/../repositories/user_repository.php';
require_once __DIR__ . '/../controllers/user_controller.php';

return [
    // Rotte per la gestione del profilo utente
    'GET /user/profile'      => fn() => (new UserController(new UserRepository($conn)))->profile(),
    // Rotte per la gestione delle credenziali utente
    'POST /user/credentials' => fn() => (new UserController(new UserRepository($conn)))->updateCredentials(),
];