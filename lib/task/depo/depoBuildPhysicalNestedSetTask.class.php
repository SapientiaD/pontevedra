<?php

/**
 * Regenerate nested set column values using repository_id as scope term
 *
 * @package    symfony
 * @subpackage task
 * @author     Edgar Rodriguez <edgar.rodriguez@xercode.es>
 */
class depoBuildPhysicalNestedSetTask extends sfBaseTask
{
  private $rows = array(); // Holds all our SQL update queries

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
      new sfCommandOption('slug', null, sfCommandOption::PARAMETER_OPTIONAL, 'Slug of the repository to restrict the operation')
    ));

    $this->namespace = 'depo';
    $this->name = 'build-physical-nested-set';
    $this->briefDescription = 'Build physical object nested set values.';

    $this->detailedDescription = <<<EOF
Build physical object nested set values.
EOF;
  }

  /**
   * @see sfTask
   */
  public function execute($arguments = array(), $options = array())
  {
    $databaseManager = new sfDatabaseManager($this->configuration);
    $conn = $databaseManager->getDatabase('propel')->getConnection();

    if ($options['slug']) {
        $sql = "SELECT object_id AS id FROM slug WHERE slug = '".$options['slug']."'";
    } else {
        $sql = 'SELECT id FROM repository where id <> 6';
    }
    
    $tree = $children = array();

    $this->logSection('depo:build-nested-set', 'SQL=>'.$sql);
    foreach ($conn->query($sql, PDO::FETCH_ASSOC) as $repository)
    {
      $tree[$repository['id']] =  array(
       'id' => QubitPhysicalObject::ROOT_ID,
       'lft' => 1,
       'rgt' => null,
       'children' => array()
      );
      $this->logSection('depo:build-nested-set', 'Build physical nested set for repository id: '.$repository['id'].'...');

      $sql = 'SELECT id, parent_id';
      $sql .= ' FROM physical_object';
      $sql .= ' WHERE repository_id = '.$repository['id'];
      $sql .= ' ORDER BY parent_id ASC, lft ASC';

      $this->logSection('depo:build-physical-nested-set', 'SQL=>'.$sql);

      foreach ($conn->query($sql, PDO::FETCH_ASSOC) as $item)
      {
        // build hash of child rows keyed on parent_id
        if (isset($children[$repository['id']][$item['parent_id']]))
        {
          array_push($children[$repository['id']][$item['parent_id']], $item['id']);
        }
        else
        {
          $children[$repository['id']][$item['parent_id']] = array($item['id']);
        }

      }

    // Recursively add child nodes
      self::addChildren($tree[$repository['id']], $children[$repository['id']], 1);
    }

      // Crawl tree and build sql statement to update nested set columns

      foreach ($tree as $repoTree)
      {
        self::getNsUpdateRows($repoTree);
      }
      // Update database
      $conn->beginTransaction();
      try
      {
        // There seems to be some limit on how many rows we can update with one
        // exec() statement, so chunk the update rows
        $incr = 4000;
        for ($i=0; $i <= count($this->rows); $i+=$incr)
        {
          $sql = implode("\n", array_slice($this->rows, $i, $incr));
          $conn->exec($sql);
        }
        
        $sql  = ' SET @maxrgt = (SELECT max(rgt) FROM physical_object) + 1 ;';
        $sql .= ' UPDATE physical_object SET lft = 1, rgt = @maxrgt WHERE id = ' . QubitPhysicalObject::ROOT_ID;
        $conn->exec($sql);
        $conn->commit();
      }
      catch (PDOException $e)
      {
        $conn->rollback();
        throw new sfException($e);
      }

     // endforeach

    $this->logSection('depo:build-physical-nested-set', 'Done!');
  }
    
    
  protected function addChildren(&$node, $children, $lft)
  {
    $width = 2;

    if (isset($children[$node['id']]))
    {
      $lft++;
      foreach ($children[$node['id']] as $id)
      {
        $child = array('id' => $id, 'lft' => $lft, 'rgt' => null, 'children' => array());

        $w0 = self::addChildren($child, $children, $lft);
        $lft += $w0;
        $width += $w0;

        array_push($node['children'], $child);
      }
    }

    $node['rgt'] = $node['lft'] + $width - 1;

    return $width;
  }

  protected function getNsUpdateRows($node)
  {
    $str  = 'UPDATE physical_object';
    $str .= ' SET lft = '.$node['lft'];
    $str .= ', rgt = '.$node['rgt'];
    $str .= ' WHERE id = '.$node['id'].";";
    $this->rows[$str] = $str;

    if (0 < count($node['children']))
    {
      foreach ($node['children'] as $child)
      {
        self::getNsUpdateRows($child);
      }
    }
  }
}
