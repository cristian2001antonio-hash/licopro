<?php
// pages/Proveedor.php
@session_start();
ob_start();

require_once __DIR__ . '/../assets/config/auth.php'; // conocer rol
?>
<script>
  window.APP_ROLE = "<?= htmlspecialchars(current_role()) ?>";
  window.IS_ADMIN = <?= is_admin() ? 'true' : 'false' ?>;
</script>

<style>
  /* Botón redondo para acciones, como en Categoría */
  .btn-icon{
    display:inline-flex;align-items:center;justify-content:center;
    width:35px;height:35px;border-radius:40%;
  }
  .btn-icon i{ font-size:18px; line-height:1; }
  .gap-2{gap:.5rem}
</style>

<div class="container-fluid px-4">
  <h1 class="mt-4">Proveedores</h1>

  <?php if (!is_admin()): ?>
  <style>
    /* Ocultar para trabajador: crear/editar/activar */
    .btn-new, .btn-edit, .btn-toggle-estado { display: none !important; }
  </style>
  <?php endif; ?>

  <div class="card mb-4">
    <div class="card-header d-flex align-items-center justify-content-between">
      <span><i class="fas fa-truck me-1"></i>Listado de Proveedores</span>
      <!-- Solo admin lo verá porque .btn-new se oculta a trabajador -->
      <button class="btn btn-primary btn-sm btn-new" data-bs-toggle="modal" data-bs-target="#modalCrearProv">
        <i class="fas fa-plus me-1"></i>Nuevo proveedor
      </button>
    </div>

    <!-- Indicador Activo/Inactivo -->
    <div class="px-3 pt-3">
      <span class="me-4"><i class="fas fa-circle text-success me-2"></i>Activo</span>
      <span><i class="fas fa-circle text-danger me-2"></i>Inactivo</span>
    </div>

    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-striped table-bordered align-middle" id="datatablesSimple">
          <thead class="table-light">
            <tr>
              <th style="width:60px;">#</th>
              <th>Nombre</th>
              <th>Teléfono</th>
              <th>Correo</th>
              <th>Dirección</th>
              <th class="col-estado text-center">Estado</th>
              <th class="col-actions text-center" style="width:150px;">Acciones</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($proveedores as $p): ?>
              <?php $estado = ucfirst(strtolower(trim($p['estado'] ?? 'Inactivo'))); ?>
              <?php $isActivo = ($estado === 'Activo'); ?>
              <tr data-id="<?= (int)$p['idProveedor'] ?>">
                <td><?= (int)$p['idProveedor'] ?></td>
                <td><?= htmlspecialchars($p['nombre']) ?></td>
                <td><?= htmlspecialchars($p['telefono'] ?? '') ?></td>
                <td><?= htmlspecialchars($p['correo'] ?? '') ?></td>
                <td><?= htmlspecialchars($p['direccion'] ?? '') ?></td>

                <!-- ESTADO centrado -->
                <td class="td-estado align-middle text-center">
                  <div class="d-flex justify-content-center align-items-center" style="min-height:24px;">
                    <?php if ($isActivo): ?>
                      <span class="estado-dot activo" title="Activo"></span>
                    <?php else: ?>
                      <span class="estado-dot inactivo" title="Inactivo"></span>
                    <?php endif; ?>
                  </div>
                </td>

                <!-- ACCIONES centradas -->
                <td class="col-actions align-middle">
                  <div class="d-flex justify-content-center align-items-center gap-2">
                    <!-- Ver (siempre visible) -->
                    <button
                      class="btn btn-info btn-icon px-2 py-1 btn-view"
                      title="Ver detalle"
                      data-id="<?= (int)$p['idProveedor'] ?>"
                      data-nombre="<?= htmlspecialchars($p['nombre'], ENT_QUOTES) ?>"
                      data-telefono="<?= htmlspecialchars($p['telefono'] ?? '', ENT_QUOTES) ?>"
                      data-correo="<?= htmlspecialchars($p['correo'] ?? '', ENT_QUOTES) ?>"
                      data-direccion="<?= htmlspecialchars($p['direccion'] ?? '', ENT_QUOTES) ?>"
                      data-estado="<?= $isActivo ? 'Activo' : 'Inactivo' ?>"
                      data-bs-toggle="modal" data-bs-target="#modalDetalleProv">
                      <i class="fas fa-eye"></i>
                    </button>

                    <!-- Editar (oculto al trabajador por CSS de arriba) -->
                    <button
                      class="btn <?= $isActivo ? 'btn-warning' : 'btn-secondary' ?> btn-icon btn-edit px-2 py-1"
                      title="<?= $isActivo ? 'Editar' : 'Solo se puede editar si el Proveedor está Activo' ?>"
                      data-active="<?= $isActivo ? '1' : '0' ?>"
                      data-id="<?= (int)$p['idProveedor'] ?>"
                      data-nombre="<?= htmlspecialchars($p['nombre'], ENT_QUOTES) ?>"
                      data-telefono="<?= htmlspecialchars($p['telefono'] ?? '', ENT_QUOTES) ?>"
                      data-correo="<?= htmlspecialchars($p['correo'] ?? '', ENT_QUOTES) ?>"
                      data-direccion="<?= htmlspecialchars($p['direccion'] ?? '', ENT_QUOTES) ?>"
                      <?= $isActivo ? 'data-bs-toggle="modal" data-bs-target="#modalEditarProv"' : '' ?>
                    >
                      <i class="fas fa-pencil-alt"></i>
                    </button>

                    <!-- Activar/Desactivar (oculto al trabajador por CSS) -->
                    <button
                      class="btn <?= $isActivo ? 'btn-danger' : 'btn-success' ?> btn-icon px-2 py-1 btn-toggle-estado"
                      title="<?= $isActivo ? 'Desactivar' : 'Activar' ?>"
                      data-id="<?= (int)$p['idProveedor'] ?>"
                    >
                      <i class="fas <?= $isActivo ? 'fa-user-slash' : 'fa-user-check' ?>"></i>
                    </button>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Modal Detalle (nuevo) -->
