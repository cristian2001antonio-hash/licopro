<?php
// reports/factura.php
@session_start();
require_once __DIR__ . '/../assets/config/conexion.php';
require_once __DIR__ . '/../dompdf/autoload.inc.php';

use Dompdf\Dompdf;

/* =========================
   0) Configuración rápida
   ========================= */
$COMPANY = [
  'name'      => 'Licorería Mamá Fina',
  'address'   => 'San Vicente, El Salvador',
  'phone'     => '7625-3156',
  'logo_path' => __DIR__ . '/../assets/img/logo.jpg',
  'logo_height_px' => 64,   // alto del logo en px (aprox)
  // IVA opcional: pon false si no quieres mostrar IVA
  'show_vat'  => false,
  'vat_rate'  => 0.13,   // 13% (solo usado si show_vat=true)
];

/* =========================
   1) ID de la venta
   ========================= */
$idVenta = isset($_GET['idVenta']) ? (int)$_GET['idVenta'] : 0;
if ($idVenta <= 0) {
  http_response_code(400);
  die('<h3>Error: Falta el parámetro idVenta.</h3>');
}

/* =========================
   2) Encabezado + factura
   ========================= */
$stmt = $conexion->prepare("
  SELECT v.idVenta,
         v.fechaVenta,
         v.totalVenta,
         f.numeroFactura,
         f.fechaFactura,
         u.nombre,
         u.apellido
    FROM venta v
    JOIN factura f ON f.idVenta = v.idVenta
    JOIN usuario u ON u.idUsuario = v.idUsuario
   WHERE v.idVenta = ?
");
$stmt->bind_param('i', $idVenta);
$stmt->execute();
$head = $stmt->get_result()->fetch_assoc();

if (!$head) {
  http_response_code(404);
  die('<h3>Error: No se encontró la venta solicitada.</h3>');
}

/* =========================
   3) Detalle de productos
   ========================= */
$sqlDet = "
  SELECT d.idProducto,
         p.nombre,
         d.cantidad,
         d.precioUnitario,
         d.subtotal
    FROM detalleventa d
    JOIN producto p ON p.idProducto = d.idProducto
   WHERE d.idVenta = ?
";
$stDet = $conexion->prepare($sqlDet);
$stDet->bind_param('i', $idVenta);
$stDet->execute();
$det = $stDet->get_result()->fetch_all(MYSQLI_ASSOC);

/* =========================
   4) Cálculo totales
   ========================= */
$subtotal = 0.0;
foreach ($det as $d) { $subtotal += (float)$d['subtotal']; }
$iva        = $COMPANY['show_vat'] ? round($subtotal * $COMPANY['vat_rate'], 2) : 0.0;
$totalFinal = $subtotal + $iva;

/* =========================
   5) HTML
   ========================= */
$html = '<html><head><meta charset="utf-8">
<style>
@page { margin: 20mm 18mm; }
body{font-family:DejaVu Sans, sans-serif; font-size:12px; color:#111; line-height:1.25;}
h1{font-size:20px; margin:0;}
.table{width:100%; border-collapse:collapse; margin-top:8px; table-layout:fixed;}
.table th,.table td{border:1px solid #ddd; padding:6px; word-wrap:break-word;}
.table th{background:#f8f9fa;}
.text-right{text-align:right;}
.text-center{text-align:center;}
.header td{vertical-align:top;}
.header .title{font-size:18px; font-weight:bold;}
.block{border:1px solid #ddd; background:#f5f5f5; padding:6px; margin:8px 0;}
.small{font-size:11px; color:#444;}
tr, td, th { page-break-inside: avoid; }
</style></head><body>';

# Encabezado (sin NIT)
$html .= '<table width="100%" class="header"><tr>
<td style="width:60%">
  <h1>FACTURA</h1>
  <div><strong>Número:</strong> '.htmlspecialchars($head['numeroFactura']).'</div>
  <div><strong>Fecha:</strong> '.htmlspecialchars($head['fechaFactura']).'</div>

</td>
<td style="width:40%" class="text-right">
  <div class="title">'.htmlspecialchars($COMPANY['name']).'</div>
  <div>'.htmlspecialchars($COMPANY['address']).'</div>
  <div>Tel: '.htmlspecialchars($COMPANY['phone']).'</div>
</td>
</tr></table>';

# Bloque vendedor/cliente
$html .= '<div class="block">
  <strong>Vendedor:</strong> '.htmlspecialchars($head['nombre'].' '.$head['apellido']).'
</div>';

$html .= '<div class="block">
  <strong>Cliente:</strong> Consumidor final
</div>';

# Tabla detalle
$html .= '<table class="table">
  <thead>
    <tr>
      <th style="width:6%">#</th>
      <th style="width:44%">Producto</th>
      <th style="width:15%" class="text-right">Cant.</th>
      <th style="width:15%" class="text-right">Precio</th>
      <th style="width:20%" class="text-right">Subtotal</th>
    </tr>
  </thead>
  <tbody>';

$i = 1;
foreach ($det as $d) {
  $html .= '<tr>
    <td class="text-center">'.($i++).'</td>
    <td>'.htmlspecialchars($d['nombre']).'</td>
    <td class="text-right">'.(int)$d['cantidad'].'</td>
    <td class="text-right">$'.number_format((float)$d['precioUnitario'], 2).'</td>
    <td class="text-right">$'.number_format((float)$d['subtotal'], 2).'</td>
  </tr>';
}

# Totales
$html .= '<tr>
  <td colspan="4" class="text-right"><strong>Subtotal</strong></td>
  <td class="text-right">$'.number_format($subtotal, 2).'</td>
</tr>';

if ($COMPANY['show_vat']) {
  $html .= '<tr>
    <td colspan="4" class="text-right"><strong>IVA '.(int)($COMPANY['vat_rate']*100).'%</strong></td>
    <td class="text-right">$'.number_format($iva, 2).'</td>
  </tr>';
}

$html .= '<tr>
  <td colspan="4" class="text-right"><strong>Total</strong></td>
  <td class="text-right"><strong>$'.number_format($totalFinal, 2).'</strong></td>
</tr>';

$html .= '</tbody></table>';

# Pie
$html .= '<p class="text-center" style="margin-top:20px;">¡Gracias por su compra!</p>
<p class="small text-center">Conserve esta factura para cambios o reclamos.</p>';

$html .= '</body></html>';

/* =========================
   6) PDF
   ========================= */
$dompdf = new Dompdf();
$dompdf->loadHtml($html, 'UTF-8');
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$dompdf->stream('factura-'.$head['numeroFactura'].'.pdf', ['Attachment' => false]);
