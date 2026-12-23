<?php

require_once __DIR__ . '/../repositories/register_repository.php';
require_once __DIR__ . '/../controllers/register_controller.php';
require_once __DIR__ . '/../repositories/login_repository.php';
require_once __DIR__ . '/../controllers/login_controller.php';

return [
    // Rotta per la registrazione di un nuovo utente
    'POST /register' => fn() => (new RegisterController(new RegisterRepository($conn)))->execute(),
    // Rotta per il login di un utente esistente
    'POST /login'    => fn() => (new LoginController(new LoginRepository($conn)))->execute(),
];