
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
    $statements,
    $parentMap = [],
    $childrenMap = [],
    $ancestorMap = [];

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

  /**
   * Return an array of ancestors
   *
   * @return array of ancestors
   */
  public function getAncestors()
  {
    if (!isset($this->ancestors) && isset($this->parent_id))
    {
      $sql =
      'WITH RECURSIVE cte AS
       (
          SELECT po1.id, po1.parent_id, po1.physical_identifier, po1.repository_id, po1.type_id, 1 as lev
          FROM physical_object po1 WHERE po1.id = ?
          UNION ALL
          SELECT po2.id, po2.parent_id, po2.physical_identifier, po2.repository_id, po2.type_id, cte.lev + 1
          FROM physical_object po2 JOIN cte ON cte.parent_id=po2 .id
        )
        SELECT id, physical_identifier, repository_id, type_id FROM cte ORDER BY lev DESC';

      $this->ancestors = QubitPdo::fetchAll(
        $sql,
        array($this->parent_id),
        array('fetchMode' => PDO::FETCH_ASSOC)
      );
    }

    if (!isset($this->ancestors) || empty($this->ancestors))
    {
      throw new sfException(sprintf("%s: Couldn't find ancestors, please make sure parent_id values are correct", get_class($this)));
    }

    return $this->ancestors;
  }

  public function getChildren()
  {
    if (!isset($this->children))
    {
      // Find children
      $sql  = 'SELECT node.id';
      $sql .= ' FROM ' . QubitPhysicalObject::TABLE_NAME . ' node';
      $sql .= ' WHERE node.parent_id = :id';
      $sql .= ' ORDER BY lft';

      $this->children = QubitPdo::fetchAll($sql, array(':id' => $this->id));
    }

    return $this->children;
  }

  public function serialize()
  {


    $serialized = array();

    $serialized['id'] = $this->id;
    $serialized['slug'] = $this->slug;
    $serialized['physical_identifier'] = $this->physical_identifier;
    $serialized['parent_id'] = $this->parent_id;
    $serialized['type_id'] = $this->type_id;
    $serialized['physical_preservation_status_id'] = $this->physical_preservation_status_id;
    $serialized['digital_preservation_status_id'] = $this->digital_preservation_status_id;
    $serialized['digital_status_id'] = $this->digital_status_id;
    $serialized['lft'] = $this->lft;
    $serialized['repository_id'] = $this->repository_id;
    $serialized['repository_custodial_id'] = $this->repository_custodial_id;
    $serialized['custodian_id'] = $this->custodian_id;
    $serialized['ancestors'] = array_column($this->getAncestors(), 'id');

    foreach ($this->getChildren() as $child)
    {
      $serialized['children'][] = $child->id;
    }

    $term = QubitTerm::getById($this->type_id);

    $serialized['type_storage'] = $term->parentId;
    $serialized['createdAt'] = arElasticSearchPluginUtil::convertDate($this->created_at);
    $serialized['updatedAt'] = arElasticSearchPluginUtil::convertDate($this->updated_at);
    $serialized['sourceCulture'] = $this->source_culture;
    $serialized['i18n'] = arElasticSearchModelBase::serializeI18ns($this->id, array('QubitPhysicalObject'));

    return $serialized;
  }

  protected static function bulkGetAncestorsMap($ids, $depth = 0)
  {
    //self::log('Obteniendo mapa de ancestors, nivel '.$depth);

    if ($depth > 1000)
    {
      //self::log('Límite de profundidad alcanzado');

      return [];
    }

    $sql = 'SELECT parent_id, id
            FROM '.QubitPhysicalObject::TABLE_NAME.'
            WHERE id IN ('.implode(',', $ids).')';

    $stmt = self::$conn->prepare($sql);
    $stmt->execute();
    $ancestorsMap = [];

    foreach ($stmt->fetchAll(PDO::FETCH_OBJ) as $item)
    {
      if (!empty($item->parent_id))
      {
        $ancestorsMap[$item->id] = $item->parent_id;
      }
    }

    if (!empty($ancestorsMap))
    {
      $diff = array_diff($ids, $ancestorsMap);
      if (empty($diff))
      {
        /* Dependencia cíclica entre informationObjects:
         * A es padre de B y B es padre de A.
         */
        self::log('Dependencia cíclica detectada: '.print_r($ancestorsMap, true));
        $upstream = [];

        foreach ($ancestorsMap as $k => $v)
        {
          $upstream[$k] = [$v];
        }
      }
      else
      {
        $upstream = self::bulkGetAncestorsMap($ancestorsMap, $depth + 1);
      }

      foreach ($ancestorsMap as $objectId => $parentId)
      {
        if (array_key_exists($parentId, $upstream))
        {
          $ancestorsMap[$objectId] = array_merge($upstream[$parentId], [$parentId]);
        }
        else
        {
          $ancestorsMap[$objectId] = [$parentId];
        }
      }
    }

    return $ancestorsMap;
  }

  private static function bulkSerializeGetDirectDescendants($id)
  {
    $children = self::$parentMap[$id];

    if (!$children)
    {
      return [];
    }

    return $children;
  }

 protected static function bulkGetTypeStorageMap($ids)
  {
    $sql= 'SELECT physical_object.id AS id, term.parent_id AS parent_id
           FROM '.QubitPhysicalObject::TABLE_NAME.'
           INNER JOIN '.Qubitterm::TABLE_NAME.'
           WHERE physical_object.type_id = term.id AND physical_object.id IN (' . implode(',', $ids) . ')';

    $stmt = self::$conn->prepare($sql);
    $stmt->execute();
    $ancestorsMap = [];

    foreach ($stmt->fetchAll(PDO::FETCH_OBJ) as $item)
    {
      if (!empty($item->parent_id))
      {
        $ancestorsMap[$item->id] = $item->parent_id;
      }
    }

    return $ancestorsMap;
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
          'physical_identifier' => $object->physical_identifier,
          'parent_id' => $object->parent_id,
          'type_id' => $object->type_id,
          'physical_preservation_status_id' => $object->physical_preservation_status_id,
          'digital_preservation_status_id' => $object->digital_preservation_status_id,
          'digital_status_id' => $object->digital_status_id,
          'lft' => $object->lft,
          'repository_id' => $object->repository_id,
          'repository_custodial_id' => $object->repository_custodial_id,
          'custodian_id' => $object->custodian_id,
          'createdAt' => arElasticSearchPluginUtil::convertDate($object->created_at),
          'updatedAt' => arElasticSearchPluginUtil::convertDate($object->updated_at),
          'sourceCulture' => $object->source_culture
      ];
    }


    $sql = 'SELECT MIN(lft) AS min_lft, MAX(rgt) AS max_rgt
            FROM ' . QubitPhysicalObject::TABLE_NAME . '
            WHERE id IN (' . implode(',', $objectIds) . ')';

    $stmt = self::$conn->prepare($sql);
    $stmt->execute();

    $row = reset($stmt->fetchAll(PDO::FETCH_OBJ));
    $min_lft = $row->min_lft;
    $max_rgt = $row->max_rgt;
    $sql = 'SELECT id, parent_id FROM ' . QubitPhysicalObject::TABLE_NAME . '
            WHERE lft >= ? AND rgt <= ?';

    $stmt = self::$conn->prepare($sql);
    $stmt->execute([$min_lft, $max_rgt]);

    foreach ($stmt->fetchAll(PDO::FETCH_OBJ) as $item)
    {
      $item->parent_id = intval($item->parent_id);

      if (empty(self::$parentMap[$item->parent_id]))
      {
        self::$parentMap[$item->parent_id] = [];
      }
      self::$parentMap[$item->parent_id][] = $item->id;
    }

    $ancestorsMap = self::bulkGetAncestorsMap($objectIds);
    $typeStorageMap = self::bulkGetTypeStorageMap($objectIds);

    foreach ($serials as $serialId => &$serial)
    {
      $serial['ancestors'] = $ancestorsMap[$serialId];
      $children = self::bulkSerializeGetDirectDescendants($serialId);
      if (!empty($children))
      {
        $serial['children'] = $children;
      }
      $serial['type_storage'] = $typeStorageMap[$serialId];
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
