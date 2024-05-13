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

class QubitPhysicalObject extends BasePhysicalObject
{
  const
    ROOT_ID = 384;

  public
    $disableNestedSetUpdating = false,
    $indexOnSave              = false;

  /**
   * Call this function when casting object instance as type string
   *
   * @return string  Physical Object Name
   */
  public function __toString()
  {
    $string = $this->name;
    if (!isset($string))
    {
      $string = $this->getName(array('sourceCulture' => true));
    }

    return (string) $string;
  }

  public function insert($connection = null)
  {
    if (!$this->physicalIdentifier)
    {
      $this->physicalIdentifier = self::generatePhysicalIdentifier($incrementCounter = true, $repositoryId = $this->repository->id);
    }

    if (!isset($this->slug))
    {
      $this->slug = QubitSlug::slugify($this->__get('name', array('sourceCulture' => true)));
    }

    return parent::insert($connection);
  }

  public function getLabel()
  {
    $label = '';

    if ($this->type)
    {
      $label .= $this->type . ': ';
    }

    $label .= $this->__toString();

    if (0 == strlen($location = $this->getLocation()))
    {
      $location = $this->getLocation(array('sourceCulture' => true));
    }

    if (0 < strlen($location))
    {
      $label .= ' - ' . $location;
    }

    return $label;
  }

  /**
   * Overwrite BasePhysicalObject::delete() method to add cascading delete
   * logic
   *
   * @param mixed $connection a database connection object
   */
  public function delete($connection = null)
  {
    $this->deleteInformationObjectRelations();

    parent::delete($connection);
  }

  /**
   * Delete relation records linking this physical object to information objects
   */
  public function deleteInformationObjectRelations()
  {
    $informationObjectRelations = QubitRelation::getRelationsBySubjectId($this->id,
    array('typeId'=>QubitTerm::HAS_PHYSICAL_OBJECT_ID));

    foreach ($informationObjectRelations as $relation)
    {
      $relation->delete();
    }
  }

  /**
   * Get related information object via QubitRelation relationship
   *
   * @param array $options list of options to pass to QubitQuery
   * @return QubitQuery collection of Information Objects
   */
  public function getInformationObjects($options = array())
  {
    $criteria = new Criteria;
    $criteria->addJoin(QubitPhysicalObject::ID, QubitRelation::SUBJECT_ID);
    $criteria->addJoin(QubitRelation::OBJECT_ID, QubitInformationObject::ID);
    $criteria->add(QubitPhysicalObject::ID, $this->id);

    return QubitInformationObject::get($criteria);
  }

  /**
   * Get physical objects by name and location
   *
   * @param name  The name of the physical object
   * @param location  The location of the physical object
   * @param typeId  The type id of the physical object (Box, etc.)
   * @return QubitQuery collection of Physical Objects
   */
  public static function getPhysicalObjectsByNameAndLocation($name, $location, $typeId)
  {
    $criteria = new Criteria;
    $criteria->addJoin(QubitPhysicalObject::ID, QubitPhysicalObjectI18n::ID);

    if ($typeId)
    {
      $criteria->add(QubitPhysicalObject::TYPE_ID, $typeId);
    }

    if ($location)
    {
      $criteria->add(QubitPhysicalObjectI18n::LOCATION, $location);
    }

    $criteria->add(QubitPhysicalObjectI18n::NAME, $name);

    return QubitPhysicalObject::get($criteria);
  }

  /**
   * Get physical objects by name
   *
   * @param name    The name of the physical object
   * @param options Array of optional paramaters
   *
   * @return QubitQuery A collection of matching physicalobject objects
   */
  public static function getByName($name, $options = array())
  {
    $criteria = new Criteria;

    $criteria->addJoin(QubitPhysicalObject::ID, QubitPhysicalObjectI18n::ID);

    if (isset($options['partialMatch']) && 'begin' == $options['partialMatch'])
    {
      $criteria->add(QubitPhysicalObjectI18n::NAME, $name . '%',
        Criteria::LIKE);
    }
    else
    {
      $criteria->add(QubitPhysicalObjectI18n::NAME, $name);
    }

    if (isset($options['culture']))
    {
      $criteria->add(QubitPhysicalObjectI18n::CULTURE, $options['culture']);
    }

    return QubitPhysicalObject::get($criteria);
  }

