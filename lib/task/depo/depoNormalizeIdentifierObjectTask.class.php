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

/**
 * arElasticSearchPlugin main class
 *
 * @subpackage  search
 */
class depoNormalizeIdentifierObjectTask extends sfBaseTask
{
  protected function configure()
  {
    
    $this->addOptions(array(
      new sfCommandOption('application', null, sfCommandOption::PARAMETER_OPTIONAL, 'The application name', 'qubit'),
      new sfCommandOption('env', null, sfCommandOption::PARAMETER_REQUIRED, 'The environment', 'cli'),
      new sfCommandOption('verbose', 'v', sfCommandOption::PARAMETER_NONE, 'If passed, progress is displayed for each object indexed'),
      new sfCommandOption('parent-slug', null, sfCommandOption::PARAMETER_OPTIONAL, 'The slug of the information object parent for one branch of the tree')));

    $this->namespace = 'depo';
    $this->name = 'normalize-identifier';

    $this->briefDescription = 'Updates the identifier normalizing';
    $this->detailedDescription = <<<EOF
Updates the identifier normalizing"
EOF;
  }

  public function execute($arguments = array(), $options = array())
  {
    sfContext::createInstance($this->configuration);

    $databaseManager = new sfDatabaseManager($this->configuration);
    $conn = $databaseManager->getDatabase('propel')->getConnection();
    
    if ($options['parent-slug'])
    {
        $sql = "SELECT object_id AS id FROM slug WHERE slug = '".$options['parent-slug']."'";
        $this->logSection('update-Information-Object', 'SQL=>'.$sql);
        $result = $conn->query($sql)->fetch(PDO::FETCH_ASSOC);        
        if ($result == NULL){            
            return;
        }
        $parent_id = $result['id'];
        
        $sql = 'SELECT id, repository_id, lft, rgt';
        $sql .= ' FROM information_object';
        $sql .= ' WHERE id = '.$parent_id;
        $this->logSection('update-Information-Object', 'SQL=>'.$sql);
        $result = $conn->query($sql)->fetch(PDO::FETCH_ASSOC);
        if ($result == NULL){
            return;
        }
        
        $parentFilter = ' AND lft > '.$result['lft'] . ' AND rgt < ' . $result['rgt'] . ' AND repository_id = ' . $result['repository_id'];
        $this->logSection('update-Information-Object', 'Partiendo de ID '.$parent_id);
        
    } else  {
      $parent_id = QubitInformationObject::ROOT_ID;
      $parentFilter = false;
      $this->logSection('update-Information-Object', 'Partiendo de ID raíz');
    }

    

    $sql = 'SELECT io.id, io.identifier, io.level_of_description_id, i18n.title';
    $sql .= ' FROM information_object io';
    $sql .= ' LEFT JOIN information_object_i18n i18n ON i18n.id = io.id';
    $sql .= ' WHERE i18n.culture = io.source_culture '.$parentFilter;

    $timer = new QubitTimer;
      // Get count of all information objects
    $sql2  = 'SELECT COUNT(*)';
    $sql2 .= ' FROM information_object io';
    $sql2 .= ' LEFT JOIN information_object_i18n i18n ON i18n.id = io.id';
    $sql2 .= ' WHERE i18n.culture = io.source_culture '.$parentFilter;
    
    $this->logSection('update-Information-Object', 'SQL=>'.$sql2);
    $total = QubitPdo::fetchColumn($sql2, array($result['id']));
    
    $i = 0;
    $j = 0;
    $toUpdate = [];
    $this->logSection('update-Information-Object', 'SQL=>'.$sql);
    foreach($conn->query($sql, PDO::FETCH_ASSOC) as $item)
    {
        $i++;
        $j++;
        if ($j === 10000) {
          $this->logSection('depo-normalize-identifier', 'Procesados '.$i.' de '.$total.' | '.$timer->elapsed(). ' seg');
          $j = 0;
        }
        $identifier = $this->normalizeIdentifier($item['identifier'], $item['level_of_description_id'], $item['title']);
        if ($item['identifier'] != $identifier) {
          $toUpdate[$item['id']] = $identifier;
          $this->logSection('depo-normalize-identifier',
                  sprintf("%s\t[%d]\t=>\t%s\t(%d seg - %d/%d)",
                          $item['identifier'], 
                          $item['id'], 
                          $identifier, 
                          $timer->elapsed(), 
                          $i, 
                          $total));
        }
    }
    
    $this->logSection('update-Information-Object', 'Guardando cambios');
    $i = 0;
    $j = 0;
    $total = count($toUpdate);
    foreach ($toUpdate as $id => $identifier) {
      if (!$id || !$identifier) {
        continue;
      }
      $i++;
      $j++;
      if ($j === 10000) {
        $this->logSection('depo-normalize-identifier', 'Procesados '.$i.' de '.$total.' | '.$timer->elapsed(). ' seg');
        $j = 0;
      }
      $sql = sprintf('UPDATE information_object SET identifier="%s" WHERE id = %d', $identifier, $id);
      $conn->exec($sql);
    }
    
    $this->logSection('update-Information-Object', 'Reindexando');
    $this->bulkIndexInformationObjects(array_keys($toUpdate));

  }
  
  protected function bulkIndexInformationObjects($ids) {
    $serials = arElasticSearchInformationObjectPdo::bulkSerialize($ids);
    foreach ($serials as $serial) {
      QubitSearch::getInstance()->addDocument($serial, 'QubitInformationObject');
    }
    // Force flush of the batch queue
    QubitSearch::getInstance()->flushBatchQueue();
  }

  protected function normalizeIdentifier($identifier, $levelOfDescription, $title)
  {
    $ret = $identifier;
    switch ($levelOfDescription)
    {
        case QubitTerm::LEVEL_SECCION:
        case QubitTerm::LEVEL_SECCION_DIVISION_1:
        case QubitTerm::LEVEL_SECCION_DIVISION_2:
        case QubitTerm::LEVEL_SECCION_DIVISION_3:
        case QubitTerm::LEVEL_SECCION_DIVISION_4:
        case QubitTerm::LEVEL_SERIE:
        case QubitTerm::LEVEL_SUBSERIE:
            $ret = $this->quitParentIdentifiers($identifier);
        break;

        case QubitTerm::LEVEL_UNIDAD_DOC_COMPUESTA:
        case QubitTerm::LEVEL_UNIDAD_DOC_SIMPLE:
            if (!$identifier)
            {
                $ret = str_replace("Acta de sesión ", "", $title);
                $ret = str_replace("/","-",$ret);
            } else {
                if (substr($identifier, -1) === '/') {
                  $ret = substr($identifier, 0, -1);
                }
            }

    }

    return $ret;
  }

  protected function quitParentIdentifiers($identifier)
  {
    $rf = (substr($identifier,-1) == ".") ? substr($identifier, 0, strlen($identifier)-1) : $identifier;

    $inicio = strripos($rf,".") ? strripos($rf,".") + 1 : 0;

    return substr($rf, $inicio);
  }

}