<div class="modal fade" id="modalDetalleProv" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-truck me-2"></i>Detalle de Proveedor</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <dl class="row mb-0">
          <dt class="col-sm-4">Nombre</dt><dd class="col-sm-8" id="detp_nombre">–</dd>
          <dt class="col-sm-4">Teléfono</dt><dd class="col-sm-8" id="detp_telefono">–</dd>
          <dt class="col-sm-4">Correo</dt><dd class="col-sm-8" id="detp_correo">–</dd>
          <dt class="col-sm-4">Dirección</dt><dd class="col-sm-8" id="detp_direccion">–</dd>
          <dt class="col-sm-4">Estado</dt><dd class="col-sm-8" id="detp_estado">–</dd>
        </dl>
      </div>
      <div class="modal-footer">
        <button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cerrar</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Crear -->
<div class="modal fade" id="modalCrearProv" tabindex="-1" aria-hidden="true"
     data-has-errors="<?= !empty($errorsCreate) ? '1' : '0' ?>">
  <div class="modal-dialog">
    <form class="modal-content" method="post"
          action="index.php?controller=proveedor&action=store"
          autocomplete="off" id="formCrearProv">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Nuevo Proveedor</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label">Nombre <span class="text-danger">*</span></label>
          <input type="text" name="nombre"
                 class="form-control <?= isset($errorsCreate['nombre']) ? 'is-invalid' : '' ?>"
                 required
                 value="<?= htmlspecialchars($oldCreate['nombre'] ?? '') ?>">
          <?php if (isset($errorsCreate['nombre'])): ?>
            <div class="invalid-feedback"><?= htmlspecialchars($errorsCreate['nombre']) ?></div>
          <?php endif; ?>
        </div>

        <div class="mb-3">
          <label class="form-label">Teléfono <span class="text-danger">*</span></label>
          <input type="text" name="telefono"
                 class="form-control phone-mask <?= isset($errorsCreate['telefono']) ? 'is-invalid' : '' ?>"
                 maxlength="9" required placeholder="0000-0000"
                 value="<?= htmlspecialchars($oldCreate['telefono'] ?? '') ?>">
          <?php if (isset($errorsCreate['telefono'])): ?>
            <div class="invalid-feedback"><?= htmlspecialchars($errorsCreate['telefono']) ?></div>
          <?php endif; ?>
        </div>

        <div class="mb-3">
          <label class="form-label">Correo <span class="text-danger">*</span></label>
          <input type="email" name="correo"
                 class="form-control <?= isset($errorsCreate['correo']) ? 'is-invalid' : '' ?>"
                 required
                 value="<?= htmlspecialchars($oldCreate['correo'] ?? '') ?>">
          <?php if (isset($errorsCreate['correo'])): ?>
            <div class="invalid-feedback"><?= htmlspecialchars($errorsCreate['correo']) ?></div>
          <?php endif; ?>
        </div>

        <div class="mb-3">
          <label class="form-label">Dirección <span class="text-danger">*</span></label>
          <textarea name="direccion" required class="form-control" rows="2"><?= htmlspecialchars($oldCreate['direccion'] ?? '') ?></textarea>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="submit" class="btn btn-primary">Guardar</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Editar -->
