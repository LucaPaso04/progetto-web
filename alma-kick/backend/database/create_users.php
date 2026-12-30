<?php

$url = 'http://localhost/progetto-web/alma-kick/backend/api/register';

$utenti = json_decode(file_get_contents(__DIR__ . '/json/users.json'), true, 512, JSON_THROW_ON_ERROR);

foreach ($utenti as $u) {
    $context = stream_context_create([
        'http' => [
            'method'        => 'POST',
            'header'        => "Content-Type: application/json\r\n",
            'content'       => json_encode($u),
            'ignore_errors' => true,
        ],
    ]);

    $res = file_get_contents($url, false, $context);
    $status = $http_response_header[0] ?? 'nessuna risposta';

    if ($res === false || (!str_contains($status, ' 200 ') && !str_contains($status, ' 201 '))) {
        throw new RuntimeException("Errore su {$u['username']} ({$status}): {$res}");
    }
}
