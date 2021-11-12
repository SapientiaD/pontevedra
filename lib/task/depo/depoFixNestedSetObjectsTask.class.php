<?php

/**
 * Fix nested set in Information Objects where lft, rgt properties are not right.
 * In all situation puts the Information Object as the last child for his parent
 *
 * @package    symfony
 * @subpackage task
 * @author     Edgar Rodriguez <edgar.rodriguez@xercode.es>
 */
class depoFixNestedSetObjectsTask extends sfBaseTask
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
      new sfCommandOption('id', null, sfCommandOption::PARAMETER_REQUIRED, 'The id of the Information Object'),
    ));

    $this->namespace = 'depo';
    $this->name = 'fix-nested-set-objects';
    $this->briefDescription = 'Fix Nested set for information object updating as last child for his parent';

    $this->detailedDescription = <<<EOF
Fix Nested set for information object updating as last child for his parent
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
    
    if ($options['id'])
    {
        $io = new QubitInformationObject;
        $informationObject = QubitInformationObject::getById($options['id']);
        if (($informationObject != NULL) && ($informationObject->parentId)) {
            QubitSearch::getInstance()->update($informationObject->fixNestedSet());
            $this->logSection('update-Information-Object', 'The nested set for id '.$options['id'].' has been fixed');
        } else {
            $this->logSection('update-Information-Object', 'The id '.$options['id'].' is not a valid information object');
        }
    } 

    $this->logSection('depo-propel', 'Done!');
  }
}
