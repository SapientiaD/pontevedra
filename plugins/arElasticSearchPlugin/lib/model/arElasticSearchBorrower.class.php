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

class arElasticSearchBorrower extends arElasticSearchModelBase
{
  public static function serialize($object)
  {
    $serialized = array();

    $serialized['id'] = $object->id;
    $serialized['slug'] = $object->slug;
    if($object->sourceCulture)
    {
      $serialized['sourceCulture'] = $object->sourceCulture;
    }
    else
    {
      $serialized['sourceCulture'] = $object->source_culture;
    }

    foreach (QubitActor::getById($object->id)->contactInformations as $contactInformation)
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

    /* Borrowers */
    self::log('Obteniendo Borrowers');
    $sql = 'SELECT node.*, slug.slug, actor.source_culture
            FROM '.QubitBorrower::TABLE_NAME.' node
            LEFT JOIN '.QubitSlug::TABLE_NAME.' slug ON node.id = slug.object_id
            LEFT JOIN '.QubitActor::TABLE_NAME.' actor ON node.id = actor.id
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
          'sourceCulture' => $object->source_culture
      ];
    }


    /* ContactInformations */
    self::log('Obteniendo ContactInformations');

    $sql = 'SELECT id, actor_id
            FROM '.QubitContactInformation::TABLE_NAME.' contact
            WHERE contact.actor_id IN ('.implode(',', $objectIds).')';

    $stmt = self::$conn->prepare($sql);

    $stmt->execute();

    $contactInformationMap = [];

    foreach ($stmt->fetchAll(PDO::FETCH_OBJ) as $item)
    {
      $contactInformationMap[$item->actor_id][] = $item->id;
    }

    $contactInformationIds = call_user_func_array('array_merge', $contactInformationMap);
    $contactInformationSerials = arElasticSearchContactInformation::bulkSerialize($contactInformationIds, $cache);

    foreach ($serials as $serialId => &$serial)
    {
      foreach ($contactInformationMap[$serialId] as $thisContactInformationId)
      {
        $serial['contactInformations'][] = $contactInformationSerials[$thisContactInformationId];
      }
    }

    self::log('Obteniendo i18ns');

    $i18ns = self::bulkSerializeI18nsSql($objectIds, array('QubitActor'));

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
    $data = self::serialize($object);

    QubitSearch::getInstance()->addDocument($data, 'QubitBorrower');

    return true;
  }
}
