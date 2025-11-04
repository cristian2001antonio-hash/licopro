<?php
// daos/DAOInventario.php
@session_start();
require_once __DIR__ . "/../models/InventarioModel.php";
require_once __DIR__ . "/../assets/config/auth.php";       // si usas require_can(...)
require_once __DIR__ . "/../models/ModelBitacora.php";     // insertarBitacora()

class DAOInventario {
  private $model;

  public function __construct($cnx){
    $this->model = new InventarioModel($cnx);
  }

  /** Página principal */
  public function index(){
    $rows = $this->model->listar() ?: [];

    $totalCompra = 0.0;
    $totalVenta  = 0.0;

    foreach ($rows as $r){
      $cant    = (int)($r['cantidadDisponible'] ?? 0);
      $pCompra = (float)($r['precioCompra'] ?? 0);
      $pVenta  = (float)($r['precioVenta']  ?? 0);

      $totalCompra += $cant * $pCompra;
      $totalVenta  += $cant * $pVenta;
    }

    $gananciaDinero = $totalVenta - $totalCompra;

    require __DIR__ . "/../pages/Inventario.php";
  }

  /** Update desde el modal (precio de compra) */
  public function updatePrecioCompra(int $idInventario, float $precio){

    // Capturamos el “antes” SOLO para auditar (no interfiere con el model)
    $precioAntes = $this->getPrecioActual($idInventario);
    
    $err = null;
    $ok  = $this->model->updatePrecioCompra($idInventario, $precio, $err);

   if ($ok) {
      // Precio “después” para auditar (si sigue existiendo la columna)
      $precioDespues = $this->getPrecioActual($idInventario);

      $antes = ($precioAntes   !== null) ? number_format($precioAntes,   2) : 'N/D';
      $desp  = ($precioDespues !== null) ? number_format($precioDespues, 2) : number_format($precio, 2);

      insertarBitacora(
        self::uId(),
        'UPDATE',
        "Actualizó precio de compra en inventario #{$idInventario} ({$antes} → {$desp})",
        'Inventario'
      );
    }
    return [$ok, $err];
  }

  /**
   * Kardex por producto devolviendo precios UNITARIOS reales de la transacción:
   *  - cCompra: precio unitario del detalle de COMPRA (si existe)
   *  - pVenta : precio unitario del detalle de VENTA  (si existe)
   *  Fallbacks seguros si no existen tablas/columnas de detalle.
   */
  public function kardex(int $idProducto): array {
    if ($idProducto <= 0) return [];

    $db = $this->model->db; // mysqli
    $db->set_charset('utf8mb4');

    // ---------- Descubrimiento dinámico de nombres ----------
    $tableExists = function(string $name) use ($db): bool {
      $name = $db->real_escape_string($name);
      $q = $db->query("SHOW TABLES LIKE '{$name}'");
      return $q && $q->num_rows > 0;
    };
    $colExists = function(string $table, string $col) use ($db): bool {
      $table = $db->real_escape_string($table);
      $col   = $db->real_escape_string($col);
      $q = $db->query("SHOW COLUMNS FROM `{$table}` LIKE '{$col}'");
      return $q && $q->num_rows > 0;
    };
    $pickFirstCol = function(string $table, array $candidates) use ($colExists){
      foreach ($candidates as $c) if ($colExists($table,$c)) return $c;
      return null;
    };

    // posibles nombres de tablas en distintos proyectos
    $ventaDetCandidates  = ['detalle_venta','venta_detalle','ventas_detalle','detalleventas','detalleventa'];
    $compraDetCandidates = ['detalle_compra','compra_detalle','compras_detalle','detallecompras','detallecompra'];

    $ventaDetTbl = null;
    foreach ($ventaDetCandidates as $t) { if ($tableExists($t)) { $ventaDetTbl = $t; break; } }

    $compraDetTbl = null;
    foreach ($compraDetCandidates as $t) { if ($tableExists($t)) { $compraDetTbl = $t; break; } }

    // columnas típicas en detalles
    $vdPrecio   = $ventaDetTbl  ? $pickFirstCol($ventaDetTbl,  ['precioVenta','precio_unitario','precioUnitario','precio_venta','precio']) : null;
    $vdIdVenta  = $ventaDetTbl  ? $pickFirstCol($ventaDetTbl,  ['idVenta','venta_id','id_venta']) : null;
    $vdIdProd   = $ventaDetTbl  ? $pickFirstCol($ventaDetTbl,  ['idProducto','producto_id','id_producto']) : null;

    $cdPrecio   = $compraDetTbl ? $pickFirstCol($compraDetTbl, ['precioCompra','precio_compra','precio_unitario','precioUnitario','precio']) : null;
    $cdIdCompra = $compraDetTbl ? $pickFirstCol($compraDetTbl, ['idCompra','compra_id','id_compra']) : null;
    $cdIdProd   = $compraDetTbl ? $pickFirstCol($compraDetTbl, ['idProducto','producto_id','id_producto']) : null;

    // Subconsultas opcionales (si falta algo => NULL / fallback)
    $subPVenta = 'NULL';
    if ($ventaDetTbl && $vdPrecio && $vdIdVenta && $vdIdProd) {
      $subPVenta =
        "(SELECT dv.`{$vdPrecio}` FROM `{$ventaDetTbl}` dv
          WHERE dv.`{$vdIdVenta}` = k.idReferencia
            AND dv.`{$vdIdProd}`   = k.idProducto
          LIMIT 1)";
    }

