<?php

/**
 * PhysicalStorage
 *
 * Clase modelo para la tabla physical_storage. Esta clase puede
 * extenderse para incluir métodos de negocio específicos, como
 * cálculos de disponibilidad o generación de identificadores
 * automáticos. Hereda de Doctrine_Record.
 */
class PhysicalStorage extends BasePhysicalStorage
{
  /**
   * Genera un identificador serial único antes de la inserción
   */
  public function preInsert($event)
  {
    if (!$this->serial_identifier) {
      $this->serial_identifier = $this->generateSerialIdentifier();
    }
  }

  /**
   * Ejemplo de método para generar un identificador
   *
   * @return string
   */
  protected function generateSerialIdentifier()
  {
    return uniqid('PS-', true);
  }
}