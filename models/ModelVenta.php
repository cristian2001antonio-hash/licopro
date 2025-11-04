<?php
// models/ModelVenta.php
declare(strict_types=1);

class ModelVenta
{
  public ?int $idVenta;
  public int $idUsuario;
  public ?string $fechaVenta;
  public float $totalVenta;

  /** @var array<int,array{idProducto:int,cantidad:int,precioUnitario:float,subtotal:float,nombre?:string}> */
  public array $items = [];

  public function __construct(?int $idVenta, int $idUsuario, ?string $fechaVenta = null, float $totalVenta = 0.0)
  {
    $this->idVenta    = $idVenta;
    $this->idUsuario  = $idUsuario;
    $this->fechaVenta = $fechaVenta;
    $this->totalVenta = $totalVenta;
  }

  /**
   * Crea el modelo a partir del POST.
   * Espera un campo "items_json" con [{idProducto, cantidad, precioUnitario, subtotal, nombre?}, ...]
   */
  public static function fromPost(array $post, int $idUsuario): self
  {
    $venta = new self(null, $idUsuario, null, 0.0);

    $json = trim((string)($post['items_json'] ?? '[]'));
    $venta->setItemsFromJson($json);

    // Validaciones básicas de items
    if (empty($venta->items)) {
      throw new RuntimeException('No hay productos en la venta.');
    }
    foreach ($venta->items as $i => $it) {
      if (($it['idProducto'] ?? 0) <= 0) {
        throw new RuntimeException("Producto inválido en la línea ".($i+1).".");
      }
      if (($it['cantidad'] ?? 0) <= 0) {
        throw new RuntimeException("Cantidad inválida para el producto #{$it['idProducto']}.");
      }
      if (($it['precioUnitario'] ?? 0.0) <= 0) {
        throw new RuntimeException("Precio inválido para el producto #{$it['idProducto']}.");
      }
    }

    // Calcular total local (se puede recalcular luego de validar en BD)
    $venta->calcularTotal();

    return $venta;
  }

  /**
   * Parsea y normaliza items desde JSON.
   * Garantiza tipos: idProducto:int, cantidad:int, precioUnitario:float, subtotal:float
   */
  public function setItemsFromJson(string $json): void
  {
    $arr = json_decode($json, true);
    if (!is_array($arr)) {
      throw new RuntimeException('Formato inválido de items_json.');
    }

    $items = [];
    foreach ($arr as $row) {
      $id     = isset($row['idProducto']) ? (int)$row['idProducto'] : 0;
      $cant   = isset($row['cantidad']) ? (int)$row['cantidad'] : 0;
      $precio = isset($row['precioUnitario']) ? (float)$row['precioUnitario'] : 0.0;
      $sub    = (float)($cant * $precio);

      if ($id <= 0)        { continue; }
      if ($cant <= 0)      { continue; }
      if ($precio <= 0.0)  { continue; }

      $item = [
        'idProducto'    => $id,
        'cantidad'      => $cant,
        'precioUnitario'=> $precio,
        'subtotal'      => $sub,
      ];
      // Nombre (solo informativo)
      if (!empty($row['nombre'])) {
        $item['nombre'] = (string)$row['nombre'];
      }

      $items[] = $item;
    }

    $this->items = $items;
  }

  /**
   * Recalcula el total de la venta a partir de los items.
   */
  public function calcularTotal(): float
  {
    $total = 0.0;
    foreach ($this->items as $i => $it) {
      $sub = (float)$it['cantidad'] * (float)$it['precioUnitario'];
      $this->items[$i]['subtotal'] = $sub;
      $total += $sub;
    }
    // Redondeo a 2 decimales (estilo dinero)
    $this->totalVenta = (float) number_format($total, 2, '.', '');
    return $this->totalVenta;
  }

  /**
   * Defensa en profundidad: valida que todos los productos estén ACTIVO en la BD.
   * Lanza RuntimeException si algún producto no existe o está inactivo.
   *
   * Uso:
   *   ModelVenta::validarProductosActivos($pdo, $venta->items);
   */
  public static function validarProductosActivos(PDO $db, array $items): void
  {
    if (empty($items)) return;

    $ids = array_values(array_unique(array_map(static fn($it) => (int)$it['idProducto'], $items)));
    $in  = implode(',', array_fill(0, count($ids), '?'));

    // Trae estado de todos los productos involucrados
    $sql = "SELECT idProducto, estado FROM producto WHERE idProducto IN ($in)";
    $stmt = $db->prepare($sql);
    $stmt->execute($ids);

    $estados = [];
    while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
      $estados[(int)$r['idProducto']] = (string)$r['estado'];
    }

    // Verifica existencia y estado
    foreach ($ids as $id) {
      if (!isset($estados[$id])) {
        throw new RuntimeException("El producto #$id no existe.");
      }
      if (strcasecmp($estados[$id], 'Activo') !== 0) {
        throw new RuntimeException("El producto #$id está inactivo. No se puede guardar la venta.");
      }
    }
  }

  /**
   * (Opcional) Revalida precios contra BD para evitar manipulación del cliente.
   * Si deseas forzar el precio de venta vigente en tabla `producto.precioVenta`.
   */
  public static function normalizarPreciosDesdeBD(PDO $db, array &$items): void
  {
    if (empty($items)) return;

    $ids = array_values(array_unique(array_map(static fn($it) => (int)$it['idProducto'], $items)));
    $in  = implode(',', array_fill(0, count($ids), '?'));

    $sql = "SELECT idProducto, precioVenta FROM producto WHERE idProducto IN ($in)";
    $stmt = $db->prepare($sql);
    $stmt->execute($ids);

    $precios = [];
    while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
      $precios[(int)$r['idProducto']] = (float)$r['precioVenta'];
    }

    foreach ($items as &$it) {
      $id = (int)$it['idProducto'];
      if (isset($precios[$id]) && $precios[$id] > 0) {
        $it['precioUnitario'] = (float)$precios[$id];
        $it['subtotal']       = (float)$it['cantidad'] * (float)$it['precioUnitario'];
      }
    }
    unset($it);
  }
}