    // Por seguridad, si falta el detalle de compra, usamos el costoUnitario del kardex
    $subCCompra = "CASE WHEN k.tipo='COMPRA' THEN k.costoUnitario ELSE NULL END";
    if ($compraDetTbl && $cdPrecio && $cdIdCompra && $cdIdProd) {
      $subCCompra =
        "(CASE WHEN k.tipo='COMPRA' THEN
           (SELECT dc.`{$cdPrecio}` FROM `{$compraDetTbl}` dc
             WHERE dc.`{$cdIdCompra}` = k.idReferencia
               AND dc.`{$cdIdProd}`    = k.idProducto
             LIMIT 1)
         ELSE NULL END)";
    }

    // Consulta principal
    $sql = "
      SELECT
        k.idKardex,
        k.idProducto,
        k.tipo,
        k.idReferencia,
        k.fecha,
        k.entrada,
        k.salida,
        k.existencia,
        k.costoUnitario,         -- crudo del kardex (compatibilidad)
        {$subCCompra} AS cCompra,
        {$subPVenta}  AS pVenta,
        k.costoPromedio,
        k.comentario
      FROM kardex k
      WHERE k.idProducto = ?
      ORDER BY k.idKardex DESC
    ";

    $st = $db->prepare($sql);
    if (!$st) {
      // Si la preparación falla, no tiramos 500 hacia el front
      return [];
    }
    $st->bind_param('i', $idProducto);
    $st->execute();
    $rs = $st->get_result();

    $rows = [];
    if ($rs) {
      while ($r = $rs->fetch_assoc()) {
        $rows[] = [
          'idKardex'       => (int)($r['idKardex'] ?? 0),
          'idProducto'     => (int)($r['idProducto'] ?? 0),
          'tipo'           => (string)($r['tipo'] ?? ''),
          'idReferencia'   => (int)($r['idReferencia'] ?? 0),
          'fecha'          => (string)($r['fecha'] ?? ''),
          'entrada'        => (float)($r['entrada'] ?? 0),
          'salida'         => (float)($r['salida'] ?? 0),
          'existencia'     => (float)($r['existencia'] ?? 0),
          'costoUnitario'  => isset($r['costoUnitario']) ? (float)$r['costoUnitario'] : 0.0, // raw kardex
          'cCompra'        => isset($r['cCompra']) ? (float)$r['cCompra'] : null,              // precio compra real
          'pVenta'         => isset($r['pVenta']) ? (float)$r['pVenta'] : null,                // precio venta real
          'costoPromedio'  => (float)($r['costoPromedio'] ?? 0),
          'comentario'     => (string)($r['comentario'] ?? ''),
        ];
      }
      $rs->free();
    }
    $st->close();

    return $rows;
  }
}
