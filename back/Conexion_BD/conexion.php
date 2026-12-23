<?php
// El detalle del error va al log del servidor, nunca al visitante.
try {
    $conexion = mysqli_connect("localhost", "retroplay", "Retroplay123$", "retroplay");
} catch (mysqli_sql_exception $e) {
    $conexion = false;
    error_log('RetroPlay BD: ' . $e->getMessage());
}
if (!$conexion) {
    http_response_code(503);
    die("No podemos conectar con la tienda ahora mismo. Vuelve a intentarlo en unos minutos.");
}
// Evita que los acentos y el símbolo € salgan mal (Ã¡, â‚¬...).
mysqli_set_charset($conexion, 'utf8mb4');
?>