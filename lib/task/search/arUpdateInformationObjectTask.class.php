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
class arUpdateInformationObjectTask extends sfBaseTask
{
  const
    MAX_BULK_SERIALIZE_RECORDS = 5000;
  protected function configure()
  {
    $this->addOptions(array(
      new sfCommandOption('application', null, sfCommandOption::PARAMETER_OPTIONAL, 'The application name', 'qubit'),
      new sfCommandOption('env', null, sfCommandOption::PARAMETER_REQUIRED, 'The environment', 'cli'),
      new sfCommandOption('verbose', 'v', sfCommandOption::PARAMETER_NONE, 'If passed, progress is displayed for each object indexed'),
      new sfCommandOption('id', null, sfCommandOption::PARAMETER_OPTIONAL, 'The id of the Information Object'),
      new sfCommandOption('repository-slug', null, sfCommandOption::PARAMETER_OPTIONAL, 'The slug of repository'),
      new sfCommandOption('parent-slug', null, sfCommandOption::PARAMETER_OPTIONAL, 'The slug of the information object parent for one branch of the tree'),
      new sfCommandOption('parent-id', null, sfCommandOption::PARAMETER_OPTIONAL, 'The ID of the information object parent for one branch of the tree'),
      new sfCommandOption('digitalized', null, sfCommandOption::PARAMETER_OPTIONAL, 'Update the search index for the digitalized information objects')));

    $this->namespace = 'search';
    $this->name = 'update-information-object';

    $this->briefDescription = 'Updates the search index of one id or all information objects for one repository';
    $this->detailedDescription = <<<EOF
Updates the search index of one information object document"
EOF;
  }

  protected function serializeRecords($informationObjectIds, $current, $total, $timer) {
        /* Serializarlos */
      $this->logSection('update-Information-Object', sprintf('Serializing %d documents', count($informationObjectIds)));
      $serializedInformationObjects = arElasticSearchInformationObjectPdo::bulkSerialize($informationObjectIds);

      /* Indexarlos */
      $this->logSection('update-Information-Object', sprintf('Indexing %d documents', count($serializedInformationObjects)));
      $searchInstance = QubitSearch::getInstance();
      foreach ($serializedInformationObjects as $serializedInformationObject)
      {
        // var_dump($serializedInformationObject);
        $searchInstance->addDocument($serializedInformationObject, 'QubitInformationObject');
        $this->logSection('update-Information-Object', $serializedInformationObject['identifier'].' ['.$serializedInformationObject['id']. '] has been updated ('.$timer->elapsed().' seg - '.$current.'/'.$total.')');

        $current++;
      }

      return $current;
        
  }

