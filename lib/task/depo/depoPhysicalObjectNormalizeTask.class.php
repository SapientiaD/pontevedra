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
 * Normalize physical objects
 *
 * @package    symfony
 * @subpackage task
 * @author     Mike Cantelon <mike@artefactual.com>
 */
class depoPhysicalObjectNormalizeTask extends sfBaseTask
{
  protected $namespace        = 'depo';
  protected $name             = 'physical-object-normalize';
  protected $briefDescription = 'Normalize physical object data';

  protected $detailedDescription = <<<EOF
Normalize physical object data
EOF;

  private $toDelete = array();
  private $relationsUpdated = 0;
  private $readOnly = false;
  private $connection;

  private $culture;
  private $repository;
  private $verbose;

  /**
   * @see sfBaseTask
   */
  protected function configure()
  {
    $this->addOptions(array(
      new sfCommandOption('application', null, sfCommandOption::PARAMETER_OPTIONAL, 'The application name', true),
      new sfCommandOption('env', null, sfCommandOption::PARAMETER_REQUIRED, 'The environment', 'cli'),
      new sfCommandOption('connection', null, sfCommandOption::PARAMETER_REQUIRED, 'The connection name', 'propel'),
      new sfCommandOption('name-only', 'n', sfCommandOption::PARAMETER_NONE, 'Normalize using physical object name only', null),
      new sfCommandOption('verbose', 'v', sfCommandOption::PARAMETER_NONE, "Verbose (shows details of what's marked for deletion", null),
      new sfCommandOption('force', 'f', sfCommandOption::PARAMETER_NONE, 'Normalize without confirmation', null),
      new sfCommandOption('read-only', 'd', sfCommandOption::PARAMETER_NONE, 'No database changes, only show results', null),
      new sfCommandOption('create-masks', null, sfCommandOption::PARAMETER_NONE, 'Create masks for physical identifier generator', null),
      new sfCommandOption('assign-repository', null, sfCommandOption::PARAMETER_NONE, 'Assign repository id to physical objects', null),
      new sfCommandOption('assign-physical-identifier', null, sfCommandOption::PARAMETER_NONE, 'Assign physical identifiers', null),
      new sfCommandOption('fix-terms', null, sfCommandOption::PARAMETER_NONE, 'Fix static storage terms', null),
      new sfCommandOption('all', null, sfCommandOption::PARAMETER_NONE, 'Normalize all properties', null),
      new sfCommandOption('culture', null, sfCommandOption::PARAMETER_OPTIONAL, 'Culture (default gl)', 'gl'),
      new sfCommandOption('repository-slug', null, sfCommandOption::PARAMETER_OPTIONAL, 'Only this repository', ''),
    ));


  }

  /**
   * @see sfTask
   */
  public function execute($arguments = array(), $options = array())
  {
    sfContext::createInstance($this->configuration);
    $databaseManager = new sfDatabaseManager($this->configuration);
    $this->connection = $databaseManager->getDatabase('propel')->getConnection();

    $this->readOnly = $options['read-only'];

    $this->culture = $options['culture'];
    $this->verbose = $options['verbose'];

    $this->repository = 0;
    if (strlen($options['repository-slug']) > 0) {
      $sql = "SELECT object_id AS id FROM slug WHERE slug = '" . $options['repository-slug'] . "'";
      $result = $this->connection->query($sql)->fetch(PDO::FETCH_ASSOC);
      if ($result) {
        $this->repository = $result['id'];
      }
    }

    // Disable search index
    QubitSearch::disable();

    // Remind user they are in dry run mode
    if ($this->readOnly)
    {
      $this->log('*** No database changes, only show results ***');
    }

    if ($options['fix-terms']) {
      $this->log('Fixing terms...');
      $this->FixTerms();

    }


    // Check for duplicate physical objects and normalize relations
    if ($options['create-masks'] || $options['all']) {
        $this->log('Creating masks for physical identifier generator...');
        $this->CreateMasks();
    }

    if ($options['assign-repository'] || $options['all']) {
      $this->log('Assigning repository to physical objects...');
      $this->AssignRepository();
    }

    if ($options['assign-physical-identifier'] || $options['all']) {
      $this->log('Assigning physical identifiers to physical objects...');
      $this->SetPhysicalIdentifiers();
    }

    // Enable search index
    QubitSearch::enable();
    $this->log('Se debe ejecutar la tarea "search:update-physical-object" sobre los repositorios que se han actualizado');

    
  }


