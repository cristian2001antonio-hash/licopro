<?php
// pages/Rol.php
@session_start();
ob_start();

require_once __DIR__ . '/../assets/config/auth.php'; // Para saber si es admin o trabajador

// Variables esperadas: $title, $roles, $errors, $old
?>
<script>
  window.APP_ROLE = "<?= htmlspecialchars(current_role()) ?>";
  window.IS_ADMIN = <?= is_admin() ? 'true' : 'false' ?>;
</script>

<div class="container-fluid px-4">
  <h1 class="mt-4">Roles</h1>

  <?php if (!empty($_GET['msg']) && $_GET['msg']==='creado'): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      Rol creado correctamente.
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  <?php endif; ?>

  <div class="card mb-4">
    <div class="card-header d-flex align-items-center justify-content-between">
      <span><i class="fas fa-user-shield me-1"></i>Listado de roles</span>

      <?php if (is_admin()): ?>
        <!-- Solo admin ve el botón "Nuevo rol" -->
        <button class="btn btn-primary btn-sm btn-new" data-bs-toggle="modal" data-bs-target="#modalCrearRol">
          <i class="fas fa-plus me-1"></i>Nuevo rol
        </button>
      <?php endif; ?>
    </div>
    <div class="card-body">

      <?php if (isset($_GET['q'])): ?>
        <p class="text-muted mb-2">
          Resultados: <strong><?= count($roles) ?></strong>
          <?= $_GET['q'] !== '' ? ' para “'.htmlspecialchars($_GET['q']).'”' : '' ?>
        </p>
      <?php endif; ?>

      <div class="table-responsive">
        <table class="table table-striped table-bordered align-middle" id="datatablesSimple">
          <thead class="table-light">
            <tr>
              <th>Nombre</th>
              <th>Descripción</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($roles as $r): ?>
              <tr>
                <td><?= htmlspecialchars($r['nombre']) ?></td>
                <td><?= htmlspecialchars($r['descripcion'] ?? '') ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

    </div>
  </div>
</div>

<!-- Modal: Crear Rol (solo se alcanza desde el botón que ve el admin) -->
<div class="modal fade"
     id="modalCrearRol"
     data-has-errors="<?= !empty($errors) ? '1' : '0' ?>"
     tabindex="-1"
     aria-labelledby="modalCrearRolLbl"
     aria-hidden="true">
  <div class="modal-dialog">
    <form id="formCrearRol" class="modal-content" method="post"
          action="index.php?controller=rol&action=store"
          autocomplete="off">
      <div class="modal-header">
        <h5 class="modal-title" id="modalCrearRolLbl"><i class="fas fa-plus me-2"></i>Nuevo rol</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body">
        <?php if (!empty($errors)): ?>
          <div id="alertCrearRol" class="alert alert-danger">
            <?php foreach ($errors as $e): ?><div><?= htmlspecialchars($e) ?></div><?php endforeach; ?>
          </div>
        <?php endif; ?>

        <div class="mb-3">
          <label class="form-label">Nombre <span class="text-danger">*</span></label>
          <input name="nombre" maxlength="100" required class="form-control"
                 autocomplete="off"
                 value="<?= htmlspecialchars($old['nombre'] ?? '') ?>">
        </div>
        <div class="mb-3">
          <label class="form-label">Descripción</label>
          <textarea name="descripcion" rows="3" class="form-control"
                    autocomplete="off"><?= htmlspecialchars($old['descripcion'] ?? '') ?></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="submit" class="btn btn-primary">Guardar</button>
      </div>
    </form>
  </div>
</div>

<!-- Carga el JS específico de Roles -->
<script src="assets/js/Rol.js"></script>
<?php
$content = ob_get_clean();
require __DIR__.'/../elements/sbadmin_layout.php';
