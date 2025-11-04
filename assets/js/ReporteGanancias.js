// assets/js/ReporteGanancias.js
(function(){
  const base   = 'index.php?controller=reportes&action=reporteGananciasApi';
  
  const K_D    = 'rg_desde';
  const K_H    = 'rg_hasta';

function fmtMoney(v){ 
  const n = Number(v); 
  return isFinite(n) ? new Intl.NumberFormat('es-SV', {style:'currency',currency:'USD'}).format(n) : '$0.00';
}
function fmtPct(v){
  const n = Number(v);
  return isFinite(n) ? (n*100).toFixed(1) + '%' : '0%';
}

  function getDefaultRange(){
    const d = new Date();
    const yyyy = d.getFullYear(), mm = String(d.getMonth()+1).padStart(2,'0'), dd = String(d.getDate()).padStart(2,'0');
    return { desde:`${yyyy}-${mm}-01`, hasta:`${yyyy}-${mm}-${dd}` };
  }
  const readURL = () => {
    const p = new URLSearchParams(location.search);
    const desde = p.get('desde'), hasta = p.get('hasta');
    return (desde && hasta) ? {desde,hasta} : null;
  };
  const readLS  = () => {
    const desde = localStorage.getItem(K_D), hasta = localStorage.getItem(K_H);
    return (desde && hasta) ? {desde,hasta} : null;
  };
  const setInputs = (d,h) => { document.getElementById('fechaDesde').value=d; document.getElementById('fechaHasta').value=h; };
  function saveRange(d,h){
    const url = new URL(location.href);
    url.searchParams.set('desde', d); url.searchParams.set('hasta', h);
    history.replaceState(null,'',url);
    localStorage.setItem(K_D,d); localStorage.setItem(K_H,h);
  }
  function initRange(){
    const u = readURL(); if (u){ setInputs(u.desde,u.hasta); return; }
    const s = readLS();  if (s){ setInputs(s.desde,s.hasta); return; }
    const def = getDefaultRange(); setInputs(def.desde,def.hasta); saveRange(def.desde,def.hasta);
  }
  const qs = ()=> {
    const d = document.getElementById('fechaDesde').value;
    const h = document.getElementById('fechaHasta').value;
    return `desde=${encodeURIComponent(d)}&hasta=${encodeURIComponent(h)}`;
  };

  async function cargarKPIs(){
    const r = await fetch(`${base}&dataset=kpis&${qs()}`, {cache:'no-store'});
    const j = await r.json(); const k = j.data || j;
    document.getElementById('kpiVenta').textContent    = fmtMoney(k.venta_neta||0);
    document.getElementById('kpiUtilidad').textContent = fmtMoney(k.utilidad||0);
    document.getElementById('kpiMargen').textContent   = fmtPct(k.margen||0);
    document.getElementById('kpiTicket').textContent   = fmtMoney(k.ticket_promedio||0);
  }

// ---- Helper: fecha YYYY-MM-DD -> DD/MM/YYYY, evitando TZ ----
// YYYY-MM-DD[ HH:mm:ss] -> DD/MM/YYYY (sin Date() para evitar TZ)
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


// ------------------- DataTable principal -------------------
function dtGanDia(){
  const $ = window.jQuery;
  const $t = $('#tblGanDia');
  if (!$t.length) return;

  const url = `${base}&dataset=porDia&${qs()}`;

  // Destruir de forma segura, sin vaciar <thead>/<table>
  if ($.fn.dataTable.isDataTable($t)) {
    $t.DataTable().clear().destroy();
  }

  let dt;
  try {
    dt = $t.DataTable({
      ajax: { url, dataSrc: 'data' },
      pageLength: 25,
      autoWidth: false,
      deferRender: true,
      language: { url:'https://cdn.datatables.net/plug-ins/1.13.8/i18n/es-ES.json' },
      dom:
        "<'row mb-2'<'col-sm-6'B><'col-sm-6'f>>" +   // botones izquierda / buscador derecha
        "<'row'<'col-12'tr>>" +
        "<'row mt-2'<'col-sm-5'i><'col-sm-7'p>>",
      // ⚠️ Estos botones requieren Buttons + JSZip + pdfmake cargados en el layout
      buttons: ['excelHtml5','pdfHtml5','print'],
      columns: [
        { className: 'details-control', orderable: false, data: null,
          defaultContent: '<button class="btn btn-sm btn-secondary">+</button>' },

        // Fecha: muestra DD/MM/YYYY pero ordena/busca con ISO (YYYY-MM-DD)
        { data: 'fecha', render: (d, type) => type === 'display' ? formatearFecha(d) : d },

        { data: 'venta_neta', render: fmtMoney },
        { data: 'costo',      render: fmtMoney },
        { data: 'utilidad',   render: fmtMoney },
        { data: 'margen',     render: fmtPct }
      ],
      order: [[1, 'asc']]   // 0 = botón; 1 = fecha
    });

    // Pequeño ajuste de layout
    setTimeout(() => dt.columns.adjust(), 50);
  } catch (e) {
    console.error('DT init error', e);
    return;
  }

  // --------- Detalle (por venta del día) ----------
  // delega en la tabla completa (más robusto que en tbody)
  $t.off('click', 'td.details-control > button').on('click', 'td.details-control > button', async function () {
    const tr  = $(this).closest('tr');
    const row = dt.row(tr);

    if (row.child.isShown()) { row.child.hide(); tr.removeClass('shown'); return; }

    const fechaISO = row.data().fecha;     // para API
    const fechaLbl = formatearFecha(fechaISO);   // para mostrar

    try {
      const resp = await fetch(`${base}&dataset=porVentaDia&fecha=${encodeURIComponent(fechaISO)}`, { cache:'no-store' });
      const json = await resp.json();
      const data = json && json.ok ? json.data : [];

      const html = `
        <div class="p-2">
          <strong>Ventas del ${fechaLbl}</strong>
          <div class="table-responsive">
            <table class="table table-sm table-bordered mt-2 mb-0">
              <thead class="table-light">
                <tr>
                  <th>ID Venta</th>
                  <th>Venta Neta</th>
                  <th>Costo Total</th>
                  <th>Utilidad</th>
                  <th>Margen</th>
                </tr>
              </thead>
              <tbody>
                ${data.map(r => `
                  <tr>
                    <td>${r.idVenta}</td>
                    <td>${fmtMoney(r.venta_neta)}</td>
                    <td>${fmtMoney(r.costo_total)}</td>
                    <td>${fmtMoney(r.utilidad_total)}</td>
                    <td>${fmtPct(r.margen)}</td>
                  </tr>`).join('')}
              </tbody>
            </table>
          </div>
        </div>`;
      row.child(html).show();
      tr.addClass('shown');
    } catch (err) {
      console.error('Detalle error', err);
      row.child(`<div class="p-2 text-danger">No se pudo cargar el detalle.</div>`).show();
      tr.addClass('shown');
    }
  });
}

  function dtTopProd(){
    const $ = window.jQuery, $t = $('#tblTopProd'); if(!$t.length) return;
    const url = `${base}&dataset=topProductos&lim=10&${qs()}`;
    if ($.fn.dataTable.isDataTable($t)) $t.DataTable().destroy();

    const dt = $t.DataTable({
      ajax: { url, dataSrc: 'data' },
      pageLength: 10, order: [[3,'desc']], autoWidth:false, deferRender:true,
      language: { url:'https://cdn.datatables.net/plug-ins/1.13.8/i18n/es-ES.json' },
      dom: "<'row mb-2'<'col-sm-6'B><'col-sm-6'f>>" + "<'row'<'col-12'tr>>" + "<'row mt-2'<'col-sm-5'i><'col-sm-7'p>>",
      buttons: ['excelHtml5','pdfHtml5','print'],
      columns: [
        { data:'producto' },
        { data:'venta_neta', render:fmtMoney },
        { data:'costo',      render:fmtMoney },
        { data:'utilidad',   render:fmtMoney },
        { data:'margen',     render:fmtPct   }
      ]
    });
    setTimeout(()=> dt.columns.adjust(), 50);
  }

  async function aplicar(){
    const d = document.getElementById('fechaDesde').value;
    const h = document.getElementById('fechaHasta').value;
    saveRange(d,h);
    await cargarKPIs();
    dtGanDia(); dtTopProd();
  }

  async function init(){
    initRange();
    await cargarKPIs();
    dtGanDia(); dtTopProd();

    document.getElementById('btnAplicar').addEventListener('click', aplicar);
    document.getElementById('fechaDesde').addEventListener('change', aplicar);
    document.getElementById('fechaHasta').addEventListener('change', aplicar);

    // si colapsa/expande el sidebar, reajusta columnas
    const btn = document.getElementById('sidebarToggle');
    if (btn) btn.addEventListener('click', ()=> setTimeout(()=>{
      const $ = window.jQuery;
      if ($('#tblGanDia').length && $.fn.dataTable.isDataTable('#tblGanDia')) $('#tblGanDia').DataTable().columns.adjust();
      if ($('#tblTopProd').length && $.fn.dataTable.isDataTable('#tblTopProd')) $('#tblTopProd').DataTable().columns.adjust();
    }, 300));
    window.addEventListener('resize', ()=> {
      const $ = window.jQuery;
      if ($('#tblGanDia').length && $.fn.dataTable.isDataTable('#tblGanDia')) $('#tblGanDia').DataTable().columns.adjust();
      if ($('#tblTopProd').length && $.fn.dataTable.isDataTable('#tblTopProd')) $('#tblTopProd').DataTable().columns.adjust();
    });
  }

  if (document.readyState !== 'loading') init();
  else document.addEventListener('DOMContentLoaded', init);
})();
