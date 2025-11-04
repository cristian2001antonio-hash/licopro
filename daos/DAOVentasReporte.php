<?php
// daos/DAOVentasReporte.php
require_once __DIR__ . '/../assets/config/conexion.php';

class DAOVentasReporte {

  /**
   * Totales del período [start, end):
   * - total_ventas  ($)
   * - tickets       (# ventas)
   * - ticket_prom   ($ promedio por ticket)
   */
    // -------- Totales del período
  public static function totales(string $start, string $end): array {
    global $conexion; $db = $conexion;

    // Usamos totalVenta y fechaVenta de la tabla venta
    $sql = "SELECT 
              COALESCE(SUM(v.totalVenta),0)          AS total_ventas,
              COUNT(*)                                AS tickets,
              COALESCE(ROUND(AVG(v.totalVenta),2),0)  AS ticket_prom
            FROM venta v
            WHERE v.fechaVenta >= ? AND v.fechaVenta < ?";

    $st = $db->prepare($sql);
    $st->bind_param('ss', $start, $end);
    $st->execute();
    $row = (method_exists($st,'get_result'))
      ? $st->get_result()->fetch_assoc()
      : (function() use ($st){ $st->bind_result($a,$b,$c); return $st->fetch()?['total_ventas'=>$a,'tickets'=>$b,'ticket_prom'=>$c]:null; })();
    $st->close();

    return $row ?: ['total_ventas'=>0,'tickets'=>0,'ticket_prom'=>0];
  }

  /**
   * Desglose por día dentro del rango [start, end)
   * Fecha base: venta.fechaVenta
   */
  public static function porDia(string $start, string $end): array {
    global $conexion; $db = $conexion;

    $sql = "SELECT 
              DATE(v.fechaVenta) AS fecha,
              COUNT(*)           AS tickets,
              SUM(v.totalVenta)  AS ventas
            FROM venta v
            WHERE v.fechaVenta >= ? AND v.fechaVenta < ?
            GROUP BY DATE(v.fechaVenta)
            ORDER BY fecha";

    $st = $db->prepare($sql);
    $st->bind_param('ss', $start, $end);
    $st->execute();

    $data = [];
    if (method_exists($st,'get_result')) {
      $rs = $st->get_result();
      while ($r = $rs->fetch_assoc()) $data[] = $r;
    } else {
      $st->bind_result($fecha,$tickets,$ventas);
      while ($st->fetch()) $data[] = ['fecha'=>$fecha,'tickets'=>(int)$tickets,'ventas'=>(float)$ventas];
    }
    $st->close();
    return $data;
  }

public static function topProductos($start,$end,$limit=10){ global $conexion;$db=$conexion;
  $sql="SELECT p.nombre, SUM(d.cantidad) uds, SUM(d.subtotal) ventas
        FROM venta v JOIN detalleventa d ON d.idVenta=v.idVenta
        JOIN producto p ON p.idProducto=d.idProducto
        WHERE v.fechaVenta>=? AND v.fechaVenta<? 
        GROUP BY p.idProducto, p.nombre ORDER BY ventas DESC LIMIT ?";
  $st=$db->prepare($sql); $st->bind_param('ssi',$start,$end,$limit);
  $st->execute(); return $st->get_result()->fetch_all(MYSQLI_ASSOC);
}


  /* ===== Opcional: cálculos desde detalleventa (si quisieras validar) =====
  public static function totalesDesdeDetalle(string $start, string $end): array {
    global $conexion; $db = $conexion;
    $sql = \"SELECT 
              COALESCE(SUM(d.subtotal),0) AS total_ventas,
              COUNT(DISTINCT v.idVenta)   AS tickets,
              COALESCE(ROUND(AVG(t.total_ticket),2),0) AS ticket_prom
            FROM venta v
            JOIN detalleventa d ON d.idVenta = v.idVenta
            JOIN (
              SELECT v2.idVenta, SUM(d2.subtotal) AS total_ticket
              FROM venta v2
              JOIN detalleventa d2 ON d2.idVenta = v2.idVenta
              WHERE v2.fechaVenta >= ? AND v2.fechaVenta < ?
              GROUP BY v2.idVenta
            ) t ON t.idVenta = v.idVenta
            WHERE v.fechaVenta >= ? AND v.fechaVenta < ?\";
    $st = $db->prepare($sql);
    $st->bind_param('ssss',$start,$end,$start,$end);
    $st->execute();
    $row = $st->get_result()->fetch_assoc();
    $st->close();
    return $row ?: ['total_ventas'=>0,'tickets'=>0,'ticket_prom'=>0];
  }
  */
}
