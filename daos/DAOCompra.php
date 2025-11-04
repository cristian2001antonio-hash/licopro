<?php
// daos/DAOCompra.php
@session_start();
require_once __DIR__ . '/../assets/config/conexion.php';
require_once __DIR__ . '/../assets/config/auth.php';
require_once __DIR__ . '/../models/ModelCompra.php';
require_once __DIR__ . '/../models/ModelBitacora.php';

class DAOCompra {

  private static function columnaStockProducto(): ?string {
    global $conexion;
    $posibles = ['unidad','stock','existencia','cantidad','cantidadDisponible'];
    foreach ($posibles as $col) {
      $rs = $conexion->query("SHOW COLUMNS FROM producto LIKE '{$col}'");
      if ($rs && $rs->num_rows > 0) return $col;
    }
    return null;
  }

  private static function actualizarStockProductoDelta(int $idProducto, int $delta): void {
    global $conexion;
    $col = self::columnaStockProducto();
    if (!$col) return;
    $sql = "UPDATE producto SET {$col} = GREATEST(0, COALESCE({$col},0) + ?) WHERE idProducto = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('ii', $delta, $idProducto);
    $stmt->execute();
  }

  private static function detalleCompraTieneFV(): bool {
    static $has = null; if ($has !== null) return $has;
    global $conexion;
    $rs = $conexion->query("SHOW COLUMNS FROM detallecompra LIKE 'fechaVencimiento'");
    $has = ($rs && $rs->num_rows > 0); return $has;
  }

  private static function productoRequiereFV(int $idProducto): bool {
    global $conexion;
    $stmt = $conexion->prepare("SELECT fechaVencimiento FROM producto WHERE idProducto=?");
    $stmt->bind_param('i', $idProducto);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    return $row && $row['fechaVencimiento'] !== null && $row['fechaVencimiento'] !== '' && $row['fechaVencimiento'] !== '0000-00-00';
  }

  private static function precioVentaProducto(int $idProducto): float {
    static $cache = [];
    if (array_key_exists($idProducto, $cache)) return $cache[$idProducto];
    global $conexion;
    $stmt = $conexion->prepare("SELECT COALESCE(precioVenta,0) AS pv FROM producto WHERE idProducto=?");
    $stmt->bind_param('i', $idProducto);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $pv = $row ? (float)$row['pv'] : 0.0;
    $cache[$idProducto] = $pv; return $pv;
  }

  private static function loteUpsert(int $idProducto, string $fechaVencimiento, int $deltaCant): void {
    global $conexion;
    $stmt = $conexion->prepare("SELECT idLote,cantidad FROM producto_lote WHERE idProducto=? AND fechaVencimiento=? FOR UPDATE");
    $stmt->bind_param('is', $idProducto, $fechaVencimiento);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if ($row) {
      $nuevo = max(0, (int)$row['cantidad'] + $deltaCant);
      $stmt = $conexion->prepare("UPDATE producto_lote SET cantidad=? WHERE idLote=?");
      $stmt->bind_param('ii', $nuevo, $row['idLote']);
      $stmt->execute();
    } else {
      $cant = max(0, $deltaCant);
      $stmt = $conexion->prepare("INSERT INTO producto_lote (idProducto,fechaVencimiento,cantidad) VALUES (?,?,?)");
      $stmt->bind_param('isi', $idProducto, $fechaVencimiento, $cant);
      $stmt->execute();
    }
  }

  public static function ultimas(int $limit = 200): array {
    global $conexion;
    $limit = max(1, min(200, $limit));
    $sql = "SELECT c.idCompra,c.fechaCompra,c.totalCompra,
                   p.nombre AS proveedor,u.nombre AS usuNombre,u.apellido AS usuApellido
              FROM compra c
              JOIN proveedor p ON p.idProveedor=c.idProveedor
              JOIN usuario   u ON u.idUsuario  =c.idUsuario
          ORDER BY c.idCompra DESC LIMIT {$limit}";
    $res = $conexion->query($sql);
    return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
  }

