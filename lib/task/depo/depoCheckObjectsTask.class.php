<?php

/**
 * Regenerate nested set column values using repository_id as scope term
 *
 * @package    symfony
 * @subpackage task
 * @author     Edgar Rodriguez <edgar.rodriguez@xercode.es>
 */
class depoCheckObjectsTask extends sfBaseTask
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
      new sfCommandOption('parent-slug', null, sfCommandOption::PARAMETER_OPTIONAL, 'The slug of the information object parent for one branch of the tree'),
    ));

    $this->namespace = 'depo';
    $this->name = 'check-objects';
    $this->briefDescription = 'Check objects not prepared to populate ElasticSearch';

    $this->detailedDescription = <<<EOF
Check objects not prepared to populate ElasticSearch.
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
    $this->children = array();

    $parentId = QubitInformationObject::ROOT_ID;
    $sql2 = 'SELECT id FROM information_object';
    if ($options['parent-slug'])
    {
        $sql = "SELECT object_id AS id FROM slug WHERE slug = '".$options['parent-slug']."'";
        $this->logSection('depo:check-objects', 'SQL=>'.$sql);
        $result = self::$conn->query($sql)->fetch(PDO::FETCH_ASSOC);
        if($result == NULL){
            $this->logSection("depo:check-objects", 'The parent-slug does not exist, ROOT_ID used');
        }
        else 
        {
            $this->logSection("depo:check-objects", 'The parent-slug has id:'.$result['id']);
            $parentId = $result['id'];
            
            $sql = 'SELECT id, repository_id, lft, rgt';
            $sql .= ' FROM information_object';
            $sql .= ' WHERE id = '.$result['id'];
            $this->logSection('propel-depo', 'SQL=>'.$sql);
            $parentResult = self::$conn->query($sql)->fetch(PDO::FETCH_ASSOC);
            
            if ($parentResult != NULL){

                $sql2 = 'SELECT id';
                $sql2 .= ' FROM information_object';
                $sql2 .= ' WHERE lft > '.$parentResult['lft'] . ' AND rgt < ' . $parentResult['rgt'] . ' AND repository_id = ' . $parentResult['repository_id'];
           
            }
            
        }
    } 
    $this->recursivelyAddInformationObjects($parentId);



    $informationObjects = self::$conn->query($sql2)->fetchAll(PDO::FETCH_COLUMN, 0);

    $i = $j = 0;
    $slug = $status = $orphans = $parent_miss = $missing_doc = $i18n = array();
    foreach($informationObjects as $id)
    {
        $checkES = true;
        $sql = 'SELECT id, object_id FROM slug where object_id = '. $id;
        if (self::$conn->query($sql)->rowCount()==0)
        {
            $slug[] = $id;
        }
        $sql = 'SELECT id, object_id FROM status where object_id = '. $id;
        if (self::$conn->query($sql)->rowCount()==0)
        {
            $status[] = $id;
        }
        $sql = 'SELECT id FROM information_object_i18n where id = '. $id;
        if (self::$conn->query($sql)->rowCount()==0)
        {
            $i18n[] = $id;
            $checkES = false;
        }
        if (!isset($this->children[$id]))
        {
            $orphans[] = $id;
        }
        if ($checkES) {
            try {
                $docInformationObject = QubitSearch::getInstance()->index->getType('QubitInformationObject')->getDocument($id);
            } catch (Exception $exc) {
                $missing_doc[] = $id;
            }
        }
        

        $i++;
        if ($i == 10000) {
            $j++; $i = 0;
            $this->logSection('depo-propel', 'Comprobados 10000 más : '.$j);
        }
    }
    foreach($slug as $res)
    {
        $this->logSection('depo-propel', 'SLUG no existe id : '.$res);
    }
    foreach($status as $res)
    {
        $this->logSection('depo-propel', 'STATUS no existe id : '.$res);
        $this->repairStatus($res);
    }
    foreach($i18n as $res)
    {
        $this->logSection('depo-propel', 'information_object_i18n no existe id : '.$res);
        $this->runTask('depo:fix-nested-set-objects', array(), array('id'=>$res));
        $this->deleteIO($res);
    }
    foreach($missing_doc as $res)
    {
        $this->logSection('depo-propel', 'ElasticSearch, falta DOC del id: '.$res);
    }
    
    $this->bulkIndexInformationObjects($missing_doc);
    
    foreach($orphans as $res)
    {
        $sql = 'SELECT id, parent_id FROM information_object where id = '. $res;
        $result = self::$conn->query($sql)->fetch(PDO::FETCH_OBJ);
        if (!$result->parent_id){
                $this->logSection('depo-propel','sql= '.$sql. ' HUERFANO (id : '.$result->id.') (parent_id : '.$result->parent_id.')');
        } else {
                $sql = 'SELECT id FROM information_object where id = ' . $result->parent_id;
                if (self::$conn->query($sql)->rowCount()==0){
                        $this->logSection('depo-propel','sql= '.$sql. ' HUERFANO (id : '.$result->id.') (parent_id : '.$result->parent_id.') NO EXISTE ');
                        $parent_miss[$result->parent_id] = $result->parent_id;
                }

        }
    }
    foreach($parent_miss as $res)
    {
        $this->logSection('depo-propel', 'PARENT que no existe id : '.$res);
    }

    $this->logSection('depo-propel', 'Done!');
  }

  public function recursivelyAddInformationObjects($parentId, $options = array())
  {
    $this->logSection('Agregados '.count($this->children));
    // Get information objects
    if (!isset(self::$statements['getChildren']))
    {
      $sql  = 'SELECT
                  io.id,
                  io.lft,
                  io.rgt';
      $sql .= ' FROM '.QubitInformationObject::TABLE_NAME.' io';
      $sql .= ' WHERE io.parent_id = ?';
      $sql .= ' ORDER BY io.lft';

      self::$statements['getChildren'] = self::$conn->prepare($sql);
    }

    self::$statements['getChildren']->execute(array($parentId));

    // Loop through results, and add to search index
    foreach (self::$statements['getChildren']->fetchAll(PDO::FETCH_OBJ) as $item)
    {

      $this->children[$item->id] = $item->id;
      // Descend hierarchy
      if (1 < ($item->rgt - $item->lft))
      {
        // Pass ancestors and repository down to descendants
        $this->recursivelyAddInformationObjects($item->id);
      }
    }
  }
  
  public function bulkIndexInformationObjects($ids) {
    $serials = arElasticSearchInformationObjectPdo::bulkSerialize($ids);
    foreach ($serials as $serial) {
      QubitSearch::getInstance()->addDocument($serial, 'QubitInformationObject');
    }
    // Force flush of the batch queue
    QubitSearch::getInstance()->flushBatchQueue();
  }
  
  public function repairStatus($id)
  {
      $sql = "insert into status (`object_id`,`type_id`, `status_id`, `id`, `serial_number`) values ('". $id .
              "', '". QubitTerm::STATUS_TYPE_PUBLICATION_ID .
              "', '". QubitTerm::PUBLICATION_STATUS_DRAFT_ID ."', NULL, '0')";
      self::$conn->beginTransaction();
      try {
          self::$conn->exec($sql);
          $this->logSection('depo-propel', 'REPARADO status id: '.$id);
          
          self::$conn->commit();
      } catch (Exception $ex) {
          self::$conn->rollback();
          throw new sfException($ex);
      }
  }
  
  public function deleteIO($id)
  {
    $informationObject = QubitInformationObject::getById($id);
    $informationObject->delete();
    $this->logSection('depo-check-objects', 'Ha sido eliminado el objeto con id: '.$id);
  }
}
