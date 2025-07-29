<?php

/**
 * PhysicalStorageTable
 *
 * Clase tabla que proporciona métodos de consulta reutilizables y
 * personalizados. Permite centralizar la lógica de búsqueda y
 * generación de informes.
 */
class PhysicalStorageTable extends Doctrine_Table
{
  /**
   * Obtiene una instancia de esta clase de tabla
   *
   * @return PhysicalStorageTable
   */
  public static function getInstance()
  {
    return Doctrine_Core::getTable('PhysicalStorage');
  }

  /**
   * Crea una consulta filtrada por varios parámetros opcionales
   *
   * @param array $filters
   * @return Doctrine_Query
   */
  public function getFilteredQuery(array $filters = array())
  {
    $q = $this->createQuery('ps');
    if (!empty($filters['information_object_id'])) {
      $q->andWhere('ps.information_object_id = ?', $filters['information_object_id']);
    }
    if (!empty($filters['title'])) {
      $q->andWhere('ps.title LIKE ?', '%'.$filters['title'].'%');
    }
    if (!empty($filters['location'])) {
      $q->andWhere('ps.location LIKE ?', '%'.$filters['location'].'%');
    }
    // Añadir más filtros según sea necesario
    return $q;
  }

  /**
   * Genera un reporte simple de almacenamientos físicos
   *
   * @return array
   */
  public function generateReport()
  {
    $q = $this->createQuery('ps')
      ->select('ps.id, ps.title, ps.physical_preservation_status, ps.location')
      ->orderBy('ps.id ASC');
    return $q->fetchArray();
  }
}