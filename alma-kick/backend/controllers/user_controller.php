<?php

class UserController
{
    private UserRepository $userRepository;

    public function __construct(UserRepository $userRepository)
    {
        $this->userRepository = $userRepository;
    }

    private function procedureError(int $code, string $message): void
    {
        http_response_code($code);
        echo json_encode(['errore' => $message], JSON_UNESCAPED_UNICODE);
    }

    private function getAuthenticatedUserId(): ?int
    {
        $idUser = (int)($_SESSION['utente']['id_user'] ?? 0);
        if ($idUser <= 0) {
            $this->procedureError(401, 'Utente non autenticato');
            return null;
        }
        return $idUser;
    }

    // Restituisce profilo, statistiche e storico partite dell'utente loggato
    public function profile(): void
    {
        $idUser = $this->getAuthenticatedUserId();
        if ($idUser === null) return;

        $user = $this->userRepository->getUserById($idUser);
        if (!$user) {
            $this->procedureError(404, 'Utente non trovato');
            return;
        }

        $stats = $this->userRepository->getUserStats($idUser);
        $matches = $this->userRepository->getUserMatches($idUser);

        echo json_encode([
            'user' => $user,
            'stats' => $stats,
            'matches' => $matches,
        ], JSON_UNESCAPED_UNICODE);
    }

    // Aggiorna email ed eventualmente password dell'utente loggato
    public function updateCredentials(): void
    {
        $idUser = $this->getAuthenticatedUserId();
        if ($idUser === null) return;

        $data = json_decode(file_get_contents('php://input'), true);
        $mail = trim($data['mail'] ?? '');
        $password = $data['password'] ?? '';

        if ($mail === '') {
            $this->procedureError(400, 'È obbligatorio inserire una email');
            return;
        }

        if (mb_strlen($mail) > 100 || !filter_var($mail, FILTER_VALIDATE_EMAIL)) {
            $this->procedureError(400, 'Formato email non valido');
            return;
        }

        if ($this->userRepository->emailUsedByOtherUser($mail, $idUser)) {
            $this->procedureError(409, 'Email già associata ad un altro account');
            return;
        }

        if ($password !== '') {
            if (strlen($password) < 8) {
                $this->procedureError(400, 'Password troppo corta: usare almeno 8 caratteri');
                return;
            }
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ok = $this->userRepository->updateEmailAndPassword($idUser, $mail, $hash);
            $message = 'Email e password aggiornate.';
        } else {
            $ok = $this->userRepository->updateEmail($idUser, $mail);
            $message = 'Email aggiornata.';
        }

        if (!$ok) {
            $this->procedureError(500, 'Errore durante l\'aggiornamento delle credenziali');
            return;
        }

        $_SESSION['utente']['mail'] = $mail;

        echo json_encode([
            'messaggio' => $message,
            'mail' => $mail,
        ], JSON_UNESCAPED_UNICODE);
    }
}