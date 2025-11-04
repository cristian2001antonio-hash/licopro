<?php
// daos/DAOCategoria.php
@session_start();

require_once __DIR__ . '/../assets/config/conexion.php';
require_once __DIR__ . '/../models/ModelCategoria.php';
require_once __DIR__ . '/../assets/config/auth.php';
require_once __DIR__ . '/../models/ModelBitacora.php';

/** Id del usuario logueado para bitácora */
function _uIdCat(): int { return (int)($_SESSION['idUsuario'] ?? 0); }

class DAOCategoria {

  /** Listar categorías con búsqueda por ID o texto */
  public static function all(string $q = ''): array {
    // Ver listado: admin y trabajador
    require_can('catalogos.view');

    global $conexion;
    $q = trim($q);

    if ($q === '') {
      $sql = "SELECT idCategoria, nombre, descripcion
                FROM categoria
            ORDER BY nombre ASC";
      $result = $conexion->query($sql);
      return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    // ¿Busca por ID? acepta "123", "#123" o "id:123"
    $id = null;
    if (preg_match('/^(?:\s*#\s*(\d+)\s*|\s*id\s*:\s*(\d+)\s*|\s*(\d+)\s*)$/i', $q, $m)) {
      $id = (int) ( $m[1] ?: ($m[2] ?: $m[3]) );
    }

    if ($id !== null && $id > 0) {
      $stmt = $conexion->prepare(
        "SELECT idCategoria, nombre, descripcion
           FROM categoria
          WHERE idCategoria = ?
       ORDER BY nombre ASC"
      );
      $stmt->bind_param("i", $id);
      $stmt->execute();
      $result = $stmt->get_result();
      return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    // Búsqueda por nombre/descr con LIKE escapando comodines
    $qEsc = str_replace(['\\','%','_'], ['\\\\','\%','\_'], $q);
    $like = "%{$qEsc}%";

    $stmt = $conexion->prepare(
      "SELECT idCategoria, nombre, descripcion
         FROM categoria
        WHERE nombre LIKE ? ESCAPE '\\'
           OR descripcion LIKE ? ESCAPE '\\'
     ORDER BY nombre ASC"
    );
    $stmt->bind_param("ss", $like, $like);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
  }

  /** Crear una nueva categoría (SOLO ADMIN) */
  public static function create(ModelCategoria $categoria): int {
    require_can('catalogos.manage');

    global $conexion;
    if ($categoria->nombre === '') {
      throw new InvalidArgumentException("El nombre es obligatorio.");
    }

    $stmt = $conexion->prepare(
      "INSERT INTO categoria (nombre, descripcion) VALUES (?, ?)"
    );
    $stmt->bind_param("ss", $categoria->nombre, $categoria->descripcion);
    if (!$stmt->execute()) {
      throw new Exception("Error al insertar categoría: " . $stmt->error);
    }
    $idNuevo = (int)$conexion->insert_id;

    // Bitácora (operación confirmada)
    insertarBitacora(_uIdCat(), 'CREATE', "Creó categoría #{$idNuevo} – {$categoria->nombre}", 'Categoria');

    return $idNuevo;
  }

  /** Actualizar categoría (SOLO ADMIN) */
  public static function update(ModelCategoria $categoria): bool {
    require_can('catalogos.manage');

    global $conexion;

    if (empty($categoria->idCategoria) || $categoria->idCategoria <= 0) {
      throw new InvalidArgumentException("ID inválido.");
    }
    if (trim($categoria->nombre) === '') {
      throw new InvalidArgumentException("El nombre es obligatorio.");
    }

    $stmt = $conexion->prepare(
      "UPDATE categoria
          SET nombre = ?, descripcion = ?
        WHERE idCategoria = ?"
    );
    $stmt->bind_param("ssi", $categoria->nombre, $categoria->descripcion, $categoria->idCategoria);

    if (!$stmt->execute()) {
      throw new Exception("Error al actualizar categoría: " . $stmt->error);
    }

    // Bitácora
    insertarBitacora(_uIdCat(), 'UPDATE', "Actualizó categoría #{$categoria->idCategoria} – {$categoria->nombre}", 'Categoria');

    return true;
  }

  /** Eliminar categoría (SOLO ADMIN) */
  public static function delete(int $id): void {
    require_can('catalogos.manage');

    global $conexion;

    // Capturar nombre previo (solo para una descripción más clara en la bitácora)
    $nombre = null;
    $pre = $conexion->prepare("SELECT nombre FROM categoria WHERE idCategoria=?");
    $pre->bind_param("i", $id);
    $pre->execute();
    if ($row = $pre->get_result()->fetch_assoc()) {
      $nombre = $row['nombre'];
    }

    $stmt = $conexion->prepare("DELETE FROM categoria WHERE idCategoria = ?");
    $stmt->bind_param("i", $id);
    if (!$stmt->execute()) {
      // Propaga el error MySQL (1451 = FK en uso)
      throw new mysqli_sql_exception($stmt->error, $stmt->errno);
    }

    // Bitácora
    $desc = "Eliminó categoría #{$id}" . ($nombre ? " – {$nombre}" : "");
    insertarBitacora(_uIdCat(), 'DELETE', $desc, 'Categoria');
  }

  /** Contar productos asociados a una categoría (para validaciones) */
  public static function countProductos(int $id): int {
    // Solo lectura, permite trabajador/admin
    require_can('catalogos.view');

    global $conexion;
    $stmt = $conexion->prepare("SELECT COUNT(*) AS n FROM producto WHERE idCategoria = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    return (int)($res['n'] ?? 0);
  }
}
