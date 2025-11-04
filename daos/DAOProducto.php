<?php
// daos/DAOProducto.php
require_once __DIR__ . '/../assets/config/conexion.php';
require_once __DIR__ . '/../models/ModelProducto.php';
require_once __DIR__ . '/../models/ModelBitacora.php';
@session_start();

class DAOProducto
{
  /* ========================= HELPERS ========================= */

  /** Id de usuario logueado para bitácora (0 si no hay sesión) */
  private static function _usuarioLogId(): int {
    return (int)($_SESSION['idUsuario'] ?? 0);
  }

  /** Normaliza fechas del front. */
  private static function normFecha(?string $s): string {
    $s = trim((string)$s);
    if ($s === '' || strtoupper($s) === 'NULL') return '';
    if ($s === '00/00/0000') return '0000-00-00';
    if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $s, $m)) {
      return "{$m[3]}-{$m[2]}-{$m[1]}";
    }
    return $s; // yyyy-mm-dd o 0000-00-00
  }

  /** ¿Existe al menos un lote con cantidad > 0 para el producto? */
  private static function existeAlgunaFilaLote(int $idProducto): bool {
    global $conexion;
    $stmt = $conexion->prepare("SELECT 1 FROM producto_lote WHERE idProducto=? LIMIT 1");
    $stmt->bind_param('i', $idProducto);
    $stmt->execute();
    return (bool)($stmt->get_result()->fetch_row());
  }

  /** Suma total de cantidades por lotes del producto. */
  private static function sumLotes(int $idProducto): int {
    global $conexion;
    $stmt = $conexion->prepare("SELECT COALESCE(SUM(cantidad),0) AS s FROM producto_lote WHERE idProducto=?");
    $stmt->bind_param('i',$idProducto);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    return (int)($row['s'] ?? 0);
  }

  /** Upsert inventario con cantidad dada. */
  private static function upsertInventarioCantidad(int $idProducto, int $cant): void {
    global $conexion;
    // lock inventario
    $stmt = $conexion->prepare("SELECT idInventario FROM inventario WHERE idProducto=? FOR UPDATE");
    $stmt->bind_param('i',$idProducto);
    $stmt->execute();
    $inv = $stmt->get_result()->fetch_assoc();

    if ($inv) {
      $stmt = $conexion->prepare("UPDATE inventario SET cantidadDisponible=?, ultimaActualizacion=NOW() WHERE idProducto=?");
      $stmt->bind_param('ii', $cant, $idProducto);
      if (!$stmt->execute()) throw new Exception("Error al actualizar inventario: ".$stmt->error);
    } else {
      $stmt = $conexion->prepare("INSERT INTO inventario(idProducto,cantidadDisponible,stockMinimo,precioPromedio,ultimaActualizacion)
                                  VALUES (?, ?, 0, 0, NOW())");
      $stmt->bind_param('ii', $idProducto, $cant);
      if (!$stmt->execute()) throw new Exception("Error al crear inventario: ".$stmt->error);
    }
  }

  /** Recalcula producto.unidad = SUM(lotes) y sincroniza inventario. */
  private static function recalcProductoYInventario(int $idProducto): void {
    global $conexion;
    $total = self::sumLotes($idProducto);

    // Actualizar producto.unidad con la suma (sirve para reportes globales)
    $stmt = $conexion->prepare("UPDATE producto SET unidad=? WHERE idProducto=?");
    $stmt->bind_param('ii', $total, $idProducto);
    if (!$stmt->execute()) throw new Exception("Error al actualizar producto.unidad: ".$stmt->error);

    // Inventario
    self::upsertInventarioCantidad($idProducto, $total);
  }

  /* ============ Inventario y Lotes ============ */

  private static function upsertInventarioDesdeProducto(int $idProducto): void {
    global $conexion;

    $stmt = $conexion->prepare("SELECT COALESCE(unidad,0) AS unidad FROM producto WHERE idProducto=? FOR UPDATE");
    $stmt->bind_param('i', $idProducto);
    $stmt->execute();
    $rowProd = $stmt->get_result()->fetch_assoc();
    if (!$rowProd) throw new InvalidArgumentException("Producto no encontrado (ID {$idProducto}).");
    $unidad = (int)$rowProd['unidad'];

    $stmt = $conexion->prepare("SELECT idInventario FROM inventario WHERE idProducto=? FOR UPDATE");
    $stmt->bind_param('i', $idProducto);
    $stmt->execute();
    $rowInv = $stmt->get_result()->fetch_assoc();

    if ($rowInv) {
      $stmt = $conexion->prepare("UPDATE inventario
                                     SET cantidadDisponible = ?,
                                         ultimaActualizacion = NOW()
                                   WHERE idProducto = ?");
      $stmt->bind_param('ii', $unidad, $idProducto);
      if (!$stmt->execute()) throw new Exception("Error al actualizar inventario: ".$stmt->error);
    } else {
      $stmt = $conexion->prepare("INSERT INTO inventario
                                 (idProducto, cantidadDisponible, stockMinimo, precioPromedio, ultimaActualizacion)
                                  VALUES (?, ?, 0, 0, NOW())");
      $stmt->bind_param('ii', $idProducto, $unidad);
      if (!$stmt->execute()) throw new Exception("Error al crear inventario: ".$stmt->error);
    }
  }

  private static function crearLoteInicialSiAplica(int $idProducto): void {
    global $conexion;

    $stmt = $conexion->prepare("SELECT fechaVencimiento, COALESCE(unidad,0) AS unidad FROM producto WHERE idProducto=? FOR UPDATE");
    $stmt->bind_param('i', $idProducto);
    $stmt->execute();
    $p = $stmt->get_result()->fetch_assoc();
    if (!$p) return;

    $fv = $p['fechaVencimiento'];
    $unidad = (int)$p['unidad'];

    // No crear lote si es placeholder o no maneja FV
    if ($fv === null || $fv === '' || $fv === '0000-00-00') return;

    $stmt = $conexion->prepare("SELECT 1 FROM producto_lote WHERE idProducto=? LIMIT 1 FOR UPDATE");
    $stmt->bind_param('i', $idProducto);
    $stmt->execute();
    if ($stmt->get_result()->fetch_row()) return;

    $stmt = $conexion->prepare("INSERT INTO producto_lote (idProducto, fechaVencimiento, cantidad) VALUES (?,?,?)");
    $stmt->bind_param('isi', $idProducto, $fv, $unidad);
    $stmt->execute();
  }

  public static function syncInventario(int $idProducto): void {
    global $conexion;
    $conexion->begin_transaction();
    try {
      self::upsertInventarioDesdeProducto($idProducto);
      $conexion->commit();
      /* Bitácora opcional de mantenimiento */
      // insertarBitacora(self::_usuarioLogId(), 'UPDATE', "Sync inventario producto #{$idProducto}", 'Inventario');
    } catch (Throwable $e) {
      $conexion->rollback();
      throw $e;
    }
  }

  /* =================== LISTADOS / BÚSQUEDAS =================== */

  public static function all(string $q = ''): array
  {
    global $conexion;
    $q = trim($q);

    if ($q === '') {
      $sql = "SELECT p.idProducto, p.idCategoria, p.nombre, p.unidad,
                     p.precioVenta, p.fechaVencimiento, p.estado,
                     c.nombre AS categoria
                FROM producto p
                JOIN categoria c ON c.idCategoria = p.idCategoria
            ORDER BY p.idProducto DESC";
      $res = $conexion->query($sql);
      return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    $id = null;
    if (preg_match('/^(?:\s*#\s*(\d+)\s*|\s*id\s*:\s*(\d+)\s*|\s*(\d+)\s*)$/i', $q, $m)) {
      $id = (int)($m[1] ?: ($m[2] ?: $m[3]));
    }
    if ($id) {
      $stmt = $conexion->prepare(
        "SELECT p.idProducto, p.idCategoria, p.nombre, p.unidad,
                p.precioVenta, p.fechaVencimiento, p.estado, c.nombre AS categoria
           FROM producto p
           JOIN categoria c ON c.idCategoria = p.idCategoria
          WHERE p.idProducto = ?"
      );
      $stmt->bind_param("i", $id);
      $stmt->execute();
      $res = $stmt->get_result();
      return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    $qEsc = str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $q);
    $like = "%{$qEsc}%";
    $stmt = $conexion->prepare(
      "SELECT p.idProducto, p.idCategoria, p.nombre, p.unidad,
              p.precioVenta, p.fechaVencimiento, p.estado, c.nombre AS categoria
         FROM producto p
         JOIN categoria c ON c.idCategoria = p.idCategoria
        WHERE p.nombre LIKE ? ESCAPE '\\'
     ORDER BY p.idProducto DESC"
    );
    $stmt->bind_param("s", $like);
    $stmt->execute();
    $res = $stmt->get_result();
    return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
  }

  /** ===== Listado por lotes (muestra '0000-00-00' cuando stock=0 y maneja FV) ===== */
  public static function allConLotes(string $q = ''): array
  {
    global $conexion;
    $q = trim($q);

    // Filtro por ID
    $id = null;
    if ($q !== '' && preg_match('/^(?:\s*#\s*(\d+)\s*|\s*id\s*:\s*(\d+)\s*|\s*(\d+)\s*)$/i', $q, $m)) {
      $id = (int)($m[1] ?: ($m[2] ?: $m[3]));
    }

    $filtroNombre = '';
    $binds = [];
    if ($q !== '' && !$id) {
      $qEsc = str_replace(['\\','%','_'], ['\\\\','\%','\_'], $q);
      $like = "%{$qEsc}%";
      $filtroNombre = " AND p.nombre LIKE ? ESCAPE '\\\\' ";
      $binds = [$like, $like, $like];
    }

    $whereId = $id ? " AND p.idProducto = {$id} " : "";

    $sql = "
      /* 1) SIN manejo de FV: NULL o '' (no incluye '0000-00-00') */
      SELECT p.idProducto, p.idCategoria, p.nombre,
             p.unidad AS unidad,
             p.precioVenta, p.fechaVencimiento, p.estado,
             c.nombre AS categoria,
             NULL AS loteFecha
        FROM producto p
        JOIN categoria c ON c.idCategoria = p.idCategoria
       WHERE (p.fechaVencimiento IS NULL OR p.fechaVencimiento = '')
         {$whereId} {$filtroNombre}

      UNION ALL

      /* 2) CON FV y lotes (>0). */
      SELECT p.idProducto, p.idCategoria,
             p.nombre AS nombre,
             pl.cantidad AS unidad,
             p.precioVenta, p.fechaVencimiento, p.estado,
             c.nombre AS categoria,
             pl.fechaVencimiento AS loteFecha
        FROM producto p
        JOIN categoria c ON c.idCategoria = p.idCategoria
        JOIN producto_lote pl ON pl.idProducto = p.idProducto
       WHERE (p.fechaVencimiento IS NOT NULL AND p.fechaVencimiento <> '')
         AND pl.cantidad > 0
         {$whereId} {$filtroNombre}

      UNION ALL

      /* 3) CON FV pero SIN lotes > 0 -> placeholder '0000-00-00' */
      SELECT p.idProducto, p.idCategoria, p.nombre,
             0 AS unidad,
             p.precioVenta, p.fechaVencimiento, p.estado,
             c.nombre AS categoria,
             '0000-00-00' AS loteFecha
        FROM producto p
        JOIN categoria c ON c.idCategoria = p.idCategoria
       WHERE (p.fechaVencimiento IS NOT NULL AND p.fechaVencimiento <> '')
         AND NOT EXISTS (
               SELECT 1 FROM producto_lote x
                WHERE x.idProducto = p.idProducto
                  AND x.cantidad > 0
             )
         {$whereId} {$filtroNombre}

      ORDER BY idProducto DESC, loteFecha ASC
    ";

    if (!empty($binds)) {
      $stmt = $conexion->prepare($sql);
      $stmt->bind_param('sss', $binds[0], $binds[1], $binds[2]);
      $stmt->execute();
      $res = $stmt->get_result();
    } else {
      $res = $conexion->query($sql);
    }

    return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
  }

  /* ============================ CRUD ============================ */

  public static function create(ModelProducto $p): int
  {
    global $conexion;

    if ($p->idCategoria <= 0)  throw new InvalidArgumentException("Seleccione una categoría.");
    if ($p->nombre === '')     throw new InvalidArgumentException("El nombre es obligatorio.");
    if ($p->unidad < 0)        throw new InvalidArgumentException("La cantidad debe ser 0 o mayor.");

    if (self::existeNombreGlobal($p->nombre, null)) {
      throw new InvalidArgumentException("Ya existe un producto con ese nombre.");
    }

    $precioStr = $p->precioVenta === null ? '' : (string)$p->precioVenta;
    $fvStr     = self::normFecha($p->fechaVencimiento ?? '');

    $conexion->begin_transaction();
    try {
      $stmt = $conexion->prepare(
        "INSERT INTO producto
         (idCategoria, nombre, unidad, precioVenta, fechaVencimiento, estado)
         VALUES (?, ?, ?, NULLIF(?, ''), NULLIF(?, ''), ?)"
      );
      $stmt->bind_param("isisss", $p->idCategoria, $p->nombre, $p->unidad, $precioStr, $fvStr, $p->estado);
      $stmt->execute();
      $idNuevo = $conexion->insert_id;

      self::upsertInventarioDesdeProducto($idNuevo);
      self::crearLoteInicialSiAplica($idNuevo);

      $conexion->commit();

      /* Bitácora */
      insertarBitacora(self::_usuarioLogId(), 'CREATE', "Creó producto #{$idNuevo}", 'Producto');

      return $idNuevo;

    } catch (mysqli_sql_exception $e) {
      $conexion->rollback();
      if ((int)$e->getCode() === 1062) throw new InvalidArgumentException("Ya existe un producto con ese nombre.");
      throw new Exception("Error al insertar producto: " . $e->getMessage(), 0, $e);
    } catch (Throwable $e) {
      $conexion->rollback();
      throw $e;
    }
  }

  public static function find(int $id): ?array
  {
    global $conexion;
    $stmt = $conexion->prepare(
      "SELECT p.idProducto, p.idCategoria, p.nombre, p.unidad,
              p.precioVenta, p.fechaVencimiento, p.estado, c.nombre AS categoria
         FROM producto p
         JOIN categoria c ON c.idCategoria = p.idCategoria
        WHERE p.idProducto = ?"
    );
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    return $row ?: null;
  }

  private static function existeNombreGlobal(string $nombre, ?int $ignorarId = null): bool
  {
    global $conexion;
    $sql = "SELECT 1 FROM producto WHERE LOWER(TRIM(nombre)) = LOWER(TRIM(?))";
    if ($ignorarId) $sql .= " AND idProducto <> ?";

    $stmt = $conexion->prepare($sql);
    if ($ignorarId) $stmt->bind_param("si", $nombre, $ignorarId);
    else            $stmt->bind_param("s",  $nombre);
    $stmt->execute();
    return (bool)$stmt->get_result()->fetch_row();
  }

  /**
   * Actualiza SOLO datos globales del producto.
   * Si el producto maneja FV (tiene lotes o fecha base), NO toca unidad ni fechaVencimiento.
   * Para editar stock/fecha, usar updateLote().
   */
  public static function update(ModelProducto $p): void
  {
    global $conexion;

    if (!$p->idProducto || $p->idProducto <= 0) throw new InvalidArgumentException("ID inválido.");
    if ($p->idCategoria <= 0)  throw new InvalidArgumentException("Seleccione una categoría.");
    if ($p->nombre === '')     throw new InvalidArgumentException("El nombre es obligatorio.");
    if ($p->unidad < 0)        throw new InvalidArgumentException("La cantidad debe ser 0 o mayor.");

    // Verifica que esté activo
    $stmt = $conexion->prepare("SELECT estado, fechaVencimiento FROM producto WHERE idProducto = ?");
    $stmt->bind_param("i", $p->idProducto);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if (!$row) throw new InvalidArgumentException("Producto no encontrado.");
    if (strcasecmp(trim($row['estado'] ?? 'Activo'), 'Activo') !== 0) {
      throw new InvalidArgumentException("No puedes editar un producto inactivo. Actívalo primero.");
    }

    if (self::existeNombreGlobal($p->nombre, $p->idProducto)) {
      throw new InvalidArgumentException("Ya existe un producto con ese nombre.");
    }

    $precioStr = $p->precioVenta === null ? '' : (string)$p->precioVenta;
    $fvStr     = self::normFecha($p->fechaVencimiento ?? '');

    // ¿Maneja FV? => Hay lotes o fecha base no vacía
    $manejaFV = self::existeAlgunaFilaLote($p->idProducto) || ($row['fechaVencimiento'] !== null && $row['fechaVencimiento'] !== '');

    $conexion->begin_transaction();
    try {
      if ($manejaFV) {
        // Solo datos globales
        $stmt = $conexion->prepare(
          "UPDATE producto
              SET idCategoria = ?,
                  nombre = ?,
                  precioVenta = NULLIF(?, ''),
                  estado = ?
            WHERE idProducto = ?"
        );
        $stmt->bind_param("isssi", $p->idCategoria, $p->nombre, $precioStr, $p->estado, $p->idProducto);
        $stmt->execute();

        // Unidad y fecha se gobiernan por lotes. Recalcular por si acaso:
        self::recalcProductoYInventario($p->idProducto);

      } else {
        // Producto sin FV: se permite editar unidad y fecha base
        $stmt = $conexion->prepare(
          "UPDATE producto
              SET idCategoria = ?,
                  nombre = ?,
                  unidad = ?,
                  precioVenta = NULLIF(?, ''),
                  fechaVencimiento = NULLIF(?, ''),
                  estado = ?
            WHERE idProducto = ?"
        );
        $stmt->bind_param("isisssi", $p->idCategoria, $p->nombre, $p->unidad, $precioStr, $fvStr, $p->estado, $p->idProducto);
        $stmt->execute();

        self::upsertInventarioDesdeProducto($p->idProducto);
        self::crearLoteInicialSiAplica($p->idProducto);
      }

      $conexion->commit();

      /* Bitácora */
      insertarBitacora(self::_usuarioLogId(), 'UPDATE', "Actualizó producto #{$p->idProducto}", 'Producto');

    } catch (mysqli_sql_exception $e) {
      $conexion->rollback();
      if ((int)$e->getCode() === 1062) throw new InvalidArgumentException("Ya existe un producto con ese nombre.");
      throw new Exception("Error al actualizar producto: " . $e->getMessage(), 0, $e);
    } catch (Throwable $e) {
      $conexion->rollback();
      throw $e;
    }
  }

  /**
   * Actualiza SOLO el lote (fecha + cantidad) afectando únicamente ese lote.
   */
  public static function updateLote(int $idProducto, ?string $fechaOriginal, ?string $fechaNueva, int $cantidadNueva): void {
    global $conexion;

    $fechaOriginal = self::normFecha($fechaOriginal);
    $fechaNueva    = self::normFecha($fechaNueva);

    // Asegura que el producto existe y está Activo
    $stmt = $conexion->prepare("SELECT estado FROM producto WHERE idProducto=? FOR UPDATE");
    $stmt->bind_param('i',$idProducto);
    $stmt->execute();
    $p = $stmt->get_result()->fetch_assoc();
    if (!$p) throw new InvalidArgumentException("Producto no encontrado.");
    if (strcasecmp(trim($p['estado'] ?? 'Activo'),'Activo') !== 0) {
      throw new InvalidArgumentException("No puedes editar un producto inactivo. Actívalo primero.");
    }

    $conexion->begin_transaction();
    try {
      // 1) Leer lote original si viene una fecha real
      $hasOrig = false;
      $idLoteOrig = null; $cantOrig = 0;

      if ($fechaOriginal && $fechaOriginal !== '0000-00-00') {
        $stmt = $conexion->prepare("SELECT idLote, cantidad FROM producto_lote WHERE idProducto=? AND fechaVencimiento=? FOR UPDATE");
        $stmt->bind_param('is', $idProducto, $fechaOriginal);
        $stmt->execute();
        if ($row = $stmt->get_result()->fetch_assoc()) {
          $hasOrig   = true;
          $idLoteOrig= (int)$row['idLote'];
          $cantOrig  = (int)$row['cantidad'];
        }
      }

      // 2) Operaciones según cantidadNueva
      if ($cantidadNueva <= 0) {
        // Eliminar lote original (si existe)
        if ($hasOrig) {
          $stmt = $conexion->prepare("DELETE FROM producto_lote WHERE idLote=?");
          $stmt->bind_param('i', $idLoteOrig);
          $stmt->execute();
        }
        // No creamos nada -> placeholder 0000-00-00 en lista
      } else {
        // Necesitamos una fecha nueva real
        if (!$fechaNueva || $fechaNueva === '0000-00-00') {
          throw new InvalidArgumentException("Indique una fecha de vencimiento válida para el lote.");
        }

        // Si cambia la fecha => mover cantidad a la nueva fecha
        if ($hasOrig && $fechaNueva !== $fechaOriginal) {
          // Borrar/ajustar el original
          $stmt = $conexion->prepare("DELETE FROM producto_lote WHERE idLote=?");
          $stmt->bind_param('i',$idLoteOrig);
          $stmt->execute();

          // Upsert nuevo
          $stmt = $conexion->prepare("SELECT idLote, cantidad FROM producto_lote WHERE idProducto=? AND fechaVencimiento=? FOR UPDATE");
          $stmt->bind_param('is', $idProducto, $fechaNueva);
          $stmt->execute();
          $row = $stmt->get_result()->fetch_assoc();

          if ($row) {
            $newCant = (int)$cantidadNueva;
            $stmt = $conexion->prepare("UPDATE producto_lote SET cantidad=? WHERE idLote=?");
            $stmt->bind_param('ii', $newCant, $row['idLote']);
            $stmt->execute();
          } else {
            $stmt = $conexion->prepare("INSERT INTO producto_lote(idProducto, fechaVencimiento, cantidad) VALUES (?,?,?)");
            $stmt->bind_param('isi', $idProducto, $fechaNueva, $cantidadNueva);
            $stmt->execute();
          }

        } else {
          // Misma fecha o no existía lote -> upsert directo
          $fechaObjetivo = $hasOrig ? $fechaOriginal : $fechaNueva;

          $stmt = $conexion->prepare("SELECT idLote FROM producto_lote WHERE idProducto=? AND fechaVencimiento=? FOR UPDATE");
          $stmt->bind_param('is', $idProducto, $fechaObjetivo);
          $stmt->execute();
          $row = $stmt->get_result()->fetch_assoc();

          if ($row) {
            $stmt = $conexion->prepare("UPDATE producto_lote SET cantidad=? WHERE idLote=?");
            $stmt->bind_param('ii', $cantidadNueva, $row['idLote']);
            $stmt->execute();
          } else {
            $stmt = $conexion->prepare("INSERT INTO producto_lote(idProducto, fechaVencimiento, cantidad) VALUES (?,?,?)");
            $stmt->bind_param('isi', $idProducto, $fechaObjetivo, $cantidadNueva);
            $stmt->execute();
          }
        }
      }

      // 3) Recalcular producto.unidad (suma de lotes) e inventario
      self::recalcProductoYInventario($idProducto);

      $conexion->commit();

      /* Bitácora */
      $desc = "Editó lote de producto #{$idProducto} ({$fechaOriginal} → {$fechaNueva}, cant={$cantidadNueva})";
      insertarBitacora(self::_usuarioLogId(), 'UPDATE', $desc, 'Inventario/Lotes');

    } catch (Throwable $e) {
      $conexion->rollback();
      throw $e;
    }
  }

  public static function delete(int $id): void
  {
    global $conexion;
    $stmt = $conexion->prepare("DELETE FROM producto WHERE idProducto = ?");
    $stmt->bind_param("i", $id);
    if (!$stmt->execute()) throw new Exception("Error al eliminar producto: " . $stmt->error);

    /* Bitácora */
    insertarBitacora(self::_usuarioLogId(), 'DELETE', "Eliminó producto #{$id}", 'Producto');
  }

  public static function toggleEstado(int $id, string $estado): void
  {
    global $conexion;
    $estado = ($estado === 'Activo') ? 'Activo' : 'Inactivo';
    $stmt = $conexion->prepare("UPDATE producto SET estado = ? WHERE idProducto = ?");
    $stmt->bind_param("si", $estado, $id);
    if (!$stmt->execute()) throw new Exception("Error al actualizar estado: " . $stmt->error);

    /* Bitácora */
    insertarBitacora(self::_usuarioLogId(), 'UPDATE', "Estado de producto #{$id} = {$estado}", 'Producto');
  }

  public static function setEstado(int $id, string $estado): void
  {
    self::toggleEstado($id, $estado);
  }
}
