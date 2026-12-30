<?php

$url = 'http://localhost/progetto-web/alma-kick/backend/api/matches/populate';

$partite = json_decode(file_get_contents(__DIR__ . '/json/matches.json'), true, 512, JSON_THROW_ON_ERROR);

foreach ($partite as $p) {
    $context = stream_context_create([
        'http' => [
            'method'        => 'POST',
            'header'        => "Content-Type: application/json\r\n",
            'content'       => json_encode($p),
            'ignore_errors' => true,
        ],
    ]);

    $res = file_get_contents($url, false, $context);
    $status = $http_response_header[0] ?? '';

    if ($res === false || !str_contains($status, ' 201 ')) {
        throw new RuntimeException("Errore su {$p['place']} ({$status}): {$res}");
    }
}
