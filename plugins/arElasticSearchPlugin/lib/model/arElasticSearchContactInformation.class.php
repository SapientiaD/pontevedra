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

class arElasticSearchContactInformation extends arElasticSearchModelBase
{
  protected static $conn;

  public static function serialize($object)
  {
    $serialized = array();

    $serialized['contactPerson'] = $object->contactPerson;
    $serialized['streetAddress'] = $object->streetAddress;
    $serialized['firstSurname'] = $object->firstSurname;
    $serialized['secondSurname'] = $object->secondSurname;
    $serialized['institution'] = $object->institution;
    $serialized['department'] = $object->department;
    $serialized['postalCode'] = $object->postalCode;
    $serialized['countryCode'] = $object->countryCode;
    $serialized['location']['lat'] = $object->latitude;
    $serialized['location']['lon'] = $object->longitude;
    $serialized['sourceCulture'] = $object->sourceCulture;
    $serialized['i18n'] = self::serializeI18ns($object->id, array('QubitContactInformation', 'QubitActor'));

    return $serialized;
  }

  public static function bulkSerialize($objectIds, $cache=false)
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

    /* ContactInformations */
    //self::log('Obteniendo ContactInformations');

    $sql = 'SELECT *
             FROM ' . QubitContactInformation::TABLE_NAME . ' node
             WHERE node.id IN (' . implode(',', $objectIds) . ')';

    $stmt = self::$conn->prepare($sql);
    $stmt->execute();

    foreach ($stmt->fetchAll(PDO::FETCH_OBJ) as $object)
    {
      $object->id = intval($object->id);
      $objects[$object->id] = $object;
      $serials[$object->id] = [
        'contactPerson' => $object->contact_person,
        'streetAddress' => $object->street_address,
        'firstSurname' => $object->FIRST_SURNAME,
        'secondSurname' => $object->SECOND_SURNAME,
        'institution' => $object->INSTITUTION,
        'department' => $object->DEPARTMENT,
        'postalCode' => $object->postal_code,
        'countryCode' => $object->country_code,
        'location' => [
          'lat' => floatval($object->latitude),
          'lon' => floatval($object->longitude)
        ],
        'sourceCulture' => $object->source_culture
      ];
    }

    //self::log('Obteniendo i18ns');

    $i18ns = self::bulkSerializeI18nsSql($objectIds, array('QubitContactInformation', 'QubitActor'));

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
