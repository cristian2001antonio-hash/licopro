<?php
// models/ModelProducto.php
class ModelProducto {
  public ?int $idProducto;
  public int $idCategoria;
  public string $nombre;
  public ?string $descripcion;
  public int $unidad;                 // cantidad en stock (unidades)
  public ?float $precioVenta;         // decimal(10,2)
  public ?string $fechaVencimiento;   // 'YYYY-MM-DD' o null
  public string $estado;              // 'Activo' | 'Inactivo'

  public function __construct(
    ?int $idProducto,
    int $idCategoria,
    string $nombre,
    ?string $descripcion = null,
    ?int $unidad = 0,
    ?float $precioVenta = null,
    ?string $fechaVencimiento = null,
    string $estado = 'Activo'
  ) {
    $this->idProducto       = $idProducto;
    $this->idCategoria      = (int)$idCategoria;
    $this->nombre           = trim($nombre);
    $this->descripcion      = $descripcion !== null ? trim($descripcion) : null;
    $this->unidad           = (int)($unidad ?? 0);
    $this->precioVenta      = $precioVenta !== null ? (float)$precioVenta : null;
    $this->fechaVencimiento = ($fechaVencimiento ?? '') !== '' ? $fechaVencimiento : null;
    $this->estado           = $estado ?: 'Activo';
  }
}
