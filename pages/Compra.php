<?php
// pages/Compra.php
@session_start();
ob_start();
require_once __DIR__ . '/../assets/config/auth.php';
$title = 'Compras';

/* Helper para formatear fechas */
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
?>
<script>window.APP_ROLE = "<?= htmlspecialchars(current_role()) ?>";</script>

<div class="container-fluid px-4">
  <h1 class="mt-4">Compras</h1>

  <?php if (!empty($_SESSION['flash_success'])): ?>
    <div class="alert alert-success">
      <?= htmlspecialchars($_SESSION['flash_success']); unset($_SESSION['flash_success']); ?>
    </div>
  <?php endif; ?>
  <?php if (!empty($_SESSION['flash_error'])): ?>
    <div class="alert alert-danger">
      <?= htmlspecialchars($_SESSION['flash_error']); unset($_SESSION['flash_error']); ?>
    </div>
  <?php endif; ?>

  <div class="card mb-4">
    <div class="card-header">
      <i class="fas fa-file-invoice-dollar me-2"></i>Nueva Compra
    </div>
    <div class="card-body">
      <form id="formCompra" method="post" action="index.php?controller=compra&action=store" autocomplete="off">
        <!-- Mapa para actualizar PVP (lo llena Compra.js) -->
        <input type="hidden" id="update_pv_json" name="update_pv_json" value="{}">

        <div class="row g-3 align-items-end">
          <!-- Proveedor -->
          <div class="col-md-4">
            <label class="form-label">Proveedor</label>
            <select name="idProveedor" id="idProveedor" class="form-select" required>
              <option value="">-- Seleccione --</option>
              <?php foreach ($proveedores as $pv): ?>
                <option value="<?= (int)$pv['idProveedor'] ?>"><?= htmlspecialchars($pv['nombre']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <!-- Categoría (filtro) -->
          <div class="col-md-3">
            <label class="form-label">Categoría</label>
            <select id="filtroCategoria" class="form-select">
              <option value="">-- Todas --</option>
              <?php foreach ($categorias as $cat): ?>
                <option value="<?= (int)$cat['idCategoria'] ?>"><?= htmlspecialchars($cat['nombre']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <!-- Producto + crear nuevo -->
          <div class="col-md-5">
            <label class="form-label">Producto</label>
            <div class="input-group">
              <input list="dlProductos" id="inpProducto" class="form-control" placeholder="Escribe #ID o nombre" autocomplete="off">
              <datalist id="dlProductos">
                <?php foreach ($productos as $pr): ?>
                  <?php
                    $idP   = (int)($pr['idProducto'] ?? 0);
                    $nom   = (string)($pr['nombre'] ?? '');
                    $idCat = (int)($pr['idCategoria'] ?? 0);
                    $pvta  = number_format((float)($pr['precioVenta'] ?? 0), 2, '.', '');
                    // Acepta varias claves de fecha base
                    $venceBase = '';
                    if (isset($pr['venceBase']))            $venceBase = (string)$pr['venceBase'];
                    elseif (isset($pr['fechaVencimiento'])) $venceBase = (string)$pr['fechaVencimiento'];
                    elseif (isset($pr['fechaVence']))       $venceBase = (string)$pr['fechaVence'];
                    $fv     = ($venceBase !== '') ? '1' : '0';
                    $estado = (string)($pr['estado'] ?? 'Activo');
                  ?>
                  <option
                    value="#<?= $idP ?> - <?= htmlspecialchars($nom) ?>"
                    data-id="<?= $idP ?>"
                    data-cat="<?= $idCat ?>"
                    data-precio="<?= $pvta ?>"
                    data-fv="<?= $fv ?>"
                    data-vencebase="<?= htmlspecialchars($venceBase, ENT_QUOTES) ?>"
                    data-estado="<?= htmlspecialchars($estado, ENT_QUOTES) ?>"
                  ></option>
                <?php endforeach; ?>
              </datalist>
              <button
                type="button"
                id="btnNuevoProducto"
                class="btn btn-outline-primary"
                title="Nuevo producto"
                data-bs-toggle="modal"
                data-bs-target="#modalNuevoProd">
                <i class="fas fa-plus"></i>
              </button>
            </div>
            <div class="form-text" id="ayudaFV" hidden>
              Este producto maneja vencimiento; indica la fecha del lote.
            </div>
          </div>

          <!-- Cantidad -->
          <div class="col-md-2">
            <label class="form-label">Cantidad</label>
            <input type="number" id="inpCantidad" class="form-control" value="1" min="1" autocomplete="off">
          </div>

          <!-- Precio compra -->
          <div class="col-md-2">
            <label class="form-label">Precio compra</label>
            <input type="number" id="inpPrecio" class="form-control" value="1" min="0.01" step="0.01" autocomplete="off">
          </div>

          <!-- Vence (lote) -->
          <div class="col-md-3" id="wrapVenceMain" hidden>
            <label class="form-label">Vence (lote)</label>
            <input type="date" id="inpVence" class="form-control">
          </div>

          <div class="col-md-2 d-flex">
            <button type="button" id="btnAgregarCompra" class="btn btn-primary w-100 mt-3 mt-md-0">
              <i class="fas fa-plus me-1"></i>Agregar
            </button>
          </div>
        </div>

        <hr>

        <div class="table-responsive">
          <table class="table table-sm align-middle" id="tblCompra">
            <thead class="table-light">
              <tr>
                <th>ID</th>
                <th>Producto</th>
                <th>Cant.</th>
                <th>Precio</th>
                <th>Vence</th>
                <th>Subtotal</th>
                <th></th>
              </tr>
            </thead>
            <tbody></tbody>
            <tfoot>
              <tr>
                <th colspan="5" class="text-end">Total</th>
                <th id="compraTotal">0.00</th>
                <th></th>
              </tr>
            </tfoot>
          </table>
        </div>

        <input type="hidden" name="items_json" id="items_json" value="[]">

        <div class="text-end">
          <button class="btn btn-success">
            <i class="fas fa-save me-1"></i>Guardar compra
          </button>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <i class="fas fa-clock-rotate-left me-2"></i>Compras recientes
    </div>
    <div class="card-body table-responsive">
      <table class="table table-striped">
        <thead>
          <tr>
            <th>#</th>
            <th>Fecha</th>
            <th>Proveedor</th>
            <th>Usuario</th>
            <th class="text-end">Total</th>
            <th class="text-center" style="width:90px;">Acciones</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($compras as $c): ?>
          <tr>
            <td><?= (int)$c['idCompra'] ?></td>
            <!-- Fecha con hora: dd/mm/YYYY HH:ii:ss -->
            <td><?= $fmtFecha($c['fechaCompra'], false) ?></td>
            <td><?= htmlspecialchars($c['proveedor']) ?></td>
            <td><?= htmlspecialchars($c['usuNombre'].' '.$c['usuApellido']) ?></td>
            <td class="text-end">$<?= number_format((float)$c['totalCompra'], 2) ?></td>
            <td class="text-center">
              <button
                type="button"
                class="btn btn-info btn-icon px-2 py-1 btn-ver-compra"
                title="Ver detalle"
                data-id="<?= (int)$c['idCompra'] ?>"
                data-fecha="<?= $fmtFecha($c['fechaCompra'], false) ?>"
                data-proveedor="<?= htmlspecialchars($c['proveedor'], ENT_QUOTES) ?>"
                data-usuario="<?= htmlspecialchars($c['usuNombre'].' '.$c['usuApellido'], ENT_QUOTES) ?>"
                data-total="<?= number_format((float)$c['totalCompra'], 2, '.', '') ?>"
                data-bs-toggle="modal"
                data-bs-target="#modalDetalleCompra"
              >
                <i class="fas fa-eye" aria-hidden="true"></i>
              </button>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- ========== MODAL: NUEVO PRODUCTO (RÁPIDO) ========== -->
<div class="modal fade" id="modalNuevoProd" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <form class="modal-content" id="formNuevoProd" autocomplete="off">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Nuevo producto</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>

      <div class="modal-body">
        <div id="npAlert" class="alert alert-danger d-none" role="alert"></div>

        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Nombre <span class="text-danger">*</span></label>
            <input type="text" id="npNombre" class="form-control" required>
          </div>

          <div class="col-md-6">
            <label class="form-label">Categoría <span class="text-danger">*</span></label>
            <select id="npIdCategoria" class="form-select" required>
              <option value="">-- Seleccione --</option>
              <?php foreach ($categorias as $c): ?>
                <option value="<?= (int)$c['idCategoria'] ?>"><?= htmlspecialchars($c['nombre']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-md-6">
            <label class="form-label">¿Maneja vencimiento?</label>
            <select id="npManejaFV" class="form-select">
              <option value="0" selected>No</option>
              <option value="1">Sí</option>
            </select>
          </div>

          <!-- Precio venta (automático: 20% sobre compra) -->
          <div class="col-md-6">
            <label class="form-label">&nbsp;</label>
            <div class="form-text">El precio de venta se calculará automáticamente con un 20% sobre el precio de compra.</div>
          </div>

          <div class="col-md-6 d-none" id="grpFechaBase">
            <label class="form-label">Fecha base (opcional)</label>
            <input type="date" id="npFechaBase" class="form-control">
            <div class="form-text">Si llenas esta fecha, el producto manejará vencimientos.</div>
          </div>
        </div>

        <hr class="my-4">

        <p class="mb-2 text-muted">Para agregarlo al detalle de esta compra:</p>
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label">Cantidad</label>
            <input type="number" id="npCant" class="form-control" value="1" min="1">
          </div>
          <div class="col-md-4">
            <label class="form-label">Precio compra</label>
            <input type="number" step="0.01" id="npPrecioCompra" class="form-control" value="1">
          </div>
          <div class="col-md-4 d-none" id="grpVenceLote">
            <label class="form-label">Vence (lote)</label>
            <input type="date" id="npVenceLote" class="form-control">
            <div class="form-text">Requerido si el producto maneja vencimientos.</div>
          </div>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="button" id="btnGuardarYAgregar" class="btn btn-primary">
          <i class="fas fa-save me-1"></i>Guardar y agregar
        </button>
      </div>
    </form>
  </div>
</div>

<!-- ========== MODAL DETALLE DE COMPRA ========== -->
<div class="modal fade" id="modalDetalleCompra" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">
          <i class="fas fa-receipt me-2"></i>
          Detalle de compra <span id="detc_id" class="text-muted"></span>
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body">
        <div class="row g-3 mb-3">
          <div class="col-md-3"><small class="text-muted d-block">Fecha</small><div id="detc_fecha">-</div></div>
          <div class="col-md-3"><small class="text-muted d-block">Proveedor</small><div id="detc_proveedor">-</div></div>
          <div class="col-md-3"><small class="text-muted d-block">Usuario</small><div id="detc_usuario">-</div></div>
          <div class="col-md-3 text-md-end"><small class="text-muted d-block">Total</small><div id="detc_total">$0.00</div></div>
        </div>

        <div id="detc_alert" class="alert alert-danger d-none" role="alert"></div>
        <div id="detc_loader" class="text-center my-3 d-none">
          <div class="spinner-border" role="status" aria-hidden="true"></div>
          <div class="mt-2 small text-muted">Cargando detalle...</div>
        </div>

        <div class="table-responsive">
          <table class="table table-sm align-middle">
            <thead class="table-light">
              <tr>
                <th>Producto</th>
                <th class="text-end">Cant.</th>
                <th class="text-end">Precio</th>
                <th>Vence</th>
                <th class="text-end">Subtotal</th>
              </tr>
            </thead>
            <tbody id="detc_tbody"></tbody>
          </table>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cerrar</button>
      </div>
    </div>
  </div>
</div>

<?php
$absShowUrl =
  (isset($_SERVER['REQUEST_SCHEME']) ? $_SERVER['REQUEST_SCHEME'] : 'http') . '://' .
  $_SERVER['HTTP_HOST'] .
  rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') .
  '/index.php?controller=compra&action=show';
?>

<script>
(function(){
  const SHOW_URL = 'index.php?controller=compra&action=show';
  const $ = (s,ctx=document)=>ctx.querySelector(s);

  // Formato de fecha para la celda (acepta '0000-00-00')
  const fmtV = v => {
    if (!v) return '-';
    if (v === '0000-00-00') return '00/00/0000';
    const d = new Date(v); return isNaN(d.getTime()) ? '-' : d.toLocaleDateString('es-ES');
  };

  // Extrae la fecha de vencimiento sin importar cómo venga nombrada
  function pickVence(it) {
    // Orden de preferencia (ajústalo si tu API devuelve otras claves)
    return it.vence
        ?? it.vencimiento
        ?? it.fechaVencimiento
        ?? it.fecha_vencimiento
        ?? it.loteFecha
        ?? it.fecha_lote
        ?? it.fechaVence
        ?? '';
  }

  document.addEventListener('click', async (ev) => {
    const btn = ev.target.closest('.btn-ver-compra');
    if (!btn) return;

    ev.preventDefault();
    ev.stopImmediatePropagation();

    const modalEl = document.getElementById('modalDetalleCompra');
    if (window.bootstrap?.Modal) {
      window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }

    // Cabecera
    $('#detc_id').textContent        = '#' + (btn.dataset.id || '');
    $('#detc_fecha').textContent     = btn.dataset.fecha || '-';
    $('#detc_proveedor').textContent = btn.dataset.proveedor || '-';
    $('#detc_usuario').textContent   = btn.dataset.usuario || '-';
    $('#detc_total').textContent     = '$' + (btn.dataset.total || '0.00');

    const boxErr = $('#detc_alert');
    const loader = $('#detc_loader');
    const tbody  = $('#detc_tbody');
    if (boxErr) { boxErr.classList.add('d-none'); boxErr.textContent=''; }
    if (tbody)   tbody.innerHTML = '';
    if (loader)  loader.classList.remove('d-none');

    try {
      const url  = SHOW_URL + '&id=' + encodeURIComponent(btn.dataset.id || '0');
      const resp = await fetch(url, { headers: { 'Accept':'application/json' }});
      const text = await resp.text();
      let data;
      try { data = JSON.parse(text); }
      catch {
        const preview = text.slice(0, 180).replace(/\s+/g,' ').trim();
        throw new Error('Respuesta no-JSON del servidor. Vista previa: ' + preview);
      }
      if (!data.ok) throw new Error(data.error || 'No se pudo obtener el detalle.');

      (data.items || []).forEach(it => {
        const tr  = document.createElement('tr');
        const sub = (Number(it.cantidad||0) * Number(it.precio||0)).toFixed(2);
        const vence = pickVence(it);
        tr.innerHTML = `
          <td>${(it.producto || ('#'+it.idProducto))}</td>
          <td class="text-end">${it.cantidad}</td>
          <td class="text-end">$${Number(it.precio||0).toFixed(2)}</td>
          <td>${fmtV(vence)}</td>
          <td class="text-end">$${sub}</td>`;
        tbody.appendChild(tr);
      });

    } catch(err){
      boxErr.textContent = err.message || 'Error cargando detalle.';
      boxErr.classList.remove('d-none');
    } finally {
      loader.classList.add('d-none');
    }
  }, true);
})();
</script>

<?php
$pageScripts = '<script src="assets/js/Compra.js"></script>';
$content = ob_get_clean();
require __DIR__ . '/../elements/sbadmin_layout.php';
