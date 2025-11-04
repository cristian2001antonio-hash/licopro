<?php
//$conexion = new mysqli('localhost', 'id21656386_uesfutbol', 'futb0Lero$', 'id21656386_futbolito');
$conexion = new mysqli('localhost', 'root', '', 'bdlicoreria');
if ($conexion->connect_errno) {
    echo "Error de conexion";
}
include "mcript.php";
date_default_timezone_set('America/El_Salvador');