<?php
// pages/Producto.php
// Requiere: $productos (DAOProducto::allConLotes('')), $categorias, $config (minStock/daysBeforeExpiry)
// Opcionales: $errors, $old, $errorsEdit, $oldEdit, $openCreate, $openEdit
ob_start();

// ===== Normalización para JS/vista =====
$productos = $productos ?? [];
$productosJS = array_map(function ($r) {
  $estado = trim($r['estado'] ?? 'Activo');
  return [
    'id'          => (int)($r['idProducto'] ?? 0),
    'idCategoria' => (int)($r['idCategoria'] ?? 0),
    'categoria'   => (string)($r['categoria'] ?? ''),
    'nombre'      => (string)($r['nombre'] ?? ''),
    'precio'      => isset($r['precioVenta']) ? (float)$r['precioVenta'] : 0.0,
    'stock'       => (int)($r['unidad'] ?? 0),
    'vence'       => $r['loteFecha'] ?? null,        // Lote: 'YYYY-mm-dd' | '0000-00-00' | null
    'venceBase'   => $r['fechaVencimiento'] ?? null, // Base del producto para edición
    'activo'      => (strcasecmp($estado, 'Activo') === 0),
  ];
}, $productos);

// Helper para pintar la celda de vencimiento en la tabla
function fv_cell(?string $fv): string {
  $fv = trim((string)$fv);
  if ($fv === '') return '—';
  if ($fv === '0000-00-00') return '00/00/0000';
  try {
    return (new DateTime($fv))->format('d/m/Y');
  } catch (Throwable $e) {
    return '—';
  }
}

// Flags (también soportan ?open=create|edit & ?err=dup)
$openCreateFlag   = (($_GET['open'] ?? '') === 'create');
$dupNameFlag      = (($_GET['err']  ?? '') === 'dup');
$openEditFlag     = (($_GET['open'] ?? '') === 'edit');
$shouldOpenCreate = !empty($openCreate) || $openCreateFlag;
$shouldOpenEdit   = !empty($openEdit)   || $openEditFlag;
?>

