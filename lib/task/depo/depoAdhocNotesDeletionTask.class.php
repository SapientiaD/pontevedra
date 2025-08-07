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

class depoAdhocNotesDeletionTask extends sfBaseTask
{
  
    protected static $conn;
  
    protected function configure()
    {

        $this->addOptions(array(
            new sfCommandOption('application', null,
                sfCommandOption::PARAMETER_REQUIRED, 'The application name',
                'qubit'),
            new sfCommandOption('env', null,
                sfCommandOption::PARAMETER_REQUIRED, 'The environment', 'cli')
        ));

        $this->namespace           = 'depo';
        $this->name                = 'adhoc-notes-deletion';
        $this->briefDescription    = 'Deletes all notes that match specific contents';
    }

    protected function execute($arguments = array(), $options = array())
    {
        sfContext::createInstance($this->configuration);
        $databaseManager = new sfDatabaseManager($this->configuration);
        self::$conn = $databaseManager->getDatabase('propel')->getConnection();
        $sql = 'SELECT id FROM note_i18n WHERE content LIKE :content';
        $stmt = self::$conn->prepare($sql);
        $stmt->bindValue('content', '%4177/08 interpuesto por María Luisa Garrido Garrido%');
        $stmt->execute();
        $count = 0;
        while (($row = $stmt->fetch())) {
          $this->logSection('adhoc-notes-deletion', 'Eliminando nota #'.$row[0]);
          $note = QubitNote::getById($row[0]);
	  //$this->logSection('adhoc-notes-deletion', $note->content);
          $note->delete();
          $count++;
        }
        $this->logSection('adhoc-notes-deletion', "Eliminadas {$count} notas");
        return 1;

    }
}
