USE `almakick`;

START TRANSACTION;

INSERT INTO `user`
    (`friend_code`, `username`, `name`, `surname`, `mail`, `phone`, `password`, `role`)
VALUES
    ('TEST001', 'admin', 'admin', 'admin', 'admin@admin.com', '0123456789', '$2y$10$pCYn4jyxCKt7OqxbxpKZ1.DXfAJYKhHAtss/JqG4VHLtalz0P5BXC', 'admin');

COMMIT;

/*PER AGGIUNGERE DATI DI TEST USA NEL TERMINALE "php populate_db.php" NELLA CARTELLA /progetto-web/alma-kick/backend/database*/