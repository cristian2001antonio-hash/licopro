<?php
// daos/GananciasDao.php
class GananciasDao {
    private mysqli $db;
    public function __construct(mysqli $db) { $this->db = $db; }

    private function qAll(string $sql, array $params = [], string $types = ''): array {
        $stmt = $this->db->prepare($sql);
        if(!$stmt){ throw new Exception("Prepare failed: ".$this->db->error); }
        if ($params) { $stmt->bind_param($types, ...$params); }
        $ok = $stmt->execute();
        if(!$ok){ throw new Exception("Execute failed: ".$stmt->error); }
        $res = $stmt->get_result();
        $data = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
        return $data;
    }

    private function qOne(string $sql, array $params = [], string $types = ''): array {
        $rows = $this->qAll($sql, $params, $types);
        return $rows[0] ?? [];
    }

    public function kpis(string $desde, string $hasta): array {
  $sql = "
    SELECT
      v_total.venta_neta,
      u_total.utilidad,
      CASE WHEN v_total.venta_neta = 0 THEN 0 ELSE u_total.utilidad / v_total.venta_neta END AS margen,
      CASE WHEN t_total.n_tickets = 0 THEN 0 ELSE v_total.venta_neta / t_total.n_tickets END AS ticket_promedio
    FROM
      (SELECT IFNULL(SUM(venta_neta),0) AS venta_neta
       FROM vw_ganancias_detalle WHERE fecha BETWEEN ? AND ?) v_total,
      (SELECT IFNULL(SUM(utilidad),0) AS utilidad
       FROM vw_ganancias_detalle WHERE fecha BETWEEN ? AND ?) u_total,
      (SELECT COUNT(DISTINCT idVenta) AS n_tickets
       FROM vw_ganancias_detalle WHERE fecha BETWEEN ? AND ?) t_total
  ";
  return $this->qOne($sql, [$desde,$hasta,$desde,$hasta,$desde,$hasta], 'ssssss');
}


    public function porDia(string $desde, string $hasta): array {
        $sql = "SELECT fecha,
                       SUM(venta_neta) AS venta_neta,
                       SUM(costo)      AS costo,
                       SUM(utilidad)   AS utilidad,
                       CASE WHEN SUM(venta_neta)=0 THEN 0 ELSE SUM(utilidad)/SUM(venta_neta) END AS margen
                FROM vw_ganancias_detalle
                WHERE fecha BETWEEN ? AND ?
                GROUP BY fecha
                ORDER BY fecha";
        return $this->qAll($sql, [$desde,$hasta], 'ss');
    }

    public function porSemana(string $desde, string $hasta): array {
        $sql = "SELECT YEAR(fecha) AS anio, WEEK(fecha,3) AS semana,
                       SUM(venta_neta) AS venta_neta, SUM(costo) AS costo,
                       SUM(utilidad) AS utilidad,
                       CASE WHEN SUM(venta_neta)=0 THEN 0 ELSE SUM(utilidad)/SUM(venta_neta) END AS margen
                FROM vw_ganancias_detalle
                WHERE fecha BETWEEN ? AND ?
                GROUP BY YEAR(fecha), WEEK(fecha,3)
                ORDER BY anio, semana";
        return $this->qAll($sql, [$desde,$hasta], 'ss');
    }

    public function porMes(string $desde, string $hasta): array {
        $sql = "SELECT YEAR(fecha) AS anio, MONTH(fecha) AS mes,
                       SUM(venta_neta) AS venta_neta, SUM(costo) AS costo,
                       SUM(utilidad) AS utilidad,
                       CASE WHEN SUM(venta_neta)=0 THEN 0 ELSE SUM(utilidad)/SUM(venta_neta) END AS margen
                FROM vw_ganancias_detalle
                WHERE fecha BETWEEN ? AND ?
                GROUP BY YEAR(fecha), MONTH(fecha)
                ORDER BY anio, mes";
        return $this->qAll($sql, [$desde,$hasta], 'ss');
    }

    public function topProductos(string $desde, string $hasta, int $lim=10): array {
        $sql = "SELECT idProducto, producto,
                       SUM(venta_neta) AS venta_neta, SUM(costo) AS costo,
                       SUM(utilidad) AS utilidad,
                       CASE WHEN SUM(venta_neta)=0 THEN 0 ELSE SUM(utilidad)/SUM(venta_neta) END AS margen
                FROM vw_ganancias_detalle
                WHERE fecha BETWEEN ? AND ?
                GROUP BY idProducto, producto
                ORDER BY utilidad DESC
                LIMIT ?";
        // ojo: bind_param no acepta directamente LIMIT como 'i' si concatenas; aquí sí lo pasamos como param entero
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('ssi', $desde, $hasta, $lim);
        $stmt->execute();
        $res = $stmt->get_result();
        $data = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
        return $data;
    }

    public function porVentaRango(string $desde, string $hasta): array {
  $sql = "SELECT idVenta, fecha, venta_neta, costo_total, utilidad_total, margen
          FROM vw_ventas_resumen
          WHERE fecha BETWEEN ? AND ?
          ORDER BY fecha, idVenta";
  return $this->qAll($sql, [$desde,$hasta], 'ss');
}

public function porVentaDia(string $fecha): array {
  $sql = "SELECT idVenta, fecha, venta_neta, costo_total, utilidad_total, margen
          FROM vw_ventas_resumen
          WHERE fecha = ?
          ORDER BY idVenta";
  return $this->qAll($sql, [$fecha], 's');
}

}
