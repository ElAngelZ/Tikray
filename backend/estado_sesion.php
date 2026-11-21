<?php
/* ==========================================================
   ESTADO_SESION.PHP - Indica si el usuario ya tiene sesión activa
   ==========================================================*/

require_once __DIR__ . "/conexion.php";

iniciar_sesion();

if (!empty($_SESSION["usuario_id"])){
    responder(true, "Sesión activa", [
        "autenticado" => true,
        "usuario"     => $_SESSION["usuario"] ?? "",
    ]);
}

responder(true, "Sin sesión activa",[ //se evita un error 401
    "autenticado" => false,
]);