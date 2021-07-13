<?php

/*
 * This file is part of the Access to Memory (AtoM) software.
 *
 * Access to Memory (AtoM) is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Access to Memory (AtoM) is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with Access to Memory (AtoM).  If not, see <http://www.gnu.org/licenses/>.
 */

/**
 * @package    AccesstoMemory
 * @subpackage informationobject
 */
class InformationObjectInconsistentDatesListAction extends sfAction
{
  const TEXT_DATE_INCONSISTENCY = 1;
  const PARENT_DATES_INCONSISTENCY = 2;

  private static $inconsistencies = [];
  private static $startTime = 0;
  private static $conn = null;

  /**
   * Display a paginated hitlist of information objects (top-level only)
   *
   * @param sfRequest $request
   */
  public function execute($request)
  {
    if (!isset($request->limit))
    {
      $request->limit = sfConfig::get('app_hits_per_page');
    }

    $this->resource = $this->getRoute()->resource;
    if (!isset($this->resource))
    {
      $this->forward404();
    }

    /* Este proceso puede tardar mucho, por lo que aquí se inicia un contador
     * que cortará la recursión en caso de estar llevando demasiado tiempo
     */
    self::$startTime = microtime(true);
    self::$conn = Propel::getConnection();
    $this->isInconsistent($this->resource->id);

    foreach (self::$inconsistencies as &$item)
    {
      $item['doc'] = QubitSearch::getInstance()->index->getType('QubitInformationObject')->getDocument($item['id'])->getData();
    }
    $this->inconsistencies = self::$inconsistencies;

  }

  private function dateFieldNameToString($name)
  {
    switch ($name)
    {
      case 'create_start':
        return 'creation start date';
      case 'create_end':
        return 'creation end date';
      case 'acc_start':
        return 'accumulation start date';
      case 'acc_end':
        return 'accumulation end date';
    }
  }

  private function determineInconsistency($row, $startDate, $endDate)
  {
    $inconsistency = false;
    if ($row['create_start'] && $startDate && $row['create_start'] < $startDate)
    {
      $inconsistency = 1;
      $thisFieldName = 'create_start';
    }
    else if ($row['create_end'] && $endDate && $row['create_end'] > $endDate)
    {
      $inconsistency = 2;
      $thisFieldName = 'create_end';
    }
    else if ($row['acc_start'] && $startDate && $row['acc_start'] < $startDate)
    {
      $inconsistency = 3;
      $thisFieldName = 'acc_start';
    }
    else if ($row['acc_end'] && $endDate && $row['acc_end'] > $endDate)
    {
      $inconsistency = 4;
      $thisFieldName = 'acc_end';
    }

    if (!$inconsistency)
    {
      return false;
    }

    if ($inconsistency == 1 || $inconsistency == 3)
    {
      $parentField = 'start date';
      $parentValue = $startDate;
    }

    if ($inconsistency == 2 || $inconsistency == 4)
    {
      $parentField = 'end date';
      $parentValue = $endDate;
    }

    return [
        'id' => $row['id'],
        'type' => self::PARENT_DATES_INCONSISTENCY,
        'thisField' => $this->dateFieldNameToString($thisFieldName),
        'thisValue' => $row[$thisFieldName],
        'parentField' => $parentField,
        'parentValue' => $parentValue
    ];

  }

  /* Processes a string that represents a date */
  private function processTextDate($date)
  {
    $date = trim($date);
    $date = preg_replace("/[^0-9\-]/","",$date);
    if (empty($date))
    {
      return null;
    }
    $date = str_replace('?', '0', $date);
    if (strlen($date) == 4)
    {
      $date .= '-00-00';
    }

    return $date;
  }

  /*
   * Processes a string that represents a date range,
   * and returns an array with the format:
   * 'start' => 'YYYY-MM-DD',
   * 'end' => 'YYYY-MM-DD'
   */
  private function processTextDateRange($text)
  {
    if (strpos($text, '-') !== false)
    {
      $dates = explode('-', $text);
      // Si hay más de dos fechas, es que hay más de un guión, así que o bien
      // es un rango tal que así: YYYY-MM-DD - YYYY-MM-DD, o bien es una fecha
      // tal que así: YYYY-MM-DD
      // Pues, si hay 5 guiones, es el primer caso, y si hay dos, es el segundo,
      // y si no es ninguno de esos dos casos este formato está roto y es mejor
      // ni procesarlo
      if (count($dates) > 2)
      {
        if (count($dates) === 6)
        {
          $dates = [
              implode('-', [$dates[0], $dates[1], $dates[2]]),
              implode('-', [$dates[3], $dates[4], $dates[5]])
          ];
        }
        else if (count($dates) === 3)
        {
          $dates = [$text];
        }
        else
        {
          $dates = null;
        }
      }
    }
    else
    {
      $dates = [$text];
    }
    if (empty($dates))
    {
      return ['start' => null, 'end' => null];
    }
    foreach ($dates as &$date)
    {
      $date = $this->processTextDate($date);
    }

    return [
        'start' => !empty($dates[0]) ? $dates[0] : null,
        'end' => !empty($dates[1]) ? $dates[1] : null
    ];
  }

