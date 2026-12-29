<?php

require_once __DIR__ . '/../controllers/logout_controller.php';

return [
    'POST /logout' => fn() => (new LogoutController())->logout(),
];