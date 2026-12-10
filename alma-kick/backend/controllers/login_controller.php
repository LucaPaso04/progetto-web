<?php

class LoginController{

    private LoginRepository $loginRepository;

    public function __construct(LoginRepository $loginRepository){
        $this->loginRepository = $loginRepository;
    }

    private function procedureError(int $code, string $message): void {
        http_response_code($code);
        echo json_encode(['Errore' => $message], JSON_UNESCAPED_UNICODE);
    }

    public function execute() : void {
        $data = json_decode(file_get_contents('php://input'), true);

        //Input
        $mail = trim($data['mail'] ?? '');
        $password = $data['password'] ?? '';

        //Controllo non vuoti
        if($mail === '' || $password === ''){
            $this->procedureError(400, 'È obbligatorio compilare tutti i campi');
            return;
        }

        //Recupero utente da repository
        $utente = $this->loginRepository->userByEmail($mail);

        //Validazione password
        if (!$utente || !password_verify($password, $utente['password'])) {
            $this->procedureError(401, 'Email o password non validi');
            return;
        }

        //Rimossione password dall'array per non averla in chiaro
        unset($utente['password']);
        //Rigenerazione id di sessione
        session_regenerate_id(true);
        $_SESSION['utente'] = $utente;

        http_response_code(200);
        echo json_encode($utente, JSON_UNESCAPED_UNICODE);
    }
}

?>