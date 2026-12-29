<?php

class LogoutController{
    public function logout(): void{
        $_SESSION = [];
        //Controllo cookies, da aggiungere gestione durante il login
        if (ini_get('session.use_cookies')){
            $params = session_get_cookie_params();

            //Cancello i cookie
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
        echo json_encode(['messaggio' => 'Logout effettuato con successo'], JSON_UNESCAPED_UNICODE);
    }
}