  /**
   * Get whether or not a physical object matching name/location/type
   * exists in the current collection already.
   *
   * @param name  The name of the physical object
   * @param location  The location of the physical object
   * @param typeId  The type id of the physical object (Box, etc.)
   * @param collectionId  The collection id to check inside for the physical object
   * @return A physical object if found matching, otherwise null
   */
  public static function checkPhysicalObjectExistsInCollection($name, $location, $typeId, $collectionId)
  {
    if (!isset($collectionId))
    {
      return;
    }

    // Get collection lft and rgt values from the database as they are not
    // always being updated in the class cache in multi-level imports
    $sql = 'SELECT lft, rgt FROM information_object WHERE id = :id;';
    $collection = QubitPdo::fetchOne($sql, array(':id' => $collectionId));
    if (!isset($collection))
    {
      return;
    }

    $objs = QubitPhysicalObject::getPhysicalObjectsByNameAndLocation($name, $location, $typeId);
    foreach ($objs as $physObj)
    {
      $sql = 'SELECT rel.id FROM relation rel
        INNER JOIN information_object io ON rel.object_id = io.id
        WHERE rel.subject_id = :id AND rel.type_id = :typeId
        AND io.lft >= :lft AND io.lft <= :rgt;';

      $params = array(
        ':id' => $physObj->id,
        ':typeId' => QubitTerm::HAS_PHYSICAL_OBJECT_ID,
        ':lft' => $collection->lft,
        ':rgt' => $collection->rgt
      );

      if (QubitPdo::fetchOne($sql, $params))
      {
        return $physObj;
      }
    }
  }

  /**
   * Add new information object relations
   *
   * @param array newInfobjIds array of new information object ids to link
   */
  public function addInfobjRelations(array $newInfobjIds)
  {
    if (empty($this->id))
    {
      throw new sfException('Invalid QubitPhysicalObject id');
    }

    foreach ($newInfobjIds as $infobjId)
    {
      $relation = new QubitRelation;
      $relation->subjectId = $this->id;
      $relation->objectId  = $infobjId;
      $relation->typeId    = QubitTerm::HAS_PHYSICAL_OBJECT_ID;

      $relation->indexOnSave = $this->indexOnSave;

      $relation->save();
    }
  }

  /**
   * Update
   */
  public function updateInfobjRelations(array $relatedInfobjIds)
  {
    $existingRelations = [];

    if (empty($this->id))
    {
      throw new sfException('Invalid QubitPhysicalObject id');
    }

    // Find existing relations
    if (null !== $relations = $this->getRelationsAsArray(
      QubitTerm::HAS_PHYSICAL_OBJECT_ID))
    {
      foreach ($relations as $row)
      {
        $existingRelations[$row['id']] = $row['object_id'];
      }
    }

    // Save any new relations
    if (false != $newInfobjIds = array_diff($relatedInfobjIds,
      $existingRelations))
    {
      $this->addInfobjRelations($newInfobjIds);
    }

    // Delete any obsolete relations
    $obsoleteInfobjIds = array_diff($existingRelations, $relatedInfobjIds);

    foreach ($obsoleteInfobjIds as $infobjId)
    {
      $relationId = array_search($infobjId, $existingRelations);

      if (false === $relationId ||
        null === $relation = QubitRelation::getById($relationId))
      {
        continue;
      }

      $relation->indexOnSave = $this->indexOnSave;
      $relation->delete();
    }
  }

  public function getRelationsAsArray(int $typeId = null)
  {
    if (empty($this->id))
    {
      throw new sfException('Invalid QubitPhysicalObject id');
    }

    $sql = <<<SQL
      SELECT
        id,
        subject_id,
        object_id,
        type_id,
        start_date,
        end_date,
        source_culture
      FROM relation WHERE subject_id = :id
SQL;

    if (isset($typeId))
    {
      $sql .= ' AND type_id = :typeId';
    }

    $results = QubitPdo::prepareAndExecute($sql, array(
      ':id' => $this->id,
      ':typeId' => $typeId,
    ));

    return $results->fetchAll(PDO::FETCH_ASSOC);
  }

