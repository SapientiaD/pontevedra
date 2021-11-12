<?php

class depoUpdateParentDatesTask extends sfBaseTask
{
  protected function configure()
  {
    $this->addOptions(array(
      new sfCommandOption('application', null, sfCommandOption::PARAMETER_REQUIRED, 'The application name', true),
      new sfCommandOption('env', null, sfCommandOption::PARAMETER_REQUIRED, 'The environment', 'cli'),
      new sfCommandOption('connection', null, sfCommandOption::PARAMETER_REQUIRED, 'The connection name', 'propel'),
      new sfCommandOption('allSeries', 'a', sfCommandOption::PARAMETER_NONE, 'Aplicar a todas las series', null),
      new sfCommandOption('slug', null, sfCommandOption::PARAMETER_OPTIONAL, 'Slug del registro hijo', null),

    ));

    $this->namespace        = 'depo';
    $this->name             = 'update-parent-dates';
    $this->briefDescription = 'Recalcula las fechas de producción de los padres';
    $this->detailedDescription = <<<EOF
The [depoUpdateParentDatesTask|INFO] task does things.
Call it with:

  [php symfony depoUpdateParentDatesTask|INFO]
EOF;
  }

  protected function execute($arguments = array(), $options = array())
  {
    sfContext::createInstance($this->configuration);
    $databaseManager = new sfDatabaseManager($this->configuration);
    $conn = $databaseManager->getDatabase('propel')->getConnection();

    if ($options['slug']){
        $resource = QubitInformationObject::getBySlug( $options['slug'] );

        $this->logSection('depoUpdateParentDates', "Actualizando fechas de los padres del registro". $resource->id);
        $this->updateParentDates($resource);
        $this->logSection('depoUpdateParentDates', "Fechas de los padres actualizadas");
    }
    
    if ($options['allSeries']){
        $sql = 'SELECT id FROM information_object WHERE level_of_description_id = '.QubitTerm::LEVEL_SERIE; 
        $this->logSection('allseries-log', 'SQL:: '.$sql);

        
        $timer = new QubitTimer;
          // Get count of all information objects
        $sql2  = 'SELECT COUNT(*)';
        $sql2 .= ' FROM '.QubitInformationObject::TABLE_NAME;
        $sql2 .= ' WHERE level_of_description_id = ?';

        $total = QubitPdo::fetchColumn($sql2, array(QubitTerm::LEVEL_SERIE));
        $i=1;

        foreach($conn->query($sql, PDO::FETCH_ASSOC) as $item)
        {
            $resource = QubitInformationObject::getById($item['id']);
            $this->logSection('allseries-log', '-------');
            $this->logSection('allseries-log', 'PROCESANDO '.$resource->identifier.' ['.$resource->slug.']'.' -  ('.$timer->elapsed().' seg - '.$i.'/'.$total.')');
            $this->updateParentDates($resource);
            $this->logSection('allseries-log', '-------');
            $i++;
        }
    }


  }


  protected function formatDateTime($dt) {
    if (empty($dt)) {
      return false;
    }
    if (!($dt instanceof DateTime)) {
      throw new InvalidArgumentException('formatDateTime must be called with an instance of DateTime');
    }
    if (intval($dt->format('m')) === 1 && intval($dt->format('d')) === 1) {
      return $dt->format('Y');
    } else {
      return $dt->format('Y-m-d');
    }
  }

  protected function dateStringToArray($str) {
    $split = explode('-', $str);
    $ret = [
        'year' => 0,
        'month' => 1,
        'day' => 1
    ];
    $count = count($split);
    if (!$count || $count > 3) {
      return false;
    }
    if ($count >= 1) {
      $ret['year'] = intval($split[0]);
      if (empty($ret['year'])) return false;
    }
    if ($count >= 2) {
      $ret['month'] = intval($split[1]);
      if (empty($ret['month'])) $ret['month'] = 1;
    }
    if ($count == 3) {
         $ret['day'] = intval($split[2]);
         if (empty($ret['day'])) $ret['day'] = 1;
       }
       return $ret;
  }

