<?php
    session_name("ALMAKICK_SESSION");ù

    session_set_cookie_params([
        "lifetime" => 10,
        "path" => "/",
        "secure" => true,
        "httponly" => true,
        "samesite" => 
    ]);

    session_start();
?>