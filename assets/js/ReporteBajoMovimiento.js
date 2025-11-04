(function(){
  // Marca para probar que carga
  window.__bm = true;

  const API = 'index.php?controller=reportes&action=reporteBajoMovimientoApi';

  const $diasTxt = () => document.getElementById('bmDiasTxt');
  const $bestNombre = () => document.getElementById('bestProdNombre');
  const $bestUnd = () => document.getElementById('bestProdUnidades');
  const $bestVenta = () => document.getElementById('bestProdVenta');
  const $bestMargen = () => document.getElementById('bestProdMargen');
  const $tbl = () => document.getElementById('tblBajoMov');

  const money = n => new Intl.NumberFormat('es-SV',{style:'currency',currency:'USD'}).format(+n||0);
  const pct   = x => (((+x)||0)*100).toFixed(1)+'%';

  const sugg = (stock, ult) => {
    if (!ult) return 'Sin ventas · liquidar';
    const d = Math.round((Date.now() - new Date(ult).getTime())/86400000);
    if (d>90) return 'Muy lento · promo';
    if (d>60) return 'Lento · descuento';
    if (d>30) return 'Monitorear';
    return 'OK';
  };

  function paintBest(best, dias){
    $diasTxt().textContent = String(dias);
    if(!best){
      $bestNombre().textContent = '—';
      $bestUnd().textContent = '0';
      $bestVenta().textContent = money(0);
      $bestMargen().textContent = '0%';
      return;
    }
    $bestNombre().textContent = best.producto || '—';
    $bestUnd().textContent = best.unidades ?? 0;
    $bestVenta().textContent = money(best.venta_neta || 0);
    $bestMargen().textContent = pct(best.margen || 0);
  }

  function drawPlainTable(rows){
  // Fallback sin DataTables (misma salida visual)
  const tbl = document.getElementById('tblBajoMov');
  if (!tbl) return;

  // Crea TBODY si no existe
  let tbody = document.getElementById('tblBajoMovBody');
  if (!tbody){
    tbody = document.createElement('tbody');
    tbody.id = 'tblBajoMovBody';
    tbl.appendChild(tbody);
  }
  tbody.innerHTML = '';

  rows.forEach(r => {
    const tr = document.createElement('tr');

    // fecha formateada (mostramos) y cruda (para lógica)
    const fechaISO = r.ultima_venta ? String(r.ultima_venta).split(/[T ]/)[0] : '';
    const fechaLbl = fechaISO ? formatearFecha(fechaISO) : '—';

    tr.innerHTML = `
      <td>${r.producto}</td>
      <td>${r.stock}</td>
      <td>${money(r.costo_promedio)}</td>
      <td>${money(r.valor_inmovilizado)}</td>
      <td>${r.vendidas_ultimos_dias}</td>
      <td>${fechaLbl}</td>
      <td>${sugg(r.stock, fechaISO)}</td>
    `;
    tbody.appendChild(tr);
  });
}

  function formatearFecha(fechaISO){
  if (!fechaISO) return '—';
  const s = String(fechaISO);
  // Toma solo la parte de fecha si viniera con hora
  const iso = s.split(/[T ]/)[0];         // "YYYY-MM-DD"
  if (/^\d{4}-\d{2}-\d{2}$/.test(iso)){
    const [y,m,d] = iso.split('-');
    return `${d}/${m}/${y}`;              // DD/MM/YYYY
  }
  // Fallback (por si llega en otro formato)
  const dt = new Date(s);
  if (isNaN(dt)) return s;
  const dd = String(dt.getDate()).padStart(2,'0');
  const mm = String(dt.getMonth()+1).padStart(2,'0');
  const yy = dt.getFullYear();
  return `${dd}/${mm}/${yy}`;
}

  function drawDataTable(rows){
  const $ = window.jQuery;
  const $t = $('#tblBajoMov');
  if ($.fn.dataTable.isDataTable($t)) $t.DataTable().destroy();
  $t.find('tbody').remove();

  const hasButtons    = !!$.fn.dataTable.Buttons;
  const hasResponsive = !!$.fn.dataTable.Responsive;

  const dom = hasButtons
    ? "<'row mb-2'<'col-sm-6'B><'col-sm-6'f>>" +
      "<'row'<'col-12'tr>>" +
      "<'row mt-2'<'col-sm-5'i><'col-sm-7'p>>"
    : "<'row mb-2'<'col-sm-6'f>>" +
      "<'row'<'col-12'tr>>" +
      "<'row mt-2'<'col-sm-5'i><'col-sm-7'p>>";

  const dt = $t.DataTable({
    data: rows,
    pageLength: 25,
    responsive: hasResponsive,
    autoWidth: false,
    order: [[3,'desc']],
    language: { url: 'https://cdn.datatables.net/plug-ins/1.13.8/i18n/es-ES.json' },
    dom,
    buttons: hasButtons ? [
      { extend:'excelHtml5', className:'btn btn-outline-secondary btn-sm', title:'Bajo_movimiento' },
      { extend:'pdfHtml5',   className:'btn btn-outline-secondary btn-sm', title:'Bajo_movimiento', orientation:'landscape', pageSize:'A4' },
      { extend:'print',      className:'btn btn-outline-secondary btn-sm', title:'Bajo_movimiento' }
    ] : [],
    columns: [
      { data: 'producto' },
      { data: 'stock' },
      { data: 'costo_promedio',     render: n => new Intl.NumberFormat('es-SV',{style:'currency',currency:'USD'}).format(+n||0) },
      { data: 'valor_inmovilizado', render: n => new Intl.NumberFormat('es-SV',{style:'currency',currency:'USD'}).format(+n||0) },
      { data: 'vendidas_ultimos_dias' },
      { data: 'ultima_venta',
  render: (d, type) => {
    // Para ordenar/filtrar usamos el valor crudo; para mostrar, la fecha formateada
    if (type !== 'display') return d || '';
    return d ? formatearFecha(d) : '—';
  } },
      { data: null, render: r => {
          const ult = r.ultima_venta ? new Date(r.ultima_venta) : null;
          if (!ult) return 'Sin ventas · liquidar';
          const d = Math.round((Date.now()-ult.getTime())/86400000);
          if (d>90) return 'Muy lento · promo';
          if (d>60) return 'Lento · descuento';
          if (d>30) return 'Monitorear';
          return 'OK';
        }}
    ],
    initComplete: function(){
      // Ajuste fino de anchos si el contenedor cambia de tamaño
      this.api().columns.adjust();
      if (hasResponsive) this.api().responsive.recalc();
    }
  });

  // Si tu layout abre/cierra el sidebar y cambia el ancho,
  // puedes re-ajustar columnas al finalizar la transición:
  window.addEventListener('resize', () => {
    dt.columns.adjust();
    if (hasResponsive) dt.responsive.recalc();
  });
}

  async function load(){
    // Si tienes inputs de filtros, puedes leerlos; por ahora usamos defaults:
    const dias = 60;
    const min = 2;

    const res = await fetch(`${API}&dias=${dias}&min=${min}`, {cache:'no-store'});
    const json = await res.json();

    if (!json.ok){
      console.error('API BajoMovimiento error:', json.error);
      paintBest(null, dias);
      drawPlainTable([]);
      return;
    }

    paintBest(json.bestSeller || null, json.dias || dias);

    const rows = json.data || [];
    // Si existe DataTables, úsalo. Si no, dibuja fallback.
    if (window.jQuery && jQuery.fn && jQuery.fn.dataTable){
      drawDataTable(rows);
    } else {
      drawPlainTable(rows);
    }
  }

  function init(){
    load();
  }

  if (document.readyState !== 'loading') init();
  else document.addEventListener('DOMContentLoaded', init);
})();
