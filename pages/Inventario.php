<?php
// pages/Inventario.php
@session_start();
ob_start();
require_once __DIR__ . '/../assets/config/auth.php';
require_once __DIR__ . '/../models/utils.php';

$title = 'Inventario';

/* Formato absoluto dd/mm/yyyy HH:ii:ss con fallback seguro */
$fmtFechaHora = function ($s): string {
  $s = trim((string)$s);
  if ($s === '') return '-';
  try {
    $dt = new DateTime($s);
    return $dt->format('d/m/Y H:i:s');
  } catch (Throwable $e) {
    $ts = strtotime($s);
    return $ts ? date('d/m/Y H:i:s', $ts) : htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
  }
};
?>

<script>
  window.APP_ROLE = "<?= htmlspecialchars(current_role()) ?>";
</script>

<style>
  /* Centrar texto de encabezados en las tablas de Inventario y Kardex */
  #tablaInventario thead th,
  #tablaKardex thead th {
    text-align: center !important;
    vertical-align: middle !important;
  }
  /* Hacer el Kardex más ancho sin afectar otros modales */
  #modalKardex .modal-dialog{
    max-width: 95vw;   /* antes ~1140px con modal-xl */
    width: 95vw;       /* ocupa 95% del viewport */
  }
  /* (Opcional) si la tabla es alta, que tenga scroll interno */
  #modalKardex .modal-dialog.modal-dialog-scrollable .modal-body{
    max-height: calc(100vh - 12rem);
    overflow: auto;
  }
</style>

