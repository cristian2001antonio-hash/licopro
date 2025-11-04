<?php
@session_start();

/* ===== Silencio de avisos y UTF-8 ===== */
ini_set('display_errors', '0');
error_reporting(0);
if (function_exists('mb_internal_encoding')) { mb_internal_encoding('UTF-8'); }

/* ===== Carga de dependencias capturando cualquier salida ===== */
ob_start();
require_once __DIR__ . '/../assets/config/conexion.php';   // $conexion (MySQLi)
require_once __DIR__ . '/../models/utils.php';             // $encriptar / $desencriptar
require_once __DIR__ . '/../PHPMailer/Recuperacion.php';
require_once __DIR__ . '/../models/modelBitacora.php';
ob_get_clean(); // descarta cualquier BOM/eco/aviso de los includes

/* ===== Cabeceras JSON ===== */
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

/* ===== Helpers JSON ===== */
function clean_output() { if (ob_get_length()) { ob_clean(); } }
function json_ok(array $payload) {
  clean_output();
  echo json_encode($payload, JSON_UNESCAPED_UNICODE);
  exit;
}
function json_err(string $msg, int $code = 200) {
  clean_output();
  http_response_code($code);
  echo json_encode(["success" => false, "message" => $msg], JSON_UNESCAPED_UNICODE);
  exit;
}
function generar_contrasena_segura($longitud = 12) {
  $car = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()_-+=<>?';
  return substr(str_shuffle($car), 0, $longitud);
}

/* ===== Solo POST ===== */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  json_err('Método no permitido', 405);
}

/* =========================================================================
   1) Solicitud de reseteo: clave temporal (bcrypt) y validado = 0
   ========================================================================= */
if (isset($_POST['solicitud_pass']) && $_POST['solicitud_pass'] === "simon_para_recuperar") {
  try {
    $conexion->autocommit(false);

    $email = trim((string)($_POST['email'] ?? ''));
    $stmt = $conexion->prepare(
      "SELECT u.idUsuario, u.email
         FROM usuario u
        WHERE u.email = ? AND u.estado = 'Activo'
        LIMIT 1"
    );
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if (!$user) json_err("El correo no existe o el usuario está inactivo.");

    $pwdPlano = generar_contrasena_segura(16);
    $pwdEnc   = password_hash($pwdPlano, PASSWORD_BCRYPT);
    $validad  = 0;

    $upd = $conexion->prepare("UPDATE usuario SET contrasena = ?, validado = ? WHERE idUsuario = ?");
    $upd->bind_param("sii", $pwdEnc, $validad, $user['idUsuario']);
    if (!$upd->execute()) {
      $conexion->rollback(); json_err("No se pudo actualizar la contraseña.");
    }

    $okMail = Recuperacion::enviar_correo_reset($email, $pwdPlano);
    if (is_array($okMail) && isset($okMail[0]["correo"]) && $okMail[0]["correo"] === "exito") {
      $conexion->commit();
      insertarBitacora($user['idUsuario'], "Recuperación", "Reseteo de contraseña");
      json_ok([
        "success" => true,
        "message" => "Se envió una contraseña temporal a tu correo. Debes cambiarla al iniciar sesión."
      ]);
    } else {
      $conexion->rollback(); json_err("No se pudo enviar el correo de recuperación. Intenta nuevamente.");
    }
  } catch (Throwable $e) {
    $conexion->rollback(); json_err("Error del servidor.");
  }
}

/* =========================================================================
   2) Cambio de contraseña definitivo (siempre bcrypt)
   ========================================================================= */
