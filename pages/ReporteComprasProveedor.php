<div class="container-fluid px-4 pt-3">
  <!-- Título -->
  <h4 class="mb-3 text-secondary">Reportes · Compras por proveedor</h4>

  <!-- Card de filtros -->
  <div class="card mb-3 shadow-sm">
    <div class="card-body">
      <div class="row g-3 align-items-end">
        <!-- Campo: Desde -->
        <div class="col-12 col-md-3">
          <label for="cpStart" class="form-label mb-1 fw-semibold">Desde</label>
          <input type="date" id="cpStart" class="form-control form-control-sm" />
        </div>

        <!-- Campo: Hasta -->
        <div class="col-12 col-md-3">
          <label for="cpEnd" class="form-label mb-1 fw-semibold">Hasta</label>
          <input type="date" id="cpEnd" class="form-control form-control-sm" />
        </div>

        <!-- Botón aplicar -->
        <div class="col-12 col-md-auto">
          <button id="cpAplicar" class="btn btn-primary btn-sm mt-3 mt-md-0">
            <i class="fas fa-rotate me-1"></i> Aplicar
          </button>
        </div>

        <!-- Espaciador -->
        <div class="col d-none d-md-block"></div>

        <!-- Buscador externo -->
        <div class="col-12 col-md-4">
          <label for="cpBuscar" class="form-label mb-1 fw-semibold">Buscar</label>
          <input type="text" id="cpBuscar" class="form-control form-control-sm" placeholder="Proveedor, contacto, etc.">
        </div>
      </div>
    </div>
  </div>

  <!-- Card de tabla -->
  <div class="card shadow-sm">
    <div class="card-body">
      <table id="tblComprasProv" class="table table-striped table-hover align-middle w-100">
        <thead class="table-light">
          <tr>
            <th></th>
            <th>Proveedor</th>
            <th>Facturas</th>
            <th>Ítems</th>
            <th>Total comprado</th>
            <th>Última compra</th>
            <th>Contacto</th>
            <th>Estado</th>
          </tr>
        </thead>
      </table>
    </div>
  </div>
</div>

<script src="assets/js/ReporteComprasProveedor.js"></script>
