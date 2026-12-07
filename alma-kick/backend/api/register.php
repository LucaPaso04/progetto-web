<?php

function procedureError(int $code, string $message): void {
    http_response_code($code);
    echo json_encode(['Errore' => $message], JSON_UNESCAPED_UNICODE);
}

$data = json_decode(file_get_contents('php://input'), true);

$mail = trim($data['mail'] ?? '');
$name = trim($data['name'] ?? '');
$surname = trim($data['surname'] ?? '');
$password = $data['password'] ?? '';
$phone = trim($data['phone'] ?? '');
$username = trim($data['username'] ?? '');

//Controllo se i parametri non sono vuoti
if($mail === '' || $name === '' || $surname === '' 
|| $password === '' || $phone === '' || $username === ''){
    procedureError(400, 'È obbligatorio compilare tutti i campi');
    return;
}

//Controllo lunghezza stringhe
if(mb_strlen($username) > 20 || mb_strlen($name) > 20 || mb_strlen($surname) > 20
|| mb_strlen($phone) > 20) {
    procedureError(400, 'Campi oltre la lunghezza massima consentita');
    return;
}

//Controllo mail
if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
    procedureError(400, 'Formato email non valido');
    return;
}

//Controllo password
if(strlen($password) < 8){
    procedureError(400, 'Password troppo corta: usare almeno 8 caratteri');
    return;
}

//Controllo telefono
if(preg_match('/^[0-9]{10}$/', $phone)){
    procedureError(400, 'Numero di telefono non valido');
    return;
}

//Controllo mail già usata
$stmt = $conn->prepare('SELECT id_user FROM utenti WHERE mail = ?');
$stmt->bind_param('s', $mail);
$stmt->execute();
if($stmt->get_result()->fetch_assoc() !== null){
    procedureError(409, 'Email già associata ad un account');
    $stmt->close();
    return;
}
$stmt->close();

//Controllo username già usato
$stmt = $conn->prepare('SELECT id_user FROM utenti WHERE username = ?');
$stmt->bind_param('s', $username);
$stmt->execute();
if($stmt->get_result()->fetch_assoc() !== null){
    procedureError(409, 'Username già in uso');
    $stmt->close();
    return;
}
$stmt->close();

//Controllo telefono già usato (Anche se da DB non è usato come chiave quindi può anche essere non univoco)
$stmt = $conn->prepare('SELECT id_user FROM utenti WHERE phone = ?');
$stmt->bind_param('s', $phone);
$stmt->execute();
if($stmt->get_result()->fetch_assoc() !== null){
    procedureError(409, 'Numero di telefono già in uso');
    $stmt->close();
    return;
}
$stmt->close();

//Hashing password
$hash = password_hash($password, PASSWORD_DEFAULT);

//Set utente  senza privilegi
$role = 'user';

//Creazione codice amico
$ok = false;
do {
    //Creazione codice random a 4 char
    $code = strtoupper(bin2hex(random_bytes(2)));
    $stmt = $conn->prepare('SELECT id_user FROM user WHERE friend_code = ?');
    $stmt->bind_param('s', $code);
    $stmt->execute();
    $ok = $stmt->get_result()->fetch_assoc() === null;
    $stmt->close();
} while (!$ok);

//Insert nel DB
$stmt = $conn->prepare(
    'INSERT INTO user (friend_code, username, name, surname, mail, phone, password, role) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
);

$stmt->bind_param('ssssssss', $code, $username, $name, $surname, $mail, $phone, $hash, $role);
$stmt->execute();
$id = $conn->insert_id;
$stmt->close();

http_response_code(201);
echo json_encode(['messaggio' => 'Registrazione Completata Correttamente'], JSON_UNESCAPED_UNICODE);
?>