<?php
// pages/Venta.php
@session_start();
ob_start();
require_once __DIR__ . '/../assets/config/auth.php';
$title = 'Ventas';

/* Helper para formatear fechas (igual que en Compras)
   - Entrada: 'YYYY-mm-dd' o 'YYYY-mm-dd HH:ii:ss'
   - Salida:  'dd/mm/YYYY' (solo fecha) o 'dd/mm/YYYY HH:ii:ss' si $soloFecha=false
*/
$fmtFecha = function ($s, bool $soloFecha = true): string {
  $s = trim((string)$s);
  if ($s === '') return '-';
  try {
    $dt = new DateTime($s);
    return $dt->format($soloFecha ? 'd/m/Y' : 'd/m/Y H:i:s');
  } catch (Throwable $e) {
    $ts = strtotime($s);
    return $ts ? date($soloFecha ? 'd/m/Y' : 'd/m/Y H:i:s', $ts) : htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
  }
};

/* ===============================================
   $productos y $ventas vienen desde el controlador
   - $productos: arreglo con (idProducto, nombre, precioVenta, estado, ...)
   =============================================== */
$productos = $productos ?? [];
$ventas    = $ventas ?? [];

// Solo Activos para el datalist
$prodActivos = array_values(array_filter($productos, function($p){
  return isset($p['estado']) && $p['estado'] === 'Activo';
}));

// Mapa de estados de todos los productos (id => estado)
$mapEstados = [];
foreach ($productos as $p) {
  $id = (int)($p['idProducto'] ?? 0);
  if ($id > 0) $mapEstados[$id] = (string)($p['estado'] ?? '');
}

/* ====== NEW: obtener stock desde inventario y exponerlo a JS ====== */
$ids = array_values(array_unique(array_map(static fn($p) => (int)($p['idProducto'] ?? 0), $productos)));
$ids = array_values(array_filter($ids));
$stockMap = [];
if (!empty($ids)) {
  // Usa la conexión global (mysqli) si existe
  global $conexion;
  if (isset($conexion) && $conexion instanceof mysqli) {
    // Construimos IN con enteros sanos del servidor
    $in = implode(',', array_map('intval', $ids));
    $sqlS = "SELECT idProducto, COALESCE(cantidadDisponible,0) AS cantidadDisponible
               FROM inventario
              WHERE idProducto IN ($in)";
    if ($rsS = $conexion->query($sqlS)) {
      while ($r = $rsS->fetch_assoc()) {
        $stockMap[(int)$r['idProducto']] = (int)$r['cantidadDisponible'];
      }
    }
  }
  // Para los que no tengan fila en inventario, default 0
  foreach ($ids as $idp) {
    if (!isset($stockMap[$idp])) $stockMap[$idp] = 0;
  }
}
?>
<script>window.APP_ROLE = "<?= htmlspecialchars(current_role()) ?>";</script>

<style>
  .text-center { text-align: center !important; }
  .text-end    { text-align: right !important; }
  #ventaTotal  { font-weight: 700; }
  .tabular-nums { font-variant-numeric: tabular-nums; }
  #tblVenta { table-layout: fixed; }
  #tblVenta col.col-id     { width: 80px; }
  #tblVenta col.col-prod   { width: auto; }
  #tblVenta col.col-cant   { width: 130px; }
  #tblVenta col.col-precio { width: 140px; }
  #tblVenta col.col-sub    { width: 160px; }
  #tblVenta col.col-acc    { width: 60px; }
  .qty { max-width: 90px; text-align: center; margin: 0 auto; }
  .cell-prod > span { display: inline-block; max-width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; vertical-align: bottom; }
  #tblVenta td, #tblVenta th { vertical-align: middle; }
  #tblVenta thead th, #tblVenta tfoot th { white-space: nowrap; }
</style>