  // Possibly valid date -> DateTime
  protected function dateStringToDateTime($str) {
    $arr = $this->dateStringToArray($str);
    if (!$arr) return false;
    $ret = new DateTime();
    $ret->setDate($arr['year'], $arr['month'], $arr['day']);
    return $ret;
  }
  
// Concatenates startDate and endDate to produce a string
  protected function eventDateString($event) {
    return implode(' - ', array_filter([$event->startDate, $event->endDate]));
  }

protected function updateParentDates($currentInformationObject)
  {

    // Obtener fecha mínima de inicio y fecha mínima de fin de producción para sus padres
    // Para ello, obtener todas las fechas de este elemento, y guardar la fecha de inicio
    // más baja y la fecha de fin más alta
    $dates = $currentInformationObject->getDates();
    $minStartDate = false;
    $maxEndDate = false;
    foreach ($dates as $date) {
      $startDate = $this->dateStringToDateTime($date->startDate);
      $endDate = $this->dateStringToDateTime($date->endDate);

      // Si la startDate del evento es válida, y nuestra minStartDate es superior o inválida, actualizarla
      if ($startDate && (!$minStartDate || $startDate < $minStartDate)) {
        $minStartDate = $startDate;
        $this->logSection('log','(Nodo en edición) minStartDate actualizada a '.$this->formatDateTime($minStartDate).' debido al evento con ID '.$date->id.', con startDate '.$date->startDate);
      }

      // Si la endDate del evento es válida, y nuestra maxEndDate es inferior o inválida, actualizarla
      if ($endDate && (!$maxEndDate || $endDate > $maxEndDate)) {
        $maxEndDate = $endDate;
        $this->logSection('log','(Nodo en edición) maxEndDate actualizada a '.$this->formatDateTime($maxEndDate).' debido al evento con ID '.$date->id.', con endDate '.$date->endDate);
      }
    }

    // Este objeto no tiene fechas válidas, por lo que no hay nada que hacer
    if (!$minStartDate  && !$maxEndDate) {
      return;
    }
    $this->logSection('log','(Nodo en edición), minStartDate: '.$this->formatDateTime($minStartDate).', maxEndDate: '.$this->formatDateTime($maxEndDate));

    // Obtener array inverso de sus padres (primero el más próximo), para actualizar
    // progresivamente las fechas límite (minStartDate, maxEndDate)
    $ancestors = [];
    foreach ($currentInformationObject->ancestors as $ancestor) {
      if ($ancestor->id != QubitInformationObject::ROOT_ID) {
        $ancestors[] = $ancestor;
      }
    }
    $ancestors = array_reverse($ancestors);

    // Para todos sus padres, actualizar sus fechas de acumulación para que se ajusten
    // a los requisitos de sus hijos
    foreach ($ancestors as $ancestor) {
      $dates = $ancestor->getDates(array('type_id' => QubitTerm::ACCUMULATION_ID));

      // Si no hay eventos, crear uno con las fechas requeridas
      if (!$dates->count()) {
        $event = new QubitEvent();
        $event->typeId = QubitTerm::ACCUMULATION_ID;
        if ($minStartDate) {
          $event->startDate = $this->formatDateTime($minStartDate);
        }
        if ($maxEndDate) {
          $event->endDate = $this->formatDateTime($maxEndDate);
        }
        $event->date = $this->eventDateString($event);
        $ancestor->events[] = $event;
        $ancestor->save();
        $this->logSection('log','El padre con ID '.$ancestor->id.' habría tenido este evento de acumulación: '.$event->startDate.', '.$event->endDate);
      } else {
        foreach ($dates as $date) {

          // Convertir las strings de la base de datos en DateTimes
          $this->logSection('log',$date->startDate.' '.$date->endDate);
          $startDate = $this->dateStringToDateTime($date->startDate);
          $endDate = $this->dateStringToDateTime($date->endDate);

          // Si su startDate no es válida o no existe, o si nuestra startDate es válida y es inferior a la suya, actualizarla
          // De lo contrario, coger su startDate para actualizar a los demás padres
          if (!$startDate || ($minStartDate && $startDate > $minStartDate)) {
            $date->startDate = $this->formatDateTime($minStartDate);
            $this->logSection('log','El padre con ID '.$ancestor->id.' habría sido actualizado con esta startDate: '.$date->startDate);
            if ($startDate) $this->logSection('log',' (previo: '.$this->formatDateTime($startDate).')');
          } else {
            $minStartDate = $startDate;
            $this->logSection('log','(Ancestro) ID: '.$ancestor->id.', minStartDate: '.$this->formatDateTime($minStartDate).', maxEndDate: '.$this->formatDateTime($maxEndDate));
          }

          // Si su endDate no es válida o no existe, o si nuestra endDate es válida y es superior a la suya, actualizarla
          // De lo contrario, coger su endDate para actualizar a los demás padres
          if (!$endDate || ($maxEndDate && $endDate < $maxEndDate)) {
            $date->endDate = $this->formatDateTime($maxEndDate);
            $this->logSection('log','El padre con ID '.$ancestor->id.' habría sido actualizado con esta endDate: '.$date->endDate);
            if ($startDate) $this->logSection('log',' (previo: '.$this->formatDateTime($endDate).')');
          } else {
            $maxEndDate = $endDate;
            $this->logSection('log','(Ancestro) ID: '.$ancestor->id.', minStartDate: '.$this->formatDateTime($minStartDate).', maxEndDate: '.$this->formatDateTime($maxEndDate));
          }

          $date->date = $this->eventDateString($date);
          $date->save();
        }
      }
    }

    $currentInformationObject->save();
    // die();
  }
}


