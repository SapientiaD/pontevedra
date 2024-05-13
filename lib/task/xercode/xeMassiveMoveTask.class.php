<?php

/**
 * Fix nested set in Information Objects where lft, rgt properties are not right.
 * In all situation puts the Information Object as the last child for his parent
 *
 * @package    symfony
 * @subpackage task
 * @author     Edgar Rodriguez <edgar.rodriguez@xercode.es>
 */
class xeMassiveMoveTask extends sfBaseTask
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
      new sfCommandOption('parentId', null, sfCommandOption::PARAMETER_REQUIRED, 'The id of the parent')
    ));

    $this->namespace = 'xercode';
    $this->name = 'move-stored-objects';
    $this->briefDescription = 'Move all the information objects that were saved to be moved later';

    $this->detailedDescription = <<<EOF
Move all the information objects that were saved to be moved later
EOF;
  }

  /**
   * @see sfTask
   */
  public function execute($arguments = array(), $options = array())
  {
    $jobType = 'xeObjectsMoveJob';
    sfContext::createInstance($this->configuration);
    
        $databaseManager = new sfDatabaseManager($this->configuration);
    $this->conn = $databaseManager->getDatabase('propel')->getConnection();

    $sql = "SELECT id, clipboard_save_password, object_id, parent_id FROM massive_changes_save WHERE job_name='xeObjectMoveJob' AND executed_at IS NULL";

    $time_check = date('H');
    if ($time_check <= 5 || $time_check >=14)
    {
      $rs = $this->conn->query($sql);
      while ($row = $rs->fetch(PDO::FETCH_ASSOC))
      {
        $id = $row['id'];
        if (empty($row['clipboard_save_password'])) {
          $this->logSection('xe-massive-move-task', 'Failed to execute job as there is no clipboard id to use');
        } else{
          $params = array(
            'objectId' => $row['object_id'],
            'parentId' => $row['parent_id'],
            'password' => $row['clipboard_save_password']
          );
          $this->logSection('xe-massive-move-task', 'Job with id '.$id. ' was executed.');
          $password = $row['clipboard_save_password'];
        }
        $date = date('Y-m-d\TH:i:s\Z');
        $this->update($id, $date);
        $job = QubitJob::runJob($jobType, $params);

        // runJob let the transaction open, we need to close it
        $connection = Propel::getConnection();
        try
        {
          $connection->commit();
        }
        catch (Exception $e)
        {
          $connection->rollBack();
        }
    

        // do while job is not finished  
        $finished = false;
        do {
          sleep(2);
          $query = "SELECT status_id FROM job WHERE id = " . $job->id;
          $rsActive = $this->conn->query($query);
          $result = $rsActive->fetch(PDO::FETCH_ASSOC);
          $finished = ($result['status_id'] != QubitTerm::JOB_STATUS_IN_PROGRESS_ID);
        } while (!$finished );
      }
    }
  }

  public function update($id, $date)
  {
    $sql = "UPDATE massive_changes_save SET executed_at = '$date' WHERE id = $id";
    $this->conn->exec($sql);
  }
}

