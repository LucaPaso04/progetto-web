<?php

class RegisterController{

    private RegisterRepository $registerRepository;

    public function __construct(RegisterRepository $registerRepository){
        $this->registerRepository = $registerRepository;
    }

    private function procedureError(int $code, string $message): void {
        http_response_code($code);
        echo json_encode(['Errore' => $message], JSON_UNESCAPED_UNICODE);
    }


    public function execute(): void {
        $data = json_decode(file_get_contents('php://input'), true);

        //Parametri Utente
        $mail = trim($data['mail'] ?? '');
        $name = trim($data['name'] ?? '');
        $surname = trim($data['surname'] ?? '');
        $password = $data['password'] ?? '';
        $phone = trim($data['phone'] ?? '');
        $username = trim($data['username'] ?? '');

        //Controllo se i parametri non sono vuoti
        if($mail === '' || $name === '' || $surname === '' 
        || $password === '' || $phone === '' || $username === ''){
            $this->procedureError(400, 'È obbligatorio compilare tutti i campi');
            return;
        }

        //Controllo lunghezza stringhe
        if(mb_strlen($username) > 20 || mb_strlen($name) > 20 || mb_strlen($surname) > 20
        || mb_strlen($phone) > 20) {
            $this->procedureError(400, 'Campi oltre la lunghezza massima consentita');
            return;
        }

        //Controllo mail
        if(!filter_var($mail, FILTER_VALIDATE_EMAIL)){
            $this->procedureError(400, 'Formato email non valido');
            return;
        }

        //Controllo password
        if(strlen($password) < 8){
            $this->procedureError(400, 'Password troppo corta: usare almeno 8 caratteri');
            return;
        }

        //Controllo telefono
        if(!preg_match('/^[0-9]{10}$/', $phone)){
            $this->procedureError(400, 'Numero di telefono non valido');
            return;
        }

        //Controllo mail già usata tramite repository
        if ($this->registerRepository->emailAlreadyUsed($mail)){
            $this->procedureError(409, 'Email già associata ad un account');
            return;
        }

        //Controllo username già usato tramite repository
        if ($this->registerRepository->userAlreadyUsed($username)){
            $this->procedureError(409, 'Username già in uso');
            return;
        }

        //Controllo telefono già usato (Anche se da DB non è usato come chiave quindi può anche essere non univoco)
        if ($this->registerRepository->phoneAlreadyUsed($phone)){
            $this->procedureError(409, 'Numero di telefono già in uso');
            return;
        }

        //Hashing password
        $hash = password_hash($password, PASSWORD_DEFAULT);

        //Set utente senza privilegi
        $role = 'user';

        //Creazione codice amico
        do {
            //Creazione codice random a 4 char
            $code = strtoupper(bin2hex(random_bytes(2)));
        } while ($this->registerRepository->codeAlreadyUsed($code));

        //Insert nel DB tramite repository
        $this->registerRepository->insertUser($code, $username, $name, $surname, $mail, $phone, $hash, $role);

        http_response_code(201);
        echo json_encode(['messaggio' => 'Registrazione Completata Correttamente'], JSON_UNESCAPED_UNICODE);
    } 
}
?>