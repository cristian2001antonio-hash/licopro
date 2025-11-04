// assets/js/Inventario.js
(function () {
  function init() {
    var $ = window.jQuery;
    if (!$) { console.error('Inventario.js: jQuery no cargó'); return; }

    // --- DataTable (Inventario) ---
    var $tbl = $('#tablaInventario');
    if ($.fn.dataTable.isDataTable($tbl)) $tbl.DataTable().destroy();

    var dtOpts = {
      pageLength: 25,
      language: { url: 'https://cdn.datatables.net/plug-ins/1.13.8/i18n/es-ES.json' },
      dom: 'Bfrtip'
    };

    if ($.fn.dataTable && $.fn.dataTable.Buttons) {
      dtOpts.buttons = [
        { extend: 'excelHtml5', title: 'Inventario' },
        { extend: 'pdfHtml5',   title: 'Inventario', orientation: 'landscape', pageSize: 'A4' },
        { extend: 'print',      title: 'Inventario' }
      ];
    } else {
      dtOpts.dom = 'frtip';
      console.warn('Inventario.js: DataTables Buttons no está cargado (export no disponible).');
    }

    $tbl.DataTable(dtOpts);
    $tbl.find('thead th').addClass('text-center align-middle');

    // Modal: editar precio de compra
    $('#modalPrecioCompra').on('show.bs.modal', function (e) {
      var btn = $(e.relatedTarget);
      if (!btn || !btn.length) return;
      $('#inpIdInventario').val(btn.data('id') || '');
      $('#inpPrecioCompra').val(btn.data('compra') || '0.00');
    });

    // Desactivar auto-modal de Bootstrap en el botón "Ver" del Kardex
    $('[data-bs-target="#modalKardex"]').removeAttr('data-bs-toggle data-bs-target');
  }

  // ===== Helpers =====
  function badgeTipo(tipo) {
    var t = (tipo || '').toUpperCase();
    if (t === 'COMPRA') return '<span class="badge bg-success">COMPRA</span>';
    if (t === 'VENTA')  return '<span class="badge bg-danger">VENTA</span>';
    return '<span class="badge bg-secondary">' + (tipo || '') + '</span>';
  }
  function fmtNum(n){ return Number(n || 0).toLocaleString('es-ES'); }
  function fmtMoney(n){ return '$' + Number(n || 0).toLocaleString('es-ES',{minimumFractionDigits:2,maximumFractionDigits:2}); }
  function pad2(v){ return String(v).padStart(2,'0'); }

  // === NUEVO: alerta con el estilo del ejemplo (SweetAlert2) ===
  function niceAlert({ title='Error', text='', icon='error' } = {}) {
    if (window.Swal && typeof window.Swal.fire === 'function') {
      window.Swal.fire({
        icon,                              // 'error' por defecto (❌ rojo)
        title,                             // "Error"
        text,                              // mensaje
        confirmButtonText: 'OK',
        confirmButtonColor: '#6C63FF',     // botón morado como en la captura
        width: '36rem',
        allowOutsideClick: true,
        allowEscapeKey: true
      });
    } else {
      // Fallback simple si no está SweetAlert2
      window.alert((title ? title + '\n\n' : '') + (text || ''));
    }
  }

  function parseToLocalDate(s){
    if (!s) return null;
    s = String(s).trim();
    if (s === '0000-00-00' || s === '0000-00-00 00:00:00') return null;
    var isoLike = s.replace(' ', 'T');
    var d = new Date(isoLike);
    if (!isNaN(d)) return d;
    var m = s.match(/^(\d{4})[-\/](\d{2})[-\/](\d{2})(?:[ T](\d{2}):(\d{2})(?::(\d{2}))?)?$/);
    if (m){
      var y=+m[1], M=+m[2]-1, D=+m[3], hh=+(m[4]||0), mm=+(m[5]||0), ss=+(m[6]||0);
      return new Date(y,M,D,hh,mm,ss);
    }
    return null;
  }
  function timeAgo(d){
    var diffSec=Math.floor((Date.now()-d.getTime())/1000);
    if (diffSec<60) return 'hace '+diffSec+' s';
    var min=Math.floor(diffSec/60);
    if (min<60) return 'hace '+min+' min';
    var hrs=Math.floor(min/60);
    if (hrs<24) return 'hace '+hrs+' h';
    var days=Math.floor(hrs/24);
    if (days<30) return 'hace '+days+' día'+(days===1?'':'s');
    var months=Math.floor(days/30);
    if (months<12) return 'hace '+months+' mes'+(months===1?'':'es');
    var years=Math.floor(days/365);
    return 'hace '+years+' año'+(years===1?'':'s');
  }

  function fmtFechaKardex2Line(s){
    var d = parseToLocalDate(s);
    if (!d) return { html:'-', ts:0 };
    var dd = pad2(d.getDate()), mm = pad2(d.getMonth()+1), yyyy = d.getFullYear();
    var hh = pad2(d.getHours()), mi = pad2(d.getMinutes()), ss = pad2(d.getSeconds());
    var fecha = dd + '/' + mm + '/' + yyyy;
    var hora  = hh + ':' + mi + ':' + ss;
    var rel   = timeAgo(d);
    var html  =
      '<div class="text-nowrap" title="'+ rel.replace(/"/g,'&quot;') +'">' +
        '<div class="fw-semibold">'+ fecha +'</div>' +
        '<div class="small text-muted">'+ hora +'</div>' +
      '</div>';
    return { html: html, ts: d.getTime() };
  }

  // ===== Render del Kardex (solo cuando hay filas) =====
  function renderKardex(nombre, rows){
    var $ = window.jQuery;
    var $k = $('#tablaKardex');

    if ($.fn.dataTable.isDataTable($k)) $k.DataTable().clear().destroy();

    rows.sort(function(a,b){
      var da = new Date((a.fecha||'').replace(' ','T')).getTime() || 0;
      var db = new Date((b.fecha||'').replace(' ','T')).getTime() || 0;
      if (da !== db) return da - db;
      return (a.idKardex||0) - (b.idKardex||0);
    });

    var html = rows.map(function (r) {
      var f2     = fmtFechaKardex2Line(r.fecha || '');
      var tipo   = (r.tipo || '').toUpperCase();
      var ref    = r.idReferencia || '';
      var ent    = Number(r.entrada || 0);
      var sal    = Number(r.salida  || 0);
      var exi    = Number(r.existencia || 0);
      var cCompra= Number(r.cCompra || 0);
      var pVenta = Number(r.pVenta || 0);
      var cProm  = Number(r.costoPromedio || 0);
      var coment = r.comentario || '';

      var subtotal = (tipo === 'VENTA') ? (pVenta * sal) : ((cCompra || cProm) * ent);
      var utilidad = (tipo === 'VENTA') ? ((pVenta - cProm) * sal) : 0;

      return '' +
        '<tr>' +
          '<td data-order="'+ f2.ts +'">' + f2.html + '</td>' +
          '<td>' + badgeTipo(tipo) + '</td>' +
          '<td>' + ref + '</td>' +
          '<td class="text-end text-success fw-semibold">' + fmtNum(ent) + '</td>' +
          '<td class="text-end text-danger  fw-semibold">' + fmtNum(sal) + '</td>' +
          '<td class="text-end">' + fmtNum(exi) + '</td>' +
          '<td class="text-end">' + fmtMoney(cCompra) + '</td>' +
          '<td class="text-end">' + fmtMoney(pVenta)  + '</td>' +
          '<td class="text-end">' + fmtMoney(cProm)   + '</td>' +
          '<td class="text-end">' + fmtMoney(subtotal) + '</td>' +
          '<td class="text-end">' + fmtMoney(utilidad) + '</td>' +
          '<td>' + $('<div>').text(coment).html() + '</td>' +
        '</tr>';
    }).join('');

    $k.find('tbody').html(html);

    var opts = {
      pageLength: 10,
      stateSave: false,
      language: { url: 'https://cdn.datatables.net/plug-ins/1.13.8/i18n/es-ES.json' },
      dom: 'Bfrtip',
      order: [[0, 'asc']],
      columnDefs: [{ targets: 0, type: 'num' }]
    };
    if ($.fn.dataTable && $.fn.dataTable.Buttons) {
      var stamp = new Date().toISOString().slice(0,19).replace('T',' ');
      var title = 'Kardex - ' + nombre + ' ('+stamp+')';
      opts.buttons = [
        { extend: 'excelHtml5', title: title },
        { extend: 'pdfHtml5',   title: title, orientation: 'landscape', pageSize: 'A4' },
        { extend: 'print',      title: title }
      ];
    } else {
      opts.dom = 'frtip';
    }

    var dt = $k.DataTable(opts);
    $k.find('thead th').addClass('text-center align-middle');

    function parseNumber(cell){
      if (typeof cell === 'number') return cell;
      var txt = String(cell).replace(/<[^>]*>/g,'');
      txt = txt.replace(/[^\d\.,-]/g,'').replace(/\./g,'').replace(',', '.');
      var n = parseFloat(txt);
      return isNaN(n) ? 0 : n;
    }
    function sumCol(idx){
      var data = dt.column(idx, { search: 'applied' }).data().toArray();
      return data.reduce(function (acc,v){ return acc + parseNumber(v); }, 0);
    }
    function lastCol(idx){
      var arr = dt.column(idx, { order: 'current', search: 'applied' }).data().toArray();
      if (!arr.length) return 0;
      return parseNumber(arr[arr.length - 1]);
    }

    function renderTotals(){
      var totalEnt  = sumCol(3);
      var totalSal  = sumCol(4);
      var exiActual = lastCol(5);
      var promAct   = lastCol(8);
      var utilTotal = sumCol(10);

      $('#tfEnt').text(fmtNum(totalEnt));
      $('#tfSal').text(fmtNum(totalSal));
      $('#tfExi').text(fmtNum(exiActual));
      $('#tfProm').text(fmtMoney(promAct));

      var $tfSub = $('#tfSub'); // quitar total del Subtotal
      if ($tfSub.length) $tfSub.text('');

      $('#tfUtil').text(fmtMoney(utilTotal));
    }

    dt.on('draw', renderTotals);
    renderTotals();
  }

  // ========== Interceptor del botón "Ver" ==========
  $(document).on('click', '.btn-ver-kardex', function (ev) {
    ev.preventDefault();
    ev.stopPropagation();
    if (typeof ev.stopImmediatePropagation === 'function') ev.stopImmediatePropagation();

    var $btn   = $(this);
    $btn.removeAttr('data-bs-toggle data-bs-target'); // asegurar bloqueo
    var idProd = parseInt($btn.data('idproducto') || 0, 10);
    var nombre = ($btn.data('nombre') || '').toString();
    if (!idProd) return;

    var $k = $('#tablaKardex');
    $k.find('tbody').html('<tr><td colspan="12" class="text-center text-muted">Cargando…</td></tr>');

    $.ajax({
      url: 'index.php',
      method: 'GET',
      dataType: 'json',
      data: { controller: 'inventario', action: 'kardex', idProducto: idProd }
    }).done(function (resp) {
      var rows = (resp && resp.ok === true && Array.isArray(resp.rows)) ? resp.rows : [];

      if (rows.length === 0) {
        // === NUEVO estilo solicitado: ❌ Error
        niceAlert({
          title: 'Error',
          text: 'Producto sin movimientos.',
          icon: 'error'
        });
        $k.find('tbody').html('<tr><td colspan="12" class="text-center text-muted">Sin movimientos</td></tr>');
        return; // NO abrir modal
      }

      // Sí hay movimientos → renderiza y abre modal
      renderKardex(nombre, rows);
      var modalEl = document.getElementById('modalKardex');
      var bsModal = bootstrap.Modal.getOrCreateInstance(modalEl);
      bsModal.show();
    }).fail(function (xhr) {
      niceAlert({
        title: 'Error',
        text: 'Error de red al cargar el kardex.',
        icon: 'error'
      });
      $k.find('tbody').html('<tr><td colspan="12" class="text-center text-danger">Error de red al cargar kardex.</td></tr>');
      console.error('AJAX kardex FAIL', xhr.status, xhr.responseText);
    });
  });

  // Espera a jQuery
  function whenReady(fn){
    if (window.jQuery) window.jQuery(fn);
    else {
      var tries=0, t=setInterval(function(){
        if (window.jQuery || ++tries>100){
          clearInterval(t);
          if (window.jQuery) window.jQuery(fn);
          else console.error('Inventario.js: jQuery no cargó');
        }
      },50);
    }
  }

  whenReady(init);
})();
