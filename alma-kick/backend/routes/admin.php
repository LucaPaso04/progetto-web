<?php

require_once __DIR__ . '/../repositories/admin_repository.php';
require_once __DIR__ . '/../controllers/admin_controller.php';

return [
    // Rotta per ottenere i dati della dashboard dell'amministratore
    'GET /admin/data'             => fn() => (new AdminController(new AdminRepository($conn)))->dashboard(),
    // Rotta per bannare un utente
    'POST /admin/ban'             => fn() => (new AdminController(new AdminRepository($conn)))->setBan(1),
    // Rotta per sbloccare un utente
    'POST /admin/unban'           => fn() => (new AdminController(new AdminRepository($conn)))->setBan(0),
    // Rotta per risolvere un report
    'POST /admin/reports/resolve' => fn() => (new AdminController(new AdminRepository($conn)))->handleReport('resolved'),
    // Rotta per archiviare un report
    'POST /admin/reports/dismiss' => fn() => (new AdminController(new AdminRepository($conn)))->handleReport('dismissed'),
    // Rotta per annullare una partita
    'POST /admin/matches/cancel'  => fn() => (new AdminController(new AdminRepository($conn)))->handleMatch('cancel'),
    // Rotta per eliminare una partita
    'POST /admin/matches/delete'  => fn() => (new AdminController(new AdminRepository($conn)))->handleMatch('delete'),
];