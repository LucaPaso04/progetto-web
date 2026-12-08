<?php

class RegisterRepository{

    private mysqli $conn;

    public function __construct(mysqli $conn){
        $this->conn = $conn;
    }

    //Per non riscrivere tutte le volte il controllo se esiste un record con stesso parametro
    private function alreadyUsedQuery(string $param, string $sql) : bool{
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('s', $param);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc() !== null;
        $stmt->close();
        return $result;
    }

    //Controllo mail già usata
    public function emailAlreadyUsed(string $mail) : bool{
        return $this->alreadyUsedQuery($mail, 'SELECT id_user FROM user WHERE mail = ?');
    }

    //Controllo username già usato
    public function userAlreadyUsed(string $user) : bool{
        return $this->alreadyUsedQuery($user, 'SELECT id_user FROM user WHERE username = ?');
    }

    //Controllo telefono già usato (Anche se da DB non è usato come chiave quindi può anche essere non univoco)
    public function phoneAlreadyUsed(string $phone) : bool{ 
        return $this->alreadyUsedQuery($phone, 'SELECT id_user FROM user WHERE phone = ?');
    }

    //Controllo codice amico
    public function codeAlreadyUsed(string $code) : bool{
        return $this->alreadyUsedQuery($code, 'SELECT id_user FROM user WHERE friend_code = ?');
    }

    public function insertUser(string $code, string $username, 
    string $name, string $surname, string $mail, string $phone,
    string $hash, string $role) : void{
        //Insert nel DB
        $stmt = $this->conn->prepare(
            'INSERT INTO user (friend_code, username, name, surname, mail, phone, password, role) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );

        $stmt->bind_param('ssssssss', $code, $username, $name, $surname, $mail, $phone, $hash, $role);
        $stmt->execute();
        $stmt->close();
    }
}
?>