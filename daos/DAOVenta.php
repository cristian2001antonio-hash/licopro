<?php
// daos/DAOVenta.php
@session_start();

require_once __DIR__ . '/../assets/config/conexion.php';
require_once __DIR__ . '/../assets/config/auth.php';     // require_can('ventas.realizar')
require_once __DIR__ . '/../models/ModelVenta.php';
require_once __DIR__ . '/../models/ModelFactura.php';
require_once __DIR__ . '/../models/ModelBitacora.php';

class DAOVenta {

  /* =========================================================
     Helpers / Utilidades
     ========================================================= */

  /** Detecta nombre de columna de stock en producto. */
  private static function columnaStockProducto(): ?string {
    global $conexion;
    $posibles = ['unidad', 'stock', 'existencia', 'cantidad', 'cantidadDisponible'];
    foreach ($posibles as $col) {
      $rs = $conexion->query("SHOW COLUMNS FROM producto LIKE '{$col}'");
      if ($rs && $rs->num_rows > 0) return $col;
    }
    return null;
  }

  /** Suma delta al stock del producto (negativo para restar). */
  private static function actualizarStockProductoDelta(int $idProducto, int $delta): void {
    global $conexion;
    $col = self::columnaStockProducto();
    if (!$col) return;
    $sql = "UPDATE producto
               SET {$col} = GREATEST(0, COALESCE({$col},0) + ?)
             WHERE idProducto = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('ii', $delta, $idProducto);
    $stmt->execute();
  }

