<?php 
@session_start();
// NO CAMBIO tu lógica de sesión/redirección
if($_SESSION['autentica'] == "simon" && $_SESSION['validado']==1 ){
  header("Location: ../index.php");  
  exit(); 
}else{
  if (!isset($_GET['token']) || $_GET['token']=="") {
    header("Location: ../login.php");  
    exit(); 
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Actualizar Pass</title>

  <?php include "elements/cdn.php"; ?>
  <link rel="stylesheet" href="assets/css/styles.css">
</head>

<!-- Cambiamos a layout moderno centrado -->
<body class="auth-body">
  <noscript>
    <div style="padding:12px;background:#ffebee;color:#c62828;text-align:center">
      Habilita JavaScript para continuar.
    </div>
  </noscript>

  <div class="auth-wrapper">
    <div class="auth-card">
      <div class="auth-brand">
        <img src="assets/img/logo.jpg" alt="Logo" />
        <h1>Actualizar contraseña</h1>
        <p class="subtitle">Crea una nueva contraseña para continuar</p>
      </div>

      <!-- Mantengo exactamente los mismos IDs/nombres -->
      <form class="auth-form" onsubmit="return false;">
        <input type="hidden" name="id_usuario" id="id_usuario" value="<?php print $_GET['token']; ?>">

        <div class="input-row">
          <span class="material-icons">vpn_key</span>
          <input
            class="browser-default"
            type="password"
            name="password"
            id="password"
            placeholder="Ingrese su contraseña"
            autocomplete="off"
            required
          >
        </div>
        <small id="passwordHelp" style="color:#9ca3af;margin-top:-6px;"></small>

        <div class="input-row">
          <span class="material-icons">vpn_key</span>
          <input
            class="browser-default"
            type="password"
            name="password2"
            id="password2"
            placeholder="Repita su contraseña"
            autocomplete="off"
            required
          >
        </div>
        <small id="matchHelp" style="color:#9ca3af;margin-top:-6px;"></small>

        <label class="check-row" style="margin-top:4px;">
          <input type="checkbox" id="togglePassUpd">
          <span>Mostrar contraseñas</span>
        </label>

        <!-- Misma clase .btnUpdate y disabled inicial -->
        <button class="btnUpdate primary-btn" type="button" disabled>
          Actualizar contraseña
        </button>
      </form>
    </div>

    <footer class="auth-footer">
      <small>© Licorería Mamá Fina — <?php echo date('Y'); ?></small>
    </footer>
  </div>

  <!-- JS (los mismos; no toco tus rutas) -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/js/materialize.min.js"></script>
  <script type="text/javascript" src="https://cdn.datatables.net/2.1.3/js/dataTables.min.js"></script>
  <script src="assets/js/menu.js"></script>
  <script src="assets/js/login.js"></script>
  <script>
    // Solo helper visual: alternar visibilidad sin afectar tu JS
    $(document).on('change', '#togglePassUpd', function () {
      const tipo = this.checked ? 'text' : 'password';
      $('#password, #password2').attr('type', tipo);
      $('#password').focus();
    });
  </script>
</body>
</html>
