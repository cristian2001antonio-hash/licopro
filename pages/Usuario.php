<?php
// pages/Usuario.php
@session_start();
ob_start();

require_once __DIR__ . '/../assets/config/auth.php';

// Permite entrar a quien tenga permiso de VER (admin y trabajador)
require_can_page('usuarios.view');

// Flags de permisos para la UI
$CAN_MANAGE = can('usuarios.manage'); // solo admin true

// Para el combo de Roles (usa tu DAORol::all('')) — lo necesita el modal de crear/editar (solo admin)
$roles = class_exists('DAORol') ? DAORol::all('') : [];

// Opcional: expone flags a JS si los usas en Usuario.js
?>
<script>
  window.CAN_MANAGE_USU = <?= $CAN_MANAGE ? 'true' : 'false' ?>;
</script>

<div class="container-fluid px-4">
  <h1 class="mt-4">Usuarios</h1>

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
      <span><i class="fas fa-user me-1"></i>Listado de Usuarios</span>

      <?php if ($CAN_MANAGE): // solo admin ve "Nuevo usuario" ?>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalCrearUsu">
          <i class="fas fa-plus me-1"></i>Nuevo usuario
        </button>
      <?php endif; ?>
    </div>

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
              <th>Código</th>
              <th>Nombre</th>
              <th>Email</th>
              <th>Teléfono</th>
              <th>Rol</th>
              <th class="text-center">Estado</th>
              <th class="text-center" style="width:150px;">Acciones</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($usuarios as $u): ?>
            <?php
              $estado = ucfirst(strtolower(trim($u['estado'] ?? 'Inactivo')));
              $isActivo = ($estado === 'Activo');
            ?>
            <tr data-id="<?= (int)$u['idUsuario'] ?>">
              <td><?= (int)$u['idUsuario'] ?></td>
              <td><?= htmlspecialchars($u['codigoUsu'] ?? '') ?></td>
              <td><?= htmlspecialchars(($u['nombre'] ?? '').' '.($u['apellido'] ?? '')) ?></td>
              <td><?= htmlspecialchars($u['email'] ?? '') ?></td>
              <td><?= htmlspecialchars($u['telefono'] ?? '') ?></td>
              <td><?= htmlspecialchars($u['rolNombre'] ?? '') ?></td>

              <td class="td-estado align-middle text-center">
                <div class="d-flex justify-content-center align-items-center" style="min-height:24px;">
                  <?php if ($isActivo): ?>
                    <span class="estado-dot activo" title="Activo"></span>
                  <?php else: ?>
                    <span class="estado-dot inactivo" title="Inactivo"></span>
                  <?php endif; ?>
                </div>
              </td>

              <td class="align-middle">
                <div class="d-flex justify-content-center align-items-center gap-2">

                  <!-- Ver: SIEMPRE visible -->
                  <button
                    class="btn btn-info btn-icon px-2 py-1 btn-view"
                    title="Ver detalle"
                    data-id="<?= (int)$u['idUsuario'] ?>"
                    data-codigo="<?= htmlspecialchars($u['codigoUsu'] ?? '', ENT_QUOTES) ?>"
                    data-nombre="<?= htmlspecialchars($u['nombre'] ?? '', ENT_QUOTES) ?>"
                    data-apellido="<?= htmlspecialchars($u['apellido'] ?? '', ENT_QUOTES) ?>"
                    data-email="<?= htmlspecialchars($u['email'] ?? '', ENT_QUOTES) ?>"
                    data-telefono="<?= htmlspecialchars($u['telefono'] ?? '', ENT_QUOTES) ?>"
                    data-dui="<?= htmlspecialchars($u['dui'] ?? '', ENT_QUOTES) ?>"
                    data-direccion="<?= htmlspecialchars($u['direccion'] ?? '', ENT_QUOTES) ?>"
                    data-fecha="<?= htmlspecialchars($u['fechaNacimiento'] ?? '', ENT_QUOTES) ?>"
                    data-rol="<?= htmlspecialchars($u['rolNombre'] ?? '', ENT_QUOTES) ?>"
                    data-bs-toggle="modal" data-bs-target="#modalDetalleUsu">
                    <i class="fas fa-eye"></i>
                  </button>

                  <?php if ($CAN_MANAGE): ?>
                    <!-- Editar: solo admin (gris si Inactivo) -->
                    <button
                      class="btn <?= $isActivo ? 'btn-warning' : 'btn-secondary' ?> btn-icon btn-edit px-2 py-1"
                      title="<?= $isActivo ? 'Editar' : 'Solo se puede editar si el Usuario está Activo' ?>"
                      data-active="<?= $isActivo ? '1' : '0' ?>"
                      data-id="<?= (int)$u['idUsuario'] ?>"
                      data-codigo="<?= htmlspecialchars($u['codigoUsu'] ?? '', ENT_QUOTES) ?>"
                      data-nombre="<?= htmlspecialchars($u['nombre'] ?? '', ENT_QUOTES) ?>"
                      data-apellido="<?= htmlspecialchars($u['apellido'] ?? '', ENT_QUOTES) ?>"
                      data-email="<?= htmlspecialchars($u['email'] ?? '', ENT_QUOTES) ?>"
                      data-telefono="<?= htmlspecialchars($u['telefono'] ?? '', ENT_QUOTES) ?>"
                      data-dui="<?= htmlspecialchars($u['dui'] ?? '', ENT_QUOTES) ?>"
                      data-direccion="<?= htmlspecialchars($u['direccion'] ?? '', ENT_QUOTES) ?>"
                      data-fecha="<?= htmlspecialchars($u['fechaNacimiento'] ?? '', ENT_QUOTES) ?>"
                      data-idrol="<?= (int)$u['idRol'] ?>"
                      <?= $isActivo ? 'data-bs-toggle="modal" data-bs-target="#modalEditarUsu"' : '' ?>
                    >
                      <i class="fas fa-pencil-alt"></i>
                    </button>

                    <!-- Activar/Inactivar: solo admin -->
                    <button
                      class="btn <?= $isActivo ? 'btn-danger' : 'btn-success' ?> btn-icon px-2 py-1 btn-toggle-estado"
                      title="<?= $isActivo ? 'Desactivar' : 'Activar' ?>"
                      data-id="<?= (int)$u['idUsuario'] ?>">
                      <i class="fas <?= $isActivo ? 'fa-user-slash' : 'fa-user-check' ?>"></i>
                    </button>
                  <?php endif; ?>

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

