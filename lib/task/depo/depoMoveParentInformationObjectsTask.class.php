<?php

/**
 * Fix nested set in Information Objects where lft, rgt properties are not right.
 * In all situation puts the Information Object as the last child for his parent
 *
 * @package    symfony
 * @subpackage task
 * @author     Edgar Rodriguez <edgar.rodriguez@xercode.es>
 */
class depoMoveParentInformationObjectsTask extends sfBaseTask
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
            new sfCommandArgument('file', sfCommandArgument::REQUIRED,
                'The csv file with pairs old,new institution identifiers'),
            new sfCommandArgument('parentId', sfCommandArgument::REQUIRED, 'The id for the new parent (IN SAME REPOSITORY)')
        ));

    $this->addOptions(array(
      new sfCommandOption('application', null, sfCommandOption::PARAMETER_OPTIONAL, 'The application name', true),
      new sfCommandOption('env', null, sfCommandOption::PARAMETER_REQUIRED, 'The environment', 'cli'),
      new sfCommandOption('connection', null, sfCommandOption::PARAMETER_REQUIRED, 'The connection name', 'propel')
   
    ));

    $this->namespace = 'depo';
    $this->name = 'move-parent-information-objects';
    $this->briefDescription = 'Move all the information objects with id in the csv file to the new parent';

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
    
    if (empty($arguments['parentId']))
    {
      throw new sfException('You must specify a parent ID ');
    }

    if (empty($arguments['file']) || !file_exists($arguments['file'])) {
        throw new sfException('You must specify a valid csv file');
    }

    $this->setFileLog(pathinfo($arguments['file'])['dirname']);

        
    $parentInformationObject = QubitInformationObject::getById($arguments['parentId']);
    if ($parentInformationObject == NULL)
    {
        throw new sfException('You must specify a right parent');
    }

    $informationObject_ids = array();
    $fila   = 1;
    if (($gestor = fopen($arguments['file'], "r")) !== FALSE) {
        while (($datos = fgetcsv($gestor, 50, ",")) !== FALSE) {
            $numero = count($datos);
            if ($numero >=1 ) {
                    $this->reportLog("\n Lectura correcta [ Registro a mover => {$datos[0]} \n");
                    $informationObject_ids[] = $datos[0];
            } else {
                $this->reportLog("\n Lectura de línea errónea, no se procesa: [".serialize($datos)."]");
            }
            $fila++;
        }
        fclose($gestor);
    }


    foreach($informationObject_ids as $id){
    
        $informationObject = QubitInformationObject::getById($id);
        if ($informationObject != NULL) {
            $informationObject->parentId = $parentInformationObject->id;
        //    $informationObject->fixNestedSet();
            $informationObject->save();
            $this->logSection('update-Information-Object', 'The information object '.$id.' - '.$informationObject->id.' was moved to (' . $options['parentId'] . ' - ' . $parentInformationObject->id .')');
        } else {
            $this->logSection('update-Information-Object', 'The information object '.$id.' - '.$informationObject->id.' is not a valid information object');
        }
    }

    $this->logSection('depo', 'Done!');
  }

    protected function setFileLog($path)
    {
        $fecha         = new DateTime();
        $this->fileLog = $path.'/'.$fecha->format('Y_m_d_H_i_s').'.log';
        $this->logSection('depo:change-institution-identifier',
            'Log generado en '.$this->fileLog);
    }

    /**
     *
     * @param string $message
     */
    protected function reportLog($message)
    {
        error_log($message, 3, $this->fileLog);
    }
}