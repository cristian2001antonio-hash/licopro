<?php
// models/ModelCategoria.php
class ModelCategoria {
  public ?int $idCategoria;
  public string $nombre;
  public ?string $descripcion;

  public function __construct(?int $idCategoria, string $nombre, ?string $descripcion) {
    $this->idCategoria = $idCategoria;
    $this->nombre = trim($nombre);
    $this->descripcion = $descripcion !== null ? trim($descripcion) : null;
  }
}
