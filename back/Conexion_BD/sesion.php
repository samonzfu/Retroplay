<?php
// Sesión con la cookie protegida: otras webs no pueden enviar formularios en nombre
// del usuario (SameSite) ni leerla desde JavaScript (HttpOnly).
session_set_cookie_params(['path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
session_start();
