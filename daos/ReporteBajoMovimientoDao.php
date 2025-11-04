<?php
class ReporteBajoMovimientoDao {
  private mysqli $db;
  public function __construct(mysqli $db) { $this->db = $db; }

  // Productos con pocas ventas en los últimos N días (o sin ventas)
  // $minVendidas = umbral para considerar "bajo" (ej. <= 2 unidades)
  public function bajoMovimiento(int $dias = 60, int $minVendidas = 2): array {
  // Usar NOW() si quieres ventana “exacta”; cambia por CURDATE() si prefieres calendario.
  $sql = "
    SELECT
      p.idProducto,
      p.nombre AS producto,

      -- Totales comprados y vendidos precalculados
      GREATEST(COALESCE(c.total_comp,0) - COALESCE(v.total_vtas,0), 0) AS stock,

      -- Costo promedio desde la vista (si no hay fila -> 0)
      COALESCE(cpp.costo_promedio, 0) AS costo_promedio,

      -- Valor inmovilizado
      ROUND(GREATEST(COALESCE(c.total_comp,0) - COALESCE(v.total_vtas,0), 0)
            * COALESCE(cpp.costo_promedio, 0), 2) AS valor_inmovilizado,

      -- Vendidas últimos N días
      COALESCE(vw.vendidas_ultimos_dias, 0) AS vendidas_ultimos_dias,

      -- Última venta histórica
      v.ultima_venta

    FROM producto p
    LEFT JOIN (
      SELECT dc.idProducto, SUM(dc.cantidad) AS total_comp
      FROM detallecompra dc
      GROUP BY dc.idProducto
    ) c ON c.idProducto = p.idProducto

    LEFT JOIN (
      SELECT dv.idProducto,
             SUM(dv.cantidad) AS total_vtas,
             MAX(v.fechaVenta) AS ultima_venta
      FROM detalleventa dv
      JOIN venta v ON v.idVenta = dv.idVenta
      GROUP BY dv.idProducto
    ) v ON v.idProducto = p.idProducto

    LEFT JOIN (
      SELECT dv.idProducto, SUM(dv.cantidad) AS vendidas_ultimos_dias
      FROM detalleventa dv
      JOIN venta v ON v.idVenta = dv.idVenta
      WHERE v.fechaVenta >= DATE_SUB(NOW(), INTERVAL ? DAY)
      GROUP BY dv.idProducto
    ) vw ON vw.idProducto = p.idProducto

    LEFT JOIN vw_costo_promedio_producto cpp ON cpp.idProducto = p.idProducto

    HAVING (vendidas_ultimos_dias <= ?) OR (ultima_venta IS NULL)
    ORDER BY valor_inmovilizado DESC, vendidas_ultimos_dias ASC, producto ASC
  ";

  $stmt = $this->db->prepare($sql);
  if (!$stmt) { throw new Exception("SQL error: ".$this->db->error); }
  $stmt->bind_param('ii', $dias, $minVendidas);
  $stmt->execute();
  $res  = $stmt->get_result();
  $data = $res->fetch_all(MYSQLI_ASSOC);
  $stmt->close();
  return $data;
}


 public function masVendido(int $dias = 60): ?array {
  $sql = "
    SELECT g.idProducto, g.producto,
           SUM(g.cantidad)   AS unidades,
           SUM(g.venta_neta) AS venta_neta,
           SUM(g.utilidad)   AS utilidad,
           CASE WHEN SUM(g.venta_neta)=0 THEN 0
                ELSE SUM(g.utilidad)/SUM(g.venta_neta) END AS margen
    FROM vw_ganancias_detalle g
    WHERE g.fecha >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
    GROUP BY g.idProducto, g.producto
    ORDER BY unidades DESC, venta_neta DESC
    LIMIT 1";
  $stmt = $this->db->prepare($sql);
  if(!$stmt){ throw new Exception($this->db->error); }
  $stmt->bind_param('i', $dias);
  $stmt->execute();
  $res = $stmt->get_result();
  $row = $res->fetch_assoc() ?: null;
  $stmt->close();
  return $row;
}


}
