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

class arElasticSearchEvent extends arElasticSearchModelBase
{
  public static function serialize($event)
  {
    $serialized = array();

    if (isset($event->start_date))
    {
      $serialized['startDate'] = arElasticSearchPluginUtil::convertDate($event->start_date);
      $serialized['startDateString'] = Qubit::renderDate($event->start_date);
    }

    if (isset($event->end_date))
    {
      $serialized['endDate'] = arElasticSearchPluginUtil::convertDate($event->end_date, true);
      $serialized['endDateString'] = Qubit::renderDate($event->end_date);
    }

    if (isset($event->actor_id))
    {
      $serialized['actorId'] = $event->actor_id;
    }

    $serialized['typeId'] = $event->type_id;
    $serialized['sourceCulture'] = $event->source_culture;

    $serialized['i18n'] = self::serializeI18ns($event->id, array('QubitEvent'));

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

    /* Events */
    //self::log('Obteniendo Events');
    $sql = 'SELECT *
            FROM ' . QubitEvent::TABLE_NAME . ' node
            WHERE node.id IN (' . implode(',', $objectIds) . ')';

    $stmt = self::$conn->prepare($sql);
    $stmt->execute();

    //self::log('Obteniendo InformationObjects');
    $i = 1;
    $j = 1;
    $rows = $stmt->fetchAll(PDO::FETCH_OBJ);
    foreach ($rows as $object)
    {
      if ($j > 1000)
      {
        //self::log('Procesados ' . $i);
        $j = 0;
      }
      $object->id = intval($object->id);
      $objects[$object->id] = $object;
      $serial = [];

      if (!empty($object->start_date))
      {
        $serial['startDate'] = arElasticSearchPluginUtil::convertDate($object->start_date);
        $serial['startDateString'] = Qubit::renderDate($object->start_date);
      }
       if (!empty($object->end_date))
      {
        $serial['endDate'] = arElasticSearchPluginUtil::convertDate($object->end_date);
        $serial['endDateString'] = Qubit::renderDate($object->end_date);
      }

      if (!empty($object->actor_id))
      {
        $serial['actorId'] = $object->actor_id;
      }

      $serial['typeId'] = $object->type_id;
      $serial['sourceCulture'] = $object->source_culture;
      $serials[$object->id] = $serial;
      $i++;
      $j++;
    }

    //self::log('Obteniendo i18ns');
    $i18ns = self::bulkSerializeI18nsSql($objectIds, array('QubitEvent'));
    foreach ($serials as $id => &$serial)
    {
      if (empty($i18ns[$id]))
      {
        $i18ns[$id] = ['languages' => []];
      }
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
