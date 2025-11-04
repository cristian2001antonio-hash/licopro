<?php
// models/ModelRol.php
class ModelRol {
  public ?int $idRol;
  public string $nombre;
  public ?string $descripcion;

  public function __construct(?int $idRol, string $nombre, ?string $descripcion) {
    $this->idRol = $idRol;
    $this->nombre = trim($nombre);
    $this->descripcion = $descripcion !== null ? trim($descripcion) : null;
  }
}
