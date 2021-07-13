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

class arElasticSearchDonor extends arElasticSearchModelBase
{
  public static function serialize($object)
  {
    $serialized = array();

    $serialized['id'] = $object->id;
    $serialized['slug'] = $object->slug;

    foreach ($object->contactInformations as $contactInformation)
    {
      $serialized['contactInformations'][] = arElasticSearchContactInformation::serialize($contactInformation);
    }

    $serialized['i18n'] = self::serializeI18ns($object->id, array('QubitActor'));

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

    /* Donors */
    self::log('Obteniendo Donors');

    $sql = 'SELECT node.*, slug.slug
            FROM ' . QubitDonor::TABLE_NAME . ' node
            LEFT JOIN ' . QubitSlug::TABLE_NAME . ' slug ON slug.object_id = node.id
            WHERE node.id IN (' . implode(',', $objectIds) . ')';

    $stmt = self::$conn->prepare($sql);
    $stmt->execute();

    foreach ($stmt->fetchAll(PDO::FETCH_OBJ) as $object)
    {
      $object->id = intval($object->id);
      $objects[$object->id] = $object;
      $serials[$object->id] = [
        'id' => $object->id,
        'slug' => $object->slug
      ];
    }

    /* ContactInformations */
    self::log('Obteniendo ContactInformations');

     $sql = 'SELECT id, contact.actor_id
             FROM ' . QubitContactInformation::TABLE_NAME . ' contact
             WHERE contact.actor_id IN (' . implode(',', $objectIds) . ')';

    $stmt = self::$conn->prepare($sql);
    $stmt->execute();

    $contactInformationMap = [];
    $contactInformationIds = [];

    foreach ($stmt->fetchAll(PDO::FETCH_OBJ) as $item)
    {
      if (empty($contactInformationMap[$item->actor_id]))
      {
        $contactInformationMap[$item->actor_id] = [];
      }

      $contactInformationMap[$item->actor_id][] = $item->id;
      $contactInformationIds[] = $item->id;
    }

    $contactInformationIds = array_filter(array_unique($contactInformationIds));
    $contactInformationSerials = arElasticSearchContactInformation::bulkSerialize($contactInformationIds, $cache);

    foreach ($serials as $serialId => &$serial)
    {
      $thisContactInformationSerials = [];
      foreach ($contactInformationMap[$serialId] as $contactInformationId)
      {
        $thisContactInformationSerials[] = $contactInformationSerials[$contactInformationId];
      }

      if (!empty($thisContactInformationSerials))
      {
        $serial['contactInformations'] = $thisContactInformationSerials;
      }
    }

    foreach ($object->contactInformations as $contactInformation)
    {
      $serialized['contactInformations'][] = arElasticSearchContactInformation::serialize($contactInformation);
    }

    /* I18ns */
    self::log('Obteniendo i18ns');
    $i18ns = self::bulkSerializeI18nsSql($objectIds, array('QubitActor'));
    foreach ($serials as $id => &$serial) {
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
    $data = self::serialize($object);

    QubitSearch::getInstance()->addDocument($data, 'QubitDonor');

    return true;
  }
}
