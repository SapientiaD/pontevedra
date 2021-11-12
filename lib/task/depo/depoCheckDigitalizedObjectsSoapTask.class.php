<?php

/**
 * Regenerate nested set column values using repository_id as scope term
 *
 * @package    symfony
 * @subpackage task
 * @author     Edgar Rodriguez <edgar.rodriguez@xercode.es>
 */
class depoCheckDigitalizedObjectsSoapTask extends sfBaseTask
{

  protected $conn;
  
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
      new sfCommandOption('update', null, sfCommandOption::PARAMETER_OPTIONAL, 'Check in digitalized table objects allready are digitalized'),
      new sfCommandOption('total', null, sfCommandOption::PARAMETER_OPTIONAL, 'Total of information objects queried'),
      new sfCommandOption('fromId', null, sfCommandOption::PARAMETER_OPTIONAL, 'Search from the ID'),
      new sfCommandOption('slug', null, sfCommandOption::PARAMETER_OPTIONAL, 'Check one specific object form slug'), 
      new sfCommandOption('search', null, sfCommandOption::PARAMETER_OPTIONAL, 'Check the objects in search index'),
    ));

    $this->namespace = 'depo';
    $this->name = 'check-digitalized-objects-soap';
    $this->briefDescription = 'Check digitalized objects stored in filenet';

    $this->detailedDescription = <<<EOF
