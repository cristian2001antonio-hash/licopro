<?php
@session_start();

/* Si ya hay sesión iniciada, manda al dashboard */
if (!empty($_SESSION['loggedin']) && (($_SESSION['autentica'] ?? '') === 'simon')) {
  header('Location: index.php');
  exit;
}

/* Evitar cache en esta pantalla */
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Solicitar cambio de contraseña</title>

  <?php include "elements/cdn.php"; ?>
  <link rel="stylesheet" href="assets/css/styles.css">
</head>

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
        <h1>Solicitar cambio de contraseña</h1>
        <p class="subtitle">Ingresa tu correo y te enviaremos una contraseña temporal</p>
      </div>

      <form class="auth-form" onsubmit="return false;">
        <div class="input-row">
          <span class="material-icons">mark_email_unread</span>
          <input
            type="email"
            id="email"
            placeholder="Ingrese su correo"
            autocomplete="email"
            autocapitalize="none"
            spellcheck="false"
            required
          />
        </div>

        <button class="btnsolicitarpass primary-btn" type="button">
          SOLICITAR CONTRASEÑA
        </button>

        <div class="links-row" style="margin-top:10px">
          <a href="login.php">Volver al ingreso</a>
        </div>
      </form>
    </div>

    <footer class="auth-footer">
      <small>© Licorería Mamá Fina — <?php echo date('Y'); ?></small>
    </footer>
  </div>

  <!-- JS (los mismos que ya usas) -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/js/materialize.min.js"></script>
  <script src="https://cdn.datatables.net/2.1.3/js/dataTables.min.js"></script>
  <script src="assets/js/menu.js"></script>
  <script src="assets/js/login.js"></script>
</body>
</html>