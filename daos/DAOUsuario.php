<?php
// daos/DAOUsuario.php
@session_start();

require_once __DIR__ . '/../assets/config/conexion.php';
require_once __DIR__ . '/../models/ModelUsuario.php';
require_once __DIR__ . '/../assets/config/auth.php';
require_once __DIR__ . '/../models/ModelBitacora.php';

/** Id del usuario en sesión que ejecuta la acción (para bitácora) */
function uIdActor(): int {
  return (int)($_SESSION['idUsuario'] ?? 0);
}

class DAOUsuario {

  /**
   * Listar usuarios con búsqueda por q:
   *  - "#123", "id:123" o "123" (por id)
   *  - nombre, apellido, email, teléfono, dui, código
   * Permisos: admin y trabajador con usuarios.view
   */
  public static function all(string $q = ''): array {
    require_can('usuarios.view');

    global $conexion;
    $q = trim($q);

    $select = "
      SELECT
        u.idUsuario, u.codigoUsu, u.nombre, u.apellido, u.email,
        u.telefono, u.dui, u.direccion, u.idRol, u.estado,
        DATE_FORMAT(u.fechaNacimiento, '%Y-%m-%d') AS fechaNacimiento,
        r.nombre AS rolNombre
      FROM usuario u
      JOIN rol r ON r.idRol = u.idRol
    ";

    if ($q === '') {
      $sql = $select . " ORDER BY u.idUsuario ASC";
      $res = $conexion->query($sql);
      return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    // ¿por ID? "#123" | "id:123" | "123"
    $id = null;
    if (preg_match('/^(?:\s*#\s*(\d+)\s*|\s*id\s*:\s*(\d+)\s*|\s*(\d+)\s*)$/i', $q, $m)) {
      $id = (int)($m[1] ?: ($m[2] ?: $m[3]));
    }
    if ($id !== null && $id > 0) {
      $st = $conexion->prepare($select . " WHERE u.idUsuario = ? ORDER BY u.idUsuario ASC");
      $st->bind_param("i", $id);
      $st->execute();
      $r = $st->get_result();
      return $r ? $r->fetch_all(MYSQLI_ASSOC) : [];
    }

    // texto libre (escapar comodines)
    $qEsc = str_replace(['\\','%','_'], ['\\\\','\%','\_'], $q);
    $like = "%{$qEsc}%";
    $st = $conexion->prepare($select . "
       WHERE u.nombre    LIKE ?
          OR u.apellido  LIKE ?
          OR u.email     LIKE ?
          OR u.telefono  LIKE ?
          OR u.dui       LIKE ?
          OR u.codigoUsu LIKE ?
       ORDER BY u.idUsuario ASC
    ");
    $st->bind_param("ssssss", $like, $like, $like, $like, $like, $like);
    $st->execute();
    $r = $st->get_result();
    return $r ? $r->fetch_all(MYSQLI_ASSOC) : [];
  }

  /**
   * Crear usuario (hashea contraseña; genera codigoUsu = INICIALES + id padded)
   * Permisos: SOLO admin (usuarios.manage)
   */
  public static function create(ModelUsuario $u): int {
    require_can('usuarios.manage');

    global $conexion;

    $hash = password_hash($u->contrasena, PASSWORD_DEFAULT);
    $st = $conexion->prepare("
      INSERT INTO usuario
        (codigoUsu, nombre, apellido, email, contrasena, fechaNacimiento, dui, telefono, direccion, idRol, estado)
      VALUES
        (NULL, ?,?,?,?,?,?,?,?, ?, ?)
    ");

    // 8 strings + 1 int + 1 string => "ssssssssis"
    $st->bind_param(
      "ssssssssis",
      $u->nombre,
      $u->apellido,
      $u->email,
      $hash,
      $u->fechaNacimiento,
      $u->dui,
      $u->telefono,
      $u->direccion,
      $u->idRol,   // i
      $u->estado   // s
    );
    if (!$st->execute()) {
      throw new Exception("No se pudo crear el usuario: " . $st->error);
    }

    $id = (int)$conexion->insert_id;

    $iniN   = $u->nombre   !== '' ? mb_strtoupper(mb_substr($u->nombre,   0, 1)) : 'X';
    $iniA   = $u->apellido !== '' ? mb_strtoupper(mb_substr($u->apellido, 0, 1)) : 'X';
    $codigo = $iniN . $iniA . str_pad((string)$id, 4, '0', STR_PAD_LEFT);

    $up = $conexion->prepare("UPDATE usuario SET codigoUsu=? WHERE idUsuario=?");
    $up->bind_param("si", $codigo, $id);
    $up->execute();

    // Bitácora (operación confirmada)
    $desc = "Creó usuario #{$id} – {$u->nombre} {$u->apellido} ({$u->email})";
    insertarBitacora(uIdActor(), 'CREATE', $desc, 'Usuario');

    return $id;
  }

  /**
   * Actualizar usuario (si contrasena viene vacía, no cambia). Recalcula codigoUsu.
   * Permisos: SOLO admin (usuarios.manage)
   */
  public static function update(ModelUsuario $u): bool {
    require_can('usuarios.manage');

    global $conexion;

    $iniN   = $u->nombre   !== '' ? mb_strtoupper(mb_substr($u->nombre,   0, 1)) : 'X';
    $iniA   = $u->apellido !== '' ? mb_strtoupper(mb_substr($u->apellido, 0, 1)) : 'X';
    $codigo = $iniN . $iniA . str_pad((string)$u->idUsuario, 4, '0', STR_PAD_LEFT);

    if ($u->contrasena !== '') {
      $hash = password_hash($u->contrasena, PASSWORD_DEFAULT);
      $st = $conexion->prepare("
        UPDATE usuario
           SET codigoUsu=?, nombre=?, apellido=?, email=?, contrasena=?, fechaNacimiento=?, dui=?, telefono=?, direccion=?, idRol=?
         WHERE idUsuario=?
      ");
      $st->bind_param(
        "sssssssssii",
        $codigo, $u->nombre, $u->apellido, $u->email, $hash,
        $u->fechaNacimiento, $u->dui, $u->telefono, $u->direccion,
        $u->idRol, $u->idUsuario
      );
    } else {
      $st = $conexion->prepare("
        UPDATE usuario
           SET codigoUsu=?, nombre=?, apellido=?, email=?, fechaNacimiento=?, dui=?, telefono=?, direccion=?, idRol=?
         WHERE idUsuario=?
      ");
      $st->bind_param(
        "ssssssssii",
        $codigo, $u->nombre, $u->apellido, $u->email,
        $u->fechaNacimiento, $u->dui, $u->telefono, $u->direccion,
        $u->idRol, $u->idUsuario
      );
    }

    $ok = $st->execute();

    if ($ok) {
      // Bitácora
      $desc = "Actualizó usuario #{$u->idUsuario} – {$u->nombre} {$u->apellido}";
      insertarBitacora(uIdActor(), 'UPDATE', $desc, 'Usuario');
    }
    return $ok;
  }

  /**
   * Activar/Desactivar de forma segura:
   * - Impide auto-desactivarse
   * - Evita dejar al sistema sin Administradores activos
   * Devuelve: ['ok'=>bool, 'message'?:string, 'estado'?:'Activo'|'Inactivo', 'id'?:int]
   * Permisos: SOLO admin (usuarios.manage)
   */
  public static function toggleEstadoSafe(int $idUsuario): array {
    require_can('usuarios.manage');

    global $conexion;

    // 0) No permitir auto-inactivarse
    $currentId = isset($_SESSION['idUsuario']) ? (int)$_SESSION['idUsuario'] : 0;
    if ($currentId > 0 && $currentId === $idUsuario) {
      return ['ok' => false, 'message' => 'No puedes inactivar al usuario con el cual has iniciado sesión.'];
    }

    // 1) Leer rol y estado actual del objetivo
    $st0 = $conexion->prepare("
      SELECT u.nombre, u.apellido, u.estado, r.nombre AS rolNombre
      FROM usuario u
      JOIN rol r ON r.idRol = u.idRol
      WHERE u.idUsuario = ?
      LIMIT 1
    ");
    $st0->bind_param("i", $idUsuario);
    $st0->execute();
    $r0 = $st0->get_result();
    $row = $r0 ? $r0->fetch_assoc() : null;

    if (!$row) return ['ok'=>false, 'message'=>'Usuario no encontrado'];

    $nombre      = trim(($row['nombre'] ?? '') . ' ' . ($row['apellido'] ?? ''));
    $estadoActual = strtolower($row['estado'] ?? '');
    $rolNombre    = strtolower($row['rolNombre'] ?? '');
    $seDesactiva  = ($estadoActual === 'activo');

    // 2) Si se intenta desactivar un Administrador, asegurar que quede al menos uno activo
    if ($seDesactiva && $rolNombre === 'administrador') {
      $st1 = $conexion->prepare("
        SELECT COUNT(*) AS c
        FROM usuario u
        JOIN rol r ON r.idRol = u.idRol
        WHERE r.nombre = 'Administrador'
          AND u.estado = 'Activo'
          AND u.idUsuario <> ?
      ");
      $st1->bind_param("i", $idUsuario);
      $st1->execute();
      $c = (int)($st1->get_result()->fetch_assoc()['c'] ?? 0);

      if ($c === 0) {
        return ['ok'=>false, 'message'=>'Debe quedar al menos un Administrador activo.'];
      }
    }

    // 3) Flip de estado
    $st2 = $conexion->prepare("UPDATE usuario SET estado = IF(estado='Activo','Inactivo','Activo') WHERE idUsuario=?");
    $st2->bind_param("i", $idUsuario);
    if (!$st2->execute()) {
      return ['ok'=>false, 'message'=>'No se pudo actualizar el estado.'];
    }

    // 4) Estado resultante
    $st3 = $conexion->prepare("SELECT estado FROM usuario WHERE idUsuario=?");
    $st3->bind_param("i", $idUsuario);
    $st3->execute();
    $estadoNuevo = $st3->get_result()->fetch_assoc()['estado'] ?? 'Inactivo';

    // Bitácora
    insertarBitacora(uIdActor(), 'UPDATE', "Cambió estado usuario #{$idUsuario} – {$nombre} a {$estadoNuevo}", 'Usuario');

    return ['ok'=>true, 'estado'=>$estadoNuevo, 'id'=>$idUsuario];
  }

  /* ====== Validaciones de duplicados ====== */

  public static function existsEmail(string $email): bool {
    global $conexion;
    $st = $conexion->prepare("SELECT 1 FROM usuario WHERE email=? LIMIT 1");
    $st->bind_param("s", $email);
    $st->execute();
    $r = $st->get_result();
    return $r && $r->num_rows > 0;
  }

  public static function existsEmailExcept(string $email, int $idUsuario): bool {
    global $conexion;
    $st = $conexion->prepare("SELECT 1 FROM usuario WHERE email=? AND idUsuario<>? LIMIT 1");
    $st->bind_param("si", $email, $idUsuario);
    $st->execute();
    $r = $st->get_result();
    return $r && $r->num_rows > 0;
  }

  public static function existsCodigo(?string $codigo): bool {
    if ($codigo === null || $codigo === '') return false;
    global $conexion;
    $st = $conexion->prepare("SELECT 1 FROM usuario WHERE codigoUsu=? LIMIT 1");
    $st->bind_param("s", $codigo);
    $st->execute();
    $r = $st->get_result();
    return $r && $r->num_rows > 0;
  }

  public static function existsCodigoExcept(?string $codigo, int $idUsuario): bool {
    if ($codigo === null || $codigo === '') return false;
    global $conexion;
    $st = $conexion->prepare("SELECT 1 FROM usuario WHERE codigoUsu=? AND idUsuario<>? LIMIT 1");
    $st->bind_param("si", $codigo, $idUsuario);
    $st->execute();
    $r = $st->get_result();
    return $r && $r->num_rows > 0;
  }

  /** Genera una contraseña segura (mayús/minús/dígitos/símbolos) */
  public static function generarPasswordSeguro(int $len = 12): string {
    $may = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
    $min = 'abcdefghijkmnopqrstuvwxyz';
    $num = '23456789';
    $sym = '@$!%*?&';
    $all = $may.$min.$num.$sym;

    $pass = '';
    $pass .= $may[random_int(0, strlen($may)-1)];
    $pass .= $min[random_int(0, strlen($min)-1)];
    $pass .= $num[random_int(0, strlen($num)-1)];
    $pass .= $sym[random_int(0, strlen($sym)-1)];

    for ($i = 4; $i < $len; $i++) {
      $pass .= $all[random_int(0, strlen($all)-1)];
    }
    return str_shuffle($pass);
  }

  /** Actualiza la contraseña con hash a partir de una contraseña en texto plano */
  public static function actualizarPasswordPlano(int $idUsuario, string $passwordPlano): bool {
    global $conexion;
    $hash = password_hash($passwordPlano, PASSWORD_DEFAULT);
    $st = $conexion->prepare("UPDATE usuario SET contrasena=? WHERE idUsuario=?");
    $st->bind_param("si", $hash, $idUsuario);
    $ok = $st->execute();

    if ($ok) {
      insertarBitacora(uIdActor(), 'UPDATE', "Actualizó contraseña de usuario #{$idUsuario}", 'Usuario');
    }
    return $ok;
  }

  // Teléfono
  public static function existsTelefono(?string $tel): bool {
    if ($tel === null || $tel === '') return false;
    global $conexion;
    $dig = preg_replace('/\D/', '', $tel);
    $sql = "SELECT 1 FROM usuario WHERE REPLACE(telefono,'-','') = ? LIMIT 1";
    $st  = $conexion->prepare($sql);
    $st->bind_param('s', $dig);
    $st->execute();
    return (bool)$st->get_result()->fetch_row();
  }

  public static function existsTelefonoExcept(?string $tel, int $idUsuario): bool {
    if ($tel === null || $tel === '') return false;
    global $conexion;
    $dig = preg_replace('/\D/', '', $tel);
    $sql = "SELECT 1 FROM usuario WHERE REPLACE(telefono,'-','') = ? AND idUsuario <> ? LIMIT 1";
    $st  = $conexion->prepare($sql);
    $st->bind_param('si', $dig, $idUsuario);
    $st->execute();
    return (bool)$st->get_result()->fetch_row();
  }

  // DUI
  public static function existsDui(?string $dui): bool {
    if ($dui === null || $dui === '') return false;
    global $conexion;
    $dig = preg_replace('/\D/', '', $dui);
    $sql = "SELECT 1 FROM usuario WHERE REPLACE(dui,'-','') = ? LIMIT 1";
    $st  = $conexion->prepare($sql);
    $st->bind_param('s', $dig);
    $st->execute();
    return (bool)$st->get_result()->fetch_row();
  }

  public static function existsDuiExcept(?string $dui, int $idUsuario): bool {
    if ($dui === null || $dui === '') return false;
    global $conexion;
    $dig = preg_replace('/\D/', '', $dui);
    $sql = "SELECT 1 FROM usuario WHERE REPLACE(dui,'-','') = ? AND idUsuario <> ? LIMIT 1";
    $st  = $conexion->prepare($sql);
    $st->bind_param('si', $dig, $idUsuario);
    $st->execute();
    return (bool)$st->get_result()->fetch_row();
  }
}