<!-- ===== Modales ===== -->

<!-- Modal Detalle: visible para todos -->
<div class="modal fade" id="modalDetalleUsu" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-id-card me-2"></i>Detalle de Usuario</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label fw-semibold">Código</label><div id="det_codigo"></div></div>
          <div class="col-md-6"><label class="form-label fw-semibold">Rol</label><div id="det_rol"></div></div>
          <div class="col-md-6"><label class="form-label fw-semibold">Nombre</label><div id="det_nombre"></div></div>
          <div class="col-md-6"><label class="form-label fw-semibold">Apellido</label><div id="det_apellido"></div></div>
          <div class="col-md-6"><label class="form-label fw-semibold">Fecha de Nacimiento</label><div id="det_fecha"></div></div>
          <div class="col-md-6"><label class="form-label fw-semibold">Teléfono</label><div id="det_telefono"></div></div>
          <div class="col-md-6"><label class="form-label fw-semibold">DUI</label><div id="det_dui"></div></div>
          <div class="col-md-6"><label class="form-label fw-semibold">Email</label><div id="det_email"></div></div>
          <div class="col-md-6"><label class="form-label fw-semibold">Dirección</label><div id="det_direccion"></div></div>
          <div class="col-md-12"><label class="form-label fw-semibold">Estado</label><div id="det_estado"></div></div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cerrar</button>
      </div>
    </div>
  </div>
</div>