if (isset($_POST['change_password']) && $_POST['change_password'] === "simon_cambialo") {
  try {
    $conexion->autocommit(false);

    $pwdPlano   = (string)($_POST['password'] ?? '');
    $pwdEnc     = password_hash($pwdPlano, PASSWORD_BCRYPT);
    $usuarioId  = (int)($desencriptar($_POST['id_usuario'] ?? '') ?? 0);
    $validad    = 1;

    if ($usuarioId <= 0) json_err("Token inválido.");

    $upd = $conexion->prepare("UPDATE usuario SET contrasena = ?, validado = ? WHERE idUsuario = ?");
    $upd->bind_param("sii", $pwdEnc, $validad, $usuarioId);
    if (!$upd->execute()) {
      $conexion->rollback(); json_err("Error al actualizar la contraseña.");
    }

    // Releer para sesión (incluye apellido)
    $stmt = $conexion->prepare(
      "SELECT u.idUsuario, u.email, u.idRol, u.nombre, u.apellido, u.validado,
              r.nombre AS rolNombre
         FROM usuario u
    LEFT JOIN rol r ON r.idRol = u.idRol
        WHERE u.idUsuario = ?
        LIMIT 1"
    );
    $stmt->bind_param('i', $usuarioId);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    // Sesión
    $_SESSION['idUsuario']   = (int)$user['idUsuario'];
    $_SESSION['email']       = $user['email'];
    $_SESSION['nivelId']     = (int)$user['idRol'];
    $_SESSION['rol']         = $user['rolNombre'];
    $_SESSION['nombre']      = $user['nombre'];
    $_SESSION['apellido']    = $user['apellido'];
    $_SESSION['validado']    = 1;
    $_SESSION['autentica']   = 'simon';
    $_SESSION['loggedin']    = true;
    $_SESSION['displayName'] = trim($user['nombre'].' '.$user['apellido']).' ('.$user['rolNombre'].')';

    $conexion->commit();
    insertarBitacora($usuarioId, "Actualización", "Contraseña actualizada");
    insertarBitacora($usuarioId, "Acceso", "Inicio de sesión");

    json_ok(["success"=>true, "message"=>"Cambio de contraseña exitoso."]);
  } catch (Throwable $e) {
    $conexion->rollback(); json_err("Error general.");
  }
}

/* =========================================================================
   3) Login (bcrypt o reversible; migra a bcrypt)
   ========================================================================= */
if (isset($_POST['baccion']) && $_POST['baccion'] === "login") {
  $email    = trim((string)($_POST['email'] ?? ''));
  $password = (string)($_POST['password'] ?? '');

  $stmt = $conexion->prepare(
    "SELECT u.idUsuario, u.email, u.contrasena, u.idRol, u.nombre, u.apellido, u.validado,
            r.nombre AS rolNombre
       FROM usuario u
  LEFT JOIN rol r ON r.idRol = u.idRol
      WHERE u.email = ? AND u.estado = 'Activo'
      LIMIT 1"
  );
  $stmt->bind_param('s', $email);
  $stmt->execute();
  $user = $stmt->get_result()->fetch_assoc();

  $ok = false;
  if ($user) {
    $stored = (string)$user['contrasena'];

    // bcrypt
    if ($stored !== '' && str_starts_with($stored, '$2y$')) {
      $ok = password_verify($password, $stored);
    } else {
      // reversible (utils.php)
      $plain = (string)($desencriptar($stored) ?? '');
      $ok = ($plain !== '' && hash_equals($plain, $password));
      if ($ok) {
        // migración silenciosa a bcrypt
        $rehash = password_hash($password, PASSWORD_BCRYPT);
        $upd = $conexion->prepare("UPDATE usuario SET contrasena = ? WHERE idUsuario = ?");
        $upd->bind_param('si', $rehash, $user['idUsuario']);
        $upd->execute();
      }
    }
  }

  if ($ok) {
    // Sesión completa
    $_SESSION['idUsuario']   = (int)$user['idUsuario'];
    $_SESSION['email']       = $user['email'];
    $_SESSION['nivelId']     = (int)$user['idRol'];
    $_SESSION['rol']         = $user['rolNombre'];
    $_SESSION['nombre']      = $user['nombre'];
    $_SESSION['apellido']    = $user['apellido'];
    $_SESSION['validado']    = (int)$user['validado'];
    $_SESSION['autentica']   = ($user['validado'] == 0) ? 'nosimon' : 'simon';
    $_SESSION['loggedin']    = ($user['validado'] == 0) ? 'ele' : true;
    $_SESSION['displayName'] = trim($user['nombre'].' '.$user['apellido']).' ('.$user['rolNombre'].')';

    $token = $encriptar($user['idUsuario']);
    insertarBitacora($user['idUsuario'], "Acceso", "Inicio de sesión");

    json_ok([
      "success"  => true,
      "message"  => "Usuario Valido",
      "validado" => (int)$user["validado"],
      "token"    => $token
    ]);
  } else {
    json_err("Correo o contraseña incorrectos.");
  }
}

/* =========================================================================
   4) Acción desconocida
   ========================================================================= */
json_err("Acción no permitida");
