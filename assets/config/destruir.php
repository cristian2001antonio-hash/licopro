<?php 
    @session_start();
    unset ($_SESSION['loggedin']);
    unset ($_SESSION["estado"]);
    unset ($_SESSION['autentica']);
    unset ($_SESSION['nivel']); 
    unset ($_SESSION['nombre']);
    unset ($_SESSION['correo']);
    unset ($_SESSION['imagen']); 

    session_destroy();
 

    header("Location: ../../login.php");  
    
?>