  public function execute($arguments = array(), $options = array())
  {
    sfContext::createInstance($this->configuration);

    $databaseManager = new sfDatabaseManager($this->configuration);
    $conn = $databaseManager->getDatabase('propel')->getConnection();

    if ($options['id'])
    {
      $informationObject = QubitInformationObject::getById($options['id']);
      if ($informationObject != NULL)
      {
        QubitSearch::getInstance()->update($informationObject);
        $this->logSection('update-Information-Object', 'The id '.$options['id'].' has been updated');
      }
      else
      {
        // Si no se encuentra el documento en la base de datos lo buscamos en el motor de búsqueda por si queda basura
        try{
          $doc = QubitSearch::getInstance()->index->getType('QubitInformationObject')->getDocument($options['id']);
        }
        catch (NotFoundException $ex)
        {
          // no lo encontró tampoco en el motor de búsqueda, no se hace nada
          $this->logSection('update-Information-Object', 'The id '.$options['id'].' is not a valid information object');
        }
        // si no salta la excepción lo encontró en el motor de búsqueda pero no estaba en la bbdd, por tanto borramos el documento
        $io = new QubitInformationObject();
        $io->id = $options['id'];
        QubitSearch::getInstance()->delete($io);
        $this->logSection('update-Information-Object', 'The id '.$options['id'].' is not a valid information object, it was deleted');

      }
    }

    if ($options['repository-slug'])
    {
        $sql = "SELECT object_id AS id FROM slug WHERE slug = '".$options['repository-slug']."'";
        $this->logSection('propel-depo', 'SQL=>'.$sql);
        $result = $conn->query($sql)->fetch(PDO::FETCH_ASSOC);
        if ($result == NULL)
        {
          return;
        }
        $sql = 'SELECT id';
        $sql .= ' FROM information_object';
        $sql .= ' WHERE repository_id = '.$result['id'];
        $sql .= ' ORDER BY parent_id ASC, lft ASC';
        $this->logSection('propel-depo', 'SQL=>'.$sql);

        $timer = new QubitTimer;
        // Get count of all information objects
        $sql2  = 'SELECT COUNT(*)';
        $sql2 .= ' FROM '.QubitInformationObject::TABLE_NAME;
        $sql2 .= ' WHERE repository_id = ?';

        $total = QubitPdo::fetchColumn($sql2, array($result['id']));
        $current = 1;

        /* Obtener todos los informationObject */
        $informationObjectIds = [];
        $this->logSection('update-Information-Object', 'Getting document IDs');
        $bulkCount = 1;
        foreach ($conn->query($sql, PDO::FETCH_ASSOC) as $item)
        {
          $informationObjectIds[] = $item['id'];
          if ($bulkCount++ % self::MAX_BULK_SERIALIZE_RECORDS == 0) {
            $current = $this->serializeRecords($informationObjectIds, $current, $total, $timer);    
            $informationObjectIds = [];
          }
        }
        $current = $this->serializeRecords($informationObjectIds, $current, $total, $timer);
        $this->logSection('update-Information-Object', 'End of index');
    }

    if ($options['parent-slug'] || $options['parent-id'])
    {

      if ($options['parent-slug'])
      {
        $sql = "SELECT object_id AS id FROM slug WHERE slug = '".$options['parent-slug']."'";
        $this->logSection('update-Information-Object', 'SQL=>'.$sql);
        $result = $conn->query($sql)->fetch(PDO::FETCH_ASSOC);
        if ($result == NULL)
        {
          return;
        }
        $parentId = $result['id'];
      }
      else
      {
        $parentId = $options['parent-id'];
      }

      $sql = 'SELECT id, repository_id, lft, rgt';
      $sql .= ' FROM information_object';
      $sql .= ' WHERE id = '.$parentId;
      $this->logSection('update-Information-Object', 'SQL=>'.$sql);
      $result = $conn->query($sql)->fetch(PDO::FETCH_ASSOC);
      if ($result == NULL)
      {
        $this->logSection('update-Information-Object', sprintf('The document %d could not be found', $parentId));
        return;
      }

      $sql = 'SELECT id';
      $sql .= ' FROM information_object';
      $sql .= ' WHERE lft > '.$result['lft'] . ' AND rgt < ' . $result['rgt'] . ' AND repository_id = ' . $result['repository_id'];

      $timer = new QubitTimer;
      // Get count of all information objects
      $sql2  = 'SELECT COUNT(*)';
      $sql2 .= ' FROM '.QubitInformationObject::TABLE_NAME;
      $sql2 .= ' WHERE lft > '.$result['lft'] . ' AND rgt < ' . $result['rgt'] . ' AND repository_id = ' . $result['repository_id'];

      $total = QubitPdo::fetchColumn($sql2, array($result['id']));
      $i=1;

      $this->logSection('update-Information-Object', sprintf('Found %d documents', $total));

      /* Obtener todos los informationObject */
      $informationObjectIds = [];
      $this->logSection('update-Information-Object', 'Getting document IDs');
      foreach ($conn->query($sql, PDO::FETCH_ASSOC) as $item)
      {
        $informationObjectIds[] = $item['id'];
      }

      /* Serializarlos */
      $this->logSection('update-Information-Object', sprintf('Serializing %d documents', count($informationObjectIds)));
      $serializedInformationObjects = arElasticSearchInformationObjectPdo::bulkSerialize($informationObjectIds);

      /* Indexarlos */
      $this->logSection('update-Information-Object', sprintf('Indexing %d documents', count($serializedInformationObjects)));
      foreach ($serializedInformationObjects as $serializedInformationObject)
      {
        // var_dump($serializedInformationObject);
        QubitSearch::getInstance()->addDocument($serializedInformationObject, 'QubitInformationObject');
        $this->logSection('update-Information-Object', $serializedInformationObject['identifier'].' ['.$serializedInformationObject['id']. '] has been updated ('.$timer->elapsed().' seg - '.$i.'/'.$total.')');
        $i++;
      }
    }
    if ($options['digitalized'])
    {
      $timer = new QubitTimer;
      $i=1;
      $sql = "SELECT id FROM digitalized";
      $sql2 = "SELECT COUNT(id) FROM digitalized";
      $total = QubitPdo::fetchColumn($sql2, array($result['id']));

      foreach ($conn->query($sql, PDO::FETCH_ASSOC) as $item)
      {
        $node = new arElasticSearchInformationObjectPdo($item['id'], $options);

        QubitSearch::getInstance()->addDocument($node->serialize(), 'QubitInformationObject');

        $this->logSection('update-Information-Object', $node->identifier.' has been updated ('.$timer->elapsed().' seg - '.$i.'/'.$total.')');

        $i++;

      }
    }
  }
}
