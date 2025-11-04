<?php
// daos/DAORol.php
require_once __DIR__ . '/../assets/config/conexion.php';
require_once __DIR__ . '/../models/ModelRol.php';
require_once __DIR__ . '/../assets/config/auth.php';

class DAORol {

  /** Listar roles con búsqueda por ID o texto (permitido para trabajador y admin) */
  public static function all(string $q = ''): array {
    global $conexion;
    $q = trim($q);

    if ($q === '') {
      $sql = "SELECT idRol, nombre, descripcion FROM rol ORDER BY nombre ASC";
      $result = $conexion->query($sql);
      return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    // ¿Busca por ID? acepta "123", "#123" o "id:123"
    $id = null;
    if (preg_match('/^(?:\s*#\s*(\d+)\s*|\s*id\s*:\s*(\d+)\s*|\s*(\d+)\s*)$/i', $q, $m)) {
      $id = (int) ( $m[1] ?: ($m[2] ?: $m[3]) );
    }

    if ($id !== null && $id > 0) {
      $stmt = $conexion->prepare("SELECT idRol, nombre, descripcion FROM rol WHERE idRol = ? ORDER BY nombre ASC");
      $stmt->bind_param("i", $id);
      $stmt->execute();
      $result = $stmt->get_result();
      return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    // Búsqueda por nombre/descr con LIKE escapando comodines
    $qEsc = str_replace(['\\','%','_'], ['\\\\','\%','\_'], $q);
    $like = "%{$qEsc}%";

    $stmt = $conexion->prepare("SELECT idRol, nombre, descripcion
                                FROM rol
                                WHERE nombre LIKE ? OR descripcion LIKE ?
                                ORDER BY nombre ASC");
    $stmt->bind_param("ss", $like, $like);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
  }

  /** Crear un nuevo rol (SOLO ADMIN) */
  public static function create(ModelRol $rol): int {
    // RBAC: solo administrador puede crear roles
    require_can('roles.manage');

    global $conexion;
    if (trim($rol->nombre) === '') {
      throw new InvalidArgumentException("El nombre es obligatorio.");
    }

    $stmt = $conexion->prepare("INSERT INTO rol (nombre, descripcion) VALUES (?, ?)");
    $stmt->bind_param("ss", $rol->nombre, $rol->descripcion);
    if (!$stmt->execute()) {
      throw new Exception("Error al insertar rol: " . $stmt->error);
    }
    return $conexion->insert_id;
  }
}
