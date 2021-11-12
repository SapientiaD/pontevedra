<?php

/*
 * This file is part of the Access to Memory (AtoM) software.
 *
 * Access to Memory (AtoM) is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Access to Memory (AtoM) is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with Access to Memory (AtoM).  If not, see <http://www.gnu.org/licenses/>.
 */

class depoUpdateBorrowerInstitutionIdentifiersTask extends sfBaseTask
{
  
  private static $conn;
  
  protected function configure()
  {
    $this->addOptions(array(
      new sfCommandOption('application', null, sfCommandOption::PARAMETER_OPTIONAL, 'The application name', true),
      new sfCommandOption('env', null, sfCommandOption::PARAMETER_REQUIRED, 'The environment', 'cli'),
      new sfCommandOption('connection', null, sfCommandOption::PARAMETER_REQUIRED, 'The connection name', 'propel'),
      new sfCommandOption('test-run', false, sfCommandOption::PARAMETER_OPTIONAL, 'Do not actually modify anything'),
    ));

    $this->namespace = 'depo';
    $this->name = 'update-borrower-institution-identifiers';
    $this->briefDescription = 'Regenerates invalid borrower institution identifiers';
    $this->detailedDescription = <<<EOF
Regenerates invalid borrower institution identifiers
EOF;
  }

  protected function execute($arguments = array(), $options = array())
  {
    $testRun = !empty($options['test-run']);

    sfContext::createInstance($this->configuration);
    $databaseManager = new sfDatabaseManager($this->configuration);
    self::$conn = $databaseManager->getDatabase('propel')->getConnection();
    
    $sql = 'SELECT DISTINCT actor_i18n.id, actor_i18n.institution_responsible_identifier AS identifier ' .
           'FROM '.QubitActorI18n::TABLE_NAME.' actor_i18n INNER JOIN borrower ON borrower.id = actor_i18n.id WHERE institution_responsible_identifier NOT REGEXP \'[0-9]\' OR institution_responsible_identifier IS NULL OR institution_responsible_identifier = ""';
    $stmt = self::$conn->prepare($sql);
    $stmt->execute();
    $actors = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $updateSql = 'UPDATE '.QubitActorI18n::TABLE_NAME.' SET institution_responsible_identifier = :identifier WHERE id = :id';
    $i = 0;
    $j = 0;
    foreach ($actors as $actor) {
      if ($j === 1000) {
        $j = 0;
        $this->logSection('update-borrower-institution-identifiers', 'Actualizados '.$i);
      }
      $identifier = QubitBorrower::generateInstitutionIdentifier(true);
      if ($actor['identifier'] != $identifier) {
        $this->logSection('update-borrower-institution-identifiers', $actor['identifier'].'  =>  '.$identifier);
        $stmt = self::$conn->prepare($updateSql);
        if (!$testRun) {
          $stmt->execute([
            'id' => $actor['id'],
            'identifier' => $identifier
          ]);
        }
      }
      $i++;
      $j++;
    }
    $this->logSection('update-borrower-institution-identifiers', 'Actualizados '.$i);
  }
  

}
