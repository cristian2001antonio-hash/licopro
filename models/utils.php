<?php 
 
function generarCodigo($prefijo, $campo, $tabla) {//recibe prefijo, campo de la tabla, nombre de la tabla
    require_once __DIR__ . '/../assets/config/conexion.php';

    $prefijo = $prefijo."-"; 
    $rangoIncremento = 1000; 
    $sql = "SELECT MAX(". $campo .") as ultimo FROM ".  $tabla;
    $stmt = $conexion->prepare($sql);
    $stmt->execute();

    $result = $stmt->get_result();
    $fila = $result->fetch_assoc();
    if ($fila['ultimo']) {
        $ultimoId = $fila['ultimo'];

        $parte2 = ($ultimoId % $rangoIncremento) +1; 
        $parte1 = intval(($ultimoId + 1) / $rangoIncremento); 
        $nuevoCodigo = $prefijo . sprintf('%03d', $parte1) . '-' . sprintf('%03d', $parte2);    
    } else {
        $nuevoCodigo = $prefijo . '000-001';
    }
    return $nuevoCodigo;
}

function cargarEdicion($id, $campo, $tabla) {//recibe el parametro, recibe el campo de la tabla, recibe la tabla 
    require_once __DIR__ . '/../assets/config/conexion.php';

    $id = $desencriptar($id);
    $sql = "SELECT * FROM ". $tabla ." WHERE ". $campo ." = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("i", $id);

    $stmt->execute();
    $result = $stmt->get_result();

    $fila = $result->fetch_assoc();
    $fila[$campo] = $encriptar($fila[$campo]);//encripta el campo de la tabla para reenviarlo
    return $fila;
}

if (!function_exists('time_elapsed_string')) {
  function time_elapsed_string($datetime) {
    if (!$datetime) return '';
    $now = new DateTime();
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    $parts = [];
    if ($diff->y) $parts[] = $diff->y . 'a';
    if ($diff->m) $parts[] = $diff->m . 'm';
    if ($diff->d) $parts[] = $diff->d . 'd';
    if ($diff->h) $parts[] = $diff->h . 'h';
    if ($diff->i && count($parts) < 2) $parts[] = $diff->i . 'm';

    if (!$parts) return 'ahora';
    return implode(' ', array_slice($parts, 0, 2));
  }
}