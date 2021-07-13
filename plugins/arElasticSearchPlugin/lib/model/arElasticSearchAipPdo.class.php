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
 * Manage aips in search index
 *
 * @package    AccesstoMemory
 * @subpackage arElasticSearchPlugin
 */
class arElasticSearchAipPdo extends arElasticSearchModelBase
{
  public
    $i18ns;

  protected
    $data = array();

  protected static
    $conn,
    $lookups,
    $statements;

  /**
   * METHODS
   */
  public function __construct($id, $options = array())
  {
    if (isset($options['conn']))
    {
      self::$conn = $options['conn'];
    }

    if (!isset(self::$conn))
    {
      self::$conn = Propel::getConnection();
    }

    $this->loadData($id, $options);
  }

  public function __isset($name)
  {
    return isset($this->data[$name]);
  }

  public function __get($name)
  {
    if (isset($this->data[$name]))
    {
      return $this->data[$name];
    }
  }

  public function __set($name, $value)
  {
    $this->data[$name] = $value;
  }

  protected function loadData($id)
  {
    if (!isset(self::$statements['aip']))
    {
      $sql  = 'SELECT *';
      $sql .= ' FROM '.QubitAip::TABLE_NAME;
      $sql .= ' WHERE id = :id';

      self::$statements['aip'] = self::$conn->prepare($sql);
    }

    // Do select
    self::$statements['aip']->execute(array(':id' => $id));

    // Get first result
    $this->data = self::$statements['aip']->fetch(PDO::FETCH_ASSOC);

    if (false === $this->data)
    {
      throw new sfException("Couldn't find aip (id: $id)");
    }

    self::$statements['aip']->closeCursor();

    return $this;
  }

  protected function getDigitalObjects()
  {
    $sql  = 'SELECT
                do.name,
                do.byte_size,
                do.mime_type,
                obj.updated_at';
    $sql .= ' FROM '.QubitDigitalObject::TABLE_NAME.' do';
    $sql .= ' JOIN '.QubitRelation::TABLE_NAME.' relation
                ON do.object_id = relation.object_id';
    $sql .= ' JOIN '.QubitObject::TABLE_NAME.' obj
                ON do.id = obj.id';
    $sql .= ' WHERE relation.subject_id = ?
                AND relation.type_id = ?';

    self::$statements['do'] = self::$conn->prepare($sql);
    self::$statements['do']->execute(array($this->id, QubitTerm::AIP_RELATION_ID));

    $digitalObjects = array();
    foreach (self::$statements['do']->fetchAll(PDO::FETCH_OBJ) as $item)
    {
      if (null !== $premisData = arElasticSearchPluginUtil::getPremisData($item->object_id, self::$conn))
      {
        $digitalObjects[] = array('metsData' => $premisData);
      }
    }

    if (!empty($digitalObjects))
    {
      return $digitalObjects;
    }
  }

  private static function bulkGetDigitalObjects($objectIds)
  {
    $sql  = 'SELECT
                relation.subject_id,
                do.name,
                do.byte_size,
                do.mime_type,
                obj.updated_at';
    $sql .= ' FROM ' . QubitDigitalObject::TABLE_NAME . ' do';
    $sql .= ' JOIN ' . QubitRelation::TABLE_NAME . ' relation
                ON do.information_object_id = relation.object_id';
    $sql .= ' JOIN ' . QubitObject::TABLE_NAME . ' obj
                ON do.id = obj.id';
    $sql .= ' WHERE relation.subject_id IN (' . implode(',', $objectIds) . ')
                AND relation.type_id = ?';

    $stmt = self::$conn->prepare($sql);
    $stmt->execute([QubitTerm::AIP_RELATION_ID]);

    $digitalObjects = [];
    foreach ($stmt->fetchAll(PDO::FETCH_OBJ) as $item)
    {
      if (empty($digitalObjects[$item->subject_id]))
      {
        $digitalObjects[$item->subject_id] = [];
      }
      $digitalObjects[$item->subject_id][] = [
        'name' => $item->name,
        'size' => $item->byte_size,
        'mimeType' => $item->mime_type,
        'lastModified' => arElasticSearchPluginUtil::convertDate($item->updated_at)
      ];
    }

    return $digitalObjects;
  }

  public function serialize()
  {
    $serialized = array();

    $serialized['id'] = $this->id;
    $serialized['uuid'] = $this->uuid;
    $serialized['filename'] = $this->filename;
    $serialized['sizeOnDisk'] = $this->size_on_disk;
    $serialized['digitalObjectCount'] = $this->digital_object_count;
    $serialized['createdAt'] = arElasticSearchPluginUtil::convertDate($this->created_at);

    if (null !== $this->type_id)
    {
      $node = new arElasticSearchTermPdo($this->type_id);
      $serialized['type'] = $node->serialize();
    }

    if (null !== $digitalObjects = $this->getDigitalObjects())
    {
      $serialized['digitalObjects'] = $digitalObjects;
    }

    return $serialized;
  }

  public function bulkSerialize($objectIds, $cache = false)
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

    /* Aips */
    self::log('Obteniendo Aips');
    $sql = 'SELECT *
            FROM ' . QubitAip::TABLE_NAME . ' node
            LEFT JOIN ' . QubitObject::TABLE_NAME . ' object ON object.id = node.id
            WHERE node.id IN (' . implode(',', $objectIds) . ')';

    $stmt = self::$conn->prepare($sql);
    $stmt->execute();

    foreach ($stmt->fetchAll(PDO::FETCH_OBJ) as $object)
    {
      $object->id = intval($object->id);
      $objects[$object->id] = $object;
      $serials[$object->id] = [
        'id' => $object->id,
        'uuid' => $object->uuid,
        'filename' => $object->filename,
        'sizeOnDisk' => $object->size_on_disk,
        'digitalObjectCount' => $object->digital_object_count,
        'createdAt' => arElasticSearchPluginUtil::convertDate($object->created_at),
        'partOf' => [
          'id' => $object->part_of
        ]
      ];
    }

    /* Terms */
    self::log('Obteniendo Terms');
    $termIds = [];
    foreach ($objects as $object)
    {
      if ($object->type_id !== null)
      {
        $termIds[] = $object->type_id;
      }
    }

    $termSerials = arElasticSearchTermPdo::bulkSerialize($termIds, $cache);
    foreach ($serials as &$serial)
    {
      $serial['type'] = $termSerials[$serial['type_id']];
    }

    /* DigitalObjects */
    self::log('Obteniendo DigitalObjects');
    $digitalObjects = self::bulkGetDigitalObjects($objectIds);

    foreach ($digitalObjects as $objectId => $digitalObject)
    {
      if (empty($digitalObject)) continue;
      $serials[$objectId]['digitalObjects'] = $digitalObject;
    }

    /* PartOf */
    self::log('Obteniendo PartOf');
    $partOfIds = [];
    foreach ($serials as $serial)
    {
      if ($serial['partOf']['id'] !== null)
      {
        $partOfIds[] = $serial['partOf']['id'];
      }
    }

    $partOfs = arElasticSearchModelBase::serializeI18ns($partOfIds, ['QubitInformationObject'], ['fields' => ['title']]);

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
}
