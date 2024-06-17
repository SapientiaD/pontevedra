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
      new sfCommandOption('parent-slug', null, sfCommandOption::PARAMETER_OPTIONAL, 'Update all records with parent with slug'), 
      new sfCommandOption('repository-slug', null, sfCommandOption::PARAMETER_OPTIONAL, 'Update all records in the repository'), 
      new sfCommandOption('slug', null, sfCommandOption::PARAMETER_OPTIONAL, 'Check one specific object form slug'), new sfCommandOption('search', null, sfCommandOption::PARAMETER_OPTIONAL, 'Check the objects in search index'),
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


    if ($options['repository-slug']) {
        $databaseManager = new sfDatabaseManager($this->configuration);
        $conn = $databaseManager->getDatabase('propel')->getConnection();

        $this->logSection('depo-check-digitalized-objects', "Search for repository: " . $options['repository-slug']);
        $sql = "select id from repository where id = (select object_id from slug where slug = ?)";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$options['repository-slug']]);
        $repository = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$repository) {
            $this->logSection('depo-check-digitalized-objects', "Repository don't exists");
            return;
        }

        
        $this->logSection('depo-check-digitalized-objects', "Updating: " . $repository['id']);
        $sqlCount = 'select count(*) as total from information_object where repository_id = ?';
        $stmt = $conn->prepare($sqlCount);
        $stmt->execute([
            $repository['id']
        ]);
        $total = ($result = $stmt->fetch(PDO::FETCH_ASSOC)) ? $result['total'] : 0;
        if ($total == 0) {
            $this->logSection('depo-check-digitalized-objects', "No records found");
            return;
        }
        
        $this->logSection('depo-check-digitalized-objects', "Check digitalized for $total records");
        $sql = 'select id, digital_identifier from information_object where repository_id = ? ';
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            $repository['id']
        ]);

        $count = 0;
        while ($io = $stmt->fetch(PDO::FETCH_OBJ)) {
            $count++;
            if (strlen($io->digital_identifier) == 0) continue;
            $digitalized = $this->identifierDigitalized($io->digital_identifier);
           
            $this->logSection('depo-check-digitalized-objects', 
                "[$count / $total] Object " . $io->id . ' (' . $io->digital_identifier . ')' .
                ' => ' . ($digitalized ? 'digitalized' : 'not digitalized')
            );

            $iobj = QubitInformationObject::getById($io->id);
            if ($iobj != null) {
                if ($digitalized) 
                    $this->insertDigitalized($iobj);
                else
                    $this->deleteDigitalized($iobj);
            }
        }

        $this->logSection('depo-check-digitalized-objects', 'Done!');
    }
    else if ($options['parent-slug']) {
        $databaseManager = new sfDatabaseManager($this->configuration);
        $conn = $databaseManager->getDatabase('propel')->getConnection();

        $this->logSection('depo-check-digitalized-objects', "Search for object: " . $options['parent-slug']);
        $sql = "select id, repository_id, lft, rgt from information_object where id = (select object_id from slug where slug = ?)";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$options['parent-slug']]);
        $parent = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$parent) {
            $this->logSection('depo-check-digitalized-objects', "Parent don't exists");
            return;
        }

        
        $this->logSection('depo-check-digitalized-objects', "Updating: " . $parent['id']);
        $sqlCount = 'select count(*) as total from information_object where repository_id = ? and lft >= ? and rgt <= ?';
        $stmt = $conn->prepare($sqlCount);
        $stmt->execute([
            $parent['repository_id'],
            $parent['lft'],
            $parent['rgt']
        ]);
        $total = ($result = $stmt->fetch(PDO::FETCH_ASSOC)) ? $result['total'] : 0;
        if ($total == 0) {
            $this->logSection('depo-check-digitalized-objects', "No records found");
            return;
        }
        
        $this->logSection('depo-check-digitalized-objects', "Check digitalized for $total records");
        $sql = 'select id, digital_identifier from information_object where repository_id = ? and lft >= ? and rgt <= ?';
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            $parent['repository_id'],
            $parent['lft'],
            $parent['rgt']
        ]);

        $count = 0;
        while ($io = $stmt->fetch(PDO::FETCH_OBJ)) {
            $count++;
            if (strlen($io->digital_identifier) == 0) continue;
            $digitalized = $this->identifierDigitalized($io->digital_identifier);
           
            $this->logSection('depo-check-digitalized-objects', 
                "[$count / $total] Object " . $io->id . ' (' . $io->digital_identifier . ')' .
                ' => ' . ($digitalized ? 'digitalized' : 'not digitalized')
            );

            $iobj = QubitInformationObject::getById($io->id);
            if ($iobj != null) {
                if ($digitalized) 
                    $this->insertDigitalized($iobj);
                else
                    $this->deleteDigitalized($iobj);
            }
        }

        $this->logSection('depo-check-digitalized-objects', 'Done!');
    }
    else if ($options['update']){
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
            if ($this->identifierDigitalized($io->digitalIdentifier)){
                $this->logSection('depo-check-digitalized-objects', 'Objeto correcto (ID - depoID) -> '.$item['id']. '-' . $io->digitalIdentifier);
                } else {
                    $this->deleteDigitalized($io);
                $this->logSection('depo-check-digitalized-objects', 'Objeto ya no está digitalizado (ID - depoID) -> '.$item['id']. '-' . $io->digitalIdentifier);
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

            $sql = "SELECT id, digital_identifier FROM information_object io WHERE 1 ";

        if ($options['fromId'])
        {
            $sql .= " AND io.id > ".$options['fromId'];
        }

        $sql .= "  AND io.id NOT IN (SELECT id FROM digitalized) limit ".$total;

            foreach ($this->conn->query($sql, PDO::FETCH_ASSOC) as $row) {
                if (empty($row['digital_identifier'])) {
                    continue;
                }
                if ($this->identifierDigitalized($row['digital_identifier'])) {
                    $io = QubitInformationObject::getByDigitalIdentifier($row['digital_identifier']);
                    if ($io != NULL) {
                        $this->insertDigitalized($io);
                        $yes++;
                        $this->logSection('depo-check-digitalized-objects', 'NEW digitalized -> ' .
                            $row['digital_identifier'] . ' :: ' . $row['id'] .
                            ' [' . $timer->elapsed() . '] Carga de objeto:: ' . ($timer->elapsed() - $pre));
                    }
                } else {
                    $no++;
                $this->logSection('depo-check-digitalized-objects', '('.$no. ') Not digitalized -> '.$row['digital_identifier'] . 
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
            if ($this->identifierDigitalized($io->digitalIdentifier)) {
                $this->logSection('depo-check-digitalized-objects', 'Objeto correcto (ID - depoID) -> ' . $id . '-' . $io->digitalIdentifier);
            } else {
                $this->deleteDigitalized($io);
                $this->logSection('depo-check-digitalized-objects', 'Objeto ya no está digitalizado (ID - depoID) -> ' . $id . '-' . $io->digitalIdentifier);
            }
        }      
  }

  public function identifierDigitalized($identifier)
  {
   $sClient = new SoapClientDepo();
    try {
        $response = $sClient->leerFondo($identifier);
    } catch (Exception $ex) {
        $this->logSection('depo-check-digitalized-objects', $ex);
        return false;
    }
    return isset($response->return);
  }

    public function deleteDigitalized($informationObject)
    {
        $databaseManager = new sfDatabaseManager($this->configuration);
        $conn = $databaseManager->getDatabase('propel')->getConnection();

        $sql = "select id from digitalized where id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$informationObject->id]);
        if ($stmt->fetch(PDO::FETCH_ASSOC)) {
            $sql = 'DELETE FROM digitalized where id = ?';
            $this->logSection('depo-check-digitalized-objects', 'Deleted [' . $informationObject->digitalIdentifier . '] id=>' . $informationObject->id);
            $stmt = $conn->prepare($sql);
            $stmt->execute([$informationObject->id]);
            arElasticSearchInformationObject::update($informationObject);
        }
    }

    public function insertDigitalized($informationObject)
    {
        $databaseManager = new sfDatabaseManager($this->configuration);
        $conn = $databaseManager->getDatabase('propel')->getConnection();

        $sql = "select id from digitalized where id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$informationObject->id]);
        if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
            $sql = 'INSERT INTO digitalized (id) VALUES (?)';
            $this->logSection('depo-check-digitalized-objects', 'Saved [' . $informationObject->digitalIdentifier . '] id=>' . $informationObject->id);
            $stmt = $conn->prepare($sql);
            $stmt->execute([$informationObject->id]);
            arElasticSearchInformationObject::update($informationObject);
        }
    }
}