  /*
   * Processes the accumulation and creation date ranges specified as text
   * in the row, and overwrites the searchable date ranges if neccesary
   */
  private function processTextDateRanges($row)
  {
    $prefixes = ['acc_', 'create_'];
    foreach ($prefixes as $prefix)
    {
      $processed_text = $this->processTextDateRange($row[$prefix.'text']);
      $processed_start = $this->processTextDate($row[$prefix.'start']);
      $processed_end = $this->processTextDate($row[$prefix.'end']);
      if ($processed_text['start'] && $processed_start && $processed_text['start'] != $processed_start)
      {
        self::$inconsistencies[] = [
            'id' => $row['id'],
            'type' => self::TEXT_DATE_INCONSISTENCY,
            'fieldName' => $this->dateFieldNameToString($prefix.'start'),
            'dateValue' => $processed_start,
            'textValue' => $processed_text['start']
        ];
      }
      if ($processed_text['end'] && $processed_end && $processed_text['end'] != $processed_end)
      {
        self::$inconsistencies[] = [
            'id' => $row['id'],
            'type' => self::TEXT_DATE_INCONSISTENCY,
            'fieldName' => $this->dateFieldNameToString($prefix.'end'),
            'dateValue' => $processed_end,
            'textValue' => $processed_text['end']
        ];
      }
      if ($processed_text['start'] && (empty($processed_start) || $processed_text['start'] > $processed_start))
      {
        $row[$prefix.'start'] = $processed_text['start'];
      }
      if ($processed_text['end'] && empty($processed_end) || $processed_text['end'] < $processed_end)
      {
        $row[$prefix.'end'] = $processed_text['end'];
      }
    }

    return $row;
  }

  public function isInconsistent($id = 0, $startDate = null, $endDate = null)
  {
    if ((microtime(true) - self::$startTime) > 60)
    {
      return;
    }

    if (!$id)
    {
      $id = QubitInformationObject::ROOT_ID;
    }

    /* Obtener esta fila */
    $sql = '
      SELECT information_object.id,
             information_object.parent_id,
             acc_event.*,
             create_event.*
      FROM information_object,
	   (SELECT MAX(event.start_date) acc_start,
                   MIN(event.end_date) acc_end,
                   event_i18n.date acc_text
            FROM event
            LEFT JOIN event_i18n ON event_i18n.id = event.id
            WHERE event.type_id = :acc_id
              AND event.object_id = :id
              AND (event.start_date IS NOT NULL || event.end_date IS NOT NULL)) acc_event,
	   (SELECT MAX(event.start_date) create_start,
                   MIN(event.end_date) create_end,
                   event_i18n.date create_text
            FROM event
            LEFT JOIN event_i18n ON event_i18n.id = event.id
            WHERE event.type_id = :create_id
              AND event.object_id = :id
              AND (event.start_date IS NOT NULL || event.end_date IS NOT NULL)) create_event
      WHERE information_object.id = :id';
    $stmt = self::$conn->prepare($sql);
    $stmt->execute([
        'id' => $id,
        'acc_id' => QubitTerm::ACCUMULATION_ID,
        'create_id' => QubitTerm::CREATION_ID
    ]);

    /* Tener en cuenta las fechas en texto */
    /* Esto solo lo hace más restrictivo, en ningún caso debería eliminar resultados */
    $thisRow = $this->processTextDateRanges($stmt->fetch(PDO::FETCH_ASSOC));

    /* Usar las fechas de acumulación o de creación de esta fila de ser necesario */
    if ($thisRow['acc_start'] > $startDate)
    {
      $startDate = $thisRow['acc_start'];
    }
    if ($thisRow['acc_end'] < $endDate)
    {
      $endDate = $thisRow['acc_end'];
    }
    if ($thisRow['create_start'] > $startDate)
    {
      $startDate = $thisRow['create_start'];
    }
    if ($thisRow['create_end'] < $endDate) {
      $endDate = $thisRow['create_end'];
    }

    /* Determinar si esta fila es inconsistente con las fechas de acumulación
     * de sus ancestros. De ser así, no calcular los hijos (ya que serán inconsistentes
     * también, y no sirve para nada informar de ello)
     */
    $inconsistency = $this->determineInconsistency($thisRow, $startDate, $endDate);
    if ($inconsistency)
    {
      self::$inconsistencies[] = $inconsistency;
      return;
    }

    /* Usar esta función sobre los hijos directos */
    $sql = '
      SELECT id
      FROM information_object
      WHERE parent_id = '.$id;

    $conn = Propel::getConnection();
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $child_ids = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
    if (!empty($child_ids))
    {
      foreach ($child_ids as $child_id)
      {
        $this->isInconsistent($child_id, $startDate, $endDate);
      }
    }
  }
}