  /** Garantiza que existe fila en inventario; si no, la crea basándose en producto.unidad. */
  private static function ensureInventarioDesdeProducto(int $idProducto): array {
    global $conexion;

    $stmt = $conexion->prepare("SELECT cantidadDisponible, precioPromedio
                                  FROM inventario
                                 WHERE idProducto = ?
                                 FOR UPDATE");
    $stmt->bind_param('i', $idProducto);
    $stmt->execute();
    $inv = $stmt->get_result()->fetch_assoc();
    if ($inv) return $inv;

    // Crear inventario desde producto.unidad
    $stmt = $conexion->prepare("SELECT COALESCE(unidad,0) AS unidad
                                  FROM producto
                                 WHERE idProducto = ?
                                 FOR UPDATE");
    $stmt->bind_param('i', $idProducto);
    $stmt->execute();
    $p = $stmt->get_result()->fetch_assoc();
    $unidad = (int)($p['unidad'] ?? 0);

    $stmt = $conexion->prepare("INSERT INTO inventario (idProducto, cantidadDisponible, stockMinimo, precioPromedio, ultimaActualizacion)
                                VALUES (?, ?, 0, 0, NOW())");
    $stmt->bind_param('ii', $idProducto, $unidad);
    $stmt->execute();

    return ['cantidadDisponible' => $unidad, 'precioPromedio' => 0.0];
  }

  /** Indica si un producto se gestiona por fecha de vencimiento (usa FEFO). */
  private static function productoRequiereFV(int $idProducto): bool {
    global $conexion;
    $stmt = $conexion->prepare("SELECT fechaVencimiento FROM producto WHERE idProducto = ?");
    $stmt->bind_param('i', $idProducto);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    return $row && $row['fechaVencimiento'] !== null && $row['fechaVencimiento'] !== '' && $row['fechaVencimiento'] !== '0000-00-00';
  }

  /** Consume de lotes siguiendo FEFO (por fechaVencimiento ASC). */
  private static function consumirDeLotes(int $idProducto, int $cantidad): void {
    if ($cantidad <= 0) return;
    global $conexion;

    $stmt = $conexion->prepare("
      SELECT idLote, cantidad
        FROM producto_lote
       WHERE idProducto = ? AND cantidad > 0
    ORDER BY fechaVencimiento ASC
       FOR UPDATE
    ");
    $stmt->bind_param('i', $idProducto);
    $stmt->execute();
    $res = $stmt->get_result();
    $lotes = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];

    $rest = $cantidad;
    foreach ($lotes as $l) {
      if ($rest <= 0) break;
      $idLote = (int)$l['idLote'];
      $disp   = (int)$l['cantidad'];
      if ($disp <= 0) continue;

      $take  = min($rest, $disp);
      $nuevo = $disp - $take;

      $stmtU = $conexion->prepare("UPDATE producto_lote SET cantidad = ? WHERE idLote = ?");
      $stmtU->bind_param('ii', $nuevo, $idLote);
      $stmtU->execute();

      $rest -= $take;
    }

    if ($rest > 0) {
      throw new RuntimeException("Stock insuficiente en lotes del producto ID {$idProducto}.");
    }
  }

  /**
   * Valida que todos los productos existan y estén Activo. Devuelve mapa de precios actuales.
   * @param array $items [{idProducto,cantidad,precioUnitario}]
   * @return array [idProducto => ['estado'=>'Activo','precioVenta'=>float]]
   * @throws RuntimeException si alguno no existe o está inactivo
   */
  private static function validarProductosActivosMYSQLI(array $items): array {
    global $conexion;
    if (empty($items)) return [];

    $ids = array_values(array_unique(array_map(static fn($it) => (int)$it['idProducto'], $items)));
    $place = implode(',', array_fill(0, count($ids), '?'));

    // Construir types e inyectar params
    $types = str_repeat('i', count($ids));
    $sql   = "SELECT idProducto, estado, COALESCE(precioVenta,0) AS precioVenta
                FROM producto
               WHERE idProducto IN ($place)
               FOR UPDATE";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param($types, ...$ids);
    $stmt->execute();
    $res = $stmt->get_result();

    $found = [];
    while ($r = $res->fetch_assoc()) {
      $found[(int)$r['idProducto']] = [
        'estado'      => (string)$r['estado'],
        'precioVenta' => (float)$r['precioVenta'],
      ];
    }

    foreach ($ids as $id) {
      if (!isset($found[$id])) {
        throw new RuntimeException("El producto #{$id} no existe.");
      }
      if (strcasecmp($found[$id]['estado'] ?? '', 'Activo') !== 0) {
        throw new RuntimeException("El producto #{$id} está inactivo. No se puede registrar la venta.");
      }
    }

    return $found;
  }

  /**
   * (Opcional) Normaliza precios desde BD.
   * Modifica $items in-place si el precio de BD > 0.
   */
  private static function normalizarPreciosDesdeBDMYSQLI(array &$items, array $precioMap): void {
    foreach ($items as &$it) {
      $id = (int)$it['idProducto'];
      if (isset($precioMap[$id]) && $precioMap[$id]['precioVenta'] > 0) {
        $it['precioUnitario'] = (float)$precioMap[$id]['precioVenta'];
      }
      $it['subtotal'] = (float)$it['cantidad'] * (float)$it['precioUnitario'];
    }
    unset($it);
  }

  /* =========================================================
     Listados / Consultas rápidas
     ========================================================= */

  /** Últimas ventas para la tabla "Ventas recientes". */
  public static function ultimas(int $limit = 200): array {
    global $conexion;
    $limit = max(1, min(200, $limit));
    $sql = "SELECT v.idVenta,
                   v.fechaVenta,
                   v.totalVenta,
                   u.nombre  AS usuNombre,
                   u.apellido AS usuApellido
              FROM venta v
              JOIN usuario u ON u.idUsuario = v.idUsuario
          ORDER BY v.idVenta DESC
             LIMIT {$limit}";
    $res = $conexion->query($sql);
    return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
  }

  /** Genera número de factura amigable. */
  private static function generarNumeroFactura(int $idVenta): string {
    return 'FAC-' . date('Ymd') . '-' . $idVenta;
  }

  /* =========================================================
     Registrar venta (encabezado + detalle + inventario + kardex + factura)
     ========================================================= */

  /**
   * Registra la venta y su factura.
   * @param int $idUsuario usuario que realiza la venta
   * @param array $items [{idProducto, cantidad, precioUnitario, nombre?}]
   * @return array ['idVenta','idFactura','numeroFactura']
   * @throws Throwable en errores de validación/transacción
   */
  public static function registrarConFactura(int $idUsuario, array $items): array {
    require_can('ventas.realizar');
    global $conexion;

    if (empty($items)) {
      throw new InvalidArgumentException('Debe agregar al menos un producto.');
    }
    foreach ($items as $it) {
      if ((int)$it['idProducto'] <= 0 || (int)$it['cantidad'] <= 0 || (float)$it['precioUnitario'] <= 0) {
        throw new InvalidArgumentException('Líneas de venta inválidas.');
      }
    }

    $conexion->begin_transaction();
    try {
      // 1) VALIDAR productos Activos (y bloquear filas de producto con FOR UPDATE)
      $precioMap = self::validarProductosActivosMYSQLI($items);

      // 2) (Opcional pero recomendado) Normalizar precios desde BD
      self::normalizarPreciosDesdeBDMYSQLI($items, $precioMap);

      // 3) Insertar encabezado
      $stmt = $conexion->prepare("INSERT INTO venta (idUsuario) VALUES (?)");
      $stmt->bind_param('i', $idUsuario);
      $stmt->execute();
      $idVenta = $conexion->insert_id;

      $total = 0.0;

      // 4) Iterar líneas
      foreach ($items as $it) {
        $idProd  = (int)$it['idProducto'];
        $cant    = (int)$it['cantidad'];
        $precioV = (float)$it['precioUnitario'];
        $sub     = $cant * $precioV;
        $total  += $sub;

        // 4.1) Verificar/crear inventario y bloquear fila
        $inv = self::ensureInventarioDesdeProducto($idProd);
        $exist     = (int)$inv['cantidadDisponible'];
        $costoProm = (float)$inv['precioPromedio'];

        if ($exist < $cant) {
          throw new RuntimeException('Stock insuficiente para el producto ID ' . $idProd);
        }

        // 4.2) Consumir lotes si aplica
        if (self::productoRequiereFV($idProd)) {
          self::consumirDeLotes($idProd, $cant);
        }

        $nuevaExist = $exist - $cant;

        // 4.3) Insertar detalle con candado extra (solo si producto sigue Activo)
        $sqlDet = "
          INSERT INTO detalleventa (idVenta, idProducto, cantidad, precioUnitario, subtotal)
          SELECT ?, p.idProducto, ?, ?, ?
            FROM producto p
           WHERE p.idProducto = ? AND p.estado = 'Activo'
        ";
        $stDet = $conexion->prepare($sqlDet);
        $stDet->bind_param('iidii', $idVenta, $cant, $precioV, $sub, $idProd);
        $stDet->execute();

        if ($conexion->affected_rows <= 0) {
          throw new RuntimeException("No se pudo agregar el producto #{$idProd}: está inactivo o no existe.");
        }

        // 4.4) Actualizar inventario
        $stmtU = $conexion->prepare("UPDATE inventario
                                        SET cantidadDisponible = ?, ultimaActualizacion = NOW()
                                      WHERE idProducto = ?");
        $stmtU->bind_param('ii', $nuevaExist, $idProd);
        $stmtU->execute();

        // 4.5) Kardex (salida por venta)
        $stmtK = $conexion->prepare(
          "INSERT INTO kardex (idProducto, tipo, idReferencia, entrada, salida, existencia, costoUnitario, costoPromedio, comentario)
           VALUES (?, 'VENTA', ?, 0, ?, ?, ?, ?, ?)"
        );
        $coment = 'Venta #' . $idVenta;
        // Tipos: idProducto(i), idReferencia(i), salida(i), existencia(i), costoUnitario(d), costoPromedio(d), comentario(s)
        $stmtK->bind_param('iiiidds', $idProd, $idVenta, $cant, $nuevaExist, $costoProm, $costoProm, $coment);
        $stmtK->execute();

        // 4.6) Bajar stock en producto.*
        self::actualizarStockProductoDelta($idProd, -$cant);
      }

      // 5) Totalizar venta
      $stmt = $conexion->prepare("UPDATE venta SET totalVenta = ? WHERE idVenta = ?");
      $stmt->bind_param('di', $total, $idVenta);
      $stmt->execute();

      // 6) Crear factura
      $numero = self::generarNumeroFactura($idVenta);
      $stmt = $conexion->prepare("INSERT INTO factura (idVenta, numeroFactura, totalFactura)
                                  VALUES (?, ?, ?)");
      $stmt->bind_param('isd', $idVenta, $numero, $total);
      $stmt->execute();
      $idFactura = $conexion->insert_id;

      $conexion->commit();

      // 7) Bitácora (fuera de la transacción principal)
      insertarBitacora($idUsuario, 'CREATE', "Registró venta #{$idVenta} por $" . number_format($total, 2), 'Venta');

      return [
        'idVenta'       => $idVenta,
        'idFactura'     => $idFactura,
        'numeroFactura' => $numero
      ];

    } catch (Throwable $e) {
      $conexion->rollback();
      throw $e;
    }
  }

  /* =========================================================
     Detalle de una venta (para el modal)
     ========================================================= */

  /**
   * Obtiene encabezado + detalle de la venta.
   * @return array|null ['encabezado'=>[], 'detalle'=>[...]]
   */
  public static function obtenerDetalle(int $idVenta): ?array {
    if ($idVenta <= 0) return null;
    global $conexion;

    // Encabezado
    $sqlH = "SELECT v.idVenta,
                    v.fechaVenta,
                    v.totalVenta,
                    u.nombre  AS usuNombre,
                    u.apellido AS usuApellido
               FROM venta v
               JOIN usuario u ON u.idUsuario = v.idUsuario
              WHERE v.idVenta = ?";
    $stH = $conexion->prepare($sqlH);
    $stH->bind_param('i', $idVenta);
    $stH->execute();
    $head = $stH->get_result()->fetch_assoc();
    if (!$head) return null;

    // Detalle
    $sqlD = "SELECT p.nombre AS nombreProducto,
                    d.cantidad AS cantidad,
                    d.precioUnitario AS precio,
                    (d.cantidad * d.precioUnitario) AS subtotal
               FROM detalleventa d
               JOIN producto p ON p.idProducto = d.idProducto
              WHERE d.idVenta = ?";
    $stD = $conexion->prepare($sqlD);
    $stD->bind_param('i', $idVenta);
    $stD->execute();
    $det = $stD->get_result()->fetch_all(MYSQLI_ASSOC);

    return ['encabezado' => $head, 'detalle' => $det];
  }
}
