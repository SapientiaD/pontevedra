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

class depoDetectDatesInTitlesTask extends sfBaseTask
{
  
  private static $conn;
  
  protected function configure()
  {
    $this->addOptions(array(
      new sfCommandOption('application', null, sfCommandOption::PARAMETER_OPTIONAL, 'The application name', true),
      new sfCommandOption('env', null, sfCommandOption::PARAMETER_REQUIRED, 'The environment', 'cli'),
      new sfCommandOption('connection', null, sfCommandOption::PARAMETER_REQUIRED, 'The connection name', 'propel'),
      new sfCommandOption('chunk', null, sfCommandOption::PARAMETER_OPTIONAL, 'Starting chunk', true),
    ));

    $this->namespace = 'depo';
    $this->name = 'detect-dates-in-titles';
    $this->briefDescription = 'Detects dates in information object titles';
    $this->detailedDescription = <<<EOF
Detects dates in information object titles
EOF;
  }

  protected function execute($arguments = array(), $options = array())
  {

    sfContext::createInstance($this->configuration);
    $databaseManager = new sfDatabaseManager($this->configuration);
    self::$conn = $databaseManager->getDatabase('propel')->getConnection();
    $sql_chunk_size = 100000;
    $processing_chunk_size = 1000;
    $chunk_count = $options['chunk'] ? $options['chunk'] : 0;
    
    $sql = '
      SELECT COUNT(*)
      FROM '.QubitInformationObjectI18n::TABLE_NAME.' io_i18n
      LEFT JOIN '.QubitEvent::TABLE_NAME.' event
        ON event.information_object_id = io_i18n.id
      WHERE (event.type_id = '.QubitTerm::CREATION_ID.' OR event.type_id IS NULL)
      AND io_i18n.culture = :defaultCulture
      GROUP BY io_i18n.id
        ';
    $stmt = self::$conn->prepare($sql);
    $stmt->execute([
      'defaultCulture' => sfConfig::get('sf_default_culture')
    ]);
    $total = $stmt->fetchAll(PDO::FETCH_COLUMN, 0)[0];
    
    $then = microtime(true);
    $i = $chunk_count * $sql_chunk_size;
    
    while (true) {
      
      $now = microtime(true);
      $this->logSection('depo:detect-dates-in-titles', 'Procesando parte '.$chunk_count.' ('.($now - $then).'s desde última parte)');
      $then = $now;
      
      $offset = ($chunk_count * $sql_chunk_size);
      
      /*
       * Obtener los informationObject
       */
      $sql = '
        SELECT io_i18n.id, io_i18n.title, event.start_date as event_start_date, event.end_date as event_end_date
        FROM '.QubitInformationObjectI18n::TABLE_NAME.' io_i18n
        LEFT JOIN '.QubitEvent::TABLE_NAME.' event
          ON event.information_object_id = io_i18n.id
        WHERE (event.type_id = '.QubitTerm::CREATION_ID.' OR event.type_id IS NULL)
        AND io_i18n.culture = :defaultCulture
        GROUP BY io_i18n.id
        LIMIT '.$sql_chunk_size.' OFFSET '.$offset;
      $stmt = self::$conn->prepare($sql);
      $stmt->execute([
        'defaultCulture' => sfConfig::get('sf_default_culture')
      ]);
      $ios = $stmt->fetchAll(PDO::FETCH_OBJ);
      $chunks = array_chunk($ios, $processing_chunk_size);
      
      foreach ($chunks as $key => $chunk) {
        
        $delete_ids = [];
        $new_events = [];
        foreach ($chunk as $io) {
          $i++;

          /*
           * Se detectan los siguientes formatos de fechas únicas:
           * DD-MM-AAAA
           * DD/MM/AAAA
           * AAAA-MM-DD
           * AAAA/MM/DD
           * 
           * Se detectan los siguientes formatos de rangos de fechas:
           * [fecha]/[fecha]
           * [fecha] / [fecha]
           * [fecha]-[fecha]
           * [fecha] - [fecha]
           * [fecha] [fecha]
           */

          $dates = $this->getDates($io->title);
          if (empty($dates)) {
            continue;
          }
          
          $ranges = $this->getRanges($dates, $io->title);

          if (!empty($ranges)) {
            $range = $ranges[0];
          } else {
            $range = [
                'start' => $dates[0]['date'],
                'end' => $dates[0]['date']
            ];
          }

          $delete_ids[] = $io->id;
          $event = [
            'type_id' => QubitTerm::CREATION_ID,
            'start_date' => $range['start']->format('Y-m-d'),
            'end_date' => $range['end']->format('Y-m-d'),
            'information_object_id' => $io->id
          ];
          if ($event['start_date'] !== $event['end_date']) {
            $event['date'] = $event['start_date'].' - '.$event['end_date'];
          } else {
            $event['date'] = $event['start_date'];
          }
          $new_events[] = $event;

          $this->logSection('depo:detect-dates-in-titles', $i.' de '.$total.' (ID: '.$io->id.') | ' . $io->event_start_date.' - '.$io->event_end_date.' -> '.$event['start_date'].' - '.$event['end_date']);

        }

        if (!empty($delete_ids)) {
          $this->deleteEvents($delete_ids);
        }

        if (!empty($new_events)) {
          foreach ($new_events as $event) {
            $this->insertEvent($event);
          }
        }

      }
      
      $chunk_count++;
      
      if (count($ios) < $sql_chunk_size) {
        break;
      }
    }
  }
    