  /**
   * Registrar compra.
   * @param int $idUsuario
   * @param int $idProveedor
   * @param array $items  [{idProducto,cantidad,precio,vencimiento?}, ...]
   * @param array $updatePvMap  (opcional) [idProducto => nuevoPrecioVenta]
   */
  public static function registrar(int $idUsuario, int $idProveedor, array $items, array $updatePvMap = []): int {
    require_can('compras.realizar');
    global $conexion;


    if (empty($updatePvMap) && isset($_POST['update_pv_json'])) {
      $tmp = json_decode((string)$_POST['update_pv_json'], true);
      if (is_array($tmp)) $updatePvMap = $tmp;
    }

    if ($idProveedor <= 0) throw new InvalidArgumentException('Seleccione un proveedor válido.');
    if (empty($items))     throw new InvalidArgumentException('Debe agregar al menos un producto.');

    foreach ($items as $it) {
      if ((int)$it['idProducto'] <= 0 || (int)$it['cantidad'] <= 0 || (float)$it['precio'] <= 0) {
        throw new InvalidArgumentException('Líneas de compra inválidas.');
      }
      if (isset($it['vencimiento']) && $it['vencimiento'] !== null && $it['vencimiento'] !== '') {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $it['vencimiento'])) {
          throw new InvalidArgumentException('Fecha de vencimiento inválida. Use AAAA-MM-DD.');
        }
      }
    }
    foreach ($items as $i => $it) {
      $idProd = (int)$it['idProducto'];
      if (self::productoRequiereFV($idProd) && trim((string)($it['vencimiento'] ?? '')) === '') {
        throw new InvalidArgumentException("El producto ID {$idProd} requiere fecha de vencimiento en la línea ".($i+1).".");
      }
    }

    $conexion->begin_transaction();
    try {
      // Cabecera
      $stmt = $conexion->prepare("INSERT INTO compra(idUsuario,idProveedor) VALUES(?,?)");
      $stmt->bind_param('ii', $idUsuario, $idProveedor);
      $stmt->execute();
      $idCompra = (int)$conexion->insert_id;

      $total = 0.0;
      $tieneFVCol = self::detalleCompraTieneFV();

      $warns = [];     // compra > pv
      $pvLogs = [];    // cambios de pv (precio de venta)
      $pcLogs = [];    // NUEVO: cambios de precio de compra (costo)

      // ===== NUEVO: preparar consulta para obtener último costo conocido =====
      $getUltimoCosto = $conexion->prepare("
        SELECT d.precioCompraUnitario
          FROM detallecompra d
         WHERE d.idProducto=?
      ORDER BY d.idCompra DESC, d.idProducto DESC
         LIMIT 1
      ");

      foreach ($items as $it) {
        $idProd  = (int)$it['idProducto'];
        $cant    = (int)$it['cantidad'];
        $precio  = (float)$it['precio'];   // costo de compra
        $vencRaw = trim((string)($it['vencimiento'] ?? ''));
        $requiereFV = self::productoRequiereFV($idProd);
        $venc = $requiereFV ? $vencRaw : '';

        $subtotal = $cant * $precio; $total += $subtotal;

        // detallecompra
        if ($tieneFVCol) {
          $stmt = $conexion->prepare(
            "INSERT INTO detallecompra (idCompra,idProducto,cantidad,precioCompraUnitario,fechaVencimiento,subtotal)
             VALUES (?,?,?,?,NULLIF(?, ''),?)"
          );
          $stmt->bind_param('iiidsd', $idCompra, $idProd, $cant, $precio, $venc, $subtotal);
        } else {
          $stmt = $conexion->prepare(
            "INSERT INTO detallecompra (idCompra,idProducto,cantidad,precioCompraUnitario,subtotal)
             VALUES (?,?,?,?,?)"
          );
          $stmt->bind_param('iiidd', $idCompra, $idProd, $cant, $precio, $subtotal);
        }
        $stmt->execute();

        // inventario (lock + upsert)
        $stmt = $conexion->prepare("SELECT idInventario,cantidadDisponible,precioPromedio FROM inventario WHERE idProducto=? FOR UPDATE");
        $stmt->bind_param('i', $idProd);
        $stmt->execute();
        $inv = $stmt->get_result()->fetch_assoc();

        if (!$inv) {
          $stmt = $conexion->prepare("INSERT INTO inventario(idProducto,cantidadDisponible,stockMinimo,precioPromedio,ultimaActualizacion)
                                      VALUES (?,?,0,?,NOW())");
          $stmt->bind_param('iid', $idProd, $cant, $precio);
          $stmt->execute();
          $existencia = $cant; $promedio = $precio;
        } else {
          $oldCant = (int)$inv['cantidadDisponible'];
          $oldProm = (float)$inv['precioPromedio'];
          $existencia = $oldCant + $cant;
          $promedio   = ($oldCant*$oldProm + $cant*$precio) / max(1, ($oldCant+$cant));
          $stmt = $conexion->prepare("UPDATE inventario SET cantidadDisponible=?,precioPromedio=?,ultimaActualizacion=NOW() WHERE idProducto=?");
          $stmt->bind_param('idi', $existencia, $promedio, $idProd);
          $stmt->execute();
        }

        // KARDEX
        $stmt = $conexion->prepare("INSERT INTO kardex(idProducto,tipo,idReferencia,entrada,salida,existencia,costoUnitario,costoPromedio,comentario)
                                    VALUES (?,?,?,?,?,?,?,?,?)");
        $tipo='COMPRA'; $salida=0; $coment='Compra #'.$idCompra;
        $stmt->bind_param('isiiiddss', $idProd, $tipo, $idCompra, $cant, $salida, $existencia, $precio, $promedio, $coment);
        $stmt->execute();

        // producto.stock agregado
        self::actualizarStockProductoDelta($idProd, +$cant);

        // lotes
        if ($requiereFV && $venc !== '') self::loteUpsert($idProd, $venc, +$cant);

        // ===== NUEVO: detectar y loggear cambio en precio de compra (costo) =====
        $getUltimoCosto->bind_param('i', $idProd);
        $getUltimoCosto->execute();
        $rc = $getUltimoCosto->get_result()->fetch_assoc();
        $ultimoCosto = $rc ? (float)$rc['precioCompraUnitario'] : null;

        if ($ultimoCosto !== null && abs($ultimoCosto - $precio) >= 0.005) {
          $pcLogs[] = "#{$idProd} de $".number_format($ultimoCosto,2)." a $".number_format($precio,2);
        }

        // advertencia compra > pv
        $pv = self::precioVentaProducto($idProd);
        if ($pv > 0 && $precio > $pv) {
          $warns[] = "#{$idProd} compra=$".number_format($precio,2)." > venta=$".number_format($pv,2);
        }
      }

      // actualizar total cabecera
      $stmt = $conexion->prepare("UPDATE compra SET totalCompra=? WHERE idCompra=?");
      $stmt->bind_param('di', $total, $idCompra);
      $stmt->execute();

      // === Actualización de precios de venta (si viene mapa) ===
      if (!empty($updatePvMap)) {
        $stmtSel = $conexion->prepare("SELECT COALESCE(precioVenta,0) AS pv FROM producto WHERE idProducto=?");
        $stmtUpd = $conexion->prepare("UPDATE producto SET precioVenta=? WHERE idProducto=?");
        foreach ($updatePvMap as $idStr => $nuevoPv) {
          $idProd = (int)$idStr;
          $nuevo  = (float)$nuevoPv;
          if ($idProd <= 0 || $nuevo <= 0) continue;

          $stmtSel->bind_param('i', $idProd);
          $stmtSel->execute();
          $row = $stmtSel->get_result()->fetch_assoc();
          $pvOld = $row ? (float)$row['pv'] : 0.0;

          if (abs($pvOld - $nuevo) >= 0.005) {
            $stmtUpd->bind_param('di', $nuevo, $idProd);
            $stmtUpd->execute();
            $pvLogs[] = "#{$idProd} de $".number_format($pvOld,2)." a $".number_format($nuevo,2);
          }
        }
      }

      // commit
      $conexion->commit();

      // bitácoras
      insertarBitacora($idUsuario, 'CREATE', "Registró compra #{$idCompra} por $".number_format($total, 2), 'Compra');

      if (!empty($warns)) {
        insertarBitacora($idUsuario, 'WARN', "Compra #{$idCompra}: compra > PVP en: ".implode('; ', $warns), 'Compra');
      }
      if (!empty($pvLogs)) {
        insertarBitacora($idUsuario, 'UPDATE', "Actualizó PVP en compra #{$idCompra}: ".implode('; ', $pvLogs), 'Producto');
      }
      if (!empty($pcLogs)) { // NUEVO
        insertarBitacora($idUsuario, 'UPDATE', "Actualizó costo de compra en compra #{$idCompra}: ".implode('; ', $pcLogs), 'Producto');
      }

      return $idCompra;

    } catch (Throwable $e) {
      $conexion->rollback();
      throw $e;
    }
  }

  public static function detalle(int $idCompra): array {
    global $conexion;
    $stmt = $conexion->prepare("
      SELECT c.idCompra,c.fechaCompra AS fecha,c.idProveedor,COALESCE(p.nombre,'') AS proveedor,
             c.idUsuario,CONCAT(COALESCE(u.nombre,''),' ',COALESCE(u.apellido,'')) AS usuario,
             COALESCE(c.totalCompra,0) AS total
        FROM compra c
   LEFT JOIN proveedor p ON p.idProveedor=c.idProveedor
   LEFT JOIN usuario   u ON u.idUsuario  =c.idUsuario
       WHERE c.idCompra = ? LIMIT 1");
    $stmt->bind_param('i', $idCompra);
    $stmt->execute();
    $cab = $stmt->get_result()->fetch_assoc();
    if (!$cab) throw new InvalidArgumentException('Compra no encontrada.');

    $tieneFV = self::detalleCompraTieneFV();
    $sql = $tieneFV
      ? "SELECT d.idProducto,COALESCE(pr.nombre,'') AS producto,d.cantidad,d.precioCompraUnitario AS precio,COALESCE(d.fechaVencimiento,'') AS vence
           FROM detallecompra d JOIN producto pr ON pr.idProducto=d.idProducto
          WHERE d.idCompra=? ORDER BY pr.nombre ASC"
      : "SELECT d.idProducto,COALESCE(pr.nombre,'') AS producto,d.cantidad,d.precioCompraUnitario AS precio,'' AS vence
           FROM detallecompra d JOIN producto pr ON pr.idProducto=d.idProducto
          WHERE d.idCompra=? ORDER BY pr.nombre ASC";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('i', $idCompra);
    $stmt->execute();
    $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    if (!isset($cab['total']) || (float)$cab['total'] <= 0) {
      $total = 0.0; foreach ($items as $it) $total += (float)$it['precio'] * (int)$it['cantidad']; $cab['total'] = $total;
    }
    return ['cabecera'=>$cab,'items'=>$items];
  }
}
