<?php
class InventarioModel {
  /** @var mysqli */
  public $db;

  public function __construct($cnx){
    $this->db = $cnx; // objeto mysqli
  }

  /** Lista inventario (precioPromedio como precioCompra) */
  public function listar(){
    $sql = "SELECT 
              i.idInventario,
              i.idProducto,
              i.cantidadDisponible,
              i.stockMinimo,
              i.precioPromedio AS precioCompra,
              i.ultimaActualizacion,
              p.nombre AS productoNombre,
              p.precioVenta
            FROM inventario i
            JOIN producto p ON p.idProducto = i.idProducto
            ORDER BY i.ultimaActualizacion DESC, i.idInventario DESC";
    $rs = $this->db->query($sql);
    if (!$rs) return [];
    $rows = $rs->fetch_all(MYSQLI_ASSOC);
    $rs->free();
    return $rows;
  }

  /** Actualiza directamente el precioPromedio (precio de compra) */
  public function updatePrecioCompra(int $idInventario, float $precio): bool {
    $sql = "UPDATE inventario 
            SET precioPromedio = ?, ultimaActualizacion = NOW()
            WHERE idInventario = ?";
    $st = $this->db->prepare($sql);
    $st->bind_param("di", $precio, $idInventario);
    $ok = $st->execute();
    $st->close();
    return $ok;
  }

  /**
   * Aplica una compra al inventario con promedio ponderado.
   * Sube stock y recalcula precioPromedio = costo promedio.
   */
  public function aplicarCompra(int $idProducto, int $cantidad, float $costoUnitario): bool {
    if ($cantidad <= 0) return false;

    // Buscar inventario existente
    $sqlSel = "SELECT idInventario, cantidadDisponible, precioPromedio
               FROM inventario WHERE idProducto = ?";
    $st = $this->db->prepare($sqlSel);
    $st->bind_param("i", $idProducto);
    if (!$st->execute()) { $st->close(); return false; }
    $res = $st->get_result();
    $row = $res->fetch_assoc();
    $st->close();

    $now = date('Y-m-d H:i:s');

    if ($row) {
      $idInv      = (int)$row['idInventario'];
      $cantActual = (int)$row['cantidadDisponible'];
      $promActual = (float)$row['precioPromedio'];
      $nuevoStock = $cantActual + $cantidad;

      $nuevoProm = ($cantActual <= 0)
        ? $costoUnitario
        : ( ($cantActual * $promActual) + ($cantidad * $costoUnitario) ) / $nuevoStock;

      $nuevoProm = round($nuevoProm, 2);

      $sqlUpd = "UPDATE inventario
                 SET cantidadDisponible = ?, precioPromedio = ?, ultimaActualizacion = ?
                 WHERE idInventario = ?";
      $st2 = $this->db->prepare($sqlUpd);
      $st2->bind_param("idsi", $nuevoStock, $nuevoProm, $now, $idInv);
      $ok = $st2->execute();
      $st2->close();
      return $ok;
    } else {
      // Crear inventario si no existe
      $stockMin = 0;
      $sqlIns = "INSERT INTO inventario
                 (idProducto, cantidadDisponible, stockMinimo, precioPromedio, ultimaActualizacion)
                 VALUES (?, ?, ?, ?, ?)";
      $st3 = $this->db->prepare($sqlIns);
      $st3->bind_param("iiids", $idProducto, $cantidad, $stockMin, $costoUnitario, $now);
      $ok = $st3->execute();
      $st3->close();
      return $ok;
    }
  }
}
