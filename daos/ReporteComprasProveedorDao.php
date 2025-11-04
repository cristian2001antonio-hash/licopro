<?php
class ReporteComprasProveedorDao {
  private mysqli $db;
  public function __construct(mysqli $db){ $this->db = $db; }

  /** Resumen por proveedor (entre start/end incluidos). */
  public function resumenProveedor(?string $start, ?string $end): array {
    $w = "1=1";
    $p = [];
    $t = "";
    if ($start) { $w .= " AND c.fechaCompra >= CONCAT(?, ' 00:00:00')"; $p[]=$start; $t.="s"; }
    if ($end)   { $w .= " AND c.fechaCompra <= CONCAT(?, ' 23:59:59')"; $p[]=$end;   $t.="s"; }

    $sql = "
      SELECT
        pr.idProveedor,
        pr.nombre AS proveedor,
        pr.telefono,
        pr.correo,
        pr.estado,
        COUNT(DISTINCT c.idCompra)       AS facturas,
        IFNULL(SUM(dc.cantidad),0)       AS items,
        IFNULL(SUM(c.totalCompra),0)     AS total_compra,
        DATE(MAX(c.fechaCompra))         AS ultima_compra
      FROM proveedor pr
      LEFT JOIN compra c         ON c.idProveedor = pr.idProveedor
      LEFT JOIN detallecompra dc ON dc.idCompra   = c.idCompra
      WHERE $w
      GROUP BY pr.idProveedor, pr.nombre, pr.telefono, pr.correo, pr.estado
      ORDER BY total_compra DESC, proveedor ASC
    ";
    $stmt = $this->db->prepare($sql);
    if(!$stmt){ throw new Exception("SQL: ".$this->db->error); }
    if($t) $stmt->bind_param($t, ...$p);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $data;
  }

  /** Detalle de compras de un proveedor (para el "+" de la fila). */
  public function detalleProveedor(int $idProveedor, ?string $start, ?string $end): array {
    $w = "c.idProveedor = ?";
    $p = [$idProveedor];
    $t = "i";
    if ($start) { $w .= " AND c.fechaCompra >= CONCAT(?, ' 00:00:00')"; $p[]=$start; $t.="s"; }
    if ($end)   { $w .= " AND c.fechaCompra <= CONCAT(?, ' 23:59:59')"; $p[]=$end;   $t.="s"; }

    $sql = "
      SELECT
        c.idCompra,
        DATE(c.fechaCompra) AS fecha,
        c.totalCompra       AS factura_total,
        IFNULL(SUM(dc.cantidad),0) AS items,
        GROUP_CONCAT(DISTINCT p.nombre ORDER BY p.nombre SEPARATOR ', ') AS productos
      FROM compra c
      LEFT JOIN detallecompra dc ON dc.idCompra   = c.idCompra
      LEFT JOIN producto      p  ON p.idProducto  = dc.idProducto
      WHERE $w
      GROUP BY c.idCompra, c.fechaCompra, c.totalCompra
      ORDER BY c.fechaCompra DESC
    ";
    $stmt = $this->db->prepare($sql);
    if(!$stmt){ throw new Exception("SQL: ".$this->db->error); }
    $stmt->bind_param($t, ...$p);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $data;
  }
}