  private function deleteEvents($delete_ids) {
    $sql = '
      SELECT id FROM '.QubitEvent::TABLE_NAME.' 
      WHERE information_object_id IN ('.implode(',', $delete_ids).')
      AND type_id = '.QubitTerm::CREATION_ID;
    $stmt = self::$conn->prepare($sql);
    $stmt->execute();

    $ids = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
    if (!empty($ids)) {

      $sql = '
        DELETE FROM '.QubitEvent::TABLE_NAME.' 
        WHERE id IN ('.implode(',', $ids).')';
      $stmt = self::$conn->prepare($sql);
      $stmt->execute();

      $sql = '
        DELETE FROM '.QubitObject::TABLE_NAME.' 
        WHERE id IN ('.implode(',', $ids).')';
      $stmt = self::$conn->prepare($sql);
      $stmt->execute();
    }
  }
  
  private function insertEvent($event) {
    try {
      $sql = '
        INSERT INTO '.QubitObject::TABLE_NAME.' (class_name, created_at, updated_at)
        VALUES ("QubitEvent", :created_at, :updated_at)
        ';
      $stmt = self::$conn->prepare($sql);
      $stmt->execute([
          'created_at' => date('Y-m-d H:i:s'),
          'updated_at' => date('Y-m-d H:i:s')
      ]);
      $id = self::$conn->lastInsertId();

      $sql = '
        INSERT INTO '.QubitEvent::TABLE_NAME.' (id, type_id, start_date, end_date, information_object_id, source_culture)
        VALUES (:id, :type_id, :start_date, :end_date, :information_object_id, :source_culture)';
      $stmt = self::$conn->prepare($sql);
      $stmt->execute([
        'id' => $id,
        'type_id' => $event['type_id'],
        'start_date' => $event['start_date'],
        'end_date' => $event['end_date'],
        'information_object_id' => $event['information_object_id'],
        'source_culture' => sfConfig::get('sf_default_culture')
      ]);
      $sql = '
        INSERT INTO '. QubitEventI18n::TABLE_NAME.' (date, id, culture)
        VALUES (:date, :id, :culture)';
      $stmt = self::$conn->prepare($sql);
      $stmt->execute([
        'date' => $event['date'],
        'id' => $id,
        'culture' => sfConfig::get('sf_default_culture')
      ]);
    } catch (\Exception $ex) {
      $this->logSection('depo:detect-dates-in-titles', $ex->getMessage());
    }
    
  }
  
  private function getDates($string) {
    
    $dates = [];
    $formats = [
        'AAAA-MM-DD' => '([0-9]{4}-[0-9]{2}-[0-9]{2})',
        'AAAA/MM/DD' => '([0-9]{4}/[0-9]{2}/[0-9]{2})',
        'DD-MM-AAAA' => '([0-9]{2}-[0-9]{2}-[0-9]{4})',
        'DD/MM/AAAA' => '([0-9]{2}/[0-9]{2}/[0-9]{4})'
    ];
    
    foreach ($formats as $formatName => $formatRegexp) {
      preg_match_all($formatRegexp, $string, $matches, PREG_OFFSET_CAPTURE);
      foreach ($matches as $match) {
        foreach ($match as $matchUnit) {
          $dates[] = [
              'date' => DateTime::createFromFormat('Y-m-d H:i:s', $this->processFormat($formatName, $matchUnit[0]).' 00:00:00'),
              'originalFormat' => $formatName,
              'originalDate' => $matchUnit[0],
              'processedDate' => $this->processFormat($formatName, $matchUnit[0]),
              'startIndex' => $matchUnit[1]
          ];
        }
      }
    }
   
    return $dates;

  }
  
  private function processFormat($format, $value) {
    switch ($format) {
      case 'AAAA-MM-DD':
        return $value;
      case 'AAAA/MM/DD':
        return str_replace('/', '-', $value);
      case 'DD-MM-AAAA':
        $split = explode('-', $value);
        return implode('-', [$split[2], $split[1], $split[0]]);
      case 'DD/MM/AAAA':
        $split = explode('/', $value);
        return implode('-', [$split[2], $split[1], $split[0]]);
    }
  }
  
  private function getRanges($dates, $string) {
    if (count($dates) != 4 && count($dates) != 2) {
      return [];
    }
    if (count($dates) == 4) {
      return array_merge(
        $this->getRanges([$dates[0], $dates[1]], $string),
        $this->getRanges([$dates[2], $dates[3]], $string)
      );
    }
    $separatorStartIndex = $dates[0]['startIndex'] + 10; // Todos los formatos de fechas permitidos tienen una longitud de 10 caracteres
    $separatorEndIndex = $dates[1]['startIndex'];
    $separator = substr($string, $separatorStartIndex, $separatorEndIndex - $separatorStartIndex);
    if (in_array($separator, ['/', ' / ', '-', ' - ', ' '])) {
      return [
        [
            'start' => $dates[0]['date'],
            'end' => $dates[1]['date']
        ]
      ];
    }
    
    return [];
    
  }

}
