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
class arBulkSerializeTestTask extends sfBaseTask
{
  protected function configure()
  {
    $this->addOptions(array(
      new sfCommandOption('application', null, sfCommandOption::PARAMETER_OPTIONAL, 'The application name', 'qubit'),
      new sfCommandOption('env', null, sfCommandOption::PARAMETER_REQUIRED, 'The environment', 'cli'),
      new sfCommandOption('verbose', 'v', sfCommandOption::PARAMETER_NONE, 'If passed, progress is displayed for each object indexed'),
      new sfCommandOption('class', null, sfCommandOption::PARAMETER_REQUIRED, 'Clase a probar'),
    ));

    $this->namespace = 'search';
    $this->name = 'bulk-serialize-test';

    $this->briefDescription = 'Comprueba que bulkSerialize y serialize se comportan igual';
    $this->detailedDescription = '';
  }

  public function check($objectId, $serialized, $bulkSerialized, $ignoredKeys = [], $className = NULL)
  {
    $diff1 = $this->arrayDiffRecursive($bulkSerialized[$objectId], $serialized, $ignoredKeys);
    $diff2 = $this->arrayDiffRecursive($serialized, $bulkSerialized[$objectId], $ignoredKeys);
    // $diff = $this->arrayDiffRecursive($bulkSerialized[$objectId], $serialized);
    if (empty($serialized) || empty($bulkSerialized[$objectId]))
    {
      $this->logSection('bulk-serialize-test', 'serialize() no ha devuelto nada, o el objeto no existe en bulkSerialized.');
      $this->logSection('bulk-serialize-test', 'ID: '.$objectId);
      $this->logSection('bulk-serialize-test', 'IDs en bulkSerialized: '. print_r(array_keys($bulkSerialized), true));
      die();
    }
    if (!empty($diff1) || !empty($diff2))
    {
      $this->logSection('bulk-serialize-test', 'BulkSerialize no coincide con Serialize (ID: '.$objectId.').');
      if (empty($className))
      {
        $this->logSection('bulk-serialize-test', 'diff bulkSerialized:');
        var_export($diff1);
        $this->logSection('bulk-serialize-test', 'diff serialized:');
        var_export($diff2);
        die();
      }
    }
    else
    {
      $this->logSection('bulk-serialize-test', 'Enhorabuena, BulkSerialize coincide con Serialize. MD5: ' . md5(print_r($serialized, true)));
      if ($className)
      {
        try
        {
          QubitSearch::getInstance()->addDocument($bulkSerialized[$objectId], $className);
        }
        catch (Exception $ex)
        {
          $this->logSection('bulk-serialize-test', 'Error indexando este documento:');
          var_export($bulkSerialized[$objectId]);
          die();
        }
      }
    }
  }

  private function arrayDiffRecursive($aArray1, $aArray2, $ignoredKeys = [])
  {
    $aReturn = array();

    foreach ($aArray1 as $mKey => $mValue)
    {
      if (in_array($mKey, $ignoredKeys)) continue;
      if (array_key_exists($mKey, $aArray2))
      {
        if (is_array($mValue))
        {
          $aRecursiveDiff = $this->arrayDiffRecursive($mValue, $aArray2[$mKey]);
          if (count($aRecursiveDiff))
          {
            $aReturn[$mKey] = $aRecursiveDiff;
          }
        }
        else
        {
          if ($mValue != $aArray2[$mKey])
          {
            $aReturn[$mKey] = $mValue;
          }
        }
      }
      else
      {
        $aReturn[$mKey] = $mValue;
      }
    }

    return $aReturn;
  }