Check digitalized objects stored in filenet and update the table digitalized.
EOF;
  }

  /**
   * @see sfTask
   */
   public function execute($arguments = array(), $options = array())
   {
    sfContext::createInstance($this->configuration);
    
    $timer = new QubitTimer();
    
    $databaseManager = new sfDatabaseManager($this->configuration);
    $this->conn = $databaseManager->getDatabase('propel')->getConnection();

    $no = $yes = 0;


    if ($options['search'])
    {
        $queryBool = new \Elastica\Query\BoolQuery();
        $queryBool->addShould(new \Elastica\Query\MatchAll());
        $queryBool->addMust(new \Elastica\Query\Term(array('hasDigitalObject' => TRUE)));

        $resultSet = QubitSearch::getInstance()->index->getType('QubitInformationObject')->search($queryBool,100);
        foreach($resultSet->getResults() as $doc){
            $this->logSection("depo-check-digitalized-objects", 'This object has id:'.$doc->getId());
            $this->verifyDigitalized($doc->getId());
        }
        return 1;
    }
        
    
    
    if ($options['slug'])
    {
        $sql = "SELECT object_id AS id FROM slug WHERE slug = '".$options['slug']."'";
        $result = $this->conn->query($sql)->fetch(PDO::FETCH_ASSOC);
        if($result == NULL){
            $this->logSection("depo-check-digitalized-objects", 'The slug does not exist');
        }
        else
        {
            $this->logSection("depo-check-digitalized-objects", 'The slug has id:'.$result['id']);
            $this->verifyDigitalized($result['id']);
        }
        return 1;
    }

    if ($options['update']){
    // Comprueba los documentos que constaban como digitalizados

        $sql = "SELECT id FROM digitalized ";
        $sql2 = "SELECT COUNT(id) FROM digitalized order by id desc";
        $total = QubitPdo::fetchColumn($sql2, array($result['id']));


        if ($options['fromId'])
        {
            $sql .= " where id > ".$options['fromId'];
        }

        $sql.= " order by id asc";

        foreach ($this->conn->query($sql, PDO::FETCH_ASSOC) as $item)
        {
            $io = QubitInformationObject::getById($item['id']);
            if ($this->identifierDigitalized($io->institutionResponsibleIdentifier)){
                $this->logSection('depo-check-digitalized-objects', 'Objeto correcto (ID - depoID) -> '.$item['id']. '-' . $io->institutionResponsibleIdentifier);
            } else {
                $this->deleteDigitalized($io);
                $this->logSection('depo-check-digitalized-objects', 'Objeto ya no está digitalizado (ID - depoID) -> '.$item['id']. '-' . $io->institutionResponsibleIdentifier);
            }
        }

        $this->logSection('depo-check-digitalized-objects', 'Done!');
        $this->logSection('depo-check-digitalized-objects', 'Digitalized / Deleted  (TOTAL) :: ' . $yes .'/'. $no . $total );
        $this->logSection('depo-check-digitalized-objects', 'Elapsed time: '.$timer->elapsed() . ' s.');

    } else {

        if ($options['total']){
           $total = $options['total'];
        } else {
           $total = 100;
        }

        $sql  = "SELECT io.id id, institution_responsible_identifier FROM information_object io";
        $sql .= " JOIN information_object_i18n io18n WHERE io.id = io18n.id ";

        if ($options['fromId'])
        {
            $sql .= " AND io.id > ".$options['fromId'];
        }

        $sql .= "  AND io.id NOT IN (SELECT id FROM digitalized) limit ".$total;

        foreach ($this->conn->query($sql, PDO::FETCH_ASSOC) as $row)
        {
            if (empty($row['institution_responsible_identifier']))
            {
                continue;
            }
            if ($this->identifierDigitalized($row['institution_responsible_identifier']))
            {
               $io = QubitInformationObject::getByInstitutionResponsibleIdentifier($row['institution_responsible_identifier']);
                if ($io != NULL)
                {
                    $this->insertDigitalized($io);
                    $yes++;
                    $this->logSection('depo-check-digitalized-objects', 'NEW digitalized -> '.
                            $row['institution_responsible_identifier'] . ' :: '.$row['id'] . 
                            ' ['.$timer->elapsed().'] Carga de objeto:: '.($timer->elapsed() - $pre));
                }
            } else {
                $no++;
                $this->logSection('depo-check-digitalized-objects', '('.$no. ') Not digitalized -> '.$row['institution_responsible_identifier'] . 
                        ' :: ' . $row['id'] . '['.$timer->elapsed().']' );
            }    
        }

        $this->logSection('depo-check-digitalized-objects', 'Done!');
        $this->logSection('depo-check-digitalized-objects', 'Digitalized :: ' . $yes .'/'.$total );
        $this->logSection('depo-check-digitalized-objects', 'Elapsed time: '.$timer->elapsed() . ' s.');
      }
   }



  public function verifyDigitalized($id)
  {
  // Comprobamos si está en la tabla de Digitalizados
        $sql = "SELECT id FROM digitalized WHERE id = '".$id."'";
        $result = $this->conn->query($sql)->fetch(PDO::FETCH_ASSOC);
        if($result == NULL){
            $this->logSection("depo-check-digitalized-objects", 'The object is not in digitalized table');
        }
        else
        {
            $io = QubitInformationObject::getById($id);
            if ($this->identifierDigitalized($io->institutionResponsibleIdentifier)){
                $this->logSection('depo-check-digitalized-objects', 'Objeto correcto (ID - depoID) -> '.$id. '-' . $io->institutionResponsibleIdentifier);
            } else {
                $this->deleteDigitalized($io);
                $this->logSection('depo-check-digitalized-objects', 'Objeto ya no está digitalizado (ID - depoID) -> '.$id. '-' . $io->institutionResponsibleIdentifier);
            }
        }      
  }

  public function identifierDigitalized($identifier)
  {
   $sClient = new SoapClientDepo();
   $params = array(
                    'arg0' => $identifier,
                    'arg1' => 'Miniatura'
        );


    try {
        $response = $sClient->leerFondo($params);
    } catch (Exception $ex) {
        $this->logSection('depo-check-digitalized-objects', $ex);
        return false;
    }

    if (isset($response->return))
    {
        return true;
    } else {
        return false;
    }

  }

  public function deleteDigitalized($informationObject)
  {
      $sql = "DELETE FROM digitalized where id=".$informationObject->id;
      $this->logSection('depo-check-digitalized-objects', 'Deleted ['.$informationObject->institutionResponsibleIdentifier.'] id=>'.$informationObject->id);
      $this->conn->exec($sql);
      arElasticSearchInformationObject::update($informationObject);
  }

  public function insertDigitalized($informationObject)
  {
      $sql = "INSERT INTO digitalized (id) VALUES (" . $informationObject->id . ")";
      $this->logSection('depo-check-digitalized-objects', 'Saved ['.$informationObject->institutionResponsibleIdentifier.'] id=>'.$informationObject->id);
      $this->conn->exec($sql);
      arElasticSearchInformationObject::update($informationObject);
  }
}