  private function getRepositories() {
    $sql = 'SELECT id, identifier FROM repository';
    if ($this->repository > 0) {
        $sql .= ' WHERE id = ' . $this->repository;      
    }

    return QubitPdo::fetchAll($sql);
  }


  private function ClearIdentifier(string $identifier) {
    $result = '';
    for ($i = 0; $i < strlen($identifier); $i++) {
        $c = strtoupper(substr($identifier, $i, 1));
        if (ctype_alnum($c)) {
            $result .= $c;
        }
    }
    return $result;
  }



  private function CreateSetting($settingName, $scope, $value)  {
    $setting = new QubitSetting();
    $setting->name = $settingName;
    $setting->scope = $scope;
    $setting->value = $value;
    $setting->sourceCulture = $this->culture;
    $setting->culture = $this->culture;
    $setting->save();    
  }

  private function SearchSetting($settingName)  {
    $sql = 'SELECT * from setting where name = ?';

    $stmt =$this->connection->prepare($sql);
    $stmt->execute([$settingName]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result;
  }

  private function CreateMask($id, $identifier) {

    if (strlen($identifier) == 0) {
      return;
    }

    $result = $this->SearchSetting($id . '_physicalIdentifierMaskEnabled');
    if (!$result) { // no existe, lo creamos
      $this->CreateSetting($id . '_physicalIdentifierMaskEnabled', $id, 1);
    }

    $result = $this->SearchSetting($id . '_physicalIdentifierMask');
    if (!$result) { // no existe, lo creamos
      $this->CreateSetting($id . '_physicalIdentifierMask', $id, $identifier . '#i');
    }

    $result = $this->SearchSetting($id . '_physicalIdentifierCounter');
    if (!$result) { // no existe, lo creamos
      $this->CreateSetting($id . '_physicalIdentifierCounter', $id, 0);
    }

    $result = $this->SearchSetting($id . '_staticPhysicalStorage');
    if (!$result) { // no existe, lo creamos
      $this->CreateSetting($id . '_staticPhysicalStorage', $id, 'a:5:{i:0;s:8:"15043650";i:1;s:8:"15043648";i:2;s:8:"15043649";i:3;s:8:"15043651";i:4;s:8:"15043656";}');
    }

    $result = $this->SearchSetting($id . '_mobilePhysicalStorage');
    if (!$result) { // no existe, lo creamos
      $this->CreateSetting($id . '_mobilePhysicalStorage', $id, 'a:8:{i:0;s:3:"217";i:1;s:3:"218";i:2;s:3:"219";i:3;s:3:"220";i:4;s:3:"221";i:5;s:3:"222";i:6;s:3:"223";i:7;s:3:"224";}');
    }
    
  }
  private function CreateMasks() {

    $repositories = $this->getRepositories();
    foreach ($repositories as $row) {
        $this->log(sprintf('Creating mask for %s (%s): %s', $row->id, $row->identifier, $this->ClearIdentifier($row->identifier ?? '')));
        if (!$this->readOnly)
          $this->CreateMask($row->id, $this->ClearIdentifier($row->identifier ?? ''));
    }
  }


  private function AssignRepository() {
    $repositories = $this->getRepositories();
    foreach ($repositories as $row) {
      $this->log(sprintf('Assigning repository to physical objects for %s (%s)', $row->id, $row->identifier));
      $sql = 'update physical_object p
        left join relation r on p.id = r.subject_id
        left join information_object i on i.id = r.object_id 
        set p.repository_id = i.repository_id,
        p.repository_custodial_id = i.repository_id
        where 
        r.type_id = ' . QubitTerm::HAS_PHYSICAL_OBJECT_ID . ' and
        i.repository_id = ' . $row->id;
      if (!$this->readOnly)
        $result = $this->connection->exec($sql);
    }

  }



  private function getDefaultParentId($repositoryId) {

    $sql = 'select p.id from physical_object p where repository_id = ? and p.parent_id = ?';  
    $stmt = $this->connection->prepare($sql);
    $stmt->execute([$repositoryId, QubitPhysicalObject::ROOT_ID]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($result) return $result['id'];

    // No existe, creamos un nuevo contenedor
    $this->log(sprintf('Creating new "Depósito" for repository %s ', $repositoryId));

    $sql = "select term.id from term left join term_i18n tin on tin.id = term.id  where term.taxonomy_id  = ? and tin.culture = ? and tin.name = ?";
    $stmt = $this->connection->prepare($sql);
    $stmt->execute([QubitTaxonomy::PHYSICAL_OBJECT_TYPE_ID, $this->culture, 'Depósito']);
    $idDeposito = ($row = $stmt->fetch(PDO::FETCH_ASSOC)) ? $row['id'] : 15043650;

    // physical identifier
    $mask = QubitSetting::getByNameAndScope($repositoryId . '_physicalIdentifierMask', $repositoryId)->getValue(array('sourceCulture' => true));
    $counter = QubitSetting::getByNameAndScope($repositoryId . '_physicalIdentifierCounter', $repositoryId)->getValue(array('sourceCulture' => true));
    $newIdentifier = str_replace('#i', str_pad($counter + 1, 8, '0', STR_PAD_LEFT), $mask);
    $newCounter = QubitSetting::getByNameAndScope($repositoryId . '_physicalIdentifierCounter', $repositoryId);
    $newCounter->setValue($counter + 1, array('sourceCulture' => true));
    if (!$this->readOnly)
      $newCounter->save();

    $po = new QubitPhysicalObject();
    $po->repositoryId = $repositoryId;
    $po->repositoryCustodialId = $repositoryId;
    $po->parentId = QubitPhysicalObject::ROOT_ID;
    $po->sourceCulture = $this->culture;
    $po->setCulture($this->culture);
    $po->digitalStatusId = QubitTerm::DIGITAL_STATUS_NOT_DIGITALIZED;
    $po->digitalPreservationStatusId = QubitTerm::DIGITAL_PRESERVATION_NOT_PRESERVED; 
    $po->physicalPreservationStatusId = QubitTerm::PHYSICAL_PRESERVATION_NOT_PRESERVED; 
    $po->typeId = $idDeposito; // deposito (comprobar en pro)
    $po->physicalIdentifier = $newIdentifier; 
    $po->location = '';
    $po->setName('1', ['culture' => $this->culture]);
    $po->lft = 1;
    $po->rgh = 2;
    if (!$this->readOnly)
      $po->save();
    $this->log(sprintf('New "Depósito" created %s ', $newIdentifier));
    return $po->id ?? '000';
  }

  private function SetPhysicalIdentifier($physicalId, $mask, $counter, $defaultParentId) {
    $newIdentifier = '';
    $newIdentifier = str_replace('#i', str_pad($counter, 8, '0', STR_PAD_LEFT), $mask);
    $po = QubitPhysicalObject::getById($physicalId);
    if (!$po->physicalIdentifier) $po->physicalIdentifier = $newIdentifier;
    if (!$po->parentId) {
      $po->parentId = $defaultParentId;
      $parent = QubitPhysicalObject::getById($defaultParentId);
      $po->lft = $parent->rgt;
      $po->rgt = $parent->rgt + 1;
      $parent->rgt = $parent->rgt + 2;
      $root = QubitPhysicalObject::getById(QubitPhysicalObject::ROOT_ID);
      if ($po->rgt > $root->rgt) {
        $root->rgt = $parent->rgt + 1;
          if (!$this->readOnly) {
            $sql = 'update physical_object set rgt = ? where id = ?';
            $stmt = $this->connection->prepare($sql);
            $stmt->execute([$root->rgt, QubitPhysicalObject::ROOT_ID]);
          }
      } 
      if (!$this->readOnly) {
        $parent->disableNestedSetOnImport = true;
        $parent->save();
      }
      if ($this->verbose)
        $this->log(sprintf('Assigning default parent %s to %s', $defaultParentId, $newIdentifier));
    }
    if (!$this->readOnly) {
      $po->disableNestedSetOnImport = true;
      $po->save();
    }
    return $newIdentifier;
  }


  private function SetPhysicalIdentifiers() {
    $repositories = $this->getRepositories();
    foreach ($repositories as $row) {
      $repository = $row->id;
      $this->log(sprintf('Assigning pyshical identifier to physical objects for %s (%s)', $row->id, $row->identifier));
      $sql = 'select p.id, p.parent_id, p.physical_identifier from physical_object p 
        where p.repository_id = ?';
      $stmt = $this->connection->prepare($sql);
      $stmt->execute([$row->id]);
      $total = $stmt->rowCount();
      $this->connection->beginTransaction();
      try {
        $defaultParentId = $this->getDefaultParentId($repository); // Creamos el default si no existe
        $mask = QubitSetting::getByNameAndScope($repository . '_physicalIdentifierMask', $repository)->getValue(array('sourceCulture' => true));
        $counter = QubitSetting::getByNameAndScope($repository . '_physicalIdentifierCounter', $repository)->getValue(array('sourceCulture' => true));
        $i = 1;
        $c = 0;
        $t = microtime(true);
        while ($rowp = $stmt->fetch(PDO::FETCH_ASSOC)) {
          $c++;
          if ($rowp['id'] == $defaultParentId) continue;
          if ($rowp['physical_identifier'] && $rowp['parent_id']) continue;
          $newIdentifier = $this->SetPhysicalIdentifier($rowp['id'], $mask, $counter + $i, $defaultParentId);
          if ($this->verbose)
            $this->log(sprintf('Setting physical identifier for %s to %s (%s of %s)', $rowp['id'], $newIdentifier, $c, $total));
          else if ($c % 100 == 0) {
            $this->log(sprintf('Setting physical identifier (%s of %s)', $c, $total));
          }
          if (strlen($rowp['physical_identifier']) == 0) $i++;
          if ($c % 50 == 0) { // commit every 50 records
            $this->connection->commit();
            $this->connection->beginTransaction();
            $t1 = microtime(true);
           // printf("%s\n", ($t1 - $t) );
            $t = microtime(true);
            
          }
          //if ($i > 5) break;
        }
        $this->log(sprintf('End Setting physical identifiers for repository %s', $row->id));
        $newCounter = QubitSetting::getByNameAndScope($repository . '_physicalIdentifierCounter', $repository);
        $newCounter->setValue($counter + $i - 1, array('sourceCulture' => true));
        if (!$this->readOnly)
          $newCounter->save();
        $this->connection->commit();
      }
      catch (Exception $e) {
        $this->log($e->getMessage());
        $this->connection->rollBack();
      }
    }
  }

  private function FixTerms() {
    $storages = ['Depósito', 'Edificio', 'Planta', 'Compacto', 'Estante'];

    foreach ($storages as $storage) {
      $sql = "select term.id from term left join term_i18n tin on tin.id = term.id  where term.taxonomy_id  = ? and tin.culture = ? and tin.name = ?";
      $stmt = $this->connection->prepare($sql);
      $stmt->execute([QubitTaxonomy::PHYSICAL_OBJECT_TYPE_ID, $this->culture, $storage]);
      if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $this->log(sprintf('Update physical static storage %s parent: %s ', $storage, QubitTerm::LOCATION_ID));
        $term = QubitTerm::getById($row['id']);
      }
      else {
        $this->log(sprintf('New physical static storage %s parent: %s ', $storage, QubitTerm::LOCATION_ID));
        $term = new QubitTerm();
        $term->taxonomyId = QubitTaxonomy::PHYSICAL_OBJECT_TYPE_ID;
        $term->name = $storage;
        $term->culture = $this->culture;
        $term->sourceCulture = 'en';
      }
      if ($term && !$this->readOnly) {
        $term->parentId = QubitTerm::LOCATION_ID;
        $term->save();
      }
    }

  }

}
