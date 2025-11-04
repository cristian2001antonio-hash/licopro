(function () {
  const $ = window.jQuery;

  /* ========= Helpers ========= */
  function money(v) {
    return new Intl.NumberFormat('es-SV', { style: 'currency', currency: 'USD' })
      .format(Number(v || 0));
  }

  function fmtFecha(val) {
    if (!val) return '';
    // Acepta "YYYY-MM-DD" o "YYYY-MM-DD HH:mm:ss"
    const s = String(val).split(/[ T]/)[0];
    const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(s);
    return m ? `${m[3]}/${m[2]}/${m[1]}` : val; // DD/MM/YYYY
  }

  function qs() {
    const p = new URLSearchParams();
    const s = $('#cpStart').val();
    const e = $('#cpEnd').val();
    if (s) p.append('start', s);
    if (e) p.append('end', e);
    return p.toString();
  }


  // ==== Preferencias (fechas) en localStorage ====
const LS_CP_START = 'repComprasProv.start';
const LS_CP_END   = 'repComprasProv.end';

function savePrefsFechas() {
  localStorage.setItem(LS_CP_START, document.getElementById('cpStart').value || '');
  localStorage.setItem(LS_CP_END,   document.getElementById('cpEnd').value   || '');
}

function loadPrefsFechas() {
  return {
    start: localStorage.getItem(LS_CP_START) || '',
    end:   localStorage.getItem(LS_CP_END)   || ''
  };
}



  let dt = null;

  async function cargar() {
    const url = `index.php?controller=reportes&action=reporteComprasProveedorApi&${qs()}`;

    if (dt) {
      dt.destroy();
      $('#tblComprasProv').empty();
    }

    dt = new DataTable('#tblComprasProv', {
      ajax: { url, dataSrc: 'data' },
      autoWidth: false,
      deferRender: true,
      responsive: true,
      pageLength: 25,
      language: { url: 'https://cdn.datatables.net/plug-ins/1.13.8/i18n/es-ES.json' },

      // Quitamos el filtro interno "f" porque usaremos #cpBuscar externo
      dom:
        "<'row mb-2'<'col-sm-6'B><'col-sm-6'>>" +
        "<'row'<'col-12'tr>>" +
        "<'row mt-2'<'col-sm-5'i><'col-sm-7'p>>",

      buttons: [
        { extend: 'excelHtml5', className: 'btn btn-outline-success btn-sm', title: 'Compras_por_proveedor' },
        { extend: 'pdfHtml5', className: 'btn btn-outline-danger  btn-sm', title: 'Compras_por_proveedor', orientation: 'landscape' },
        { extend: 'print', className: 'btn btn-outline-primary btn-sm', title: 'Compras por proveedor' }
      ],

      columns: [
        {
          className: 'details-control',
          orderable: false,
          data: null,
          defaultContent: '<button class="btn btn-sm btn-secondary">+</button>'
        },

        { data: 'proveedor' },
        { data: 'facturas' },
        { data: 'items' },
        { data: 'total_compra', render: money },

        // Para mostrar DD/MM/YYYY pero ordenar/buscar por el ISO crudo:
        {
          data: 'ultima_compra',
          render: (d, type) => (type === 'display' ? fmtFecha(d) : d)
        },

        {
          data: null,
          render: r => {
            const tel = r.telefono ? `Tel: ${r.telefono}` : '';
            const cor = r.correo ? (tel ? ' · ' : '') + r.correo : '';
            return (tel || cor) ? `${tel}${cor}` : '—';
          }
        },
        { data: 'estado' }
      ],

      // Orden por Total comprado desc, ajusta si prefieres por fecha: [[5,'desc']]
      order: [[4, 'desc']]
    });

    // Ajuste fino de columnas tras cargar
    setTimeout(() => dt.columns.adjust(), 50);

    // ===== Detalle por proveedor =====
    $('#tblComprasProv tbody')
      .off('click', 'td.details-control > button')
      .on('click', 'td.details-control > button', async function () {
        const tr = $(this).closest('tr');
        const row = dt.row(tr);
        if (row.child.isShown()) {
          row.child.hide();
          tr.removeClass('shown');
          return;
        }

        const r = row.data();
        const api = `index.php?controller=reportes&action=reporteComprasProveedorApi&dataset=detalle&idProveedor=${encodeURIComponent(r.idProveedor)}&${qs()}`;
        const resp = await fetch(api, { cache: 'no-store' });
        const json = await resp.json();
        const data = json.ok ? json.data : [];

        const html = `
          <div class="p-2">
            <strong>Detalle de compras: ${r.proveedor}</strong>
            <div class="table-responsive">
              <table class="table table-sm table-bordered mt-2 mb-0">
                <thead class="table-light">
                  <tr>
                    <th># Factura (idCompra)</th>
                    <th>Fecha</th>
                    <th>Ítems</th>
                    <th>Total</th>
                    <th>Productos</th>
                  </tr>
                </thead>
                <tbody>
                  ${data.map(d => `
                    <tr>
                      <td>${d.idCompra}</td>
                      <td>${fmtFecha(d.fecha)}</td>
                      <td>${d.items}</td>
                      <td>${money(d.factura_total)}</td>
                      <td>${d.productos || '—'}</td>
                    </tr>`).join('')}
                </tbody>
              </table>
            </div>
          </div>`;
        row.child(html).show();
        tr.addClass('shown');

        // Ajuste columnas tras abrir detalle
        setTimeout(() => dt.columns.adjust(), 50);
      });

    // ===== Buscador externo (#cpBuscar) =====
    const $buscar = $('#cpBuscar');
    if ($buscar.length) {
      $buscar.off('input.cp').on('input.cp', function () {
        if (dt) dt.search(this.value).draw();
      });
    }
  }

  // Eventos
  $('#cpAplicar').on('click', cargar);
  document.addEventListener('DOMContentLoaded', () => {
  const { start, end } = loadPrefsFechas();

  if (start) document.getElementById('cpStart').value = start; // formato ISO yyyy-mm-dd
  if (end)   document.getElementById('cpEnd').value   = end;

  cargar();
});

  $('#cpAplicar').on('click', function () {
  savePrefsFechas();     // <— guarda lo seleccionado
  cargar();
});
})();
