<?php session_start();

//destruccion de sesiones
unset($_SESSION["autenticado"]);
unset($_SESSION["idusuario"]);
unset($_SESSION["idtorneo"]);
unset($_SESSION["user"]);
unset($_SESSION["nombreEmpleado"]);


session_destroy();

echo "<script language='javascript'>";
echo "location.href='../../login.php';";
echo "</script>";
