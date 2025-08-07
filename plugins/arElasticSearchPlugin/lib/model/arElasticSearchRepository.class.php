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

class arElasticSearchRepository extends arElasticSearchModelBase
{
  public function load()
  {
    $criteria = new Criteria;
    $criteria->add(QubitRepository::ID, QubitRepository::ROOT_ID, Criteria::NOT_EQUAL);
    $repositories = QubitRepository::get($criteria);

    $this->count = count($repositories);

    return $repositories;
  }

  public function populate()
  {
    $errors = array();

    $repositories = $this->load();

    $this->count = count($repositories);
    $ids = [];

    foreach ($repositories as $key => $repository)
    {
      $ids[] = $repository->id;
    }

    $serials = self::bulkSerialize($ids, false);
    $i = 1;
    $count = count($serials);

    foreach ($serials as $serial)
    {
      try
      {
        $this->search->addDocument($serial, 'QubitRepository');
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

    // Related terms
    $relatedTerms = arElasticSearchModelBase::getRelatedTerms(
      $object->id,
      array(
        QubitTaxonomy::REPOSITORY_TYPE_ID,
        QubitTaxonomy::THEMATIC_AREA_ID,
        QubitTaxonomy::GEOGRAPHIC_SUBREGION_ID
      )
    );

    if (isset($relatedTerms[QubitTaxonomy::REPOSITORY_TYPE_ID]))
    {
      $serialized['types'] = $relatedTerms[QubitTaxonomy::REPOSITORY_TYPE_ID];
    }

    if (isset($relatedTerms[QubitTaxonomy::THEMATIC_AREA_ID]))
    {
      $serialized['thematicAreas'] = $relatedTerms[QubitTaxonomy::THEMATIC_AREA_ID];
    }

    if (isset($relatedTerms[QubitTaxonomy::GEOGRAPHIC_SUBREGION_ID]))
    {
      $serialized['geographicSubregions'] = $relatedTerms[QubitTaxonomy::GEOGRAPHIC_SUBREGION_ID];
    }

    foreach ($object->contactInformations as $contactInformation)
    {
      $serialized['contactInformations'][] = arElasticSearchContactInformation::serialize($contactInformation);
    }

    $sql = 'SELECT id, source_culture FROM '.QubitOtherName::TABLE_NAME.' WHERE object_id = ? AND type_id = ?';
    foreach (QubitPdo::fetchAll($sql, array($object->id, QubitTerm::OTHER_FORM_OF_NAME_ID)) as $item)
    {
      $serialized['otherNames'][] = arElasticSearchOtherName::serialize($item);
    }

    $sql = 'SELECT id, source_culture FROM '.QubitOtherName::TABLE_NAME.' WHERE object_id = ? AND type_id = ?';
    foreach (QubitPdo::fetchAll($sql, array($object->id, QubitTerm::PARALLEL_FORM_OF_NAME_ID)) as $item)
    {
      $serialized['parallelNames'][] = arElasticSearchOtherName::serialize($item);
    }

    if ($object->existsLogo())
    {
      $serialized['logoPath'] = $object->getLogoPath();
    }

    $serialized['createdAt'] = arElasticSearchPluginUtil::convertDate($object->createdAt);
    $serialized['updatedAt'] = arElasticSearchPluginUtil::convertDate($object->updatedAt);

    $serialized['sourceCulture'] = $object->sourceCulture;
    $serialized['i18n'] = self::serializeI18ns($object->id, array('QubitActor', 'QubitRepository'));
    self::addExtraSortInfo($serialized['i18n'], $object);

    return $serialized;
  }

  /**
   * We store extra I18n fields (city, region) for table sorting purposes in the repository browse page.
   *
   * These values will be the city & region of the primary contact if valid, otherwise the first contact
   * that has a valid city / region will be used.
   */
  private static function addExtraSortInfo(&$i18n, $object)
  {
    foreach (sfConfig::get('app_i18n_languages') as $lang)
    {
      if ($object->getCity(array('culture' => $lang)))
      {
        $i18n[$lang]['city'] = $object->getCity(array('culture' => $lang));
      }

      if ($object->getRegion(array('culture' => $lang)))
      {
        $i18n[$lang]['region'] = $object->getRegion(array('culture' => $lang));
      }
    }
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

    /* Repositories */
    //self::log('Obteniendo Repositories');
    $sql = 'SELECT node.*, object.created_at, object.updated_at, slug.slug
            FROM ' . QubitRepository::TABLE_NAME . ' node
            LEFT JOIN ' . QubitObject::TABLE_NAME . ' object ON node.id = object.id
            LEFT JOIN ' . QubitSlug::TABLE_NAME . ' slug ON slug.object_id = node.id
            WHERE node.id IN (' . implode(',', $objectIds) . ')';

    $stmt = self::$conn->prepare($sql);
    $stmt->execute();

    foreach ($stmt->fetchAll(PDO::FETCH_OBJ) as $object)
    {
      $object->id = intval($object->id);
      $objects[$object->id] = $object;
      $serials[$object->id] = [
        'createdAt' => arElasticSearchPluginUtil::convertDate($object->created_at),
        'updatedAt' => arElasticSearchPluginUtil::convertDate($object->updated_at),
        'sourceCulture' => $object->source_culture,
        'identifier' => $object->identifier,
        'slug' => $object->slug,
        'id' => $object->id
      ];
    }

    /* Types */
    //self::log('Obteniendo Types');
    $sql = 'SELECT *
            FROM ' . QubitObjectTermRelation::TABLE_NAME . ' relation
            LEFT JOIN ' . QubitTerm::TABLE_NAME . ' term ON relation.term_id = term.id
            WHERE term.taxonomy_id = ' . QubitTaxonomy::REPOSITORY_TYPE_ID . '
            AND relation.object_id IN (' . implode(',', $objectIds) . ')
            ORDER BY relation.id ASC';

    $stmt = self::$conn->prepare($sql);
    $stmt->execute();

    foreach ($stmt->fetchAll(PDO::FETCH_OBJ) as $item)
    {
      if (empty($serials[$item->object_id]['types']))
      {
        $serials[$item->object_id]['types'] = [];
      }

      $serials[$item->object_id]['types'][] = $item->id;
    }

    /* ContactInformations */
    //self::log('Obteniendo ContactInformations');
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

    /* Other names and parallel names */
    //self::log('Obteniendo OtherNames');

    $sql = 'SELECT id, type_id, object_id
            FROM ' . QubitOtherName::TABLE_NAME . ' node
            WHERE object_id IN (' . implode(',', $objectIds) . ')
            AND type_id IN (' . implode(',', [QubitTerm::OTHER_FORM_OF_NAME_ID, QubitTerm::PARALLEL_FORM_OF_NAME_ID]) . ')';

    $stmt = self::$conn->prepare($sql);
    $stmt->execute();

    $otherNameMap = [];
    $parallelNameMap = [];
    $nameIds = [];

    foreach ($stmt->fetchAll(PDO::FETCH_OBJ) as $item)
    {
      if ($item->type_id == QubitTerm::OTHER_FORM_OF_NAME_ID)
      {
        if (empty($otherNameMap[$item->object_id]))
        {
          $otherNameMap[$item->object_id] = [];
        }
        $otherNameMap[$item->object_id][] = $item->id;
      }
      else if ($item->type_id == QubitTerm::PARALLEL_FORM_OF_NAME_ID)
      {
        if (empty($parallelNameMap[$item->object_id]))
        {
          $parallelNameMap[$item->object_id] = [];
        }
        $parallelNameMap[$item->object_id][] = $item->id;
      }
      $nameIds[] = $item->id;
    }

    $nameIds = array_filter(array_unique($nameIds));
    $nameSerials = arElasticSearchOtherName::bulkSerialize($nameIds, $cache);

    foreach ($serials as $serialId => &$serial)
    {
      $thisOtherNameIds = $otherNameMap[$serialId];
      foreach ($thisOtherNameIds as $otherNameId)
      {
        if (empty($serial['otherNames']))
        {
          $serial['otherNames'] = [];
        }
        $serial['otherNames'][] = $nameSerials[$otherNameId];
      }
      $thisParallelNameIds = $parallelNameMap[$serialId];
      foreach ($thisParallelNameIds as $parallelNameId)
      {
        if (empty($serial['parallelNames']))
        {
          $serial['parallelNames'] = [];
        }
        $serial['parallelNames'][] = $nameSerials[$parallelNameId];
      }
    }

    foreach ($serials as $id => &$serial)
    {
      // Related terms
      $relatedTerms = arElasticSearchModelBase::getRelatedTerms(
        $id,
        array(
          QubitTaxonomy::REPOSITORY_TYPE_ID,
          QubitTaxonomy::THEMATIC_AREA_ID,
          QubitTaxonomy::GEOGRAPHIC_SUBREGION_ID
        )
      );

      if (isset($relatedTerms[QubitTaxonomy::THEMATIC_AREA_ID]))
      {
        $serials[$id]['thematicAreas'] = $relatedTerms[QubitTaxonomy::THEMATIC_AREA_ID];
      }

      if (isset($relatedTerms[QubitTaxonomy::GEOGRAPHIC_SUBREGION_ID]))
      {
        $serials[$id]['geographicSubregions'] = $relatedTerms[QubitTaxonomy::GEOGRAPHIC_SUBREGION_ID];
      }

      $object = QubitRepository::getById($id);
      if ($object->existsLogo())
      {
        $serials[$id]['logoPath'] = $object->getLogoPath();
      }
    }

    //self::log('Obteniendo i18ns');
    $i18ns = self::bulkSerializeI18nsSql($objectIds, array('QubitActor', 'QubitRepository'));
    foreach ($serials as $id => &$serial)
    {
      if (empty($i18ns[$id]))
      {
        $i18ns[$id] = [
          'languages' => []
        ];
      }
      $serial['i18n'] = $i18ns[$id];
      self::addExtraSortInfo($serial['i18n'], QubitRepository::getById($id));
    }

    if ($cache)
    {
      self::bulkSerializePopulateCache($serials);
      return self::bulkSerializeGetCache($allObjectIds);
    } else {
      return $serials;
    }
  }

  public static function update($object)
  {
    $data = self::serialize($object);

    QubitSearch::getInstance()->addDocument($data, 'QubitRepository');

    return true;
  }
}