  /**
   * An quick update of an existing physical_object database row
   *
   * If passed data wouldn't alter the current db data, return false without
   * writing to the database
   *
   * Currently only updates the following columns:
   * - object.updated_at
   * - physical_object.type_id
   * - physical_object_i18n.location
   *
   * @param array $data a keyed array (column => value)
   * @param PropelPDO $connection a connection object
   */
  public function quickUpdate(array $data, $connection = null)
  {
    $doUpdate = false;
    $newvals  = [];

    $updateCols = [
      'typeId',
      'location',
    ];

    if (!isset($connection))
    {
      $connection = Propel::getConnection();
    }

    foreach ($updateCols as $name)
    {
      if (!empty($data[$name]) && $data[$name] != $this->$name)
      {
        $doUpdate = true;
        $newvals[$name] = $data[$name];
      }
      else
      {
        $newvals[$name] = $this->$name;
      }
    }

    if (!$doUpdate)
    {
      // The incoming data matches the data already in the database, so avoid
      // unnecessary db queries

      return false;
    }

    $connection->beginTransaction();
    try {
      // Update object.updated_at column with current timestamp
      $this->updateUpdatedAt($connection);

      // Update physical_object.type_id
      $sth = $connection->prepare('UPDATE ' . self::TABLE_NAME
        . ' SET ' . self::TYPE_ID
        . ' = :typeId WHERE `id` = :id'
      );

      $result = $sth->execute([
        ':typeId'   => $newvals['typeId'],
        ':id'       => $this->id,
      ]);

      if (!$result) {
        return $result;
      }

      // Update physical_object_i18n.location
      $sth = $connection->prepare('UPDATE ' . QubitPhysicalObjectI18n::TABLE_NAME
        . ' SET ' . QubitPhysicalObjectI18n::LOCATION
        . ' = :location WHERE `id` = :id'
      );

      $result = $sth->execute([
        ':location' => $newvals['location'],
        ':id'       => $this->id,
      ]);

      $connection->commit();
    }
    catch (PDOException $e) {
      $connection->rollBack();
      throw $e;
    }

    return $result;
  }

  public function getTreeViewChildren(array $options = array(), &$childrenRemaining = null)
  {
    $numberOfPreviousOrNextSiblings = 4;
    if (isset($options['numberOfPreviousOrNextSiblings']))
    {
      $numberOfPreviousOrNextSiblings = $options['numberOfPreviousOrNextSiblings'];
    }

    // Find first child visible
    $criteria = new Criteria;
    $criteria->add(QubitPhysicalObject::PARENT_ID, $this->id);

    // If not authenticated, restrict access to published descriptions
    if (!sfContext::getInstance()->user->isAuthenticated())
    {
      $criteria->addJoin(QubitPhysicalObject::ID, QubitStatus::OBJECT_ID);
    }

    $criteria = QubitPhysicalObject::addTreeViewSortCriteria($criteria);

    $firstChild = QubitPhysicalObject::getOne($criteria);

    $items = array();
    if (isset($firstChild))
    {
      $firstChildSiblings = $firstChild->getTreeViewSiblings(
        array('limit' => $numberOfPreviousOrNextSiblings + 1, 'position' => 'next'),
        $childrenRemaining
      );

      // Merge the first child found and its potential siblings
      $items = array_merge(array($firstChild), $firstChildSiblings);

      $hasNextSiblings = count($items) > $numberOfPreviousOrNextSiblings + 1;
      if ($hasNextSiblings)
      {
        array_pop($items);
      }
    }

    return array($items, $hasNextSiblings);
  }

  public function getTreeViewSiblings(array $options = array(), &$siblingsRemaining = null)
  {
    // The max number of items that will be shown
    // The final amount may be smaller if there are no result enough
    $limit = 5;
    if (isset($options['limit']))
    {
      $limit = $options['limit'];
    }

    // Show 'previous' or 'next' siblings
    $position = 'next';
    if (isset($options['position']))
    {
      $position = $options['position'];
    }

    // They way the results are sorted
    // 'none' (default), 'name' or 'identifierName'
    $sort = sfConfig::get('app_sort_treeview_physicalobject', 'none');
    if (isset($options['sort']))
    {
      $sort = $options['sort'];
    }

    // This is the array of objects that we are bulding
    $results = array();

    // We are using $current to store the last sibling found in the last
    // iteration of the following loop
    $current = $this;

    // Query the database and discard results by ACL, repeating the same
    // operation until the number of results requested is fulfilled
    do
    {
      $criteria = new Criteria;
      $criteria->add(QubitPhysicalObject::PARENT_ID, $this->parentId);

      switch ($sort)
      {
        case 'identifierName':

          $criteria = QubitCultureFallback::addFallbackCriteria($criteria, 'QubitPhysicalObject');

          $concatCurrent  = $current->__get('identifier') ? str_pad($current->__get('identifier'), 12, '0', STR_PAD_RIGHT) : " ";
          $concatCurrent .= $current->getTitle(array('sourceCulture' => true));
          $concatCurrent .= str_pad($current->lft, 12, '0', STR_PAD_LEFT);
          $concatCurrent = Propel::getConnection()->quote($concatCurrent);

          if ('next' == $position)
          {
            $criteria->add('name',
              'CONVERT(CONCAT(
                  RPAD(COALESCE(identifier, " "), 12, 0),
                  COALESCE((CASE WHEN (current.NAME IS NOT NULL AND current.NAME <> "") THEN current.NAME ELSE source.NAME END), ""),
                  LPAD(lft, 12, 0)), CHAR)
                > '.$concatCurrent,
              Criteria::CUSTOM);

            $criteria->addAscendingOrderByColumn('identifier');
            $criteria->addAscendingOrderByColumn('name');
            $criteria->addAscendingOrderByColumn('lft');
          }
          else // 'previous'
          {
            $criteria->add('name',
              'CONVERT(CONCAT(
                RPAD(COALESCE(identifier, " "), 12, 0),
                COALESCE((CASE WHEN (current.NAME IS NOT NULL AND current.NAME <> "") THEN current.NAME ELSE source.NAME END), ""),
                LPAD(lft, 12, 0)), CHAR)
                < '.$concatCurrent,
              Criteria::CUSTOM);