<?php if ($CAN_MANAGE): // Crear y Editar solo para admin ?>
<!-- Modal Crear -->
<div class="modal fade" id="modalCrearUsu" tabindex="-1" aria-hidden="true"
     data-has-errors="<?= !empty($errorsCreate) ? '1' : '0' ?>">
  <div class="modal-dialog modal-lg">
    <form class="modal-content" method="post"
          action="index.php?controller=usuario&action=store"
          autocomplete="off" id="formCrearUsu">
      <!-- honeypots -->
      <input type="text" autocomplete="off" tabindex="-1" aria-hidden="true" style="position:absolute;left:-10000px;top:auto;width:1px;height:1px;opacity:0">
      <input type="password" autocomplete="new-password" tabindex="-1" aria-hidden="true" style="position:absolute;left:-10000px;top:auto;width:1px;height:1px;opacity:0">

      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Nuevo Usuario</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Nombre <span class="text-danger">*</span></label>
            <input type="text" name="nombre" required class="form-control"
                   autocomplete="off" inputmode="text" autocapitalize="words"
                   pattern="[A-Za-zÀ-ÿ\s']{2,60}"
                   oninput="this.value=this.value.replace(/[^A-Za-zÀ-ÿ\s']/g,'')"
                   value="<?= htmlspecialchars($oldCreate['nombre'] ?? '') ?>">
          </div>

          <div class="col-md-6">
            <label class="form-label">Apellido <span class="text-danger">*</span></label>
            <input type="text" name="apellido" required class="form-control"
                   autocomplete="off" inputmode="text" autocapitalize="words"
                   pattern="[A-Za-zÀ-ÿ\s']{2,60}"
                   oninput="this.value=this.value.replace(/[^A-Za-zÀ-ÿ\s']/g,'')"
                   value="<?= htmlspecialchars($oldCreate['apellido'] ?? '') ?>">
          </div>

          <div class="col-md-6">
            <label class="form-label">Rol <span class="text-danger">*</span></label>
            <select name="idRol" class="form-select" required autocomplete="off">
              <option value="">Seleccione…</option>
              <?php foreach ($roles as $r): ?>
                <option value="<?= (int)$r['idRol'] ?>" <?= ((int)($oldCreate['idRol'] ?? 0) === (int)$r['idRol'])?'selected':'' ?>>
                  <?= htmlspecialchars($r['nombre']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-md-6">
            <label class="form-label">Fecha Nac. <span class="text-danger">*</span></label>
            <input type="date" name="fechaNacimiento" id="crear_fechaNacimiento"
                   class="form-control <?= isset($errorsCreate['fechaNacimiento']) ? 'is-invalid' : '' ?>"
                   value="<?= htmlspecialchars($oldCreate['fechaNacimiento'] ?? '') ?>"
                   required max="2007-12-31" autocomplete="off">
          </div>

          <div class="col-md-6" id="grp_dui_crear">
            <label class="form-label">DUI</label>
            <input type="text" name="dui" class="form-control dui-mask <?= isset($errorsCreate['dui']) ? 'is-invalid' : '' ?>"
                   maxlength="10" placeholder="00000000-0" autocomplete="off"
                   value="<?= htmlspecialchars($oldCreate['dui'] ?? '') ?>">
            <?php if (isset($errorsCreate['dui'])): ?>
              <div class="invalid-feedback"><?= htmlspecialchars($errorsCreate['dui']) ?></div>
            <?php endif; ?>
          </div>

          <div class="col-md-6">
            <label class="form-label">Teléfono</label>
            <input type="text" name="telefono" class="form-control phone-mask <?= isset($errorsCreate['telefono']) ? 'is-invalid' : '' ?>"
                   maxlength="9" placeholder="0000-0000" autocomplete="off"
                   value="<?= htmlspecialchars($oldCreate['telefono'] ?? '') ?>">
            <?php if (isset($errorsCreate['telefono'])): ?>
              <div class="invalid-feedback"><?= htmlspecialchars($errorsCreate['telefono']) ?></div>
            <?php endif; ?>
          </div>

          <div class="col-md-6">
            <label class="form-label">Email <span class="text-danger">*</span></label>
            <input type="email" name="email" required
                   class="form-control <?= isset($errorsCreate['email']) ? 'is-invalid' : '' ?>"
                   autocomplete="off"
                   value="<?= htmlspecialchars($oldCreate['email'] ?? '') ?>">
            <?php if (isset($errorsCreate['email'])): ?>
              <div class="invalid-feedback"><?= htmlspecialchars($errorsCreate['email']) ?></div>
            <?php endif; ?>
          </div>

          <div class="col-md-6">
            <label class="form-label">Dirección</label>
            <textarea name="direccion" class="form-control" rows="1" autocomplete="off"><?= htmlspecialchars($oldCreate['direccion'] ?? '') ?></textarea>
          </div>

          <div class="col-md-6">
            <label class="form-label">Contraseña <span class="text-danger">*</span></label>
            <div class="input-group">
              <input type="password" name="contrasena" required class="form-control" id="crear_pass" autocomplete="new-password">
              <button type="button" class="btn btn-outline-secondary toggle-pass" data-target="#crear_pass"><i class="fa fa-eye"></i></button>
            </div>
          </div>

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
<div class="modal fade" id="modalEditarUsu" tabindex="-1" aria-hidden="true"
     data-open="<?= !empty($openEdit) ? '1' : '0' ?>">
  <div class="modal-dialog modal-lg">
    <form class="modal-content" method="post" action="index.php?controller=usuario&action=update"
          autocomplete="off" id="formEditarUsu">

      <!-- honeypots -->
      <input type="text" autocomplete="off" tabindex="-1" aria-hidden="true" style="position:absolute;left:-10000px;top:auto;width:1px;height:1px;opacity:0">
      <input type="password" autocomplete="new-password" tabindex="-1" aria-hidden="true" style="position:absolute;left:-10000px;top:auto;width:1px;height:1px;opacity:0">

      <input type="hidden" name="idUsuario" id="edit_idUsuario"
             value="<?= isset($oldEdit['idUsuario']) ? (int)$oldEdit['idUsuario'] : '' ?>">
      <input type="hidden" name="codigoUsu" id="edit_codigo" value="<?= htmlspecialchars($oldEdit['codigoUsu'] ?? '') ?>">

      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-pencil-alt me-2"></i>Editar Usuario</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Nombre <span class="text-danger">*</span></label>
            <input type="text" name="nombre" id="edit_nombre" required class="form-control"
                   autocomplete="off" inputmode="text" autocapitalize="words"
                   pattern="[A-Za-zÀ-ÿ\s']{2,60}"
                   oninput="this.value=this.value.replace(/[^A-Za-zÀ-ÿ\s']/g,'')"
                   value="<?= htmlspecialchars($oldEdit['nombre'] ?? '') ?>">
          </div>

          <div class="col-md-6">
            <label class="form-label">Apellido <span class="text-danger">*</span></label>
            <input type="text" name="apellido" id="edit_apellido" required class="form-control"
                   autocomplete="off" inputmode="text" autocapitalize="words"
                   pattern="[A-Za-zÀ-ÿ\s']{2,60}"
                   oninput="this.value=this.value.replace(/[^A-Za-zÀ-ÿ\s']/g,'')"
                   value="<?= htmlspecialchars($oldEdit['apellido'] ?? '') ?>">
          </div>

          <div class="col-md-6">
            <label class="form-label">Fecha de Nacimiento <span class="text-danger">*</span></label>
            <input type="date" name="fechaNacimiento" id="edit_fechaNacimiento"
                   class="form-control <?= isset($errorsEdit['fechaNacimiento']) ? 'is-invalid' : '' ?>"
                   value="<?= htmlspecialchars($oldEdit['fechaNacimiento'] ?? '') ?>"
                   required max="2007-12-31" autocomplete="off">
          </div>

          <div class="col-md-6" id="grp_dui_editar">
            <label class="form-label">DUI</label>
            <input type="text" name="dui" id="edit_dui"
                   class="form-control dui-mask <?= isset($errorsEdit['dui']) ? 'is-invalid' : '' ?>"
                   maxlength="10" placeholder="00000000-0" autocomplete="off"
                   value="<?= htmlspecialchars($oldEdit['dui'] ?? '') ?>">
            <?php if (isset($errorsEdit['dui'])): ?>
              <div class="invalid-feedback d-block"><?= htmlspecialchars($errorsEdit['dui']) ?></div>
            <?php endif; ?>
            <small class="text-muted d-block">Se solicita solo a mayores de 18 años.</small>
          </div>

          <div class="col-md-6">
            <label class="form-label">Email <span class="text-danger">*</span></label>
            <input type="email" name="email" id="edit_email" required
                   class="form-control <?= isset($errorsEdit['email']) ? 'is-invalid' : '' ?>"
                   autocomplete="off"
                   value="<?= htmlspecialchars($oldEdit['email'] ?? '') ?>">
            <?php if (isset($errorsEdit['email'])): ?>
              <div class="invalid-feedback"><?= htmlspecialchars($errorsEdit['email']) ?></div>
            <?php endif; ?>
          </div>

          <div class="col-md-6">
            <label class="form-label">Teléfono</label>
            <input type="text" name="telefono" id="edit_telefono"
                   class="form-control phone-mask <?= isset($errorsEdit['telefono']) ? 'is-invalid' : '' ?>"
                   maxlength="9" placeholder="0000-0000" autocomplete="off"
                   value="<?= htmlspecialchars($oldEdit['telefono'] ?? '') ?>">
            <?php if (isset($errorsEdit['telefono'])): ?>
              <div class="invalid-feedback d-block"><?= htmlspecialchars($errorsEdit['telefono']) ?></div>
            <?php endif; ?>
          </div>

          <div class="col-md-6">
            <label class="form-label">Dirección</label>
            <textarea name="direccion" id="edit_direccion" class="form-control" rows="1" autocomplete="off"><?= htmlspecialchars($oldEdit['direccion'] ?? '') ?></textarea>
          </div>

          <div class="col-md-3">
            <label class="form-label">Rol <span class="text-danger">*</span></label>
            <select name="idRol" id="edit_idRol" class="form-select" required autocomplete="off">
              <option value="">Seleccione…</option>
              <?php foreach ($roles as $r): ?>
                <option value="<?= (int)$r['idRol'] ?>" <?= ((int)($oldEdit['idRol'] ?? 0) === (int)$r['idRol'])?'selected':'' ?>>
                  <?= htmlspecialchars($r['nombre']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-md-6">
            <label class="form-label">Nueva contraseña (OPCIONAL)</label>
            <div class="input-group">
              <input type="password" name="contrasena" class="form-control" id="edit_pass"
                     placeholder="Déjelo vacío si no desea cambiarla" autocomplete="new-password">
              <button type="button" class="btn btn-outline-secondary toggle-pass" data-target="#edit_pass">
                <i class="fa fa-eye"></i>
              </button>
            </div>
          </div>

        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="submit" class="btn btn-primary">Actualizar</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<?php
// Cache-buster para el JS
$pageScripts = '<script src="assets/js/Usuario.js?v=3"></script>';
$content = ob_get_clean();
require __DIR__ . '/../elements/sbadmin_layout.php';
