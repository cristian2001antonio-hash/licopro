<div class="container-fluid px-4 pt-3">
<h4 class="mb-3 text-secondary">Reportes · Ventas Totales</h4>

  <!-- Filtros -->
  <div class="row g-3 align-items-end">
    <div class="col-12 col-md-3">
      <label for="selRango" class="form-label text-muted">Rango</label>
      <select id="selRango" class="form-select">
  <option value="today">Hoy</option>
  <option value="this_week">Esta semana</option>
  <option value="this_month">Este mes</option>
  <option value="custom">Personalizado</option>
</select>
    </div>
    <div class="col-6 col-md-2">
      <label for="inpStart" class="form-label text-muted">Desde</label>
      <input type="date" id="inpStart" class="form-control" disabled>
    </div>
    <div class="col-6 col-md-2">
      <label for="inpEnd"   class="form-label text-muted">Hasta</label>
      <input type="date" id="inpEnd" class="form-control" disabled>
    </div>
    <div class="col-12 col-md-3">
      <button id="btnAplicar" class="btn btn-primary">
        <i class="fa fa-rotate me-2"></i>Aplicar
      </button>
    </div>
  </div>

 <!-- Tarjetas -->
  <!-- KPIs -->
<!-- KPIs (Bootstrap puro) -->
<div class="row row-cols-1 row-cols-md-3 g-3 mt-2">
  <div class="col">
    <div class="card bg-dark text-white border-0 shadow-sm h-100">
      <div class="card-body">
        <div class="small text-uppercase text-white-50 fw-semibold">VENTAS TOTALES</div>
        <div id="lblTotal" class="display-6 fw-bold">$0.00</div>
      </div>
    </div>
  </div>

  <div class="col">
    <div class="card bg-dark text-white border-0 shadow-sm h-100">
      <div class="card-body">
        <div class="small text-uppercase text-white-50 fw-semibold">FACTURAS</div>
        <div id="lblTickets" class="display-6 fw-bold">0</div>
      </div>
    </div>
  </div>

  <div class="col">
    <div class="card bg-dark text-white border-0 shadow-sm h-100">
      <div class="card-body">
        <div class="small text-uppercase text-white-50 fw-semibold">FACTURA PROMEDIO</div>
        <div id="lblTicketProm" class="display-6 fw-bold">$0.00</div>
      </div>
    </div>
  </div>
</div>



  <!-- Tabla -->
   <h5 class="mt-4">Desglose por dia</h5>
  <div class="card mt-3">
    <div class="card-body">
      <table id="tblVentasDia" class="display" style="width:100%"></table>
    </div>
  </div>

<div class="card mt-3">
  <div class="card-body">
    <h6 class="card-title mb-3">Tendencia de ventas</h6>
    <canvas id="chVentas" height="90"></canvas>
  </div>
</div>
</div>

<?php ob_start(); ?>
<script>
let dt;
let chVentas = null;

// 1) ÚNICA función de moneda (hoisted y usable en todo el script)
function money(v) {
  const n = Number(v);
  if (!isFinite(n)) return '$0.00';
  return new Intl.NumberFormat('es-SV', {
    style: 'currency', currency: 'USD',
    minimumFractionDigits: 2, maximumFractionDigits: 2
  }).format(n);
}
window.money = money; // opcional

// 2) Chart de tendencia
function pintarChart(porDia) {
const labels = porDia.map(r => formatearFecha(r.fecha));

  const ventas = porDia.map(r => Number(r.ventas || 0));
  const ctx = document.getElementById('chVentas');

  if (chVentas) chVentas.destroy();
  chVentas = new Chart(ctx, {
    type: 'line',
    data: { labels, datasets: [{ label:'Ventas', data: ventas, tension:0.25, pointRadius:3, borderWidth:2, fill:false }]},
    options: {
      responsive:true,
      plugins:{ legend:{display:false}, tooltip:{ callbacks:{ label: (c)=>' '+money(c.parsed.y) } } },
      scales:{ x:{ ticks:{ autoSkip:true, maxTicksLimit:12 } }, y:{ beginAtZero:true, ticks:{ callback:v=>money(v) } } }
    }
  });
}



// Claves de storage
const LS_RANGE = 'repVentas.range';
const LS_START = 'repVentas.start';
const LS_END   = 'repVentas.end';

function loadPrefs() {
  const range = localStorage.getItem(LS_RANGE) || 'this_month';
  const start = localStorage.getItem(LS_START) || '';
  const end   = localStorage.getItem(LS_END)   || '';
  return { range, start, end };
}

function applyUIFromPrefs(pref) {
  const sel = document.getElementById('selRango');
  const s   = document.getElementById('inpStart');
  const e   = document.getElementById('inpEnd');

  sel.value = pref.range;
  const custom = pref.range === 'custom';
  s.disabled = e.disabled = !custom;
  s.value = custom ? pref.start : '';
  e.value = custom ? pref.end   : '';
}

function savePrefs() {
  const range = document.getElementById('selRango').value;
  localStorage.setItem(LS_RANGE, range);
  if (range === 'custom') {
    localStorage.setItem(LS_START, document.getElementById('inpStart').value || '');
    localStorage.setItem(LS_END,   document.getElementById('inpEnd').value   || '');
  } else {
    localStorage.removeItem(LS_START);
    localStorage.removeItem(LS_END);
  }
}