<div class="container-fluid px-4">
  <h1 class="mt-4">Inventario</h1>

  <?php if (!empty($_SESSION['flash_success'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      <?= htmlspecialchars($_SESSION['flash_success']); unset($_SESSION['flash_success']); ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>
  <?php if (!empty($_SESSION['flash_error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
      <?= htmlspecialchars($_SESSION['flash_error']); unset($_SESSION['flash_error']); ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <!-- KPIs -->
  <div class="row mb-3">
    <div class="col-md-3">
      <div class="card border-left-primary shadow h-100 py-2">
        <div class="card-body">
          <div class="text-xs fw-bold text-primary text-uppercase mb-1">Valor total compra</div>
          <div class="h5 mb-0 fw-bold text-gray-800">$<?= number_format((float)($totalCompra ?? 0), 2) ?></div>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card border-left-success shadow h-100 py-2">
        <div class="card-body">
          <div class="text-xs fw-bold text-success text-uppercase mb-1">Valor total venta</div>
          <div class="h5 mb-0 fw-bold text-gray-800">$<?= number_format((float)($totalVenta ?? 0), 2) ?></div>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card border-left-warning shadow h-100 py-2">
        <div class="card-body">
          <div class="text-xs fw-bold text-warning text-uppercase mb-1">Ganancia</div>
          <div class="h5 mb-0 fw-bold text-gray-800">
            $<?= number_format((float)($gananciaDinero ?? 0), 2) ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Tabla -->
  <div class="card shadow mb-4">
    <div class="card-header py-3 d-flex align-items-center justify-content-between">
      <h6 class="m-0 fw-bold text-primary">Listado de Inventario</h6>
    </div>
    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-bordered align-middle" id="tablaInventario" width="100%">
          <thead class="table-light">
            <tr>
              <th>#</th>
              <th>Producto</th>
              <th>Precio Promedio De Compra</th>
              <th>Precio Venta</th>
              <th>Stock</th>
              <th>Valor Compra</th>
              <th>Valor Venta</th>
              <th>% Margen</th>
              <th>Última Actualización</th>
              <th>Acciones</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!empty($rows)): $i = 1; foreach ($rows as $r):
              $idInv        = (int)($r['idInventario'] ?? 0);
              $cant         = (int)($r['cantidadDisponible'] ?? 0);
              $pCompra      = (float)($r['precioCompra'] ?? 0);
              $pVenta       = (float)($r['precioVenta'] ?? 0);
              $valorCompra  = $cant * $pCompra;
              $valorVenta   = $cant * $pVenta;
              $margen       = $pCompra > 0 ? (($pVenta - $pCompra) / $pCompra) * 100 : 0;

              // Fecha/colores/orden
              $fechaIso = $r['ultimaActualizacion'] ?? '';
              $relativa = time_elapsed_string($fechaIso);
              $color    = 'text-muted';
              if ($fechaIso) {
                $diffDays = (new DateTime())->diff(new DateTime($fechaIso))->days;
                if     ($diffDays <= 1) $color = 'text-success';
                elseif ($diffDays <= 3) $color = 'text-warning';
                else                    $color = 'text-danger';
              }
              $tsOrder = 0;
              if ($fechaIso) { try { $tsOrder = (new DateTime($fechaIso))->getTimestamp(); } catch(Throwable $e) { $tsOrder = 0; } }
              $abs = $fmtFechaHora($fechaIso); // dd/mm/yyyy HH:ii:ss
            ?>
            <tr>
              <td><?= $i++ ?></td>
              <td><?= htmlspecialchars($r['productoNombre'] ?? '') ?></td>
              <td>$<?= number_format($pCompra, 2) ?></td>
              <td>$<?= number_format($pVenta, 2) ?></td>
              <td><?= $cant ?></td>
              <td>$<?= number_format($valorCompra, 2) ?></td>
              <td>$<?= number_format($valorVenta, 2) ?></td>
              <td><?= number_format($margen, 2) ?>%</td>

              <!-- Muestra fecha+hora; mantiene color, title relativo y data-order -->
              <td
                class="text-nowrap <?= $color ?>"
                title="<?= htmlspecialchars($relativa) ?>"
                data-order="<?= (int)$tsOrder ?>"
              >
                <?= htmlspecialchars($abs) ?>
              </td>

              <td class="text-center">
                <button
                  type="button"
                  class="btn btn-info btn-icon px-2 py-1 btn-ver-kardex"
                  title="Ver kardex"
                  data-idproducto="<?= (int)($r['idProducto'] ?? 0) ?>"
                  data-nombre="<?= htmlspecialchars($r['productoNombre'] ?? '') ?>"
                  data-bs-toggle="modal"
                  data-bs-target="#modalKardex"
                >
                  <i class="fas fa-eye" aria-hidden="true"></i>
                </button>
              </td>
            </tr>
            <?php endforeach; else: ?>
              <tr><td colspan="10" class="text-center text-muted">Sin registros</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- MODAL: Editar precio de compra -->
<div class="modal fade" id="modalPrecioCompra" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form method="post" action="index.php?controller=inventario&action=updateCompra" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-pen me-2"></i>Actualizar precio de compra</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="idInventario" id="inpIdInventario">
        <div class="mb-3">
          <label class="form-label">Precio de compra</label>
          <input type="number" step="0.01" min="0" name="precioCompra" id="inpPrecioCompra" class="form-control" required>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button class="btn btn-primary"><i class="fas fa-save me-1"></i>Guardar</button>
      </div>
    </form>
  </div>
</div>

<!-- MODAL: Kardex -->
<div class="modal fade" id="modalKardex" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">
          <i class="fas fa-eye me-2"></i> Kardex - <span id="mkNombreProd"></span>
          <div class="form-text">¡El Costo de Compra y el Precio de Venta es por Unidad!</div>
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="table-responsive">
          <table id="tablaKardex" class="table table-striped table-bordered align-middle" width="100%">
            <thead class="table-light">
              <tr>
                <th>Fecha</th>
                <th>Tipo</th>
                <th>Referencia</th>
                <th>Entrada</th>
                <th>Salida</th>
                <th>Existencia</th>
                <th>Costo De Compra</th>
                <th>Precio De Venta</th>
                <th>Costo Promedio De Compra</th>
                <th>Subtotal</th>   <!-- NUEVO -->
                <th>Ganancias</th>   <!-- NUEVO -->
                <th>Comentario</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td colspan="12" class="text-center text-muted">Seleccione un producto…</td>
              </tr>
            </tbody>
            <tfoot>
              <tr>
                <td colspan="3" class="fw-bold">Totales (según filtro)</td>
                <td class="text-end" id="tfEnt">0</td>
                <td class="text-end" id="tfSal">0</td>
                <td class="text-end" id="tfExi">0</td>
                <td></td> <!-- C. Compra unitario -->
                <td></td> <!-- P. Venta unitario -->
                <td class="text-end" id="tfProm">0</td>  <!-- último costo promedio visible -->
                <td class="text-end" id="tfSub">$0.00</td>  <!-- NUEVO: total Subtotal -->
                <td class="text-end" id="tfUtil">$0.00</td> <!-- NUEVO: total Utilidad -->
                <td></td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
      </div>
    </div>
  </div>
</div>

<?php
$useJqueryDataTables = true;
$pageScripts = '<script src="assets/js/Inventario.js"></script>';
$content = ob_get_clean();
require __DIR__ . '/../elements/sbadmin_layout.php';
