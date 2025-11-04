<?php
// pages/ReporteFlujoCaja.php
?>
<div class="container-fluid px-4 pt-3">

  <!-- Título -->
  <div class="d-flex align-items-center justify-content-between mb-3">
    <h4 class="mb-3 text-secondary">Reportes · Flujo de caja (Ventas vs Compras)</h4>
    

    <!-- Filtros -->
    <div class="d-flex align-items-center gap-2">
      <div class="d-flex flex-column">
        <label for="fcStart" class="small text-muted mb-1">Desde</label>
        <input type="date" id="fcStart" class="form-control form-control-sm" />
      </div>
      <div class="d-flex flex-column">
        <label for="fcEnd" class="small text-muted mb-1">Hasta</label>
        <input type="date" id="fcEnd" class="form-control form-control-sm" />
      </div>
      <div class="d-flex align-items-end">
        <button id="fcAplicar" class="btn btn-primary btn-sm">
          <i class="fa fa-rotate"></i> Aplicar
        </button>
      </div>
    </div>
  </div>

  <!-- KPIs -->
  <div class="row g-3 mb-3">
    <div class="col-12 col-md-4">
      <div class="card bg-dark text-white h-100">
        <div class="card-body">
          <div class="text-uppercase small text-white-50">Ventas</div>
          <div id="kpiVentas" class="display-6 fw-bold">$0.00</div>
        </div>
      </div>
    </div>
    <div class="col-12 col-md-4">
      <div class="card bg-dark text-white h-100">
        <div class="card-body">
          <div class="text-uppercase small text-white-50">Compras</div>
          <div id="kpiCompras" class="display-6 fw-bold">$0.00</div>
        </div>
      </div>
    </div>
    <div class="col-12 col-md-4">
      <div class="card h-100" style="background: linear-gradient(90deg,#1a52ff,#7b2cff);">
        <div class="card-body text-white">
          <div class="text-uppercase small text-white-50">Flujo neto</div>
          <div id="kpiFlujo" class="display-6 fw-bold">$0.00</div>
        </div>
      </div>
    </div>
  </div>

  <!-- Tabla -->
  <div class="card shadow-sm">
    <div class="card-body">
      <table id="tblFlujoCaja" class="table table-striped table-hover align-middle w-100">
        <thead class="table-light">
          <tr>
            <th style="width:40px;"></th>
            <th>Fecha</th>
            <th>Facturas</th>
            <th>Ventas</th>
            <th>Compras</th>
            <th>Flujo diario</th>
            <th>Saldo acumulado</th>
          </tr>
        </thead>
        <tbody></tbody>
      </table>
    </div>
  </div>
</div>

<!-- JS del reporte -->
<script src="assets/js/ReporteFlujoCaja.js"></script>
