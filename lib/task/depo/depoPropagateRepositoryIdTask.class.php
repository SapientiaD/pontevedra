<?php

/**
 * Regenerate nested set column values using repository_id as scope term
 *
 * @package    symfony
 * @subpackage task
 * @author     Edgar Rodriguez <edgar.rodriguez@xercode.es>
 */
class depoPropagateRepositoryIdTask extends sfBaseTask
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
      new sfCommandOption('parent-slug', null, sfCommandOption::PARAMETER_REQUIRED, 'The slug of the information object parent for one branch of the tree'),
      new sfCommandOption('repository-slug', null, sfCommandOption::PARAMETER_REQUIRED, 'The slug of the new repository')
    ));

    $this->namespace = 'depo';
    $this->name = 'propagate-repository-id';
    $this->briefDescription = 'Propagate repository id from parents to descendants.';

    $this->detailedDescription = <<<EOF
Propagate repository id from parents to descendants.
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
    if ($options['parent-slug'])
    {
        $sql = "SELECT object_id AS id FROM slug WHERE slug = '".$options['parent-slug']."'";
        $this->logSection('depo:check-objects', 'SQL=>'.$sql);
        $result = self::$conn->query($sql)->fetch(PDO::FETCH_ASSOC);
        if($result == NULL){
            $this->logSection("depo:propagate-repository", 'The parent-slug does not exist, ROOT_ID used');
        }
        else 
        {
            $this->logSection("depo:propagate-repository", 'The parent-slug has id:'.$result['id']);
            $parentId = $result['id'];            
        }
    } else {
        $this->logSection("depo:propagate-repository", 'The parent-slug is required');
        return 0;
    }

    $repositoryId = null;
    if ($options['repository-slug'])
    {
        $sql = "SELECT object_id AS id FROM slug WHERE slug = '".$options['repository-slug']."'";
        $this->logSection('depo:propagate-repository', 'SQL=>'.$sql);
        $result = self::$conn->query($sql)->fetch(PDO::FETCH_ASSOC);
        if($result == NULL){
            $this->logSection("depo:propagate-repository", 'The repository-slug does not exist');
        }
        else 
        {
            $this->logSection("depo:propagate-repository", 'The repository-slug has id:'.$result['id']);
            $repositoryId = $result['id'];            
        }
    } else {
        $this->logSection("depo:propagate-repository", 'The repository-slug is required');
        return 0;
    }
    
    $this->recursivelyAddInformationObjects($parentId);
    $this->children[$parentId] = $parentId;
    
    // Update database
    self::$conn->beginTransaction();
    try
    {
      foreach ($this->children as $informationObjectId)
      {
        $sql  = 'UPDATE information_object SET repository_id = '.$repositoryId;
        $sql .= ' WHERE id = '.$informationObjectId;

        $this->logSection('depo-propagate_repo_id', "id [{$informationObjectId}] => repoId [{$repositoryId}]");

        self::$conn->exec($sql);
      }
      self::$conn->commit();
    }
    catch (PDOException $e)
    {
      self::$conn->rollback();
      throw new sfException($e);
    }

    $this->logSection('depo-propagate_repo_id', 'Done!');

    $this->runTask('depo:build-nested-set', array(), array('slug'=>$options['repository-slug']));
    $this->runTask('search:update-information-object', array(), array('id'=>$parentId));
    $this->runTask('search:update-information-object', array(), array('parent-slug'=>$options['parent-slug']));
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
}
