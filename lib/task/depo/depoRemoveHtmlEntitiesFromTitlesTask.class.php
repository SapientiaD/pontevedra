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

class depoRemoveHtmlEntitiesFromTitlesTask extends sfBaseTask
{
  
  private static $conn;
  
  protected function configure()
  {
    $this->addOptions(array(
      new sfCommandOption('application', null, sfCommandOption::PARAMETER_OPTIONAL, 'The application name', true),
      new sfCommandOption('env', null, sfCommandOption::PARAMETER_REQUIRED, 'The environment', 'cli'),
      new sfCommandOption('connection', null, sfCommandOption::PARAMETER_REQUIRED, 'The connection name', 'propel')
    ));

    $this->namespace = 'depo';
    $this->name = 'remove-html-entities-from-titles';
    $this->briefDescription = 'Removes HTML entities from information object titles';
    $this->detailedDescription = <<<EOF
Removes HTML entities from information object titles
EOF;
  }

  protected function execute($arguments = array(), $options = array())
  {

    sfContext::createInstance($this->configuration);
    $databaseManager = new sfDatabaseManager($this->configuration);
    self::$conn = $databaseManager->getDatabase('propel')->getConnection();
    
    $sql = '
      SELECT id, title
      FROM '.QubitInformationObjectI18n::TABLE_NAME.' io_i18n';
    $stmt = self::$conn->prepare($sql);
    $stmt->execute();
    $ios = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $updateSql = 'UPDATE '.QubitInformationObjectI18n::TABLE_NAME.' io_i18n SET title = :title WHERE id = :id';
    $i = 0;
    $j = 0;
    foreach ($ios as $io) {
      if ($j === 1000) {
        $j = 0;
        $this->logSection('remove-html-entities-from-titles', 'Actualizados '.$i);
      }
      $title = html_entity_decode($io['title']);
      if ($io['title'] != $title) {
        $this->logSection('remove-html-entities-from-titles', $io['title'].'  =>  '.$title);
        $stmt = self::$conn->prepare($updateSql);
        $stmt->execute([
            'id' => $io['id'],
            'title' => $title
        ]);
      }
      $i++;
      $j++;
    }
  }

}
