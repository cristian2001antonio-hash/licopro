<?php
@session_start();

/* ========= Guard de sesión =========
   Si ya está logueado, envía directo al dashboard */
if (!empty($_SESSION['loggedin']) && (($_SESSION['autentica'] ?? '') === 'simon')) {
  header('Location: index.php');
  exit;
}

/* ========= Evitar cache en la pantalla de login ========= */

// IMPORTANTE: Este archivo sirve HTML.
// El endpoint JSON es daos/DAOLogin.php (no poner headers JSON aquí).
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Ingreso</title>

  <?php include "elements/cdn.php"; ?>
  <link rel="stylesheet" href="assets/css/styles.css">
</head>

<body class="auth-body">
  <div class="auth-wrapper">
    <div class="auth-card">
      <div class="auth-brand">
        <img src="assets/img/logo.jpg" alt="Logo" />
        <h1>Bienvenido</h1>
        <p class="subtitle">Ingresa tus credenciales para continuar</p>
      </div>

      <form class="auth-form" onsubmit="return false;">
        <div class="input-row">
          <span class="material-icons">mail</span>
          <input
            type="email"
            id="idemail"
            placeholder="Email"
            autocomplete="email"
            autocapitalize="none"
            required
          />
        </div>

        <div class="input-row">
          <span class="material-icons">vpn_key</span>
          <input
            type="password"
            id="idpass"
            placeholder="Password"
            autocomplete="current-password"
            required
          />
        </div>

        <label class="check-row">
          <input type="checkbox" id="togglePass" />
          <span>Mostrar contraseña</span>
        </label>

        <button class="btnLogin primary-btn" type="button">INGRESAR</button>

        <div class="links-row">
          <a href="solicitarpass.php">Olvidé mi contraseña</a>
        </div>
      </form>
    </div>

    <footer class="auth-footer">
      <small>© Licorería Mamá Fina — <?php echo date('Y'); ?></small>
    </footer>
  </div>

  <!-- Dependencias (las mismas que ya tenías) -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/js/materialize.min.js"></script>
  <script src="https://cdn.datatables.net/2.1.3/js/dataTables.min.js"></script>
  <script src="assets/js/menu.js"></script>
  <script src="assets/js/login.js"></script>

  <script>
    // Mostrar/ocultar contraseña (pequeño helper)
    $(document).on('change', '#togglePass', function () {
      const $i = $('#idpass');
      $i.attr('type', this.checked ? 'text' : 'password');
      $i.focus();
    });
  </script>
</body>
</html>