  public function execute($arguments = array(), $options = array())
  {
    sfContext::createInstance($this->configuration);

    $databaseManager = new sfDatabaseManager($this->configuration);
    $conn = $databaseManager->getDatabase('propel')->getConnection();

    switch ($options['class'])
    {
      case 'ContactInformation':
        $sql = 'SELECT id FROM '.QubitContactInformation::TABLE_NAME;
        $objectIds = $conn->query($sql)->fetchAll(PDO::FETCH_COLUMN, 0);
        $objectIds = array_map('intval', $objectIds);
        $bulkSerialized = arElasticSearchContactInformation::bulkSerialize($objectIds);
        if (empty($bulkSerialized))
        {
          $this->logSection('bulk-serialize-test', '¡BulkSerialized está vacío!');
          die();
        }
        foreach ($objectIds as $objectId)
        {
          $object = QubitContactInformation::getById($objectId);
          $serialized = arElasticSearchContactInformation::serialize($object);
          $this->check($objectId, $serialized, $bulkSerialized);
        }

        break;

      case 'OtherName':
        $sql = 'SELECT id FROM '.QubitOtherName::TABLE_NAME;
        $objectIds = $conn->query($sql)->fetchAll(PDO::FETCH_COLUMN, 0);
        $objectIds = array_map('intval', $objectIds);
        $bulkSerialized = arElasticSearchOtherName::bulkSerialize($objectIds);
        if (empty($bulkSerialized))
        {
          $this->logSection('bulk-serialize-test', '¡BulkSerialized está vacío!');
          die();
        }
        foreach ($objectIds as $objectId)
        {
          $sql = 'SELECT id, source_culture, type_id FROM ' . QubitOtherName::TABLE_NAME .' WHERE id = ?';
          $object = QubitPdo::fetchOne($sql, array($objectId));
          $serialized = arElasticSearchOtherName::serialize($object);
          $this->check($objectId, $serialized, $bulkSerialized);
        }

        break;

      case 'Note':
        $sql = 'SELECT id FROM '.QubitNote::TABLE_NAME.' LIMIT 5000';
        $objectIds = $conn->query($sql)->fetchAll(PDO::FETCH_COLUMN, 0);
        $objectIds = array_map('intval', $objectIds);
        $bulkSerialized = arElasticSearchNote::bulkSerialize($objectIds);
        if (empty($bulkSerialized))
        {
          $this->logSection('bulk-serialize-test', '¡BulkSerialized está vacío!');
          die();
        }
        foreach ($objectIds as $objectId)
        {
          $object = QubitNote::getById($objectId);
          $serialized = arElasticSearchNote::serialize($object);
          $this->check($objectId, $serialized, $bulkSerialized);
        }

        break;

      case 'Loan':
        $sql = 'SELECT id FROM '.QubitLoan::TABLE_NAME.' LIMIT 5000';
        $objectIds = $conn->query($sql)->fetchAll(PDO::FETCH_COLUMN, 0);
        $objectIds = array_map('intval', $objectIds);
        $bulkSerialized = arElasticSearchLoan::bulkSerialize($objectIds);
        if (empty($bulkSerialized))
        {
          $this->logSection('bulk-serialize-test', '¡BulkSerialized está vacío!');
          die();
        }
        foreach ($objectIds as $objectId)
        {
          $object = QubitLoan::getById($objectId);
          $serialized = arElasticSearchLoan::serialize($object);
          $this->check($objectId, $serialized, $bulkSerialized);
        }

        break;

      case 'Donor':
        $sql = 'SELECT id FROM '.QubitDonor::TABLE_NAME.' LIMIT 5000';
        $objectIds = $conn->query($sql)->fetchAll(PDO::FETCH_COLUMN, 0);
        $objectIds = array_map('intval', $objectIds);
        $bulkSerialized = arElasticSearchDonor::bulkSerialize($objectIds);
        if (empty($bulkSerialized))
        {
          $this->logSection('bulk-serialize-test', '¡BulkSerialized está vacío!');
          die();
        }
        foreach ($objectIds as $objectId)
        {
          $object = QubitDonor::getById($objectId);
          $serialized = arElasticSearchDonor::serialize($object);
          $this->check($objectId, $serialized, $bulkSerialized);
        }

        break;

      case 'Accession':
        $sql = 'SELECT id FROM '.QubitAccession::TABLE_NAME;
        $objectIds = $conn->query($sql)->fetchAll(PDO::FETCH_COLUMN, 0);
        $objectIds = array_map('intval', $objectIds);
        $bulkSerialized = arElasticSearchAccession::bulkSerialize($objectIds);
        if (empty($bulkSerialized))
        {
          $this->logSection('bulk-serialize-test', '¡BulkSerialized está vacío!');
          die();
        }
        foreach ($objectIds as $objectId)
        {
          $object = QubitAccession::getById($objectId);
          $serialized = arElasticSearchAccession::serialize($object->id);
          $this->check($objectId, $serialized, $bulkSerialized, []);
        }

        break;

      case 'Term':
        $sql = 'SELECT id FROM '.QubitTerm::TABLE_NAME.' LIMIT 5000';
        $objectIds = $conn->query($sql)->fetchAll(PDO::FETCH_COLUMN, 0);
        $objectIds = array_map('intval', $objectIds);
        $bulkSerialized = arElasticSearchTermPdo::bulkSerialize($objectIds);
        if (empty($bulkSerialized))
        {
          $this->logSection('bulk-serialize-test', '¡BulkSerialized está vacío!');
          die();
        }
        foreach ($objectIds as $objectId)
        {
          $object = new arElasticSearchTermPdo($objectId);
          $serialized = $object->serialize();
          $this->check($objectId, $serialized, $bulkSerialized);
        }

        break;

      case 'PhysicalObject':
        $sql = 'SELECT id FROM '.QubitPhysicalObject::TABLE_NAME.' LIMIT 5000';
        $objectIds = $conn->query($sql)->fetchAll(PDO::FETCH_COLUMN, 0);
        $objectIds = array_map('intval', $objectIds);
        $bulkSerialized = arElasticSearchPhysicalObjectPdo::bulkSerialize($objectIds);
        if (empty($bulkSerialized))
        {
          $this->logSection('bulk-serialize-test', '¡BulkSerialized está vacío!');
          die();
        }
        foreach ($objectIds as $objectId)
        {
          $object = new arElasticSearchPhysicalObjectPdo($objectId);
          $serialized = $object->serialize();
          $this->check($objectId, $serialized, $bulkSerialized);
        }

        break;

      case 'Actor':
        $sql = 'SELECT id FROM '.QubitActor::TABLE_NAME;
        $objectIds = $conn->query($sql)->fetchAll(PDO::FETCH_COLUMN, 0);
        $objectIds = array_map('intval', $objectIds);
        $bulkSerialized = arElasticSearchActorPdo::bulkSerialize($objectIds);
        if (empty($bulkSerialized))
        {
          $this->logSection('bulk-serialize-test', '¡BulkSerialized está vacío!');
          die();
        }
        foreach ($objectIds as $objectId)
        {
          try
          {
            $object = new arElasticSearchActorPdo($objectId);
          }
          catch (Exception $ex)
          {
            $this->logSection('bulk-serialize-test', 'El Actor '.$objectId.' no existe a pesar de que su ID ha sido obtenida de la base de datos (investígame)');
            continue;
          }

          $serialized = $object->serialize();
          $this->check($objectId, $serialized, $bulkSerialized, []);
        }

        break;

      case 'Aip':
        $sql = 'SELECT id FROM '.QubitAip::TABLE_NAME;
        $objectIds = $conn->query($sql)->fetchAll(PDO::FETCH_COLUMN, 0);
        $objectIds = array_map('intval', $objectIds);
        $bulkSerialized = arElasticSearchAipPdo::bulkSerialize($objectIds);
        if (empty($bulkSerialized))
        {
          $this->logSection('bulk-serialize-test', '¡BulkSerialized está vacío!');
          die();
        }
        foreach ($objectIds as $objectId)
        {
          $object = new arElasticSearchAipPdo($objectId);
          $serialized = $object->serialize();
          $this->check($objectId, $serialized, $bulkSerialized);
        }

        break;

      case 'Event':
        $sql = 'SELECT id FROM '.QubitEvent::TABLE_NAME.' LIMIT 5000';
        $objectIds = $conn->query($sql)->fetchAll(PDO::FETCH_COLUMN, 0);
        $objectIds = array_map('intval', $objectIds);
        $this->logSection('bulk-serialize-test', 'Comenzando serialización masiva de todos los Event');
        $bulkSerialized = arElasticSearchEvent::bulkSerialize($objectIds);
        $this->logSection('bulk-serialize-test', 'Serialización masiva finalizada');
        if (empty($bulkSerialized))
        {
          $this->logSection('bulk-serialize-test', '¡BulkSerialized está vacío!');
          die();
        }
        foreach ($objectIds as $objectId)
        {
          $sql = 'SELECT * FROM '.QubitEvent::TABLE_NAME.' WHERE id = '.$objectId;
          $object = $conn->query($sql)->fetch(PDO::FETCH_OBJ);
          $serialized = arElasticSearchEvent::serialize($object);
          $this->check($objectId, $serialized, $bulkSerialized);
        }

        break;

      case 'Borrower':
        $sql = 'SELECT id FROM '.QubitBorrower::TABLE_NAME.' LIMIT 5000';
        $objectIds = $conn->query($sql)->fetchAll(PDO::FETCH_COLUMN, 0);
        $objectIds = array_map('intval', $objectIds);
        $this->logSection('bulk-serialize-test', 'Comenzando serialización masiva de todos los Borrower');
        $bulkSerialized = arElasticSearchBorrower::bulkSerialize($objectIds);
        $this->logSection('bulk-serialize-test', 'Serialización masiva finalizada');
        if (empty($bulkSerialized))
        {
          $this->logSection('bulk-serialize-test', '¡BulkSerialized está vacío!');
          die();
        }
        foreach ($objectIds as $objectId)
        {
          $sql = '
            SELECT node.*, slug.slug, actor.source_culture
            FROM '.QubitBorrower::TABLE_NAME. ' node
            LEFT JOIN '.QubitSlug::TABLE_NAME. ' slug ON node.id = slug.object_id
            LEFT JOIN ' . QubitActor::TABLE_NAME . ' actor ON node.id = actor.id
            WHERE node.id = '.$objectId;
          $object = $conn->query($sql)->fetch(PDO::FETCH_OBJ);
          $serialized = arElasticSearchBorrower::serialize($object);
          $this->check($objectId, $serialized, $bulkSerialized);
        }

        break;

      case 'Repository':
        $sql = 'SELECT id FROM '.QubitRepository::TABLE_NAME;
        $objectIds = $conn->query($sql)->fetchAll(PDO::FETCH_COLUMN, 0);
        $objectIds = array_map('intval', $objectIds);
        $bulkSerialized = arElasticSearchRepository::bulkSerialize($objectIds);
        if (empty($bulkSerialized))
        {
          $this->logSection('bulk-serialize-test', '¡BulkSerialized está vacío!');
          die();
        }
        foreach ($objectIds as $objectId)
        {
          $object = QubitRepository::getById($objectId);
          $serialized = arElasticSearchRepository::serialize($object);
          $this->check($objectId, $serialized, $bulkSerialized, ['otherNames', 'parallelNames']);
        }

        break;

      case 'InformationObject':
        $sql = 'SELECT id FROM '.QubitInformationObject::TABLE_NAME.' LIMIT 500 OFFSET 50000';
        $objectIds = $conn->query($sql)->fetchAll(PDO::FETCH_COLUMN, 0);
        $objectIds = array_map('intval', $objectIds);
        // $objectIds = [259802, 259805];
        $bulkSerialized = arElasticSearchInformationObjectPdo::bulkSerialize($objectIds);
        if (empty($bulkSerialized))
        {
          $this->logSection('bulk-serialize-test', '¡BulkSerialized está vacío!');
          die();
        }
        foreach ($objectIds as $objectId)
        {
          $object = new arElasticSearchInformationObjectPdo($objectId);
          $serialized = $object->serialize();
          $this->check($objectId, $serialized, $bulkSerialized, ['otherNames', 'parallelNames', 'subjects', 'repository', 'names', 'creators']);
        }

        break;

      default:
        $this->logSection('bulk-serialize-test', '¡Clase no reconocida!');

        break;
    }
  }
}