<div class="container-fluid px-4">
  <h1 class="mt-4">Ventas</h1>

  <?php if (!empty($_SESSION['flash_success'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      <?= htmlspecialchars($_SESSION['flash_success']) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['flash_success']); ?>
  <?php endif; ?>
  <?php if (!empty($_SESSION['flash_error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
      <?= htmlspecialchars($_SESSION['flash_error']) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['flash_error']); ?>
  <?php endif; ?>

  <!-- NUEVA VENTA -->
  <div class="card mb-4">
    <div class="card-header bg-light">
      <i class="fas fa-cart-shopping me-2"></i>Nueva Venta
    </div>
    <div class="card-body">
      <form id="formVenta" method="post" action="index.php?controller=venta&action=store">
        <div class="row g-3">
          <div class="col-md-8">
            <label class="form-label">Producto</label>
            <input list="dlProdV" id="v_inpProducto" class="form-control" placeholder="Escribe nombre o #ID" autocomplete="off">

            <!-- Datalist SOLO con productos Activos -->
            <datalist id="dlProdV">
              <?php if (!empty($prodActivos)): ?>
                <?php foreach ($prodActivos as $pr): ?>
                  <option
                    value="#<?= (int)$pr['idProducto'] ?> - <?= htmlspecialchars($pr['nombre']) ?>"
                    data-id="<?= (int)$pr['idProducto'] ?>"
                    data-precio="<?= number_format((float)$pr['precioVenta'], 2, '.', '') ?>"
                    data-stock="<?= (int)($stockMap[(int)$pr['idProducto']] ?? 0) ?>"
                  ></option>
                <?php endforeach; ?>
              <?php endif; ?>
            </datalist>

            <!-- Mapas globales para JS -->
            <script>
              window.PROD_ESTADO = <?= json_encode($mapEstados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
              window.PROD_STOCK  = <?= json_encode($stockMap,   JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
            </script>
          </div>

          <div class="col-md-2">
            <label class="form-label">Cantidad</label>
            <input type="number" id="v_inpCantidad" class="form-control" value="1" min="1">
          </div>

          <div class="col-md-2 d-flex align-items-end">
            <button type="button" id="v_btnAgregar" class="btn btn-primary w-100">
              <i class="fas fa-plus me-1"></i>Agregar
            </button>
          </div>
        </div>

        <hr>

        <div class="table-responsive">
          <table class="table table-sm align-middle" id="tblVenta">
            <colgroup>
              <col class="col-id">
              <col class="col-prod">
              <col class="col-cant">
              <col class="col-precio">
              <col class="col-sub">
              <col class="col-acc">
            </colgroup>
            <thead class="table-light">
              <tr>
                <th class="text-center">ID</th>
                <th>Producto</th>
                <th class="text-center">Cant.</th>
                <th class="text-end">P. Venta</th>
                <th class="text-end">Subtotal</th>
                <th></th>
              </tr>
            </thead>
            <tbody></tbody>
            <tfoot class="table-light">
              <tr>
                <th colspan="4" class="text-end">Total</th>
                <th id="ventaTotal" class="text-end tabular-nums">0.00</th>
                <th></th>
              </tr>
            </tfoot>
          </table>
        </div>

        <input type="hidden" name="items_json" id="v_items_json" value="[]">

        <div class="text-end">
          <button class="btn btn-success">
            <i class="fas fa-cash-register me-1"></i>Guardar venta
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- VENTAS RECIENTES -->
  <div class="card">
    <div class="card-header bg-light">
      <i class="fas fa-clock-rotate-left me-2"></i>Ventas recientes
    </div>
    <div class="card-body table-responsive">
      <table class="table table-striped align-middle" id="tblVentasRec">
        <colgroup>
          <col class="col-id">
          <col class="col-fecha">
          <col class="col-user">
          <col class="col-total">
          <col class="col-acc">
        </colgroup>
        <thead class="table-light">
          <tr>
            <th class="text-center">#</th>
            <th class="nowrap">Fecha</th>
            <th>Usuario</th>
            <th class="text-end">Total</th>
            <th class="text-center">Acciones</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($ventas)): ?>
            <?php foreach ($ventas as $v): ?>
              <tr>
                <td class="text-center tabular-nums"><?= (int)$v['idVenta'] ?></td>
                <!-- Fecha con hora: dd/mm/YYYY HH:ii:ss -->
                <td class="nowrap"><?= $fmtFecha($v['fechaVenta'], false) ?></td>
                <td><?= htmlspecialchars($v['usuNombre'] . ' ' . $v['usuApellido']) ?></td>
                <td class="text-end tabular-nums">$<?= number_format((float)$v['totalVenta'], 2) ?></td>
                <td class="text-center">
                  <div class="d-inline-flex justify-content-center align-items-center gap-2">
                    <!-- Ver detalle -->
                    <button type="button"
                            class="btn btn-info btn-icon"
                            title="Ver detalle de la venta"
                            onclick="verDetalleVenta(<?= (int)$v['idVenta'] ?>)">
                      <i class="fas fa-eye"></i>
                    </button>
                    <!-- Imprimir factura -->
                    <a class="btn btn-warning btn-icon"
                       href="reports/factura.php?idVenta=<?= (int)$v['idVenta'] ?>"
                       target="_blank" rel="noopener"
                       title="Imprimir factura">
                      <i class="fas fa-file-invoice"></i>
                    </a>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr><td colspan="5" class="text-muted text-center">No hay ventas registradas.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- MODAL: Detalle de Venta -->
<div class="modal fade" id="modalDetalleVenta" tabindex="-1" aria-labelledby="modalDetalleVentaLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-light">
        <h5 class="modal-title d-flex align-items-center gap-2" id="modalDetalleVentaLabel">
          <i class="fas fa-file-invoice"></i>
          <span>Detalle de Venta</span>
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body">
        <div id="detalleVentaContent">
          <p class="text-muted text-center mb-0">Cargando...</p>
        </div>
      </div>
      <div class="modal-footer bg-light">
        <button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cerrar</button>
      </div>
    </div>
  </div>
</div>
<?php
$pageScripts = '<script src="assets/js/Venta.js"></script>';
$content = ob_get_clean();
require __DIR__ . '/../elements/sbadmin_layout.php';
