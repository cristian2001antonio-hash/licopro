<?php
// pages/Categoria.php
@session_start();
ob_start();

require_once __DIR__ . '/../assets/config/auth.php'; // para saber si es admin
?>
<script>
  window.APP_ROLE = "<?= htmlspecialchars(current_role()) ?>";
  window.IS_ADMIN = <?= is_admin() ? 'true' : 'false' ?>;
</script>

<!-- Font Awesome (si ya está en el layout, puedes quitar esta línea) -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>

<?php if (!is_admin()): ?>
<style>
  /* Ocultar acciones para trabajador */
  .btn-new, .btn-edit-cat, .btn-delete { display: none !important; }
</style>
<?php endif; ?>

<style>
  .btn-icon{display:inline-flex;align-items:center;justify-content:center;width:35px;height:35px;border-radius:40%;}
  .btn-icon i{font-size:18px;line-height:1;}
  .gap-2{gap:.5rem}
</style>


<div class="container-fluid px-4">
  <h1 class="mt-4">Categorías</h1>

  <div class="card mb-4">
    <div class="card-header d-flex align-items-center justify-content-between">
      <span><i class="fas fa-tags me-1"></i>Listado de Categorías</span>
      <!-- Agregamos .btn-new para ocultarlo al trabajador vía CSS -->
      <button class="btn btn-primary btn-sm btn-new" data-bs-toggle="modal" data-bs-target="#modalCrearCat">
        <i class="fas fa-plus me-1"></i>Nueva categoría
      </button>
    </div>

    <div class="card-body">

      <?php if (!empty($_GET['msg']) && $_GET['msg']==='creado'): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
          Categoría creada correctamente.
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>
      <?php if (!empty($_GET['msg']) && $_GET['msg']==='actualizado'): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
          Categoría actualizada correctamente.
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>
      <?php if (!empty($_GET['msg']) && $_GET['msg']==='eliminado'): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
          Categoría eliminada correctamente.
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>
      <?php if (!empty($errorsDel ?? [])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <?php foreach ($errorsDel as $e): ?><div><?= htmlspecialchars($e) ?></div><?php endforeach; ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>

      <div class="table-responsive">
        <table class="table table-striped table-bordered align-middle" id="datatablesSimple">
          <thead class="table-light">
            <tr>
              <th style="width:60px;">#</th>
              <th>Nombre</th>
              <th>Descripción</th>
              <th class="text-center" style="width:150px;">Acciones</th>
            </tr>
          </thead>
          <tbody>
          <?php $i=1; foreach ($categorias as $c): ?>
            <tr>
              <td><?= $i++ ?></td>
              <td><?= htmlspecialchars($c['nombre']) ?></td>
              <td><?= htmlspecialchars($c['descripcion'] ?? '') ?></td>
              <td class="align-middle">
                <div class="d-flex justify-content-center align-items-center gap-2">
                  <!-- Ver -->
                  <button type="button"
                          class="btn btn-info btn-icon px-2 py-1 btn-view-cat"
                          title="Ver detalle"
                          data-nombre="<?= htmlspecialchars($c['nombre']) ?>"
                          data-descripcion="<?= htmlspecialchars($c['descripcion'] ?? '') ?>"
                          data-bs-toggle="modal" data-bs-target="#modalVerCat">
                    <i class="fas fa-eye"></i>
                  </button>

                  <!-- Editar: se oculta a trabajador por .btn-edit-cat -->
                  <button type="button"
                          class="btn btn-warning btn-icon px-2 py-1 btn-edit-cat"
                          title="Editar"
                          data-id="<?= (int)$c['idCategoria'] ?>"
                          data-nombre="<?= htmlspecialchars($c['nombre']) ?>"
                          data-descripcion="<?= htmlspecialchars($c['descripcion'] ?? '') ?>"
                          data-bs-toggle="modal" data-bs-target="#modalEditarCat">
                    <i class="fas fa-pencil-alt"></i>
                  </button>

                  <!-- Eliminar: se oculta a trabajador por .btn-delete -->
                  <form method="post"
                        action="index.php?controller=categoria&action=destroy"
                        class="m-0 p-0 js-del-cat">
                    <input type="hidden" name="id" value="<?= (int)$c['idCategoria'] ?>">
                    <button type="submit"
                            class="btn btn-danger btn-icon px-2 py-1 btn-delete"
                            title="Eliminar"
                            data-nombre="<?= htmlspecialchars($c['nombre']) ?>">
                      <i class="fas fa-trash-alt"></i>
                    </button>
                  </form>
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

<!-- ===================== MODALES ===================== -->

<!-- Crear -->
<div class="modal fade" id="modalCrearCat" tabindex="-1" aria-hidden="true"
     data-has-errors="<?= !empty($errors) ? '1' : '0' ?>">
  <div class="modal-dialog">
    <form class="modal-content" method="post"
          action="index.php?controller=categoria&action=store"
          autocomplete="off" id="formCrearCat">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Nueva categoría</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
        <?php if (!empty($errors ?? [])): ?>
          <div id="alertCrearCat" class="alert alert-danger">
            <?php foreach ($errors as $e): ?><div><?= htmlspecialchars($e) ?></div><?php endforeach; ?>
          </div>
        <?php endif; ?>

        <div class="mb-3">
          <label class="form-label">Nombre <span class="text-danger">*</span></label>
          <input type="text" name="nombre" id="cat_nombre" class="form-control"
                 required maxlength="50" autocomplete="off"
                 value="<?= htmlspecialchars($old['nombre'] ?? '') ?>">
        </div>

        <div class="mb-3">
          <label class="form-label">Descripción</label>
          <textarea name="descripcion" id="cat_descripcion" rows="3" class="form-control"
                    maxlength="120" autocomplete="off"><?= htmlspecialchars($old['descripcion'] ?? '') ?></textarea>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="submit" class="btn btn-primary">Guardar</button>
      </div>
    </form>
  </div>
</div>

<!-- Editar -->
<div class="modal fade" id="modalEditarCat" tabindex="-1" aria-hidden="true"
     data-has-errors="<?= !empty($errorsEdit) ? '1' : '0' ?>">
  <div class="modal-dialog">
    <form class="modal-content" method="post"
          action="index.php?controller=categoria&action=update"
          autocomplete="off" id="formEditarCat">

      <input type="hidden" name="idCategoria" id="edit_idCategoria"
             value="<?= htmlspecialchars($oldEdit['idCategoria'] ?? '') ?>">

      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-pencil-alt me-2"></i>Editar categoría</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
        <?php if (!empty($errorsEdit ?? [])): ?>
          <div id="alertEditarCat" class="alert alert-danger">
            <?php foreach ($errorsEdit as $e): ?><div><?= htmlspecialchars($e) ?></div><?php endforeach; ?>
          </div>
        <?php endif; ?>

        <div class="mb-3">
          <label class="form-label">Nombre <span class="text-danger">*</span></label>
          <input type="text" name="nombre" id="edit_nombre" class="form-control"
                 required maxlength="50"
                 value="<?= htmlspecialchars($oldEdit['nombre'] ?? '') ?>">
        </div>

        <div class="mb-3">
          <label class="form-label">Descripción</label>
          <textarea name="descripcion" id="edit_descripcion" rows="3" class="form-control"
                    maxlength="120"><?= htmlspecialchars($oldEdit['descripcion'] ?? '') ?></textarea>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="submit" class="btn btn-primary">Guardar cambios</button>
      </div>
    </form>
  </div>
</div>

<!-- Ver -->
<div class="modal fade" id="modalVerCat" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-eye me-2"></i>Detalle de Categoría</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <dl class="row mb-0">
          <dt class="col-sm-3">Nombre</dt>
          <dd class="col-sm-9" id="view_nombre">–</dd>
          <dt class="col-sm-3">Descripción</dt>
          <dd class="col-sm-9" id="view_descripcion">–</dd>
        </dl>
      </div>
      <div class="modal-footer">
        <button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cerrar</button>
      </div>
    </div>
  </div>
</div>

<!-- SweetAlert2 (si no está global) -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
document.addEventListener('DOMContentLoaded', () => {
  if (document.getElementById('modalCrearCat')?.dataset.hasErrors === '1') {
    new bootstrap.Modal(document.getElementById('modalCrearCat')).show();
  }
  if (document.getElementById('modalEditarCat')?.dataset.hasErrors === '1') {
    new bootstrap.Modal(document.getElementById('modalEditarCat')).show();
  }

  // Ver (rellena modal)
  document.addEventListener('click', (ev) => {
    const btn = ev.target.closest('.btn-view-cat');
    if (!btn) return;
    document.getElementById('view_nombre').textContent = btn.dataset.nombre || '–';
    document.getElementById('view_descripcion').textContent = btn.dataset.descripcion || '–';
  });

  // Editar (rellena modal)
  document.addEventListener('click', (ev) => {
    const btn = ev.target.closest('.btn-edit-cat');
    if (!btn) return;
    document.getElementById('edit_idCategoria').value = btn.dataset.id || '';
    document.getElementById('edit_nombre').value      = btn.dataset.nombre || '';
    document.getElementById('edit_descripcion').value = btn.dataset.descripcion || '';
  });

  // Eliminar (confirmación)
  document.addEventListener('submit', async (ev) => {
    const form = ev.target.closest('.js-del-cat');
    if (!form) return;
    ev.preventDefault();
    const btn = form.querySelector('button[type="submit"]');
    const nombre = btn?.dataset?.nombre || 'la categoría';
    const res = await Swal.fire({
      title: 'Confirmación',
      html: `¿Seguro que deseas eliminar <b>${nombre}</b>?`,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: 'Sí',
      cancelButtonText: 'No',
      confirmButtonColor: '#d33',
      cancelButtonColor: '#6c757d'
    });
    if (res.isConfirmed) HTMLFormElement.prototype.submit.call(form);
  });
});
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/../elements/sbadmin_layout.php';
