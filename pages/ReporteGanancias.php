<?php /* pages/ReporteGanancias.php */ ?>
<div class="container-fluid px-4 pt-3">
<h4 class="mb-3 text-secondary">Reportes · Ganancia por dia y Top 10 de productos con mayor utilidad</h4>

  <div class="row g-3 align-items-end">
    <div class="col-12 col-md-3">
      <label for="fechaDesde" class="form-label mb-1">Desde</label>
      <input type="date" id="fechaDesde" class="form-control">
    </div>
    <div class="col-12 col-md-3">
      <label for="fechaHasta" class="form-label mb-1">Hasta</label>
      <input type="date" id="fechaHasta" class="form-control">
    </div>
    <div class="col-12 col-md-2">
      <button id="btnAplicar" class="btn btn-primary w-100">Aplicar</button>
    </div>
  </div>

  <div class="row g-3 mt-1">
    <?php
      $cardStyle = 'background-color:#212529; color:#f8f9fa;';
      $muted = 'style="color:#adb5bd;"';
    ?>
    <div class="col-12 col-sm-6 col-lg-3">
      <div class="card shadow-sm h-100" style="<?= $cardStyle ?>">
        <div class="card-body text-center">
          <div class="small" <?= $muted ?>>Venta Neta</div>
          <h4 id="kpiVenta" class="mb-0">$0.00</h4>
        </div>
      </div>
    </div>
    <div class="col-12 col-sm-6 col-lg-3">
      <div class="card shadow-sm h-100" style="<?= $cardStyle ?>">
        <div class="card-body text-center">
          <div class="small" <?= $muted ?>>Utilidad</div>
          <h4 id="kpiUtilidad" class="mb-0">$0.00</h4>
        </div>
      </div>
    </div>
    <div class="col-12 col-sm-6 col-lg-3">
      <div class="card shadow-sm h-100" style="<?= $cardStyle ?>">
        <div class="card-body text-center">
          <div class="small" <?= $muted ?>>Margen</div>
          <h4 id="kpiMargen" class="mb-0">0%</h4>
        </div>
      </div>
    </div>
    <div class="col-12 col-sm-6 col-lg-3">
      <div class="card shadow-sm h-100" style="<?= $cardStyle ?>">
        <div class="card-body text-center">
          <div class="small" <?= $muted ?>>Factura Promedio</div>
          <h4 id="kpiTicket" class="mb-0">$0.00</h4>
        </div>
      </div>
    </div>
  </div>

  <h5 class="mt-4">Ganancia por día</h5>
  <div class="card shadow-sm mb-4">
    <div class="card-body">
      <div class="table-responsive">
        <table id="tblGanDia" class="table table-striped table-bordered w-100">
          <thead class="table-light">
          <tr>
            <th style="width:36px;"></th>
            <th>Fecha</th>
            <th>Venta Neta</th>
            <th>Costo</th>
            <th>Utilidad</th>
            <th>Margen</th>
          </tr>
          </thead>
        </table>
      </div>
    </div>
  </div>

  <h5 class="mt-4">Top 10 productos por utilidad</h5>
  <div class="card shadow-sm mb-4">
    <div class="card-body">
      <div class="table-responsive">
        <table id="tblTopProd" class="table table-striped table-bordered w-100">
          <thead class="table-light">
          <tr>
            <th>Producto</th>
            <th>Venta Neta</th>
            <th>Costo</th>
            <th>Utilidad</th>
            <th>Margen</th>
          </tr>
          </thead>
        </table>
      </div>
    </div>
  </div>
</div>

<style>
  #tblGanDia, #tblTopProd { width:100%!important; }
  #tblGanDia th, #tblGanDia td, #tblTopProd th, #tblTopProd td { white-space:nowrap; }
</style>

<script src="assets/js/ReporteGanancias.js"></script>
