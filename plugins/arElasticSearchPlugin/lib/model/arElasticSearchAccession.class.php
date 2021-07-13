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

class arElasticSearchAccession extends arElasticSearchModelBase
{
  protected static $statements;

  public function load()
  {
    $accessionIds = QubitPdo::fetchAll(
      'SELECT id FROM '.QubitAccession::TABLE_NAME,
      array(),
      array('fetchMode' => PDO::FETCH_COLUMN)
    );

    $this->count = count($accessionIds);

    return $accessionIds;
  }

  public function populate()
  {
    $errors = array();

    $ids = [];

    foreach ($this->load() as $key)
    {
      $ids[] = $key;
    }

    $serials = self::bulkSerialize($ids, false);
    $i = 1;

    foreach ($serials as $serial)
    {
      try
      {
        $this->search->addDocument($serial, 'QubitAccession');
        self::log($serial['id'] . ' actualizado (' . $i . ' de ' . $this->count . ')');
        $i++;
      }
      catch (sfException $e)
      {
        $errors[] = $e->getMessage();
      }
    }

    return $errors;
  }

  public static function serialize($id)
  {
    if (!isset(self::$conn))
    {
      self::$conn = Propel::getConnection();
    }

    if (!isset(self::$statements['accession']))
    {
      $sql = 'SELECT acc.*,slug.slug
              FROM ' . QubitAccession::TABLE_NAME . ' acc
              JOIN ' . QubitSlug::TABLE_NAME . ' slug ON acc.id = slug.object_id
              WHERE acc.id = :id';

      self::$statements['accession'] = self::$conn->prepare($sql);
    }

    self::$statements['accession']->execute(array(':id' => $id));
    $data = self::$statements['accession']->fetch(PDO::FETCH_ASSOC);

    if (false === $data)
    {
      throw new sfException("Couldn't find accession (id: $id )");
    }

    $serialized = array();
    $serialized['id'] = $id;
    $serialized['slug'] = $data['slug'];
    $serialized['identifier'] = $data['identifier'];
    $serialized['date'] = arElasticSearchPluginUtil::convertDate($data['date']);
    $serialized['createdAt'] = arElasticSearchPluginUtil::convertDate($data['created_at']);
    $serialized['updatedAt'] = arElasticSearchPluginUtil::convertDate($data['updated_at']);
    $serialized['sourceCulture'] = $data['source_culture'];
    $serialized['i18n'] = self::serializeI18ns($id, array('QubitAccession'));

    $sql = "SELECT o.id, o.source_culture, o.type_id
            FROM ".QubitOtherName::TABLE_NAME." o \r
            INNER JOIN ".QubitTerm::TABLE_NAME." t ON o.type_id=t.id \r
            WHERE o.object_id = ? AND t.taxonomy_id= ?";

    $params = array($id, QubitTaxonomy::ACCESSION_ALTERNATIVE_IDENTIFIER_TYPE_ID);

    foreach (QubitPdo::fetchAll($sql, $params) as $item)
    {
      $serialized['alternativeIdentifiers'][] = arElasticSearchOtherName::serialize($item);
    }

    foreach (QubitRelation::getRelationsBySubjectId($id, array('typeId' => QubitTerm::DONOR_ID)) as $item)
    {
      $serialized['donors'][] = arElasticSearchDonor::serialize($item->object);
    }

    foreach (QubitRelation::getRelationsByObjectId($id, array('typeId' => QubitTerm::CREATION_ID)) as $item)
    {
      $node = new arElasticSearchActorPdo($item->subject->id);
      $serialized['creators'][] = $node->serialize();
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

    /* Accessions */
    self::log('Obteniendo Accessions');

    $sql = 'SELECT node.*, slug.slug
            FROM ' . QubitAccession::TABLE_NAME . ' node
            LEFT JOIN ' . QubitSlug::TABLE_NAME . ' slug ON slug.object_id = node.id
            WHERE node.id IN (' . implode(',', $objectIds) . ')';

    self::log($objectIds);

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
        'date' => arElasticSearchPluginUtil::convertDate($object->date),
        'createdAt' => arElasticSearchPluginUtil::convertDate($object->created_at),
        'updatedAt' => arElasticSearchPluginUtil::convertDate($object->updated_at),
        'sourceCulture' => $object->source_culture
      ];
    }

    /* i18n */
    $i18ns = arElasticSearchModelBase::bulkSerializeI18nsSql($objectIds, array('QubitAccession'));

    foreach ($serials as $id => &$serial)
    {
      $serial['i18n'] = $i18ns[$id];
    }

    /* Donors */
    self::log('Obteniendo Donors');

    $sql = 'SELECT relation.object_id, relation.subject_id
            FROM ' . QubitRelation::TABLE_NAME . ' relation
            WHERE relation.subject_id IN (' . implode(',', $objectIds) . ')
            AND relation.type_id = ?';

    $stmt = self::$conn->prepare($sql);
    $stmt->execute([QubitTerm::DONOR_ID]);

    $donorMap = [];
    $donorIds = [];

    foreach ($stmt->fetchAll(PDO::FETCH_OBJ) as $item)
    {
      $item->subject_id = intval($item->subject_id);

      if (empty($donorMap[$item->subject_id]))
      {
        $donorMap[$item->subject_id] = [];
      }

      $donorMap[$item->subject_id][] = $item->object_id;
      $donorIds[] = $item->object_id;
    }

    $donorIds = array_filter(array_unique($donorIds));
    $donorSerials = arElasticSearchDonor::bulkSerialize($donorIds, $cache);

    foreach ($serials as $serialId => &$serial)
    {
      foreach ($donorMap[$serialId] as $thisDonorId)
      {
        if (empty($serial['donors']))
        {
          $serial['donors'] = [];
        }

        $serial['donors'][] = $donorSerials[$thisDonorId];
      }
    }

    /* Creators */
    self::log('Obteniendo Creators');

    $sql = 'SELECT relation.object_id, relation.subject_id
            FROM ' . QubitRelation::TABLE_NAME . ' relation
            WHERE relation.object_id IN (' . implode(',', $objectIds) . ')
            AND relation.type_id = ?';

    $stmt = self::$conn->prepare($sql);
    $stmt->execute([QubitTerm::CREATION_ID]);

    $creatorMap = [];
    $creatorIds = [];

    foreach ($stmt->fetchAll(PDO::FETCH_OBJ) as $item)
    {
      $item->object_id = intval($item->object_id);

      if (empty($creatorMap[$item->object_id]))
      {
        $creatorMap[$item->object_id] = [];
      }

      $creatorMap[$item->object_id][] = $item->subject_id;
      $creatorIds[] = $item->subject_id;
    }

    $creatorIds = array_filter(array_unique($creatorIds));

    $creatorSerials = arElasticSearchActorPdo::bulkSerialize($creatorIds, $cache);

    foreach ($serials as $serialId => &$serial)
    {
      foreach ($creatorMap[$serialId] as $thisCreatorId)
      {
        if (empty($serial['creators']))
        {
          $serial['creators'] = [];
        }

        $serial['creators'][] = $creatorSerials[$thisCreatorId];
      }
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
    $data = self::serialize($object->id);

    QubitSearch::getInstance()->addDocument($data, 'QubitAccession');

    return true;
  }
}
