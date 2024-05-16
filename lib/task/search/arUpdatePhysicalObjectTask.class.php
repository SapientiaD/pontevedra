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
class arUpdatePhysicalObjectTask extends sfBaseTask
{
  protected function configure()
  {
    $this->addOptions(array(
      new sfCommandOption('application', null, sfCommandOption::PARAMETER_OPTIONAL, 'The application name', 'qubit'),
      new sfCommandOption('env', null, sfCommandOption::PARAMETER_REQUIRED, 'The environment', 'cli'),
      new sfCommandOption('verbose', 'v', sfCommandOption::PARAMETER_NONE, 'If passed, progress is displayed for each object indexed'),
      new sfCommandOption('id', null, sfCommandOption::PARAMETER_OPTIONAL, 'The id of the Physical Object'),
      new sfCommandOption('repository-slug', null, sfCommandOption::PARAMETER_OPTIONAL, 'The slug of repository'),
      new sfCommandOption('parent-slug', null, sfCommandOption::PARAMETER_OPTIONAL, 'The slug of the physical object parent for one branch of the tree'),
      new sfCommandOption('parent-id', null, sfCommandOption::PARAMETER_OPTIONAL, 'The ID of the physical object parent for one branch of the tree')
    ));

    $this->namespace = 'search';
    $this->name = 'update-physical-object';

    $this->briefDescription = 'Updates the search index of one id or all physical objects for one repository';
    $this->detailedDescription = <<<EOF
Updates the search index of one physical object document"
EOF;
  }

  public function execute($arguments = array(), $options = array())
  {
    sfContext::createInstance($this->configuration);

    $databaseManager = new sfDatabaseManager($this->configuration);
    $conn = $databaseManager->getDatabase('propel')->getConnection();

    if ($options['id'])
    {
      $physicalObject = QubitPhysicalObject::getById($options['id']);
      if ($physicalObject != NULL)
      {
        QubitSearch::getInstance()->update($physicalObject);
        $this->logSection('update-Physical-Object', 'The id '.$options['id'].' has been updated');
      }
      else
      {
        // Si no se encuentra el documento en la base de datos lo buscamos en el motor de búsqueda por si queda basura
        try{
          $doc = QubitSearch::getInstance()->index->getType('QubitPhysicalObject')->getDocument($options['id']);
        }
        catch (NotFoundException $ex)
        {
          // no lo encontró tampoco en el motor de búsqueda, no se hace nada
          $this->logSection('update-Physical-Object', 'The id '.$options['id'].' is not a valid physical object');
        }
        // si no salta la excepción lo encontró en el motor de búsqueda pero no estaba en la bbdd, por tanto borramos el documento
        $io = new QubitPhysicalObject();
        $io->id = $options['id'];
        QubitSearch::getInstance()->delete($io);
        $this->logSection('update-Physical-Object', 'The id '.$options['id'].' is not a valid physical object, it was deleted');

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
        $sql .= ' FROM physical_object';
        $sql .= ' WHERE repository_id = '.$result['id'];
        $sql .= ' ORDER BY parent_id ASC, lft ASC';
        $this->logSection('propel-depo', 'SQL=>'.$sql);

        $timer = new QubitTimer;
        // Get count of all physical objects
        $sql2  = 'SELECT COUNT(*)';
        $sql2 .= ' FROM '.QubitPhysicalObject::TABLE_NAME;
        $sql2 .= ' WHERE repository_id = ?';

        $total = QubitPdo::fetchColumn($sql2, array($result['id']));
        $i=1;

        /* Obtener todos los physicalObject */
        $physicalObjectIds = [];
        $this->logSection('update-Physical-Object', 'Getting document IDs');
        foreach ($conn->query($sql, PDO::FETCH_ASSOC) as $item)
        {
          $physicalObjectIds[] = $item['id'];
        }

        /* Serializarlos */
        $this->logSection('update-Physical-Object', sprintf('Serializing %d documents', count($physicalObjectIds)));
        $serializedPhysicalObjects = arElasticSearchPhysicalObjectPdo::bulkSerialize($physicalObjectIds);

        /* Indexarlos */
        $this->logSection('update-Physical-Object', sprintf('Indexing %d documents', count($serializedPhysicalObjects)));
        foreach ($serializedPhysicalObjects as $serializedPhysicalObject)
        {
          // var_dump($serializedPhysicalObject);

          QubitSearch::getInstance()->addDocument($serializedPhysicalObject, 'QubitPhysicalObject');
          $this->logSection('update-Physical-Object', $serializedPhysicalObject['identifier'].' ['.$serializedPhysicalObject['id']. '] has been updated ('.$timer->elapsed().' seg - '.$i.'/'.$total.')');
          $i++;
        }
    }

    if ($options['parent-slug'] || $options['parent-id'])
    {

      if ($options['parent-slug'])
      {
        $sql = "SELECT object_id AS id FROM slug WHERE slug = '".$options['parent-slug']."'";
        $this->logSection('update-Physical-Object', 'SQL=>'.$sql);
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
      $sql .= ' FROM physical_object';
      $sql .= ' WHERE id = '.$parentId;
      $this->logSection('update-Physical-Object', 'SQL=>'.$sql);
      $result = $conn->query($sql)->fetch(PDO::FETCH_ASSOC);
      if ($result == NULL)
      {
        $this->logSection('update-Physical-Object', sprintf('The document %d could not be found', $parentId));
        return;
      }

      $sql = 'SELECT id';
      $sql .= ' FROM physical_object';
      $sql .= ' WHERE lft > '.$result['lft'] . ' AND rgt < ' . $result['rgt'] . ' AND repository_id = ' . $result['repository_id'];

      $timer = new QubitTimer;
      // Get count of all p objects
      $sql2  = 'SELECT COUNT(*)';
      $sql2 .= ' FROM '.QubitPhysicalObject::TABLE_NAME;
      $sql2 .= ' WHERE lft > '.$result['lft'] . ' AND rgt < ' . $result['rgt'] . ' AND repository_id = ' . $result['repository_id'];

      $total = QubitPdo::fetchColumn($sql2, array($result['id']));
      $i=1;

      $this->logSection('update-Physical-Object', sprintf('Found %d documents', $total));

      /* Obtener todos los physicalObject */
      $physicalObjectIds = [];
      $this->logSection('update-Physical-Object', 'Getting document IDs');
      foreach ($conn->query($sql, PDO::FETCH_ASSOC) as $item)
      {
        $physicalObjectIds[] = $item['id'];
      }

      /* Serializarlos */
      $this->logSection('update-Physical-Object', sprintf('Serializing %d documents', count($physicalObjectIds)));
      $serializedPhysicalObjects = arElasticSearchPhysicalObjectPdo::bulkSerialize($physicalObjectIds);

      /* Indexarlos */
      $this->logSection('update-Physical-Object', sprintf('Indexing %d documents', count($serializedPhysicalObjects)));
      foreach ($serializedPhysicalObjects as $serializedPhysicalObject)
      {
        // var_dump($serializedPhysicalObject);
        QubitSearch::getInstance()->addDocument($serializedPhysicalObject, 'QubitPhysicalObject');
        $this->logSection('update-Physical-Object', $serializedPhysicalObject['identifier'].' ['.$serializedPhysicalObject['id']. '] has been updated ('.$timer->elapsed().' seg - '.$i.'/'.$total.')');
        $i++;
      }
    }
  }
}
