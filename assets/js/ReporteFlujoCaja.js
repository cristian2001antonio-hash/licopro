(function(){
  const $ = window.jQuery;

  const money = v =>
    new Intl.NumberFormat('es-SV',{style:'currency',currency:'USD'})
      .format(Number(v||0));

  const fmtFecha = iso => {
    if (!iso) return '';
    const s = String(iso).split(/[ T]/)[0];                 // YYYY-MM-DD
    const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(s);
    return m ? `${m[3]}/${m[2]}/${m[1]}` : iso;             // DD/MM/YYYY
  };

  function qs(){
    const p = new URLSearchParams();
    const s = $('#fcStart').val();
    const e = $('#fcEnd').val();
    if (s) p.append('start', s);
    if (e) p.append('end',   e);
    return p.toString();
  }

  // Forzamos JSON o lanzamos error con el cuerpo recibido (útil si el index devolvió HTML/404)
  async function fetchJson(url){
    const resp = await fetch(url, {cache:'no-store'});
    const text = await resp.text();
    try { return JSON.parse(text); }
    catch(e){
      console.error('Respuesta no JSON:', text);
      throw new Error('Respuesta no válida (no JSON). Revisa la ruta o el 404 del controlador.');
    }
  }

  let dt = null;

  async function cargar(){
    const url = `index.php?controller=reportes&action=reporteFlujoCajaApi&${qs()}`;
    let r;
    try {
      r = await fetchJson(url);
    } catch(err){
      Swal.fire('Error', err.message, 'error');
      return;
    }
    if (!r.ok){ Swal.fire('Error', r.error||'Error', 'error'); return; }

    // KPIs
    $('#kpiVentas').text(money(r.ventas_total||0));
    $('#kpiCompras').text(money(r.compras_total||0));
    $('#kpiFlujo').text(money((r.ventas_total||0)-(r.compras_total||0)));

    // Tabla
    if (dt){ dt.destroy(); $('#tblFlujoCaja').empty(); }
    dt = new DataTable('#tblFlujoCaja',{
      data: r.rows || [],
      autoWidth:false, deferRender:true, pageLength:25, responsive:true,
      language:{ url:'https://cdn.datatables.net/plug-ins/1.13.8/i18n/es-ES.json' },
      dom: "<'row mb-2'<'col-sm-6'B><'col-sm-6'f>>" +
           "<'row'<'col-12'tr>>" +
           "<'row mt-2'<'col-sm-5'i><'col-sm-7'p>>",
      buttons: [
        { extend:'excelHtml5', className:'btn btn-outline-success btn-sm', title:'Flujo_de_caja' },
        { extend:'pdfHtml5',   className:'btn btn-outline-danger  btn-sm', title:'Flujo de caja', orientation:'landscape' },
        { extend:'print',      className:'btn btn-outline-primary btn-sm', title:'Flujo de caja' }
      ],
      columns: [
        { className:'details-control', orderable:false, data:null,
          defaultContent:'<button class="btn btn-sm btn-secondary">+</button>' },
        { data:'fecha',    title:'Fecha',    render:(d,t)=> t==='display'? fmtFecha(d):d },
        { data:'facturas', title:'Facturas' },
        { data:'ventas',   title:'Ventas',   render: money },
        { data:'compras',  title:'Compras',  render: money },
        { data:'flujo',    title:'Flujo diario',
          render:(v,t)=> t==='display'
            ? `<span class="${v>=0?'text-success':'text-danger'} fw-semibold">${money(v)}</span>`
            : v
        },
        { data:'saldo',    title:'Saldo acumulado',
          render:(v,t)=> t==='display'
            ? `<span class="${v>=0?'text-success':'text-danger'} fw-semibold">${money(v)}</span>`
            : v
        }
      ],
      order:[[1,'asc']]
    });

    // Detalle (botón +)
    $('#tblFlujoCaja tbody')
      .off('click','td.details-control > button')
      .on('click','td.details-control > button', async function(){
        const tr  = $(this).closest('tr');
        const row = dt.row(tr);
        if (row.child.isShown()){ row.child.hide(); tr.removeClass('shown'); return; }

        const fechaISO = row.data().fecha; // YYYY-MM-DD
        const api = `index.php?controller=reportes&action=reporteFlujoCajaApi&dataset=detalleDia&fecha=${encodeURIComponent(fechaISO)}`;

        let jr;
        try {
          jr = await fetchJson(api);
        } catch(e){
          Swal.fire('Aviso', 'No se pudo obtener el detalle de ese día.', 'warning');
          jr = {ok:false, data:[]};
        }
        const list = jr.ok ? (jr.data||[]) : [];

        const html = `
          <div class="p-2">
            <strong>Transacciones del ${fmtFecha(fechaISO)}</strong>
            <div class="table-responsive">
              <table class="table table-sm table-bordered mt-2 mb-0">
                <thead class="table-light">
                  <tr><th>Tipo</th><th>ID</th><th>Hora</th><th>Monto</th></tr>
                </thead>
                <tbody>
                  ${(list.length?list:[{tipo:'—',id:'—',hora:'—',monto:0}]).map(x=>`
                    <tr>
                      <td>${x.tipo==='VENTA'
                          ? '<span class="badge text-bg-success">VENTA</span>'
                          : '<span class="badge text-bg-dark">COMPRA</span>'}</td>
                      <td>${x.id}</td>
                      <td>${x.hora || '—'}</td>
                      <td class="${(Number(x.monto)||0)>=0?'text-success':'text-danger'} fw-semibold">${money(x.monto)}</td>
                    </tr>`).join('')}
                </tbody>
              </table>
            </div>
          </div>`;
        row.child(html).show(); tr.addClass('shown');
      });
  }

  function setDefaultDates() {
  const $s = $('#fcStart'), $e = $('#fcEnd');
  const today = new Date();
  const yyyy = today.getFullYear();
  const mm = String(today.getMonth() + 1).padStart(2, '0');
  const dd = String(today.getDate()).padStart(2, '0');

  const first = `${yyyy}-${mm}-01`;
  const todayISO = `${yyyy}-${mm}-${dd}`;

  if (!$s.val()) $s.val(first);
  if (!$e.val()) $e.val(todayISO);
}

 $('#fcAplicar').on('click', cargar);
document.addEventListener('DOMContentLoaded', () => {
  setDefaultDates();   // ← asegura YYYY-MM-01 ... YYYY-MM-DD (hoy)
  cargar();
});
})();
