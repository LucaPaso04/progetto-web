<?php

require_once __DIR__ . '/../repositories/reports_repository.php';
require_once __DIR__ . '/../controllers/reports_controller.php';

return [
    // Rotta per creare una nuova segnalazione
    'POST /reports' => fn() => (new ReportsController(new ReportsRepository($conn)))->create(),
];