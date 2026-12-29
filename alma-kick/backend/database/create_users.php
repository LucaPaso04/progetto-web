<?php

$url = 'http://localhost/progetto-web/alma-kick/backend/api/register';

$utenti = [
    [
        'username' => 'paso',
        'name'     => 'Luca',
        'surname'  => 'Pasini',
        'mail'     => 'paso@almakick.com',
        'phone'    => '3263291950',
        'password' => 'paso1234',
    ],
    [
        'username' => 'fagio',
        'name'     => 'Luca',
        'surname'  => 'Fagioli',
        'mail'     => 'fagio@almakick.com',
        'phone'    => '3754662695',
        'password' => 'fagio1234',
    ],
    [
        'username' => 'perre',
        'name'     => 'Leonardo',
        'surname'  => 'Perretta',
        'mail'     => 'perre@almakick.com',
        'phone'    => '3546952353',
        'password' => 'perre1234',
    ],
    [
        'username' => 'sardi',
        'name'     => 'Tommaso',
        'surname'  => 'Sardelli',
        'mail'     => 'sardi@almakick.com',
        'phone'    => '3599566128',
        'password' => 'sardi1234',
    ],
    [
        'username' => 'zano',
        'name'     => 'Alex',
        'surname'  => 'Zanelli',
        'mail'     => 'zano@almakick.com',
        'phone'    => '3780305975',
        'password' => 'zano1234',
    ],
    [
        'username' => 'cr7',
        'name'     => 'Cristiano',
        'surname'  => 'Ronaldo',
        'mail'     => 'cr7@almakick.com',
        'phone'    => '3949876414',
        'password' => 'cr712345',
    ],
    [
        'username' => 'messi10',
        'name'     => 'Lionel',
        'surname'  => 'Messi',
        'mail'     => 'messi@almakick.com',
        'phone'    => '3805188187',
        'password' => 'messi1234',
    ],
    [
        'username' => 'giovi',
        'name'     => 'Sebastian',
        'surname'  => 'Giovinco',
        'mail'     => 'giovinco@almakick.com',
        'phone'    => '3379869687',
        'password' => 'giovi1234',
    ],
    [
        'username' => 'maccarone',
        'name'     => 'Massimo',
        'surname'  => 'Maccarone',
        'mail'     => 'macccarone@almakick.com',
        'phone'    => '3308674942',
        'password' => 'maccarone1234',
    ],
    [
        'username' => 'igor',
        'name'     => 'Igor',
        'surname'  => 'Protti',
        'mail'     => 'igor@almakick.com',
        'phone'    => '3948543243',
        'password' => 'igor1234',
    ],
    [
        'username' => 'mosca',
        'name'     => 'Davide',
        'surname'  => 'Moscardelli',
        'mail'     => 'mosca@almakick.com',
        'phone'    => '3470048803',
        'password' => 'mosca1234',
    ],
    [
        'username' => 'cerci',
        'name'     => 'Alessio',
        'surname'  => 'Cerci',
        'mail'     => 'cerci@almakick.com',
        'phone'    => '3259125398',
        'password' => 'cerci1234',
    ],
    [
        'username' => 'franco',
        'name'     => 'Franco',
        'surname'  => 'Brienza',
        'mail'     => 'franco@almakick.com',
        'phone'    => '3805950302',
        'password' => 'franco1234',
    ],
    [
        'username' => 'sergio',
        'name'     => 'Sergio',
        'surname'  => 'Pellissier',
        'mail'     => 'sergio@almakick.com',
        'phone'    => '3755226396',
        'password' => 'sergio1234',
    ],
    [
        'username' => 'davide',
        'name'     => 'Davide',
        'surname'  => 'Biondini',
        'mail'     => 'davide@almakick.com',
        'phone'    => '3173988341',
        'password' => 'davide1234',
    ],
    [
        'username' => 'alessandro',
        'name'     => 'Alessandro',
        'surname'  => 'Rosina',
        'mail'     => 'alessandro@almakick.com',
        'phone'    => '3331172676',
        'password' => 'alessandro1234',
    ],
    [
        'username' => 'taka',
        'name'     => 'Takayuki',
        'surname'  => 'Morimoto',
        'mail'     => 'taka@almakick.com',
        'phone'    => '3766587176',
        'password' => 'taka1234',
    ],
    [
        'username' => 'emanuele',
        'name'     => 'Emanuele',
        'surname'  => 'Giaccherini',
        'mail'     => 'emanuele@almakick.com',
        'phone'    => '3751691299',
        'password' => 'emanuele1234',
    ],
    [
        'username' => 'kevin',
        'name'     => 'Kevin',
        'surname'  => 'Lasagna',
        'mail'     => 'kevin@almakick.com',
        'phone'    => '3337596330',
        'password' => 'kevin1234',
    ],
    [
        'username' => 'andrea',
        'name'     => 'Andrea',
        'surname'  => 'Campagnolo',
        'mail'     => 'andrea@almakick.com',
        'phone'    => '3591196837',
        'password' => 'andrea1234',
    ],
    [
        'username' => 'fede',
        'name'     => 'Federico',
        'surname'  => 'Marchetti',
        'mail'     => 'fede@almakick.com',
        'phone'    => '3675244724',
        'password' => 'fede1234',
    ],
];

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

    echo "{$u['username']} -> {$status}: {$res}\n";
}
