<?php
// pages/Bitacora.php
@session_start();
ob_start();

require_once __DIR__ . '/../assets/config/auth.php';
require_can_page('bitacora.view');

require_once __DIR__ . '/../daos/DAOBitacora.php';

// Catálogos para los filtros
$usuarios = DAOBitacora::listUsuariosLight();
$modulos  = DAOBitacora::listModulos();
$acciones = DAOBitacora::listAcciones();
?>
<div class="container-fluid px-4">
  <h1 class="mt-4">Bitácora</h1>

  <?php if (!empty($_SESSION['flash_success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
      <?= htmlspecialchars($_SESSION['flash_success']) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['flash_success']); ?>
  <?php endif; ?>

  <div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
      <span><i class="fas fa-clipboard-list me-2"></i> Registros de Bitácora</span>
    </div>

    <div class="card-body">
      <!-- Filtros -->
      <form id="formFiltros" class="row g-3 mb-3">
        <div class="col-md-3">
          <label class="form-label" for="f_desde">Desde</label>
          <input type="date" id="f_desde" name="desde" class="form-control">
        </div>
        <div class="col-md-3">
          <label class="form-label" for="f_hasta">Hasta</label>
          <input type="date" id="f_hasta" name="hasta" class="form-control">
        </div>
        <div class="col-md-3">
          <label class="form-label" for="f_usuario">Usuario</label>
          <select id="f_usuario" name="idUsuario" class="form-select">
            <option value="">Todos</option>
            <?php foreach ($usuarios as $u): ?>
              <option value="<?= (int)$u['idUsuario'] ?>"><?= htmlspecialchars($u['nombre']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label" for="f_modulo">Módulo</label>
          <select id="f_modulo" name="modulo" class="form-select">
            <option value="">Todos</option>
            <?php foreach ($modulos as $m): ?>
              <option value="<?= htmlspecialchars($m) ?>"><?= htmlspecialchars($m) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-3">
          <label class="form-label" for="f_accion">Acción</label>
          <select id="f_accion" name="accion" class="form-select">
            <option value="">Todas</option>
            <?php foreach ($acciones as $a): ?>
              <option value="<?= htmlspecialchars($a) ?>"><?= htmlspecialchars($a) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-5">
          <label class="form-label" for="f_q">Buscar texto</label>
          <input type="text" id="f_q" name="q" class="form-control" placeholder="Descripción, IP, navegador, usuario...">
        </div>

        <div class="col-md-2 align-self-end">
          <button type="button" id="btnFiltrar" class="btn btn-primary w-100">
            <i class="fas fa-search me-1"></i> Buscar
          </button>
        </div>

        <div class="col-md-2 align-self-end">
          <button type="button" id="btnLimpiar" class="btn btn-outline-secondary w-100">
            Limpiar
          </button>
        </div>
      </form>

      <style>
        #tablaBitacora{ font-size:.95rem; }
        #tablaBitacora td,#tablaBitacora th{ vertical-align:middle; }
        .desc-wrap{ max-width:100%; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .act-label{ display:inline-flex; align-items:center; gap:.4rem; }
        .act-dot{ width:8px; height:8px; border-radius:50%; display:inline-block; }
        .dot-create{ background:#1b7f3a; }
        .dot-update{ background:#1756a9; }
        .dot-delete{ background:#a01320; }
        .dot-access{ background:#925d12; }
        .dot-other { background:#5a3ec8; }
      </style>

      <!-- Tabla -->
      <div class="table-responsive">
        <table id="tablaBitacora" class="table table-striped table-bordered align-middle">
          <thead class="table-light">
            <tr>
              <th style="width:70px">ID</th>
              <th style="width:220px">Usuario</th>
              <th style="width:220px">Acción</th>
              <th style="width:220px">Módulo</th>
              <th>Descripción</th>
              <th style="width:210px">Fecha</th>
            </tr>
          </thead>
          <tbody></tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php
// Fuerza cache-busting del JS y usa defer para asegurar ejecución tras el DOM
$pageScripts = '<script src="assets/js/Bitacora.js?v=7" defer></script>';
$content = ob_get_clean();
require __DIR__ . '/../elements/sbadmin_layout.php';