            $criteria->addDescendingOrderByColumn('identifier');
            $criteria->addDescendingOrderByColumn('name');
            $criteria->addDescendingOrderByColumn('lft');
          }

          break;
        case 'name':

          $criteria = QubitCultureFallback::addFallbackCriteria($criteria, 'QubitPhysicalObject');

          $concatCurrent = $current->getTitle(array('sourceCulture' => true));
          $concatCurrent .= str_pad($current->lft, 12, '0', STR_PAD_LEFT);
          $concatCurrent = Propel::getConnection()->quote($concatCurrent);

          if ('next' == $position)
          {
            $criteria->add('name',
              'CONVERT(CONCAT(COALESCE((CASE WHEN (current.NAME IS NOT NULL AND current.NAME <> "") THEN current.NAME ELSE source.NAME END), ""), LPAD(lft, 12, 0)), CHAR)
                > '.$concatCurrent,
              Criteria::CUSTOM);

            $criteria->addAscendingOrderByColumn('name');
            $criteria->addAscendingOrderByColumn('lft');
          }
          else // 'previous'
          {
            $criteria->add('name',
              'CONVERT(CONCAT(COALESCE((CASE WHEN (current.NAME IS NOT NULL AND current.NAME <> "") THEN current.NAME ELSE source.NAME END), ""), LPAD(lft, 12, 0)), CHAR)
                < '.$concatCurrent,
              Criteria::CUSTOM);

            $criteria->addDescendingOrderByColumn('name');
            $criteria->addDescendingOrderByColumn('lft');
          }

          break;

        default:

          if ('next' == $position)
          {
            $criteria->add(QubitPhysicalObject::LFT, $current->lft, Criteria::GREATER_THAN);
            $criteria->addAscendingOrderByColumn(QubitPhysicalObject::LFT);
          }
          else // 'previous'
          {
            $criteria->add(QubitPhysicalObject::LFT, $current->lft, Criteria::LESS_THAN);
            $criteria->addDescendingOrderByColumn(QubitPhysicalObject::LFT);
          }
      }

      // If not authenticated, restrict access to published descriptions
      if (!sfContext::getInstance()->user->isAuthenticated())
      {
        $criteria->addJoin(QubitPhysicalObject::ID, QubitStatus::OBJECT_ID);
      }

      // This is the number of items we were asked for.
      $rows = QubitPhysicalObject::get($criteria);

      // Take note of row count before we do a limited version of the query
      $rowsCount = $rows->count();

      // Perform limited version of query
      $criteria->setLimit($limit);
      $rows = QubitPhysicalObject::get($criteria);

      if ($siblingsRemaining !== null)
      {
        $siblingsRemaining = $rowsCount - $limit + 1;
      }

      // Iterate over results and store them in the $results array
      foreach ($rows as $item)
      {
        // Avoid to add the same element, this may happen when sorting by title
        // or identifierTitle for unknown reasons
        if ($item->id == $this->id)
        {
          continue;
        }

        // We will need this later to control the loop
        $last = $item;

        // Add item to array
        $results[] = $item;
      }

      // If $last is not set at this time it means that we could not
      // find any results and it is worthless to continue
      if (!isset($last))
      {
        break;
      }

      // Stop the loop if there are no more items to search for
      // Depending on the sorting mode this is done in different ways
      switch ($sort)
      {
        case 'name':

          // Look for the last sibling
          if (!isset($conditionLimit))
          {
            $criteria = new Criteria;
            $criteria->add(QubitPhysicalObject::PARENT_ID, $this->parentId);
            $criteria = QubitPhysicalObject::addFallbackCriteria($criteria, 'QubitPhysicalObject');

            if ('next' == $position)
            {
              $criteria->addDescendingOrderByColumn('name');
              $criteria->addDescendingOrderByColumn('lft');
            }
            else
            {
              $criteria->addAscendingOrderByColumn('name');
              $criteria->addAscendingOrderByColumn('lft');
            }

            $criteria->setLimit(1);

            if (null === $physicalObject = QubitPhysicalObject::getOne($criteria))
            {
              throw new sfException;
            }

            $conditionLimit = $physicalObject->id;
          }

          if ($conditionLimit == $last->id)
          {
            break 2;
          }

          break;

        default:

          if ('next' == $position)
          {
            if (1 == $this->parent->rgt - $last->rgt)
            {
              break 2;
            }
          }
          else // 'previous'
          {
            if (1 == $last->lft - $this->parent->lft)
            {
              break 2;
            }
          }
      }

      // In the next iteration we will need the last sibling found
      $current = $last;
      unset($last);
    }
    while ($limit > count($results));

    return $results;
  }

  public static function addTreeViewSortCriteria($criteria)
  {
    switch (sfConfig::get('app_sort_treeview_physicalobject'))
    {
      case 'identifierName':
        $criteria = QubitCultureFallback::addFallbackCriteria($criteria, 'QubitPhysicalObject');
        $criteria->addAscendingOrderByColumn('identifier');
        $criteria->addAscendingOrderByColumn('name');
        $criteria->addAscendingOrderByColumn('lft');

        break;

      case 'name':
        $criteria = QubitCultureFallback::addFallbackCriteria($criteria, 'QubitPhysicalObject');
        $criteria->addAscendingOrderByColumn('name');
        $criteria->addAscendingOrderByColumn('lft');

        break;

      default:
        $criteria->addAscendingOrderByColumn(self::LFT);
    }

    return $criteria;
  }

  public static function getPhysicalIdentifierCounter($incrementCounter, $repositoryId)
  {
    $settingName = $repositoryId . '_physicalIdentifierCounter';
    $setting = QubitSetting::getByName($settingName);

    if ($incrementCounter)
    {
      $setting->value = $setting->getValue() + 1;
      $setting->save();

      return (str_pad($setting->getValue(),8,'0',STR_PAD_LEFT));
    }

    return (str_pad((int)($setting->getValue() + 1),8,'0',STR_PAD_LEFT));
  }

  public static function generatePhysicalIdentifier($incrementCounter = false, $repositoryId)
  {
    $settingName = $repositoryId . '_physicalIdentifierMask';

    return preg_replace_callback('/([#%])([A-z]+)/', function($match) use ($incrementCounter, $repositoryId)
    {
      if ('%' == $match[1])
      {
        return strftime('%'.$match[2]);
      }
      else if ('#' == $match[1])
      {
        if (0 < preg_match('/^i+$/', $match[2], $matches))
        {
          $pad = strlen($matches[0]);
          $number = QubitPhysicalObject::getPhysicalIdentifierCounter($incrementCounter, $repositoryId);

          return str_pad($number, $pad, 0, STR_PAD_LEFT);

        }
        else
        {
          return $match[2];
        }
      }
    }, QubitSetting::getByName($settingName));
  }

  public function generateNextName()
  {
    $name = $this->name;
    do {
      $name++;
      if ($name == $this->name) return $name;
      $siblings = $this->getSiblings(['name' => $name]);
      $total = count($siblings);
    } while ($total > 0);

    return $name;
  }


  public function getChildren($options = array())
  {
    $c = new Criteria;
    $c->add(QubitPhysicalObject::PARENT_ID, $this->id);

    $sortBy = (isset($options['sortBy'])) ? $options['sortBy'] : 'lft';

    switch ($sortBy)
    {
      case 'identifierTitle':
        $c = QubitCultureFallback::addFallbackCriteria($c, 'QubitPhysicalObject');
        $c->addAscendingOrderByColumn('identifier');
        $c->addAscendingOrderByColumn('title');
        break;
      case 'title':
        $c = QubitCultureFallback::addFallbackCriteria($c, 'QubitPhysicalObject');
        $c->addAscendingOrderByColumn('title');
        break;
      case 'none':
      case 'lft':
      default:
        $c->addAscendingOrderByColumn('lft');
    }

    return QubitPhysicalObject::get($c);
  }

  public function getSiblings($options = [])
  {
    $c = new Criteria;
    $c->addJoin(QubitPhysicalObject::ID, QubitPhysicalObjectI18n::ID);
    $c->add(QubitPhysicalObject::PARENT_ID, $this->parent->id);
    if (isset($options['name'])) {
      $c->add(QubitPhysicalObjectI18n::NAME, $options['name']);
    }


    return QubitPhysicalObject::get($c);
  }


}
