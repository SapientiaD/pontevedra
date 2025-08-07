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

class arElasticSearchLoan extends arElasticSearchModelBase
{
  public function load()
  {
    $this->log('Obteniendo todos los Loan');

    $sql = 'SELECT id FROM ' . QubitLoan::TABLE_NAME;
    $stmt = self::$conn->prepare($sql);
    $stmt->execute();

    $this->log('Añadiendo las IDs');
    $ids = [];
    $i = 0;
    $j = 0;

    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN, 0) as $loanId)
    {
      if ($j >= 1000)
      {
        $this->log($i . ' IDs añadidas');
        $j = 0;
      }

      $ids[] = $loanId;
      $i++;
      $j++;
    }

    return $ids;
  }

  public function populate()
  {
    $errors = array();

    $this->log('Llamando a BulkSerialize');
    $serials = self::bulkSerialize($this->load(), false);
    $count = count($serials);
    $i = 1;
    // Loop through results, and add to search index
    foreach ($serials as $serial)
    {
      try
      {
        $this->search->addDocument($serial, 'QubitLoan');
        self::log($serial['id'] . ' actualizado (' . $i . ' de ' . $count . ')');
        $i++;
      }
      catch (sfException $e)
      {
        $errors[] = $e->getMessage();
      }
    }

    return $errors;
  }

  public static function serialize($object)
  {
    $serialized = array();

    $serialized['id'] = $object->id;
    $serialized['slug'] = $object->slug;
    $serialized['identifier'] = $object->identifier;
    $serialized['loanTypeId'] = $object->loanTypeId;
    $serialized['statusTypeId'] = $object->statusTypeId;
    $serialized['sourceCulture'] = $object->sourceCulture;
    $serialized['createdAt'] = arElasticSearchPluginUtil::convertDate($object->createdAt);
    $serialized['updatedAt'] = arElasticSearchPluginUtil::convertDate($object->updatedAt);

    $serialized['i18n'] = self::serializeI18ns($object->id, array('QubitLoan'));

    if (isset($object->exitDate))
    {
      $serialized['exitDate'] = arElasticSearchPluginUtil::convertDate($object->exitDate);
      $serialized['exitDateString'] = Qubit::renderDate($object->exitDate);
    }

    if (isset($object->returnDate))
    {
      $serialized['returnDate'] = arElasticSearchPluginUtil::convertDate($object->returnDate);
      $serialized['returnDateString'] = Qubit::renderDate($object->returnDate);
    }

    if (isset($object->expirationDate))
    {
      $serialized['expirationDate'] = arElasticSearchPluginUtil::convertDate($object->expirationDate);
      $serialized['expirationDateString'] = Qubit::renderDate($object->expirationDate);
    }

    if (isset($object->requestDate))
    {
      $serialized['requestDate'] = arElasticSearchPluginUtil::convertDate($object->requestDate);
      $serialized['requestDateString'] = Qubit::renderDate($object->requestDate);
    }

    // Borrower
    if (null !== $borrower = $object->getBorrower())
    {
      $serialized['borrower'] = arElasticSearchBorrower::serialize($borrower);
    }

    // Repository
    if (null !== $repository = $object->getRepository())
    {
      $serialized['repository'] = arElasticSearchRepository::serialize($repository);
    }

    //Notes
    foreach ($object->getNotesByType(array('noteTypeId' => QubitTerm::GENERAL_NOTE_ID)) as $note)
    {
      $serialized['notes'][] = arElasticSearchNote::serialize($note);
    }

    //Information_objects
    foreach (QubitRelation::getRelationsByObjectId($object->id, array('typeId' => QubitTerm::LOAN_ID)) as $item)
    {
      $serialized['informationObjects'][] = $item->subject->levelOfDescription . " - ".
                                          $item->subject->identifier ." ". $item->subject;
    }

    return $serialized;
  }

  public static function bulkSerialize($objectIds, $cache = false)
  {
    if (empty($objectIds))
    {
      return [];
    }

    self::$conn = Propel::getConnection();

    /* Cache */
    if ($cache)
    {
      $allObjectIds = $objectIds;
      $objectIds = self::bulkSerializeGetUncachedIds($allObjectIds);
      if (empty($objectIds))
      {
        return self::bulkSerializeGetCache($allObjectIds);
      }
    }

    $serials = [];
    $objects = [];

    /* Loans */
    self::log('Obteniendo Loans');
    $sql = 'SELECT node.*, slug.slug
            FROM '.QubitLoan::TABLE_NAME.' node
            LEFT JOIN '.QubitSlug::TABLE_NAME.' slug ON slug.object_id =  node.id
            WHERE node.id IN ('.implode(',', $objectIds).')';

    $stmt = self::$conn->prepare($sql);
    $stmt->execute();

    foreach ($stmt->fetchAll(PDO::FETCH_OBJ) as $object)
    {
      $object->id = intval($object->id);
      $objects[$object->id] = $object;
      $serials[$object->id] = [
          'id' => $object->id,
          'slug' => $object->slug,
          'identifier' => $object->identifier,
          'loanTypeId' => $object->loan_type_id,
          'statusTypeId' => $object->status_type_id,
          'sourceCulture' => $object->source_culture,
          'createdAt' => arElasticSearchPluginUtil::convertDate($object->created_at),
          'updatedAt' => arElasticSearchPluginUtil::convertDate($object->updated_at)
      ];

      if (isset($object->exit_date))
      {
        $serials[$object->id]['exitDate'] = arElasticSearchPluginUtil::convertDate($object->exit_date);
        $serials[$object->id]['exitDateString'] = Qubit::renderDate($object->exit_date);
      }

      if (isset($object->return_date))
      {
        $serials[$object->id]['returnDate'] = arElasticSearchPluginUtil::convertDate($object->return_date);
        $serials[$object->id]['returnDateString'] = Qubit::renderDate($object->return_date);
      }

      if (isset($object->expiration_date))
      {
        $serials[$object->id]['expirationDate'] = arElasticSearchPluginUtil::convertDate($object->expiration_date);
        $serials[$object->id]['expirationDateString'] = Qubit::renderDate($object->expiration_date);
      }

      if (isset($object->request_date))
      {
        $serials[$object->id]['requestDate'] = arElasticSearchPluginUtil::convertDate($object->request_date);
        $serials[$object->id]['requestDateString'] = Qubit::renderDate($object->request_date);
      }
    }

    /* Borrowers */
    self::log('Obteniendo Borrowers');
    $sql = 'SELECT relation.subject_id, relation.object_id
            FROM '.QubitRelation::TABLE_NAME.' relation
            WHERE relation.subject_id IN ('.implode(',', $objectIds).')';

    $stmt = self::$conn->prepare($sql);
    $stmt->execute();

    $borrowerMap = [];

    foreach ($stmt->fetchAll(PDO::FETCH_OBJ) as $object)
    {
      $borrowerMap[$object->subject_id] = $object->object_id;
    }

    $borrowerSerials = arElasticSearchBorrower::bulkSerialize($borrowerMap, $cache);

    foreach ($serials as $serialId => &$serial)
    {
      if (!empty($borrowerSerials[$borrowerMap[$serialId]]))
      {
        $serial['borrower'] = $borrowerSerials[$borrowerMap[$serialId]];
      }
    }

    /* Repositories */
    self::log('Obteniendo Repositories');
    $repositoryMap = [];

    foreach ($objects as $object)
    {
      $repositoryMap[$object->id] = $object->repository_id;
    }
    $repositoryIds = array_filter(array_unique(array_values($repositoryMap)));
    $repositorySerials = arElasticSearchRepository::bulkSerialize($repositoryIds, $cache);

    foreach ($serials as $serialId => &$serial)
    {
      $serial['repository'] = $repositorySerials[$repositoryMap[$serialId]];
    }

    /* Notes */
    self::log('Obteniendo Notes');
    $sql = 'SELECT note.id, note.object_id FROM '.QubitNote::TABLE_NAME.' note
            LEFT JOIN '.QubitTerm::TABLE_NAME.' term ON term.id = note.type_id
            WHERE note.object_id IN ('.implode(',', $objectIds).')
            AND note.type_id = ?';

    $stmt = self::$conn->prepare($sql);
    $stmt->execute([QubitTerm::GENERAL_NOTE_ID]);

    $noteMap = [];

    foreach ($stmt->fetchAll(PDO::FETCH_OBJ) as $object)
    {
      $noteMap[$object->object_id][] = $object->id;
    }

    $noteIds = call_user_func_array('array_merge', $noteMap);
    $noteSerials = arElasticSearchNote::bulkSerialize($noteIds, $cache);

    foreach ($serials as $serialId => &$serial)
    {
      foreach ($noteMap[$serialId] as $thisNoteId)
      {
        if (!empty($noteSerials[$thisNoteId]))
        {
          $serial['notes'][] = $noteSerials[$thisNoteId];
        }
      }
    }

    /* InformationObjects */
    self::log('Obteniendo InformationObjects');
    $sql = 'SELECT relation.subject_id, relation.object_id FROM '.QubitRelation::TABLE_NAME.' relation
            WHERE relation.object_id IN ('.implode(',', $objectIds).')
            AND relation.type_id = ?';

    $stmt = self::$conn->prepare($sql);
    $stmt->execute([QubitTerm::LOAN_ID]);

    $informationObjectMap = [];

    foreach ($stmt->fetchAll(PDO::FETCH_OBJ) as $item)
    {
      $informationObjectMap[$item->object_id][] = $item->subject_id;
    }

    $informationObjectIds = call_user_func_array('array_merge', $informationObjectMap);

    if (empty($informationObjectIds))
    {
      $informationObjectSerials = [];
    }
    else
    {
      $sql = 'SELECT io.id, termi18n.name AS level_of_description, io.identifier, ioi18n.title
              FROM '.QubitInformationObject::TABLE_NAME.' io
              LEFT JOIN '.QubitTermI18n::TABLE_NAME.' termi18n ON termi18n.id = io.level_of_description_id
              LEFT JOIN '.QubitInformationObjectI18n::TABLE_NAME.' ioi18n ON ioi18n.id = io.id
              WHERE termi18n.culture = io.source_culture AND
                ioi18n.culture = io.source_culture AND
                io.id IN ('.implode(',', $informationObjectIds).')';

      $stmt = self::$conn->prepare($sql);
      $stmt->execute();

      $informationObjectSerials = [];

      foreach ($stmt->fetchAll(PDO::FETCH_OBJ) as $item)
      {
        $informationObjectSerials[$item->id] = $item->level_of_description . ' - ' . $item->identifier . ' ' . $item->title;
      }
    }

    foreach ($serials as $serialId => &$serial)
    {
      foreach ($informationObjectMap[$serialId] as $thisInformationObjectId)
      {
        $serial['informationObjects'][] = $informationObjectSerials[$thisInformationObjectId];
      }
    }

    /* i18ns */
    self::log('Obteniendo i18ns');
    $i18ns = self::bulkSerializeI18nsSql($objectIds, array('QubitLoan'));

    foreach ($serials as $id => &$serial)
    {
      $serial['i18n'] = $i18ns[$id];
    }

    if ($cache)
    {
      self::bulkSerializePopulateCache($serials);
      return self::bulkSerializeGetCache($allObjectIds);
    }
    else
    {
      return $serials;
    }
  }

  public static function update($object)
  {

    $ids[] = $object->id;

    $errors = array();

    $serials = self::bulkSerialize($ids, false);
    // Loop through results, and add to search index
    foreach ($serials as $serial) {
      try {
        QubitSearch::getInstance()->addDocument($serial, 'QubitLoan');
      } catch (sfException $e) {
        $errors[] = $e->getMessage();
      }
    }

    return true;
  }
}
