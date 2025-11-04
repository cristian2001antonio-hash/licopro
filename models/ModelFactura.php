<?php
// models/ModelFactura.php
class ModelFactura {
  public ?int $idFactura;
  public int $idVenta;
  public string $numeroFactura;
  public ?string $fechaFactura;
  public float $totalFactura;

  public function __construct(?int $idFactura, int $idVenta, string $numeroFactura, ?string $fechaFactura = null, float $totalFactura = 0.0) {
    $this->idFactura     = $idFactura;
    $this->idVenta       = $idVenta;
    $this->numeroFactura = trim($numeroFactura);
    $this->fechaFactura  = $fechaFactura;
    $this->totalFactura  = $totalFactura;
  }
}