<div class="container-fluid px-4">
  <h1 class="mt-4">Productos</h1>

  <!-- Flash -->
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

  <div class="card mb-4">
    <div class="card-header d-flex align-items-center justify-content-between">
      <span><i class="fas fa-wine-bottle me-1"></i>Listado de Productos</span>

      <div class="d-flex align-items-center gap-2">
        <!-- Config rápido -->
        <div class="d-none d-md-flex align-items-center gap-2">
          <label class="small text-muted">Stock mín.:</label>
          <input id="minStockAlert" type="number" min="0" class="form-control form-control-sm text-center" style="width:80px"
                 value="<?= (int)($config['minStock'] ?? 5) ?>">
          <label class="small text-muted">Días venc.:</label>
          <input id="daysBeforeExpiryAlert" type="number" min="0" class="form-control form-control-sm text-center" style="width:80px"
                 value="<?= (int)($config['daysBeforeExpiry'] ?? 15) ?>">
          <button id="btnGuardarCfg" class="btn btn-sm btn-outline-primary">Guardar configuración</button>
        </div>

        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalCrearProd">
          <i class="fas fa-plus me-1"></i>Nuevo Producto
        </button>
      </div>
    </div>

    <div class="card-body">

      <!-- Alarmas -->
      <div class="d-flex align-items-center flex-wrap gap-2 mb-3">
        <button id="btnAlarmas"
                class="btn btn-outline-warning btn-lg d-inline-flex align-items-center"
                type="button" data-open="0" aria-expanded="false">
          <i class="fas fa-bell me-2"></i>
          Alarmas
          <span id="alarmCount" class="badge rounded-pill bg-secondary ms-2">0</span>
        </button>

        <div id="alarmFilters" class="d-flex align-items-center gap-2 d-none">
          <select id="alarmFilter" class="form-select form-select-lg w-auto">
            <option value="all">Todas</option>
            <option value="stock">Solo stock bajo</option>
            <option value="expiry">Solo por vencer</option>
          </select>
        </div>
      </div>
      <div id="alertasInv" class="mb-3 d-none"></div>

      <!-- Leyenda -->
      <div class="mb-3">
        <span class="me-4"><i class="fas fa-circle text-success me-2"></i>Activo</span>
        <span><i class="fas fa-circle text-danger me-2"></i>Inactivo</span>
      </div>

      <!-- Filtros -->
      <div class="row g-2 mb-3" id="prodFilters">
        <div class="col-md-6">
          <div class="input-group">
            <span class="input-group-text">Buscar</span>
            <input type="text" id="prodSearch" class="form-control" placeholder="Buscar por nombre">
          </div>
        </div>
        <div class="col-md-3">
          <select id="prodCatFilter" class="form-select">
            <option value="">Todas las categorías</option>
            <?php foreach ($categorias as $c): ?>
              <option value="<?= htmlspecialchars(mb_strtolower($c['nombre'])) ?>">
                <?= htmlspecialchars($c['nombre']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3 d-flex align-items-center justify-content-md-end">
          <div id="prodCountInfo" class="small text-muted">Mostrando 0 de 0</div>
        </div>
      </div>

      <div class="table-responsive">
        <table class="table table-striped table-bordered align-middle" id="tablaProductos">
          <thead class="table-light">
            <tr>
              <th style="width:60px;">#</th>
              <th>Producto</th>
              <th>Categoría</th>
              <th>Precio</th>
              <th>Stock</th>
              <th>Vence</th>
              <th class="text-center">Estado</th>
              <th class="text-center" style="width:150px;">Acciones</th>
            </tr>
          </thead>
          <tbody>
          <?php
          $rows = $productosJS ?? [];
          $i=1;
          foreach ($rows as $p):
            $activo     = !empty($p['activo']);
            // Elegimos qué fecha cruda mostrar/priorizar: lote si existe, si no la base
            $venceRaw   = ($p['vence'] !== null && $p['vence'] !== '') ? (string)$p['vence']
                         : ((isset($p['venceBase']) && $p['venceBase'] !== '') ? (string)$p['venceBase'] : '');
            $venceBase  = isset($p['venceBase']) ? (string)$p['venceBase'] : '';
            $catTxt     = (string)$p['categoria'];
            $catData    = mb_strtolower($catTxt);
            $nameData   = mb_strtolower($p['nombre']);

            // Columna "Vence" final
            $venceCol = fv_cell($venceRaw);
          ?>
            <tr data-id="<?= (int)$p['id'] ?>"
                data-name="<?= htmlspecialchars($nameData) ?>"
                data-cat ="<?= htmlspecialchars($catData) ?>">
              <td><?= $i++ ?></td>
              <td><?= htmlspecialchars($p['nombre']) ?></td>
              <td class="text-capitalize"><?= htmlspecialchars($catTxt) ?></td>
              <td>$<?= number_format((float)($p['precio'] ?? 0), 2, '.', ',') ?></td>
              <td><?= (int)($p['stock'] ?? 0) ?></td>
              <td><?= htmlspecialchars($venceCol) ?></td>

              <td class="td-estado align-middle text-center">
                <div class="d-flex justify-content-center align-items-center" style="min-height:24px;">
                  <?php if ($activo): ?>
                    <span class="estado-dot activo" title="Activo"></span>
                  <?php else: ?>
                    <span class="estado-dot inactivo" title="Inactivo"></span>
                  <?php endif; ?>
                </div>
              </td>

              <td class="align-middle actions">
                <div class="d-flex justify-content-center align-items-center gap-2">

                  <!-- Ver -->
                  <button
                    type="button"
                    class="btn btn-info btn-icon px-2 py-1 btn-view"
                    title="Ver detalle"
                    data-id="<?= (int)$p['id'] ?>"
                    data-nombre="<?= htmlspecialchars($p['nombre'], ENT_QUOTES) ?>"
                    data-categoria="<?= htmlspecialchars($catTxt, ENT_QUOTES) ?>"
                    data-precio="<?= (float)($p['precio'] ?? 0) ?>"
                    data-stock="<?= (int)($p['stock'] ?? 0) ?>"
                    data-vence="<?= htmlspecialchars($venceRaw, ENT_QUOTES) ?>"        <!-- crudo: lote o base -->
                    data-estado="<?= $activo ? 'Activo' : 'Inactivo' ?>"
                    data-lote="<?= htmlspecialchars($p['vence'] ?? '', ENT_QUOTES) ?>" <!-- fecha de lote -->
                    data-vencebase="<?= htmlspecialchars($venceBase, ENT_QUOTES) ?>"   <!-- fecha base -->
                    data-bs-toggle="modal" data-bs-target="#modalDetalleProd">
                    <i class="fas fa-eye" aria-hidden="true"></i>
                  </button>

                  <!-- Editar -->
                  <button
                    type="button"
                    class="btn <?= $activo ? 'btn-warning' : 'btn-secondary' ?> btn-icon btn-edit px-2 py-1"
                    title="<?= $activo ? 'Editar' : 'Solo se puede editar si el Producto está Activo' ?>"
                    data-active="<?= $activo ? '1' : '0' ?>"
                    data-id="<?= (int)$p['id'] ?>"
                    data-nombre="<?= htmlspecialchars($p['nombre'], ENT_QUOTES) ?>"
                    data-idcategoria="<?= (int)($p['idCategoria'] ?? 0) ?>"
                    data-precio="<?= (float)($p['precio'] ?? 0) ?>"
                    data-stock="<?= (int)($p['stock'] ?? 0) ?>"
                    data-vencebase="<?= htmlspecialchars($venceBase, ENT_QUOTES) ?>"  <!-- base del producto -->
                    data-lote="<?= htmlspecialchars($p['vence'] ?? '', ENT_QUOTES) ?>"  <!-- fecha de lote -->
                    data-estado="<?= $activo ? 'Activo' : 'Inactivo' ?>"
                    <?= $activo ? 'data-bs-toggle="modal" data-bs-target="#modalEditarProd"' : '' ?> >
                    <i class="fas fa-pencil-alt" aria-hidden="true"></i>
                  </button>

                  <!-- Toggle -->
                  <button
                    type="button"
                    class="btn <?= $activo ? 'btn-danger' : 'btn-success' ?> btn-icon px-2 py-1 btn-toggle-estado"
                    title="<?= $activo ? 'Desactivar' : 'Activar' ?>"
                    data-id="<?= (int)$p['id'] ?>">
                    <i class="fas <?= $activo ? 'fa-user-slash' : 'fa-user-check' ?>" aria-hidden="true"></i>
                  </button>

                </div>
              </td>
            </tr>
          <?php endforeach; ?>

          <!-- Fila "Sin resultados" (se muestra desde JS) -->
          <tr id="prodNoResults" class="d-none">
            <td colspan="8" class="text-center text-muted">Sin resultados</td>
          </tr>

          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- === Gráfico === -->
  <div class="card">
    <div class="card-header">
      <i class="fas fa-chart-bar me-2"></i>Inventario por Categoría
    </div>
    <div class="card-body">
      <canvas id="graficoStock" height="100"></canvas>
    </div>
  </div>
</div>

<!-- Modal Detalle -->
<div class="modal fade" id="modalDetalleProd" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-box me-2"></i>Detalle de Producto</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="row g-3">
          <div class="col-6"><label class="form-label fw-semibold">Producto</label><div id="det_nombre"></div></div>
          <div class="col-6"><label class="form-label fw-semibold">Categoría</label><div id="det_categoria"></div></div>
          <div class="col-6"><label class="form-label fw-semibold">Precio</label><div id="det_precio"></div></div>
          <div class="col-6"><label class="form-label fw-semibold">Stock</label><div id="det_stock"></div></div>
          <div class="col-6"><label class="form-label fw-semibold">Vence</label><div id="det_vence"></div></div>
          <div class="col-6"><label class="form-label fw-semibold">Estado</label><div id="det_estado"></div></div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cerrar</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Crear -->
<div class="modal fade" id="modalCrearProd" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form class="modal-content" method="post" action="index.php?controller=producto&action=store" autocomplete="off" id="formCrearProd">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Nuevo Producto</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <?php if (!empty($dupNameFlag)): ?>
          <div class="alert alert-danger">Ya existe un producto con ese nombre.</div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
          <div class="alert alert-danger">
            <?php foreach ($errors as $e): ?><div><?= htmlspecialchars($e) ?></div><?php endforeach; ?>
          </div>
        <?php endif; ?>

        <div class="mb-3">
          <label class="form-label">Nombre <span class="text-danger">*</span></label>
          <input type="text" name="nombre" required class="form-control" value="<?= htmlspecialchars($old['nombre'] ?? '') ?>">
        </div>

        <div class="mb-3">
          <label class="form-label">Categoría <span class="text-danger">*</span></label>
          <select name="idCategoria" class="form-select" required>
            <option value="">-- Seleccionar categoría --</option>
            <?php foreach ($categorias as $c): ?>
              <option value="<?= (int)$c['idCategoria'] ?>" <?= (!empty($old['idCategoria']) && (int)$old['idCategoria'] === (int)$c['idCategoria']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($c['nombre']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Precio</label>
            <input type="number" name="precioVenta" step="0.01" class="form-control" value="<?= htmlspecialchars($old['precioVenta'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Stock</label>
            <input type="number" name="unidad" id="crear_stock" min="0" class="form-control" value="<?= htmlspecialchars($old['unidad'] ?? '') ?>">
          </div>
        </div>

        <!-- Manejo de vencimiento (JS controla la UI y el hidden) -->
        <div class="mt-3">
          <label class="form-label">¿Maneja vencimiento?</label>
          <select id="crear_maneja_fv" class="form-select">
            <option value="0" selected>No</option>
            <option value="1">Sí</option>
          </select>
        </div>

        <div class="mt-3 d-none" id="grupoFechaVenc">
          <label class="form-label">Fecha de vencimiento</label>

          <!-- Datepicker normal (stock ≥ 1) -->
          <input type="date" id="crear_fv_ui" class="form-control">

          <!-- Stock = 0: mostrar 00/00/0000 (solo lectura) -->
          <input type="text" id="crear_fv_zero" class="form-control d-none mt-2" value="00/00/0000" readonly>

          <!-- Hidden enviado al servidor -->
          <input type="hidden" name="fechaVencimiento" id="crear_fv">

          <div class="form-text" id="ayudaFecha">
            Selecciona la fecha cuando el stock sea mayor a 0. Si el stock es 0 se guardará <strong>00/00/0000</strong>.
          </div>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" id="btnCancelarCrearProd" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="submit" class="btn btn-primary">Guardar</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Editar -->
<div class="modal fade" id="modalEditarProd" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form class="modal-content" method="post" action="index.php?controller=producto&action=update" autocomplete="off" id="formEditarProd">
      <input type="hidden" name="idProducto" id="edit_idProducto">
      <!-- para distinguir edición por lote -->
      <input type="hidden" name="es_lote" id="edit_es_lote" value="0">
      <input type="hidden" name="loteFechaOriginal" id="edit_lote_original" value="">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-pencil-alt me-2"></i>Editar Producto</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
        <?php if (!empty($errorsEdit)): ?>
          <div class="alert alert-danger">
            <?php foreach ($errorsEdit as $e): ?><div><?= htmlspecialchars($e) ?></div><?php endforeach; ?>
          </div>
        <?php endif; ?>

        <div class="mb-3">
          <label class="form-label">Nombre <span class="text-danger">*</span></label>
          <input type="text" name="nombre" id="edit_nombre" required class="form-control" value="<?= htmlspecialchars($oldEdit['nombre'] ?? '') ?>">
        </div>

        <div class="mb-3">
          <label class="form-label">Categoría <span class="text-danger">*</span></label>
          <select name="idCategoria" id="edit_idCategoria" class="form-select" required>
            <?php foreach ($categorias as $c): ?>
              <option value="<?= (int)$c['idCategoria'] ?>" <?= (!empty($oldEdit['idCategoria']) && (int)$oldEdit['idCategoria'] === (int)$c['idCategoria']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($c['nombre']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Precio</label>
            <input type="number" name="precioVenta" id="edit_precio" step="0.01" class="form-control" value="<?= htmlspecialchars($oldEdit['precioVenta'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Stock</label>
            <input type="number" name="unidad" id="edit_unidad" min="0" class="form-control" value="<?= htmlspecialchars($oldEdit['unidad'] ?? '') ?>">
          </div>
        </div>

        <div class="mt-3">
          <label class="form-label">Fecha de vencimiento</label>
          <input type="date" name="fechaVencimiento" id="edit_vence" class="form-control" value="<?= htmlspecialchars($oldEdit['fechaVencimiento'] ?? '') ?>">
          <div class="form-text">Si este renglón es un lote, solo se actualizará la fecha de ese lote.</div>
        </div>

        <div class="mt-3">
          <label class="form-label">Estado</label>
          <select name="estado" id="edit_estado" class="form-select">
            <option value="Activo"   <?= (($oldEdit['estado'] ?? '') === 'Activo') ? 'selected' : '' ?>>Activo</option>
            <option value="Inactivo" <?= (($oldEdit['estado'] ?? '') === 'Inactivo') ? 'selected' : '' ?>>Inactivo</option>
          </select>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="submit" class="btn btn-primary">Actualizar</button>
      </div>
    </form>
  </div>
</div>

<?php
// Datos para JS
$jsonProductos = json_encode($productosJS, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
$minStock      = (int)($config['minStock'] ?? 5);
$daysExp       = (int)($config['daysBeforeExpiry'] ?? 15);
?>

<!-- Librerías -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- Bootstrapping (variables globales para Producto.js) -->
<script>
  window.PRODUCT_PAGE = {
    PROD: <?= $jsonProductos ?: '[]' ?>,
    CFG:  { minStock: <?= $minStock ?>, daysBeforeExpiry: <?= $daysExp ?> },
    shouldOpenCreate: <?= $shouldOpenCreate ? 'true' : 'false' ?>,
    shouldOpenEdit:   <?= $shouldOpenEdit   ? 'true' : 'false' ?>
  };
</script>

<!-- JS de la página -->
<script src="assets/js/Producto.js"></script>

<?php
$content = ob_get_clean();
require __DIR__ . '/../elements/sbadmin_layout.php';