// ---- Tu cargar() no cambia salvo que ahora guardamos prefs antes de pedir datos
function cargar() {
  const range = document.getElementById('selRango').value;
  const s     = document.getElementById('inpStart').value;
  const e     = document.getElementById('inpEnd').value;

  // guarda preferencia
  savePrefs(range, s, e);

  const qs = new URLSearchParams({ range });
  if (range === 'custom') {
    if (s) qs.append('start', s);
    if (e) qs.append('end', e);
  }

  fetch('index.php?controller=reportes&action=ventasResumenApi&' + qs.toString())
    .then(r => r.json())
    .then(r => {
      if (!r.ok) throw new Error(r.error || 'Error');
      // ... resto igual (tarjetas + tabla + chart)
      document.getElementById('lblTotal').textContent      = money(r.total.total_ventas);
      document.getElementById('lblTickets').textContent    = r.total.tickets || 0;
      document.getElementById('lblTicketProm').textContent = money(r.total.ticket_prom);

      if (dt) { dt.destroy(); document.getElementById('tblVentasDia').innerHTML=''; }
     dt = new DataTable('#tblVentasDia', {
  data: r.porDia,
  columns: [
    {
      title: 'Fecha',
      data: 'fecha',
      render: function (data, type) {
        // Para mostrar → dd/mm/yyyy ; para ordenar/buscar → ISO original
        return (type === 'display') ? formatearFecha(data) : data;
      }
    },
    { title:'Facturas', data:'tickets' },
    { title:'Ventas',  data:'ventas', render: d => money(d) }
  ],
  order: [[0,'asc']],
  dom: 'Bfrtip',
  buttons: ['excel','pdf','print']
});


      pintarChart(r.porDia);
    })
    .catch(err => Swal.fire('Error', err.message, 'error'));
}

// Eventos
document.getElementById('btnAplicar').addEventListener('click', cargar);
document.getElementById('selRango').addEventListener('change', (e)=>{
  const custom = e.target.value === 'custom';
  document.getElementById('inpStart').disabled = !custom;
  document.getElementById('inpEnd').disabled   = !custom;
  if (!custom) cargar();
});

// Al entrar, carga prefs → ajusta UI → pide datos
document.addEventListener('DOMContentLoaded', ()=>{
  const pref = loadPrefs();
  applyUIFromPrefs(pref);
    if (pref.range !== 'custom' || (pref.start && pref.end)) {
    cargar();
  }
});



function formatearFecha(fechaISO) {
  if (!fechaISO) return '';
  // Si viene como 'YYYY-MM-DD', evitamos new Date() para que no aplique huso.
  if (/^\d{4}-\d{2}-\d{2}$/.test(fechaISO)) {
    const [y, m, d] = fechaISO.split('-');
    return `${d}/${m}/${y}`;
  }
  // Si viniera con hora, ahí sí usamos Date.
  const d = new Date(fechaISO);
  const dia = String(d.getDate()).padStart(2, '0');
  const mes = String(d.getMonth() + 1).padStart(2, '0');
  const anio = d.getFullYear();
  return `${dia}/${mes}/${anio}`;
}



// 3) Cargar datos
/**function cargar() {
   savePrefs();
  const range = document.getElementById('selRango').value;
  const qs = new URLSearchParams({ range });
  if (range === 'custom') {
    const s = document.getElementById('inpStart').value;
    const e = document.getElementById('inpEnd').value;
    if (s) qs.append('start', s);
    if (e) qs.append('end', e);
  }

  fetch('index.php?controller=reportes&action=ventasResumenApi&' + qs.toString())
    .then(r => r.json())
    .then(r => {
      if (!r.ok) throw new Error(r.error || 'Error');

      // tarjetas
      document.getElementById('lblTotal').textContent      = money(r.total.total_ventas);
      document.getElementById('lblTickets').textContent    = r.total.tickets || 0;
      document.getElementById('lblTicketProm').textContent = money(r.total.ticket_prom);

      // tabla
      if (dt) { dt.destroy(); document.getElementById('tblVentasDia').innerHTML = ''; }
      dt = new DataTable('#tblVentasDia', {
  data: r.porDia,
  columns: [
    {
      title: 'Fecha',
      data: 'fecha',
      render: function (data, type) {
        // Para mostrar → dd/mm/yyyy ; para ordenar/buscar → ISO original
        return (type === 'display') ? formatearFecha(data) : data;
      }
    },
    { title:'Tickets', data:'tickets' },
    { title:'Ventas',  data:'ventas', render: d => money(d) }
  ],
  order: [[0,'asc']],
  dom: 'Bfrtip',
  buttons: ['excel','pdf','print']
});

      // gráfico (llamar AQUÍ donde sí existe r.porDia)
      pintarChart(r.porDia);
    })
    .catch(err => Swal.fire('Error', err.message, 'error'));
}*/

// 4) Eventos UI
document.getElementById('btnAplicar').addEventListener('click', cargar);
document.getElementById('selRango').addEventListener('change', (e)=>{
  const custom = e.target.value === 'custom';
  document.getElementById('inpStart').disabled = !custom;
  document.getElementById('inpEnd').disabled   = !custom;
  if (!custom) cargar();
});
document.addEventListener('DOMContentLoaded', cargar);
</script>
<?php $pageScripts = ob_get_clean(); ?>
