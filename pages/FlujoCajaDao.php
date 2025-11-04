<?php
class FlujoCajaDao {
  private mysqli $cx;
  public function __construct(mysqli $cx){ $this->cx = $cx; }

  /* ============== Helpers compatibles con y sin mysqlnd ============== */
  private static function fetchAllAssoc(mysqli_stmt $st): array {
    // Si mysqlnd está disponible
    if (method_exists($st, 'get_result')) {
      $res = $st->get_result();
      return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }
    // Fallback sin mysqlnd (bind_result)
    $meta = $st->result_metadata();
    if (!$meta) return [];
    $fields = [];
    $row = [];
    $bindArgs = [];
    while ($field = $meta->fetch_field()) {
      $fields[] = $field->name;
      $bindArgs[] = &$row[$field->name];
    }
    call_user_func_array([$st, 'bind_result'], $bindArgs);

    $out = [];
    while ($st->fetch()) {
      $r = [];
      foreach ($fields as $f) $r[$f] = $row[$f];
      $out[] = $r;
    }
    return $out;
  }

  /* ============== Totales ============== */
  public function totales(string $s, string $e): array {
    // Ventas
    $sqlV = "SELECT COALESCE(SUM(totalVenta),0) as ventas_total
             FROM venta WHERE fechaVenta >= ? AND fechaVenta < ?";
    $st = $this->cx->prepare($sqlV);
    $st->bind_param('ss', $s, $e);
    $st->execute();
    $res = self::fetchAllAssoc($st);
    $ventas_total = $res[0]['ventas_total'] ?? 0;

    // Compras
    $sqlC = "SELECT COALESCE(SUM(totalCompra),0) as compras_total
             FROM compra WHERE fechaCompra >= ? AND fechaCompra < ?";
    $st = $this->cx->prepare($sqlC);
    $st->bind_param('ss', $s, $e);
    $st->execute();
    $res = self::fetchAllAssoc($st);
    $compras_total = $res[0]['compras_total'] ?? 0;

    return ['ventas_total'=>$ventas_total*1, 'compras_total'=>$compras_total*1];
  }

  /* ============== Filas por día (para la tabla) ============== */
  public function porDia(string $s, string $e): array {
    // Ventas por día
    $sqlV = "SELECT DATE(fechaVenta) AS fecha,
                    COUNT(*)       AS facturas,
                    COALESCE(SUM(totalVenta),0) AS ventas
             FROM venta
             WHERE fechaVenta >= ? AND fechaVenta < ?
             GROUP BY DATE(fechaVenta)";
    $st = $this->cx->prepare($sqlV);
    $st->bind_param('ss', $s, $e);
    $st->execute();
    $ventas = self::fetchAllAssoc($st);

    // Compras por día
    $sqlC = "SELECT DATE(fechaCompra) AS fecha,
                    COALESCE(SUM(totalCompra),0) AS compras
             FROM compra
             WHERE fechaCompra >= ? AND fechaCompra < ?
             GROUP BY DATE(fechaCompra)";
    $st = $this->cx->prepare($sqlC);
    $st->bind_param('ss', $s, $e);
    $st->execute();
    $compras = self::fetchAllAssoc($st);

    // Indexamos por fecha para fusionar
    $mVentas  = [];
    foreach ($ventas as $r) $mVentas[$r['fecha']] = $r;
    $mCompras = [];
    foreach ($compras as $r) $mCompras[$r['fecha']] = $r;

    $fechas = array_unique(array_merge(array_keys($mVentas), array_keys($mCompras)));
    sort($fechas);

    $rows = [];
    $saldo = 0;
    foreach ($fechas as $f) {
      $facts   = isset($mVentas[$f])  ? (int)$mVentas[$f]['facturas'] : 0;
      $venta   = isset($mVentas[$f])  ? (float)$mVentas[$f]['ventas'] : 0.0;
      $compra  = isset($mCompras[$f]) ? (float)$mCompras[$f]['compras'] : 0.0;
      $flujo   = $venta - $compra;
      $saldo  += $flujo;
      $rows[] = [
        'fecha'    => $f,
        'facturas' => $facts,
        'ventas'   => $venta,
        'compras'  => $compra,
        'flujo'    => $flujo,
        'saldo'    => $saldo
      ];
    }
    return $rows;
  }

  /* ============== Detalle “+” por día ============== */
  public function detalleDia(string $fechaISO): array {
    // Ventas del día
    $sqlV = "SELECT 'VENTA' AS tipo, v.idVenta AS id,
                    DATE_FORMAT(v.fechaVenta,'%H:%i:%s') AS hora,
                    v.totalVenta AS monto
             FROM venta v
             WHERE DATE(v.fechaVenta) = ?";
    $st = $this->cx->prepare($sqlV);
    $st->bind_param('s', $fechaISO);
    $st->execute();
    $ventas = self::fetchAllAssoc($st);

    // Compras del día (marco el tipo como COMPRA)
    $sqlC = "SELECT 'COMPRA' AS tipo, c.idCompra AS id,
                    DATE_FORMAT(c.fechaCompra,'%H:%i:%s') AS hora,
                    c.totalCompra AS monto
             FROM compra c
             WHERE DATE(c.fechaCompra) = ?";
    $st = $this->cx->prepare($sqlC);
    $st->bind_param('s', $fechaISO);
    $st->execute();
    $compras = self::fetchAllAssoc($st);

    // Unimos y ordenamos por hora
    $all = array_merge($ventas, $compras);
    usort($all, function($a,$b){
      return strcmp($a['hora'] ?? '00:00:00', $b['hora'] ?? '00:00:00');
    });
    return $all;
  }
}
