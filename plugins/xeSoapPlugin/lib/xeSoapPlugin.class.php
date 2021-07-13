<?php

/*
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */

/**
 * Class xeSoapPlugin
 *
 * @author Edgar Rodriguez <edgar.rodriguez@xercode.es>
 */
class xeSoapPlugin
{
  /**
   *
   * @param string $institutionIdentifier
   * @param array of string $notes
   * @return \soap_fault
   * @return string "success"
   */
  public function addNote($institutionIdentifier, $notes)
  {
    $informationObject = QubitInformationObject::getByInstitutionResponsibleIdentifier($institutionIdentifier);
    if ($informationObject != NULL)
    {
      foreach ($notes as $note)
      {
        $newNote = new QubitNote;
        $newNote->content = $note;
        $newNote->typeId = QubitTerm::GENERAL_NOTE_ID;
        $newNote->userId = QubitUser::getSystemAdmin()->id;
        $informationObject->notes[] = $newNote;
      }

      $informationObject->save();

      return "Success";
    }
    else
    {
      return new soap_fault('SOAP-ENV:Client', '', 'Requested information object for institution identifier ' . $institutionIdentifier . ' not found', '');
    }
  }

  /**
   *
   * @param string $institutionIdentifier
   * @param string $levelOfDescription
   * @return \soap_fault|string
   * @return string "Success"
   */
  public function updateLevelOfDescription($institutionIdentifier, $levelOfDescription)
  {
    $informationObject = QubitInformationObject::getByInstitutionResponsibleIdentifier($institutionIdentifier);
    if ($informationObject != NULL)
    {
      $newLevel = strtolower(trim($levelOfDescription));
      switch ($newLevel)
      {
        case 'item':
          $informationObject->levelOfDescriptionId = QubitTerm::LEVEL_UNIDAD_DOC_SIMPLE;

          break;

      case 'file':
          $informationObject->levelOfDescriptionId = QubitTerm::LEVEL_UNIDAD_DOC_COMPUESTA;

          break;

      default:
          return new soap_fault('SOAP-ENV:Client', '', 'Level of description ' . $levelOfDescription . ' is different from [item|file] ', '');
      }
      $informationObject->save();

      return "Success";
    }
    else
    {
      return new soap_fault('SOAP-ENV:Client', '', 'Requested information object for institution identifier ' . $institutionIdentifier . ' not found', '');
    }
  }

  /**
   *
   * @param string $parentInstitutionIdentifier
   * @param string $newInstitutionIdentifier
   * @param string $physicalUnit
   * @param string $levelOfDescription
   * @param string $title
   * @param string $notes
   * @return \soap_fault
   * @return string "Success"
   */
  public function addNewRecord(
    $parentInstitutionIdentifier,
    $newInstitutionIdentifier,
    $physicalUnit,
    $levelOfDescription,
    $title = '',
    $scopeAndContent = '',
    $dates = '',
    $notes = array()
  )
  {
    if (QubitInformationObject::getByInstitutionResponsibleIdentifier($newInstitutionIdentifier) != NULL)
    {
      // institutionResponsibleIdentifier must be unique
      return new soap_fault('SOAP-ENV:Client', '', 'Information object with institution identifier ' . $newInstitutionIdentifier . ' already exist', '');
    }

    $parent = QubitInformationObject::getByInstitutionResponsibleIdentifier($parentInstitutionIdentifier);
    if ($parent == NULL)
    {
      // parent is required
      return new soap_fault('SOAP-ENV:Client', '', 'Parent of information object for institution identifier ' . $parentInstitutionIdentifier . ' not found', '');
    }

    $informationObject = new QubitInformationObject;
    $informationObject->institutionResponsibleIdentifier = $newInstitutionIdentifier;
    $informationObject->parentId = $parent->id;
    $informationObject->title = empty($title) ? $parent->title : $title;
    if (!empty($scopeAndContent))
    {
      $informationObject->scopeAndContent = $scopeAndContent;
    }
    if (!empty($dates))
    {
      $unitdate = self::normalizedDates($dates);
      if ($unitdate != FALSE)
      {
        $informationObject->setDates($unitdate, array('normalized_dates' => $unitdate));
      }
      else
      {
        return new soap_fault('SOAP-ENV:Client', '', 'If present, dates must be normalized YYYY, YYYY/YYYY, YYYY - YYYY are acceptable ', '');
      }
    }
    $newLevel = strtolower(trim($levelOfDescription));
    switch ($newLevel)
    {
      case 'item':
        $informationObject->levelOfDescriptionId = QubitTerm::LEVEL_UNIDAD_DOC_SIMPLE;

        break;

      case 'file':
        $informationObject->levelOfDescriptionId = QubitTerm::LEVEL_UNIDAD_DOC_COMPUESTA;

        break;

      default:
        return new soap_fault('SOAP-ENV:Client', '', 'Level of description ' . $levelOfDescription . ' is different from [item|file] ', '');
    }

    $informationObject->identifier = trim($physicalUnit);

    foreach ($notes as $note)
    {
      $newNote = new QubitNote;
      $newNote->content = $note;
      $newNote->typeId = QubitTerm::GENERAL_NOTE_ID;
      $newNote->userId = QubitUser::getSystemAdmin()->id;
      $informationObject->notes[] = $newNote;
    }

    $informationObject->save();
    return "Success";
  }

  public function getHighlights()
  {
    $queryBool = new \Elastica\Query\BoolQuery();
    $queryBool->addShould(new \Elastica\Query\MatchAll());
    $queryBool->addMust(new \Elastica\Query\Term(array('highlight' => TRUE)));

    $this->query = new \Elastica\Query();
    $this->query->setQuery($queryBool);

    $culture = 'gl';
    $this->query->setSource(array(
      sprintf('i18n.%s.institutionResponsibleIdentifier', $culture),
      sprintf('i18n.%s.title', $culture),
      sprintf('repository.i18n.%s.authorizedFormOfName', $culture)
    ));

    $response = array();
    $resultSet = QubitSearch::getInstance()->index->getType('QubitInformationObject')->search($this->query);
    foreach ($resultSet as $item) {
      $doc = $item->getData();
      $response[] = array(
        'title' => $doc['i18n'][$culture]['title'],
        'institutionIdentifier' => $doc['i18n'][$culture]['institutionResponsibleIdentifier'],
        'institution' => $doc['repository']['i18n'][$culture]['authorizedFormOfName']
      );
    }
    return $response;
  }

  public static function normalizedDates($date)
  {
    $unitdate = str_replace('-', '/', str_replace(' ', '', $date));
    if (preg_match('/^([0-9]){4}$|^([0-9]){4}\/([0-9]){4}$/', $unitdate))
    {
      return $unitdate;
    }
    else
    {
      return FALSE;
    }
  }
}
