<?php

/**
 * Manage physical Objects in search index
 *
 * @author     Edgar Rodriguez <edgar.rodriguez@xercode.es>
 */
class arElasticSearchPhysicalObjectPdo extends arElasticSearchModelBase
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
    if ('events' == $name && !isset($this->data[$name]))
    {
      $this->data[$name] = $this->getEvents();
    }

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
    if (!isset(self::$statements['actor']))
    {
      $sql = 'SELECT
                physical_object.*,
                slug.slug,
                object.created_at,
                object.updated_at
              FROM '. QubitPhysicalObject::TABLE_NAME.' physical_object
              JOIN '.QubitSlug::TABLE_NAME.' slug
                ON physical_object.id = slug.object_id
              JOIN '.QubitObject::TABLE_NAME.' object
                ON physical_object.id = object.id
              WHERE physical_object.id = :id';

      self::$statements['physical_object'] = self::$conn->prepare($sql);
    }

    // Do select
    self::$statements['physical_object']->execute(array(':id' => $id));

    // Get first result
    $this->data = self::$statements['physical_object']->fetch(PDO::FETCH_ASSOC);

    if (false === $this->data)
    {
      throw new sfException("Couldn't find physical_object (id:'.$id.')");
    }

    self::$statements['physical_object']->closeCursor();

    return $this;
  }

  public function serialize()
  {
    $serialized = array();

    $serialized['id'] = $this->id;
    $serialized['slug'] = $this->slug;

    $serialized['type_id'] = $this->type_id;

    $serialized['createdAt'] = arElasticSearchPluginUtil::convertDate($this->created_at);
    $serialized['updatedAt'] = arElasticSearchPluginUtil::convertDate($this->updated_at);

    $serialized['sourceCulture'] = $this->source_culture;
    $serialized['i18n'] = arElasticSearchModelBase::serializeI18ns($this->id, array('QubitPhysicalObject'));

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

    /* PhysicalObjects */
    self::log('Obteniendo PhysicalObjects');
    $sql = 'SELECT node.*, slug.slug, object.created_at, object.updated_at
            FROM '.QubitPhysicalObject::TABLE_NAME. ' node
            JOIN '.QubitObject::TABLE_NAME.' object
              ON node.id = object.id
            LEFT JOIN '.QubitSlug::TABLE_NAME.' slug
              ON slug.object_id = object.id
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
          'type_id' => $object->type_id,
          'createdAt' => arElasticSearchPluginUtil::convertDate($object->created_at),
          'updatedAt' => arElasticSearchPluginUtil::convertDate($object->updated_at),
          'sourceCulture' => $object->source_culture
      ];
    }

    self::log('Obteniendo i18ns');
    $i18ns = self::bulkSerializeI18nsSql($objectIds, array('QubitPhysicalObject'));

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
}