<div class="modal fade" id="modalEditarProv" tabindex="-1" aria-hidden="true"
     data-open="<?= !empty($openEdit) ? '1' : '0' ?>">
  <div class="modal-dialog">
    <form class="modal-content" method="post" action="index.php?controller=proveedor&action=update" autocomplete="off" id="formEditarProv">
      <input type="hidden" name="idProveedor" id="edit_idProveedor"
             value="<?= isset($oldEdit['idProveedor']) ? (int)$oldEdit['idProveedor'] : '' ?>">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-pencil-alt me-2"></i>Editar Proveedor</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label">Nombre <span class="text-danger">*</span></label>
          <input type="text" name="nombre" id="edit_nombre" required
                 class="form-control <?= isset($errorsEdit['nombre']) ? 'is-invalid' : '' ?>"
                 value="<?= htmlspecialchars($oldEdit['nombre'] ?? '') ?>">
          <?php if (isset($errorsEdit['nombre'])): ?>
            <div class="invalid-feedback"><?= htmlspecialchars($errorsEdit['nombre']) ?></div>
          <?php endif; ?>
        </div>

        <div class="mb-3">
          <label class="form-label">Teléfono <span class="text-danger">*</span></label>
          <input type="text" name="telefono" id="edit_telefono" required maxlength="9" placeholder="0000-0000"
                 class="form-control phone-mask <?= isset($errorsEdit['telefono']) ? 'is-invalid' : '' ?>"
                 value="<?= htmlspecialchars($oldEdit['telefono'] ?? '') ?>">
          <?php if (isset($errorsEdit['telefono'])): ?>
            <div class="invalid-feedback"><?= htmlspecialchars($errorsEdit['telefono']) ?></div>
          <?php endif; ?>
        </div>

        <div class="mb-3">
          <label class="form-label">Correo <span class="text-danger">*</span></label>
          <input type="email" name="correo" id="edit_correo" required placeholder="correo@dominio.com"
                 class="form-control <?= isset($errorsEdit['correo']) ? 'is-invalid' : '' ?>"
                 value="<?= htmlspecialchars($oldEdit['correo'] ?? '') ?>">
          <?php if (isset($errorsEdit['correo'])): ?>
            <div class="invalid-feedback"><?= htmlspecialchars($errorsEdit['correo']) ?></div>
          <?php endif; ?>
        </div>

        <div class="mb-3">
          <label class="form-label">Dirección <span class="text-danger">*</span></label>
          <textarea name="direccion" id="edit_direccion" required class="form-control" rows="2"><?= htmlspecialchars($oldEdit['direccion'] ?? '') ?></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="submit" class="btn btn-primary">Actualizar</button>
      </div>
    </form>
  </div>
</div>

<script>
// Rellenar modal de detalle al abrir
document.getElementById('modalDetalleProv')?.addEventListener('show.bs.modal', (ev) => {
  const btn = ev.relatedTarget; if (!btn) return;
  const set = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val && val.trim() ? val : '–'; };
  set('detp_nombre',    btn.getAttribute('data-nombre'));
  set('detp_telefono',  btn.getAttribute('data-telefono'));
  set('detp_correo',    btn.getAttribute('data-correo'));
  set('detp_direccion', btn.getAttribute('data-direccion'));
  set('detp_estado',    btn.getAttribute('data-estado'));
});
</script>

<?php
$pageScripts = '<script src="assets/js/Proveedor.js"></script>';
$content = ob_get_clean();
require __DIR__ . '/../elements/sbadmin_layout.php';
