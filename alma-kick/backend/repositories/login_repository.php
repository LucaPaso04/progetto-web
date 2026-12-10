<?php
    class LoginRepository{

        private mysqli $conn;

        public function __construct(mysqli $conn){
            $this->conn = $conn;
        }

        public function userByEmail(string $mail) : ?array {
            //Select dal DB
            $stmt = $this->conn->prepare(
                'SELECT * FROM user WHERE mail = ?'
            );
            $stmt->bind_param('s', $mail);
            $stmt->execute();
            $utente = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            return $utente ?: null;
        }
    }
?>