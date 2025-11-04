<?php
// daos/DAOProveedor.php
@session_start();

require_once __DIR__ . '/../assets/config/conexion.php';
require_once __DIR__ . '/../models/ModelProveedor.php';
require_once __DIR__ . '/../assets/config/auth.php';
require_once __DIR__ . '/../models/ModelBitacora.php';

/** Id del usuario logueado para bitácora */
function _uId(): int { return (int)($_SESSION['idUsuario'] ?? 0); }

class DAOProveedor {

  /** Listar (q: #id, nombre, teléfono, correo, dirección) */
  public static function all(string $q = ''): array {
    // Vista para trabajador y admin
    require_can('catalogos.view');

    global $conexion;
    $q = trim($q);

    if ($q === '') {
      $sql = "SELECT idProveedor, nombre, telefono, correo, direccion, estado
                FROM proveedor
               ORDER BY idProveedor ASC";
      $result = $conexion->query($sql);
      return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    // Buscar por ID: 123 | #123 | id:123
    $id = null;
    if (preg_match('/^(?:\s*#\s*(\d+)\s*|\s*id\s*:\s*(\d+)\s*|\s*(\d+)\s*)$/i', $q, $m)) {
      $id = (int) ( $m[1] ?: ($m[2] ?: $m[3]) );
    }
    if ($id !== null && $id > 0) {
      $st = $conexion->prepare("SELECT idProveedor, nombre, telefono, correo, direccion, estado
                                  FROM proveedor
                                 WHERE idProveedor = ?
                                 ORDER BY idProveedor ASC");
      $st->bind_param("i", $id);
      $st->execute();
      $res = $st->get_result();
      return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    // Búsqueda general
    $qEsc = str_replace(['\\','%','_'], ['\\\\','\%','\_'], $q);
    $like = "%{$qEsc}%";

    $st = $conexion->prepare("
        SELECT idProveedor, nombre, telefono, correo, direccion, estado
          FROM proveedor
         WHERE nombre    LIKE ?
            OR telefono  LIKE ?
            OR correo    LIKE ?
            OR direccion LIKE ?
         ORDER BY idProveedor ASC");
    $st->bind_param("ssss", $like, $like, $like, $like);
    $st->execute();
    $res = $st->get_result();
    return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
  }

  /** Crear (SOLO ADMIN) */
  public static function create(ModelProveedor $prov): int {
    require_can('catalogos.manage'); // trabajador NO puede crear

    global $conexion;
    $stmt = $conexion->prepare(
      "INSERT INTO proveedor (nombre, telefono, direccion, correo, estado) VALUES (?,?,?,?,?)"
    );
    $stmt->bind_param("sssss", $prov->nombre, $prov->telefono, $prov->direccion, $prov->correo, $prov->estado);
    if (!$stmt->execute()) {
      throw new Exception("No se pudo crear proveedor: " . $stmt->error);
    }
    $id = (int)$conexion->insert_id;

    // Bitácora (operación confirmada)
    insertarBitacora(_uId(), 'CREATE', "Creó proveedor #{$id} – {$prov->nombre}", 'Proveedor');

    return $id;
  }

  /** Activar/Desactivar (SOLO ADMIN) */
  public static function toggleEstado(int $idProveedor): bool {
    require_can('catalogos.manage'); // trabajador NO puede activar/inactivar

    global $conexion;
    // Leer estado actual para mensaje más claro
    $cur = $conexion->prepare("SELECT nombre, estado FROM proveedor WHERE idProveedor=? LIMIT 1");
    $cur->bind_param("i", $idProveedor);
    $cur->execute();
    $row = $cur->get_result()->fetch_assoc();
    $nombre = $row['nombre'] ?? ('ID '.$idProveedor);
    $estadoAntes = $row['estado'] ?? null;

    $stmt = $conexion->prepare(
      "UPDATE proveedor
          SET estado = IF(estado='Activo','Inactivo','Activo')
        WHERE idProveedor=?"
    );
    $stmt->bind_param("i", $idProveedor);
    $ok = $stmt->execute();

    if ($ok) {
      // Estado después (deducido)
      $estadoDespues = ($estadoAntes === 'Activo') ? 'Inactivo' : 'Activo';
      insertarBitacora(_uId(), 'UPDATE', "Cambió estado proveedor #{$idProveedor} – {$nombre} a {$estadoDespues}", 'Proveedor');
    }
    return $ok;
  }

  /** Editar (SOLO ADMIN) */
  public static function update(ModelProveedor $prov): bool {
    require_can('catalogos.manage'); // trabajador NO puede editar

    global $conexion;
    $stmt = $conexion->prepare(
      "UPDATE proveedor SET nombre=?, telefono=?, direccion=?, correo=? WHERE idProveedor=?"
    );
    $stmt->bind_param("ssssi", $prov->nombre, $prov->telefono, $prov->direccion, $prov->correo, $prov->idProveedor);
    $ok = $stmt->execute();

    if ($ok) {
      insertarBitacora(_uId(), 'UPDATE', "Actualizó proveedor #{$prov->idProveedor} – {$prov->nombre}", 'Proveedor');
    }
    return $ok;
  }

  // ===== Validaciones =====
  public static function existsNombre(string $nombre): bool {
    global $conexion;
    $sql = "SELECT 1 FROM proveedor WHERE nombre = ? LIMIT 1";
    $st = $conexion->prepare($sql);
    $st->bind_param("s", $nombre);
    $st->execute();
    $r = $st->get_result();
    return $r && $r->num_rows > 0;
  }

  public static function existsTelefono(string $telefono): bool {
    global $conexion;
    $sql = "SELECT 1 FROM proveedor WHERE telefono = ? LIMIT 1";
    $st = $conexion->prepare($sql);
    $st->bind_param("s", $telefono);
    $st->execute();
    $r = $st->get_result();
    return $r && $r->num_rows > 0;
  }

  public static function existsCorreo(string $correo): bool {
    global $conexion;
    $sql = "SELECT 1 FROM proveedor WHERE correo = ? LIMIT 1";
    $st = $conexion->prepare($sql);
    $st->bind_param("s", $correo);
    $st->execute();
    $r = $st->get_result();
    return $r && $r->num_rows > 0;
  }

  public static function existsNombreExcept(string $nombre, int $idProveedor): bool {
    global $conexion;
    $sql = "SELECT 1 FROM proveedor WHERE nombre=? AND idProveedor<>? LIMIT 1";
    $st = $conexion->prepare($sql);
    $st->bind_param("si", $nombre, $idProveedor);
    $st->execute(); $r = $st->get_result();
    return $r && $r->num_rows > 0;
  }

  public static function existsTelefonoExcept(string $telefono, int $idProveedor): bool {
    global $conexion;
    $sql = "SELECT 1 FROM proveedor WHERE telefono=? AND idProveedor<>? LIMIT 1";
    $st = $conexion->prepare($sql);
    $st->bind_param("si", $telefono, $idProveedor);
    $st->execute(); $r = $st->get_result();
    return $r && $r->num_rows > 0;
  }

  public static function existsCorreoExcept(string $correo, int $idProveedor): bool {
    global $conexion;
    $sql = "SELECT 1 FROM proveedor WHERE correo=? AND idProveedor<>? LIMIT 1";
    $st = $conexion->prepare($sql);
    $st->bind_param("si", $correo, $idProveedor);
    $st->execute(); $r = $st->get_result();
    return $r && $r->num_rows > 0;
  }
}
