<?php
// models/ModelCompra.php
declare(strict_types=1);

class ModelCompra
{
  public ?int $idCompra;
  public int $idUsuario;
  public int $idProveedor;
  public ?string $fechaCompra;
  public float $totalCompra = 0.0;

  /** 
   * Detalle de la compra:
   * [
   *   ['idProducto'=>int, 'cantidad'=>int, 'precio'=>float, 'subtotal'=>float, 'vencimiento'?: 'yyyy-mm-dd']
   * ]
   * @var array<int,array<string,int|float|string>>
   */
  public array $items = [];

  public function __construct(?int $idCompra, int $idUsuario, int $idProveedor, ?string $fechaCompra = null, float $totalCompra = 0.0)
  {
    $this->idCompra    = $idCompra;
    $this->idUsuario   = $idUsuario;
    $this->idProveedor = $idProveedor;
    $this->fechaCompra = $fechaCompra;
    $this->totalCompra = $totalCompra;
  }

  /**
   * Construye el modelo a partir de $_POST del formulario de compras.
   * Espera: items_json = JSON con [{idProducto,cantidad,precio,vencimiento?}, ...]
   */
  public static function fromPost(array $post, int $idUsuario): self
  {
    $idProv = (int)($post['idProveedor'] ?? 0);
    $m = new self(null, $idUsuario, $idProv, null, 0.0);

    $json = (string)($post['items_json'] ?? '[]');
    $m->setItemsFromJson($json);

    if ($m->idProveedor <= 0) {
      throw new RuntimeException('Selecciona un proveedor válido.');
    }
    if (empty($m->items)) {
      throw new RuntimeException('No hay productos en la compra.');
    }

    // Validaciones básicas de filas
    foreach ($m->items as $i => $it) {
      $row = $i + 1;
      if ((int)($it['idProducto'] ?? 0) <= 0) {
        throw new RuntimeException("Producto inválido en la línea {$row}.");
      }
      if ((int)($it['cantidad'] ?? 0) <= 0) {
        throw new RuntimeException("Cantidad inválida en la línea {$row}.");
      }
      if ((float)($it['precio'] ?? 0) <= 0) {
        throw new RuntimeException("Precio inválido en la línea {$row}.");
      }
      // La validación de vencimiento obligatorio (si el producto maneja FV)
      // se hace en el DAO porque requiere consultar BD.
    }

    $m->recalcularTotal();
    return $m;
  }

  /**
   * Carga y normaliza el detalle desde JSON.
   * Mantiene 'vencimiento' solo si viene no vacío (formato ISO esperado yyyy-mm-dd).
   */
  public function setItemsFromJson(string $json): void
  {
    $arr = json_decode($json, true);
    if (!is_array($arr)) {
      throw new RuntimeException('Formato inválido de items_json.');
    }

    $out = [];
    foreach ($arr as $r) {
      $id   = (int)($r['idProducto'] ?? 0);
      $cant = (int)($r['cantidad'] ?? 0);
      $prec = (float)($r['precio'] ?? 0);
      $ven  = trim((string)($r['vencimiento'] ?? ''));

      if ($id <= 0 || $cant <= 0 || $prec <= 0) {
        // omitimos filas inválidas silenciosamente; la validación dura va en fromPost()
        continue;
      }

      $sub = (float)($cant * $prec);
      $row = [
        'idProducto'  => $id,
        'cantidad'    => $cant,
        'precio'      => $prec,
        'subtotal'    => $sub
      ];
      if ($ven !== '') {
        $row['vencimiento'] = $ven; // se asume formato ISO yyyy-mm-dd desde la vista
      }
      $out[] = $row;
    }

    $this->items = $out;
  }

  /** Recalcula y setea el total de la compra con 2 decimales. */
  public function recalcularTotal(): float
  {
    $t = 0.0;
    foreach ($this->items as $i => $it) {
      $sub = (float)$it['cantidad'] * (float)$it['precio'];
      $this->items[$i]['subtotal'] = $sub;
      $t += $sub;
    }
    $this->totalCompra = (float)number_format($t, 2, '.', '');
    return $this->totalCompra;
  }
}
