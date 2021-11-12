<?php

/**
 * Fix nested set in Information Objects where lft, rgt properties are not right.
 * In all situation puts the Information Object as the last child for his parent
 *
 * @package    symfony
 * @subpackage task
 * @author     Edgar Rodriguez <edgar.rodriguez@xercode.es>
 */
class depoMoveInformationObjectsTask extends sfBaseTask
{
protected static
        $conn,
        $statements;
  /**
   * @see sfTask
   */
  protected function configure()
  {
    $this->addArguments(array(
    ));

    $this->addOptions(array(
      new sfCommandOption('application', null, sfCommandOption::PARAMETER_OPTIONAL, 'The application name', true),
      new sfCommandOption('env', null, sfCommandOption::PARAMETER_REQUIRED, 'The environment', 'cli'),
      new sfCommandOption('connection', null, sfCommandOption::PARAMETER_REQUIRED, 'The connection name', 'propel'),
      new sfCommandOption('parentId', null, sfCommandOption::PARAMETER_REQUIRED, 'The DEPO institution identifier of the parent'),
      new sfCommandOption('begin', null, sfCommandOption::PARAMETER_REQUIRED, 'First DEPO institution identifier'),
      new sfCommandOption('end', null, sfCommandOption::PARAMETER_REQUIRED, 'Last DEPO institution identifier'),
    ));

    $this->namespace = 'depo';
    $this->name = 'move-information-objects';
    $this->briefDescription = 'Move all the information objects with DEPO id in the range to the new parent';

    $this->detailedDescription = <<<EOF
Move all the information objects with DEPO id in the range to the new parent
EOF;
  }

  /**
   * @see sfTask
   */
  public function execute($arguments = array(), $options = array())
  {
    sfContext::createInstance($this->configuration);
    
    $databaseManager = new sfDatabaseManager($this->configuration);
    self::$conn = $databaseManager->getDatabase('propel')->getConnection();
    
    if (empty($options['parentId']))
    {
      throw new sfException('You must specify a parent Institution identifier');
    }
    if (empty($options['begin']))
    {
      throw new sfException('You must specify the first institution identifier in range');
    }

    if (empty($options['end']))
    {
      throw new sfException('You must specify the last institution identifier in range');
    }
    
    $informationObject_ids = $this->getIdsFromInstitutionIdentifierRange($options['begin'], $options['end']);
    
    $parentInformationObject = QubitInformationObject::getByInstitutionResponsibleIdentifier($options['parentId']);
    if ($parentInformationObject == NULL)
    {
        throw new sfException('You must specify a right parent');
    }
    
    foreach($informationObject_ids as $id){
    
        $informationObject = QubitInformationObject::getByInstitutionResponsibleIdentifier($id);
        if ($informationObject != NULL) {
            $informationObject->parentId = $parentInformationObject->id;
            $informationObject->save();
            QubitSearch::getInstance()->update($informationObject->fixNestedSet());
            $this->logSection('update-Information-Object', 'The information object '.$id.' - '.$informationObject->id.' was moved to (' . $options['parentId'] . ' - ' . $parentInformationObject->id .')');
        } else {
            $this->logSection('update-Information-Object', 'The information object '.$id.' - '.$informationObject->id.' is not a valid information object');
        }
    }

    $this->logSection('depo', 'Done!');
  }
  
  protected function getIdsFromInstitutionIdentifierRange($begin, $end)
  {
    $ids = array();

    $prefixBegin = substr($begin, 0, 7);
    $prefixEnd = substr($end, 0, 7);
    
    if ($prefixBegin != $prefixEnd) {
        return array();
    }
    
    $numBegin   = (int)substr($begin, 7);
    $numEnd     = (int)substr($end, 7);
        
    for($i = $numBegin; $i<=$numEnd; $i++){
        $ids[] = $prefixBegin . str_pad($i, 8, "0", STR_PAD_LEFT);
    }
    
    return $ids;

  }
  
}
