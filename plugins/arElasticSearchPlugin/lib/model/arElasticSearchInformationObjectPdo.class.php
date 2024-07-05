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
 * Manage information objects in search index
 *
 * @package    AccesstoMemory
 * @subpackage arElasticSearchPlugin
 * @author     David Juhasz <david@artefactual.com>
 */
class arElasticSearchInformationObjectPdo extends arElasticSearchModelBase
{
  public
    $ancestors,
    $doc,
    $repository,
    $sourceCulture,
    $creators = array(),
    $inheritedCreators = array();

  protected
    $data = array(),
    $events,
    $languges = array(),
    $scripts = array();

  protected static
    $conn,
    $statements,
    $lookup,
    $parentMap = [],
    $childrenMap = [],
    $ancestorMap = [],
    $idParentMap = [],
    $dateCache = [], 
    $cachedTerms = [], 
    $collectionRootCache = [], 
    $collectionRootIdCache = [];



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

    // Get inherited ancestors
    if (isset($options['ancestors']))
    {
      $this->ancestors = $options['ancestors'];
    }

    // Get inherited repository, unless a repository is set at current level
    if (isset($options['repository']) && !$this->__isset('repository_id'))
    {
      $this->repository = $options['repository'];
    }

    // Get inherited creators
    if (isset($options['inheritedCreators']))
    {
      $this->inheritedCreators = $options['inheritedCreators'];
    }

    // Get creators
    $this->creators = $this->getActors(array('typeId' => QubitTerm::CREATION_ID));

    // Ignore inherited creators if there are directly related creators
    if (!empty($this->creators))
    {
      $this->inheritedCreators = array();
    }
    // Otherwise, get them from the options
    elseif (isset($options['inheritedCreators']))
    {
      $this->inheritedCreators = $options['inheritedCreators'];
    }
    // Or from the closest ancestor
    else
    {
      $this->inheritedCreators = $this->getClosestCreators();
    }
  }

  public function __isset($name)
  {
    if ('events' == $name)
    {
      return isset($this->events);
    }

    return isset($this->data[$name]);
  }

  public function __get($name)
  {
    if ('events' == $name)
    {
      return $this->events;
    }

    if (isset($this->data[$name]))
    {
      return $this->data[$name];
    }
  }

  public function __set($name, $value)
  {
    if ('events' == $name)
    {
      $this->events = $value;

      return;
    }

    $this->data[$name] = $value;
  }

  protected function loadData($id, $options = array())
  {
    if (!isset(self::$statements['informationObject']))
    {
      $sql = 'SELECT
         io.*,
         obj.created_at,
         obj.updated_at,
         slug.slug,
         pubstat.status_id as publication_status_id,
         do.id as digital_object_id,
         do.media_type_id as media_type_id,
         do.usage_id as usage_id,
         do.name as filename
       FROM '.QubitInformationObject::TABLE_NAME.' io
       JOIN '.QubitObject::TABLE_NAME.' obj
         ON io.id = obj.id
       JOIN '.QubitSlug::TABLE_NAME.' slug
         ON io.id = slug.object_id
       JOIN '.QubitStatus::TABLE_NAME.' pubstat
         ON io.id = pubstat.object_id
       LEFT JOIN '.QubitDigitalObject::TABLE_NAME.' do
         ON io.id = do.object_id
       WHERE io.id = :id';

      self::$statements['informationObject'] = self::$conn->prepare($sql);
    }

    // Do select
    self::$statements['informationObject']->execute(array(':id' => $id));

    // Get first result
    $this->data = self::$statements['informationObject']->fetch(PDO::FETCH_ASSOC);

    if (false === $this->data)
    {
      throw new sfException("Couldn't find information object (id: $id)");
    }

    // Load event data
    $this->loadEvents();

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
      $sql = 'WITH RECURSIVE cte AS
      	(
      	  SELECT io1.id, io1.parent_id, io1.identifier, io1.repository_id, io1.level_of_description_id, 1 as lev
      	  FROM information_object io1 WHERE io1.id = ?
      	  UNION ALL
      	  SELECT io2.id, io2.parent_id, io2.identifier, io2.repository_id, io2.level_of_description_id, cte.lev + 1
      	  FROM information_object io2 JOIN cte ON cte.parent_id=io2 .id
      	)
      	SELECT id, identifier, repository_id, level_of_description_id FROM cte ORDER BY lev DESC';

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

  /**
   * Return an array of children
   *
   * @return array of children
   */
  public function getChildren()
  {
    if (!isset($this->children))
    {
      // Find children
      $sql  = 'SELECT
                  node.id';
      $sql .= ' FROM '.QubitInformationObject::TABLE_NAME.' node';
      $sql .= ' WHERE node.parent_id = :id';
      $sql .= ' ORDER BY lft';

      $this->children = QubitPdo::fetchAll($sql, array(':id' => $this->id));
    }

    return $this->children;
  }

  /**
   * Return the closest repository
   *
   * @return QubitRepository
   */
  public function getRepository()
  {
    if (!isset($this->repository))
    {
      if ($this->__isset('repository_id'))
      {
        $this->repository = QubitRepository::getById($this->__get('repository_id'));
      }
      else
      {
        foreach (array_reverse($this->getAncestors()) as $item)
        {
          if (isset($item['repository_id']))
          {
            $this->repository = QubitRepository::getById($item['repository_id']);

            break;
          }
        }
      }
    }

    return $this->repository;
  }

  public function getClosestCreators()
  {
    $inheritedCreators = array();

    if (!isset(self::$statements['inheritedCreators']))
    {
      $sql  = 'SELECT
                  event.actor_id as id';
      $sql .= ' FROM '.QubitEvent::TABLE_NAME.' event';
      $sql .= ' WHERE event.actor_id IS NOT NULL';
      $sql .= ' AND event.object_id = ?';
      $sql .= ' AND event.type_id = ?';

      self::$statements['inheritedCreators'] = self::$conn->prepare($sql);
    }

    foreach (array_reverse($this->getAncestors()) as $ancestor)
    {
      self::$statements['inheritedCreators']->execute(array($ancestor['id'], QubitTerm::CREATION_ID));

      foreach (self::$statements['inheritedCreators']->fetchAll(PDO::FETCH_OBJ) as $creator)
      {
        $inheritedCreators[] = $creator;
      }

      if (!empty($inheritedCreators))
      {
        break;
      }
    }

    return $inheritedCreators;
  }

  /**
   * Get full reference code, with optional country code and repository prefixes as well.
   *
   * @param bool $includeRepoAndCountry  Whether or not to prepend country code and repository identifier
   * @return string  The full reference code
   */
  public function getReferenceCode($includeRepoAndCountry = true)
  {
    if (null == $this->__get('identifier'))
    {
      return;
    }

    $refcode = '';
    $this->repository = $this->getRepository();

    if (isset($this->repository) && $includeRepoAndCountry)
    {
      if (null != $cc = $this->repository->getCountryCode(array('culture' => $this->__get('culture'))))
      {
        $refcode .= $cc.' ';
      }

      if (isset($this->repository->identifier))
      {
        $refcode .= $this->repository->identifier.' ';
      }
    }

    $identifiers = array();

    foreach ($this->getAncestors() as $item)
    {
      if (isset($item['identifier']))
      {
        $identifiers[] = $item['identifier'];
      }
    }

    if (isset($this->identifier))
    {
      $identifiers[] = $this->identifier;
    }

    $refcode .= implode(sfConfig::get('app_separator_character', '-'), $identifiers);

    return $refcode;
  }

  protected function loadEvents()
  {
    if (!isset($this->events))
    {
      $events = array();

      if (!isset(self::$statements['event']))
      {
        $sql  = 'SELECT
                    event.id,
                    event.start_date,
                    event.end_date,
                    event.actor_id,
                    event.type_id,
                    event.source_culture,
                    i18n.date,
                    i18n.culture';
        $sql .= ' FROM '.QubitEvent::TABLE_NAME.' event';
        $sql .= ' JOIN '.QubitEventI18n::TABLE_NAME.' i18n
                    ON event.id = i18n.id';
        $sql .= ' WHERE event.object_id = ?';

        self::$statements['event'] = self::$conn->prepare($sql);
      }

      self::$statements['event']->execute(array($this->__get('id')));

      foreach (self::$statements['event']->fetchAll() as $item)
      {
        if (!isset($events[$item['id']]))
        {
          $event = new stdClass;
          $event->id = $item['id'];
          $event->start_date = $item['start_date'];
          $event->end_date = $item['end_date'];
          $event->actor_id = $item['actor_id'];
          $event->type_id = $item['type_id'];
          $event->source_culture = $item['source_culture'];

          $events[$item['id']] = $event;
        }

        $events[$item['id']]->dates[$item['culture']] = $item['date'];
      }

      $this->events = $events;
    }

    return $this->events;
  }

  public function getActors($options = array())
  {
    $actors = array();

    if (!isset(self::$statements['actor']))
    {
      $sql  = 'SELECT
                  actor.id,
                  actor.entity_type_id,
                  slug.slug';
      $sql .= ' FROM '.QubitActor::TABLE_NAME.' actor';
      $sql .= ' JOIN '.QubitSlug::TABLE_NAME.' slug
                  ON actor.id = slug.object_id';
      $sql .= ' WHERE actor.id = ?';

      self::$statements['actor'] = self::$conn->prepare($sql);
    }

    if (!empty($this->events))
    {
      foreach ($this->events as $item)
      {
        if (isset($item->actor_id))
        {
          // Filter by type
          if (isset($options['typeId']) && $options['typeId'] != $item->type_id)
          {
            continue;
          }

          self::$statements['actor']->execute(array($item->actor_id));

          if ($actor = self::$statements['actor']->fetch(PDO::FETCH_OBJ))
          {
            $actors[] = $actor;
          }
        }
      }
    }

    return $actors;
  }

  public function getNameAccessPoints()
  {
    $names = array();

    // Subject relations
    if (!isset(self::$statements['actorRelation']))
    {
      $sql  = 'SELECT actor.id';
      $sql .= ' FROM '.QubitActor::TABLE_NAME.' actor';
      $sql .= ' JOIN '.QubitRelation::TABLE_NAME.' relation
                  ON actor.id = relation.object_id';
      $sql .= ' WHERE relation.subject_id = :resourceId
                  AND relation.type_id = :typeId';

      self::$statements['actorRelation'] = self::$conn->prepare($sql);
    }

    self::$statements['actorRelation']->execute(array(
      ':resourceId' => $this->__get('id'),
      ':typeId' => QubitTerm::NAME_ACCESS_POINT_ID));

    foreach (self::$statements['actorRelation']->fetchAll(PDO::FETCH_OBJ) as $item)
    {
      $names[$item->id] = $item;
    }

    // Add actors in related, non-creation events
    foreach ($this->events as $event)
    {
      if (isset($event->actor_id) && $event->type_id != QubitTerm::CREATION_ID)
      {
        $actor = new stdClass;
        $actor->id = $event->actor_id;
        $names[$actor->id] = $actor;
      }
    }

    return $names;
  }

  public function getNotesByType($typeId)
  {
    $sql = 'SELECT
              id, source_culture
              FROM '.QubitNote::TABLE_NAME.
              ' WHERE object_id = ? AND type_id = ?';

    return QubitPdo::fetchAll($sql, array($this->__get('id'), $typeId));
  }

  public function getTermIdByNameAndTaxonomy($name, $taxonomyId, $culture = 'en')
  {
    $sql = 'SELECT t.id
              FROM term t
              LEFT JOIN term_i18n ti
              ON t.id=ti.id
              WHERE t.taxonomy_id=? AND ti.name=? AND ti.culture=?';

    return QubitPdo::fetchColumn($sql, array($taxonomyId, $name, $culture));
  }

  public function getThumbnailPath()
  {
    if (!$this->__isset('digital_object_id'))
    {
      return;
    }

    $criteria = new Criteria;
    $criteria->add(QubitDigitalObject::PARENT_ID, $this->__get('digital_object_id'));
    $criteria->add(QubitDigitalObject::USAGE_ID, QubitTerm::THUMBNAIL_ID);

    if (null !== $thumbnail = QubitDigitalObject::getOne($criteria))
    {
      return $thumbnail->getFullPath();
    }
  }

  public function getDigitalObjectAltText()
  {
    if (!$this->__isset('digital_object_id'))
    {
      return;
    }

    $criteria = new Criteria;
    $criteria->add(QubitDigitalObject::PARENT_ID, $this->__get('digital_object_id'));

    if (null !== $do = QubitDigitalObject::getOne($criteria))
    {
      return $do->getDigitalObjectAltText();
    }
  }

  public function getRights()
  {
    if (!isset(self::$statements['rights']))
    {
      $sql  = 'SELECT
                  rights.*, rightsi18n.*';
      $sql .= ' FROM '.QubitRights::TABLE_NAME.' rights';
      $sql .= ' JOIN '.QubitRightsI18n::TABLE_NAME.' rightsi18n
                  ON rights.id = rightsi18n.id';
      $sql .= ' JOIN '.QubitRelation::TABLE_NAME.' rel
                  ON rights.id = rel.object_id';
      $sql .= ' WHERE rel.subject_id = ?';
      $sql .= ' AND rel.type_id = '.QubitTerm::RIGHT_ID;

      self::$statements['rights'] = self::$conn->prepare($sql);
    }

    self::$statements['rights']->execute(array(
      $this->__get('id')));

    return self::$statements['rights']->fetchAll(PDO::FETCH_CLASS);
  }

  public function getGrantedRights()
  {
    if (!isset(self::$statements['grantedRights']))
    {
      $sql  = 'SELECT
                  gr.*';
      $sql .= ' FROM '.QubitGrantedRight::TABLE_NAME.' gr';
      $sql .= ' JOIN '.QubitRelation::TABLE_NAME.' rel
                  ON gr.rights_id = rel.object_id';
      $sql .= ' WHERE rel.subject_id = ?';
      $sql .= ' AND rel.type_id = '.QubitTerm::RIGHT_ID;

      self::$statements['grantedRights'] = self::$conn->prepare($sql);
    }

    self::$statements['grantedRights']->execute(array($this->__get('id')));

    return self::$statements['grantedRights']->fetchAll(PDO::FETCH_CLASS);
  }

  /**
   * Get text transcript, if one exists
   */
  public function getTranscript()
  {
    if (!$this->__isset('digital_object_id'))
    {
      return false;
    }

    if (!isset(self::$statements['transcript']))
    {
      $sql  = 'SELECT i18n.value
        FROM '.QubitProperty::TABLE_NAME.' property
        JOIN '.QubitPropertyI18n::TABLE_NAME.' i18n
          ON property.id = i18n.id
        WHERE property.name = "transcript"
          AND property.source_culture = i18n.culture
          AND property.object_id = ?';

      self::$statements['transcript'] = self::$conn->prepare($sql);
    }

    self::$statements['transcript']->execute(array($this->__get('digital_object_id')));

    return self::$statements['transcript']->fetchColumn();
  }

  /**
   * Get finding aid text transcript, if one exists
   */
  public function getFindingAidTranscript()
  {
    if (!isset(self::$statements['findingAidTranscript']))
    {
      $sql  = 'SELECT i18n.value
        FROM '.QubitProperty::TABLE_NAME.' property
        JOIN '.QubitPropertyI18n::TABLE_NAME.' i18n
          ON property.id = i18n.id
        WHERE property.name = "findingAidTranscript"
          AND property.source_culture = i18n.culture
          AND property.object_id = ?';

      self::$statements['findingAidTranscript'] = self::$conn->prepare($sql);
    }

    self::$statements['findingAidTranscript']->execute(array($this->__get('id')));

    return self::$statements['findingAidTranscript']->fetchColumn();
  }

  /**
   * Get finding aid status
   */
  public function getFindingAidStatus()
  {
    if (!isset(self::$statements['findingAidStatus']))
    {
      $sql  = 'SELECT i18n.value
        FROM '.QubitProperty::TABLE_NAME.' property
        JOIN '.QubitPropertyI18n::TABLE_NAME.' i18n
          ON property.id = i18n.id
        WHERE property.name = "findingAidStatus"
          AND property.source_culture = i18n.culture
          AND property.object_id = ?';

      self::$statements['findingAidStatus'] = self::$conn->prepare($sql);
    }

    self::$statements['findingAidStatus']->execute(array($this->__get('id')));

    return self::$statements['findingAidStatus']->fetchColumn();
  }

  protected function getAlternativeIdentifiers()
  {
    // Find langs and scripts
    if (!isset(self::$statements['alternativeIdentifiers']))
    {
      $sql  = 'SELECT
                  node.name,
                  i18n.value';
      $sql .= ' FROM '.QubitProperty::TABLE_NAME.' node';
      $sql .= ' JOIN '.QubitPropertyI18n::TABLE_NAME.' i18n
                  ON node.id = i18n.id';
      $sql .= ' WHERE node.source_culture = i18n.culture
                  AND node.object_id = ?
                  AND node.scope = ?';

      self::$statements['alternativeIdentifiers'] = self::$conn->prepare($sql);
    }

    self::$statements['alternativeIdentifiers']->execute(array(
      $this->__get('id'),
      'alternativeIdentifiers'));

    $alternativeIdentifiers = array();
    foreach (self::$statements['alternativeIdentifiers']->fetchAll() as $item)
    {
      $tmp = array();

      $tmp['label'] = $item['name'];
      $tmp['identifier'] = $item['value'];

      $alternativeIdentifiers[] = $tmp;
    }

    return $alternativeIdentifiers;
  }

  protected function getProperty($name)
  {
    $sql  = 'SELECT
                prop.id, prop.source_culture';
    $sql .= ' FROM '.QubitProperty::TABLE_NAME.' prop';
    $sql .= ' WHERE prop.object_id = ?
                AND prop.name = ?';

    self::$statements['property'] = self::$conn->prepare($sql);
    self::$statements['property']->execute(array($this->__get('id'), $name));

    return self::$statements['property']->fetch(PDO::FETCH_OBJ);
  }

  protected function getAips()
  {
    $sql  = 'SELECT
                aip.id';
    $sql .= ' FROM '.QubitAip::TABLE_NAME.' aip';
    $sql .= ' JOIN '.QubitRelation::TABLE_NAME.' relation
                ON aip.id = relation.subject_id';
    $sql .= ' WHERE relation.object_id = ?
                AND relation.type_id = ?';

    self::$statements['aips'] = self::$conn->prepare($sql);
    self::$statements['aips']->execute(array($this->__get('id'), QubitTerm::AIP_RELATION_ID));

    return self::$statements['aips']->fetchAll(PDO::FETCH_OBJ);
  }

  protected function checkHighlight()
  {
    $sql = 'SELECT id FROM highlight WHERE id = ' . $this->id;

    if (self::$conn->query($sql)->rowCount() == 0)
    {
      return FALSE;
    }
    else
    {
      return TRUE;
    }
  }

  protected function checkDigitalized()
  {
    $sql = 'SELECT id FROM digitalized WHERE id = '.$this->id;

    if (self::$conn->query($sql)->rowCount() == 0)
    {
      return false;
    }
    else
    {
      return true;
    }
  }

  protected function getPhysicalObjects()
  {
    $sql  = 'SELECT
                phys.id,
                phys.source_culture';
    $sql .= ' FROM '.QubitPhysicalObject::TABLE_NAME.' phys';
    $sql .= ' JOIN '.QubitRelation::TABLE_NAME.' relation
                ON phys.id = relation.subject_id';
    $sql .= ' WHERE relation.object_id = ?
                AND relation.type_id = ?';

    self::$statements['physicalObjects'] = self::$conn->prepare($sql);
    self::$statements['physicalObjects']->execute(array($this->__get('id'), QubitTerm::HAS_PHYSICAL_OBJECT_ID));

    return self::$statements['physicalObjects']->fetchAll(PDO::FETCH_OBJ);
  }

  private function getBasisRights()
  {
    $basisRights = array();

    foreach ($this->getRights() as $right)
    {
      $basisRight = array();

      $basisRight['startDate'] = arElasticSearchPluginUtil::normalizeDateWithoutMonthOrDay($right->start_date);
      $basisRight['endDate'] = arElasticSearchPluginUtil::normalizeDateWithoutMonthOrDay($right->end_date, true);
      $basisRight['rightsNote'] = $right->rights_note;
      $basisRight['licenseTerms'] = $right->license_terms;

      if ($right->rights_holder_id)
      {
        $basisRight['rightsHolder'] = QubitActor::getById($right->rights_holder_id)->getAuthorizedFormOfName();
      }

      if ($right->basis_id)
      {
        $basisRight['basis'] = QubitTerm::getById($right->basis_id)->getName();
      }

      if ($right->copyright_status_id)
      {
        $basisRight['copyrightStatus'] = QubitTerm::getById($right->copyright_status_id)->getName();
      }

      $basisRights[] = $basisRight;
    }

    return $basisRights;
  }

  private function getActRights()
  {
    $actRights = array();
    foreach ($this->getGrantedRights() as $grantedRight)
    {
      $actRight = array();

      if ($grantedRight->act_id)
      {
        $actRight['act'] = QubitTerm::getById($grantedRight->act_id)->getName();
      }

      $actRight['restriction'] = QubitGrantedRight::getRestrictionString($grantedRight->restriction);
      $actRight['startDate'] = arElasticSearchPluginUtil::normalizeDateWithoutMonthOrDay($grantedRight->start_date);
      $actRight['endDate'] = arElasticSearchPluginUtil::normalizeDateWithoutMonthOrDay($grantedRight->end_date, true);

      $actRights[] = $actRight;
    }

    return $actRights;
  }

  public function serialize()
  {
    $serialized = array();

    // Add default null values to allow document updates using partial data.
    // To remove fields from the document is required the use of scripts, which
    // requires global configuration changes or deployments headaches. If there
    // is not a default value set in the mapping configuration, null values work
    // the same as missing fields in almost every case and allow us to 'remove'
    // fields without using scripts in partial updates.
    $serialized['findingAid'] = array(
      'transcript' => null,
      'status' => null
    );

    $update_time = 20;
    $serialized['id'] = $this->id;
    $serialized['slug'] = $this->slug;
    $serialized['parentId'] = $this->parent_id;
    $serialized['identifier'] = $this->identifier;
    $serialized['referenceCode'] = $this->getReferenceCode();
    $serialized['referenceCodeWithoutCountryAndRepo'] = $this->getReferenceCode(false);
    $serialized['levelOfDescriptionId'] = $this->level_of_description_id;
    $serialized['publicationStatusId'] = $this->publication_status_id;
    $serialized['digitalIdentifier'] = $this->digital_identifier;
    $serialized['elasticUpdate'] = arElasticSearchPluginUtil::convertDate($update_time);

    // Alternative identifiers
    $alternativeIdentifiers = $this->getAlternativeIdentifiers();
    if (!empty($alternativeIdentifiers))
    {
      $serialized['alternativeIdentifiers'] = $alternativeIdentifiers;
    }

    // NB: this will include the ROOT_ID
    $serialized['ancestors'] = array_column($this->getAncestors(), 'id');

    // NB: this should be an ordered array
    foreach ($this->getChildren() as $child)
    {
      $serialized['children'][] = $child->id;
    }

    // Copyright status
    $statusId = null;
    foreach ($this->getRights() as $item)
    {
      if (isset($item->copyright_status_id))
      {
        $statusId = $item->copyright_status_id;
        break;
      }
    }
    if (null !== $statusId)
    {
      $serialized['copyrightStatusId'] = $statusId;
    }

    // Make sure that media_type_id gets a value in case that one was not
    // assigned, which seems to be a possibility when using the offline usage.
    if (null === $this->media_type_id && $this->usage_id == QubitTerm::OFFLINE_ID)
    {
      $this->media_type_id = QubitTerm::OTHER_ID;
    }

    // Media
    if ($this->media_type_id)
    {
      $serialized['digitalObject']['mediaTypeId'] = $this->media_type_id;
      $serialized['digitalObject']['usageId'] = $this->usage_id;
      $serialized['digitalObject']['filename'] = $this->filename;
      $serialized['digitalObject']['thumbnailPath'] = $this->getThumbnailPath();
      $serialized['digitalObject']['digitalObjectAltText'] = $this->getDigitalObjectAltText();

      $serialized['hasDigitalObject'] = true;
    }
    else
    {
      $serialized['hasDigitalObject'] = false;
    }

    if ($serialized['hasDigitalObject'] == false)
    {
      $serialized['hasDigitalObject'] = $this->checkDigitalized();
    }

    // Dates
    foreach ($this->events as $event)
    {
      $serialized['dates'][] = arElasticSearchEvent::serialize($event);

      // The dates indexed above are nested objects and that complicates sorting.
      // Additionally, we only show the first populated dates on the search
      // results. Indexing the first populated dates on different fields makes
      // sorting easier and more intuitive.
      if (isset($serialized['startDateSort']) || isset($serialized['endDateSort']))
      {
        continue;
      }

      if (!empty($event->start_date))
      {
        $serialized['startDateSort'] = arElasticSearchPluginUtil::normalizeDateWithoutMonthOrDay($event->start_date);
      }

      if (!empty($event->end_date))
      {
        $serialized['endDateSort'] = arElasticSearchPluginUtil::normalizeDateWithoutMonthOrDay($event->end_date, true);
      }
    }

    // Transcript
    if (false !== $transcript = $this->getTranscript())
    {
      $serialized['transcript'] = $transcript;
    }

    // Finding aid transcript
    if (false !== $findingAidTranscript = $this->getFindingAidTranscript())
    {
      $serialized['findingAid']['transcript'] = $findingAidTranscript;
    }

    // Finding aid status
    if (false !== $findingAidStatus = $this->getFindingAidStatus())
    {
      $serialized['findingAid']['status'] = (integer)$findingAidStatus;
    }

    // Repository
    if (null !== $repository = $this->getRepository())
    {
      $serialized['repository'] = arElasticSearchRepository::serialize($repository);
    }

    // Related terms
    $relatedTerms = arElasticSearchModelBase::getRelatedTerms(
      $this->id,
      array(
        QubitTaxonomy::MATERIAL_TYPE_ID,
        QubitTaxonomy::PLACE_ID,
        QubitTaxonomy::SUBJECT_ID,
        QubitTaxonomy::GENRE_ID
      )
    );

    // Material types
    if (isset($relatedTerms[QubitTaxonomy::MATERIAL_TYPE_ID]))
    {
      $serialized['materialTypeId'] = $relatedTerms[QubitTaxonomy::MATERIAL_TYPE_ID];
    }

    // Places
    if (isset($relatedTerms[QubitTaxonomy::PLACE_ID]))
    {
      $serialized['directPlaces'] = $relatedTerms[QubitTaxonomy::PLACE_ID];
      $extendedPlaceIds = arElasticSearchModelBase::extendRelatedTerms(
        $relatedTerms[QubitTaxonomy::PLACE_ID]
      );

      foreach ($extendedPlaceIds as $id)
      {
        $node = new arElasticSearchTermPdo($id);
        $serialized['places'][] = $node->serialize();
      }
    }

    // Subjects
    if (isset($relatedTerms[QubitTaxonomy::SUBJECT_ID]))
    {
      //$serialized['directSubjects'] = $relatedTerms[QubitTaxonomy::SUBJECT_ID];
      $extendedSubjectIds = arElasticSearchModelBase::extendRelatedTerms(
        $relatedTerms[QubitTaxonomy::SUBJECT_ID]
      );

      foreach ($extendedSubjectIds as $id)
      {
        $node = new arElasticSearchTermPdo($id);
        $serialized['subjects'][] = $node->serialize();
      }
    }

    // Genres
    if (isset($relatedTerms[QubitTaxonomy::GENRE_ID]))
    {
      $serialized['directGenres'] = $relatedTerms[QubitTaxonomy::GENRE_ID];
      $extendedGenreIds = arElasticSearchModelBase::extendRelatedTerms(
        $relatedTerms[QubitTaxonomy::GENRE_ID]
      );

      foreach ($extendedGenreIds as $id)
      {
        $node = new arElasticSearchTermPdo($id);
        $serialized['genres'][] = $node->serialize();
      }
    }

    // Name access points
    foreach ($this->getNameAccessPoints() as $item)
    {
      $node = new arElasticSearchActorPdo($item->id);

      $names = array(
        'id' => $node->id,
        'i18n' => arElasticSearchModelBase::serializeI18ns(
          $node->id,
          array('QubitActor'),
          array('fields' => array('authorized_form_of_name'))
        )
      );

      // Add other names, parallel names, and standardized names
      $names += $node->serializeAltNames();

      $serialized['names'][] = $names;
    }

    // Creators
    foreach ($this->creators as $item)
    {
      $node = new arElasticSearchActorPdo($item->id);
      $serialized['creators'][] = $node->serialize();
    }

    // Inherited creators
    foreach ($this->inheritedCreators as $item)
    {
      $node = new arElasticSearchActorPdo($item->id);
      $serialized['inheritedCreators'][] = $node->serialize();
    }

    // Physical objects
    foreach ($this->getPhysicalObjects() as $item)
    {
      $node = new arElasticSearchPhysicalObjectPdo($item->id);
      $serialized['physicalObjects'][] = $node->serialize();
    }

    // Notes
    foreach ($this->getNotesByType(QubitTerm::GENERAL_NOTE_ID) as $item)
    {
      $serialized['generalNotes'][] = arElasticSearchNote::serialize($item);
    }

    // PREMIS data
    if (null !== $premisData = arElasticSearchPluginUtil::getPremisData($this->id, self::$conn))
    {
      $serialized['metsData'] = $premisData;
    }

    if (null !== $termId = $this->getTermIdByNameAndTaxonomy('Alpha-numeric designations', QubitTaxonomy::RAD_NOTE_ID))
    {
      foreach ($this->getNotesByType($termId) as $item)
      {
        $serialized['alphaNumericNotes'][] = arElasticSearchNote::serialize($item);
      }
    }

    if (null !== $termId = $this->getTermIdByNameAndTaxonomy('Conservation', QubitTaxonomy::RAD_NOTE_ID))
    {
      foreach ($this->getNotesByType($termId) as $item)
      {
        $serialized['conservationNotes'][] = arElasticSearchNote::serialize($item);
      }
    }

    if (null !== $termId = $this->getTermIdByNameAndTaxonomy('Physical description', QubitTaxonomy::RAD_NOTE_ID))
    {
      foreach ($this->getNotesByType($termId) as $item)
      {
        $serialized['physicalDescriptionNotes'][] = arElasticSearchNote::serialize($item);
      }
    }

    if (null !== $termId = $this->getTermIdByNameAndTaxonomy('Continuation of title', QubitTaxonomy::RAD_TITLE_NOTE_ID))
    {
      foreach ($this->getNotesByType($termId) as $item)
      {
        $serialized['continuationOfTitleNotes'][] = arElasticSearchNote::serialize($item);
      }
    }

    if (null !== $termId = $this->getTermIdByNameAndTaxonomy("Archivist's note", QubitTaxonomy::NOTE_TYPE_ID))
    {
      foreach ($this->getNotesByType($termId) as $item)
      {
        $serialized['archivistsNotes'][] = arElasticSearchNote::serialize($item);
      }
    }

    if (false !== $item = $this->getProperty('titleStatementOfResponsibility'))
    {
      $serialized['titleStatementOfResponsibility'] = arElasticSearchProperty::serialize($item);
    }

    // Aips
    foreach ($this->getAips() as $item)
    {
      $node = new arElasticSearchAipPdo($item->id);
      $serialized['aip'][] = $node->serialize();
    }

    $serialized['actRights'] = $this->getActRights();
    $serialized['basisRights'] = $this->getBasisRights();

    $serialized['createdAt'] = arElasticSearchPluginUtil::convertDate($this->created_at);
    $serialized['updatedAt'] = arElasticSearchPluginUtil::convertDate($this->updated_at);

    $serialized['sourceCulture'] = $this->source_culture;
    $serialized['i18n'] = arElasticSearchModelBase::serializeI18ns($this->id, array('QubitInformationObject'));

    // Add "Part of" information if this isn't a top level description
    if (count($this->ancestors) > 1)
    {
      $collectionRootId = $this->ancestors[1]['id'];
      $rootSlug = QubitPdo::fetchColumn('SELECT slug FROM slug WHERE object_id=?', array($collectionRootId));

      if (!$rootSlug)
      {
        throw new sfException("No slug found for information object $collectionRootId");
      }

      $rootSourceCulture = QubitPdo::fetchColumn('SELECT source_culture FROM information_object WHERE id=?',
                                                 array($collectionRootId));
      if (!$rootSourceCulture)
      {
        throw new sfException("No source culture found for information object $collectionRootId");
      }

      $i18nFields = arElasticSearchModelBase::serializeI18ns(
        $collectionRootId,
        array('QubitInformationObject'),
        array('fields' => array('title'))
      );

      $serialized['highlight'] = $this->checkHighlight();
      $serialized['partOf']['id'] = $collectionRootId;
      $serialized['partOf']['sourceCulture'] = $rootSourceCulture;
      $serialized['partOf']['slug'] = $rootSlug;
      $serialized['partOf']['i18n'] = $i18nFields;

      foreach (($this->getAncestors()) as $item)
      {
        $counter = 0;
        $length = sizeof($serialized['ancestors']);
        while ($counter < $length){
          $collectionRootId = $serialized['ancestors'][$counter];
          $rootSlug = QubitPdo::fetchColumn('SELECT slug FROM slug WHERE object_id=?', array($collectionRootId));
          $rootLevelOfDescriptionId = QubitPdo::fetchColumn('SELECT level_of_description_id FROM information_object WHERE id=?', array($collectionRootId));

          $rootSourceCulture = QubitPdo::fetchColumn( 'SELECT source_culture FROM information_object WHERE id=?', array($collectionRootId));

          $i18nFields = arElasticSearchModelBase::serializeI18ns(
            $collectionRootId,
            array('QubitInformationObject'),
            array('fields' => array('title'))
          );

          $serialized['ancestorsInfo'][$counter]['id'] = $collectionRootId;
          $serialized['ancestorsInfo'][$counter]['sourceCulture'] = $rootSourceCulture;
          $serialized['ancestorsInfo'][$counter]['slug'] = $rootSlug;
          $serialized['ancestorsInfo'][$counter]['i18n'] = $i18nFields;
          $serialized['ancestorsInfo'][$counter]['level_of_description_id'] = $rootLevelOfDescriptionId;

          $counter++;
        }
      }

      $serialized['digitalizedRight'] = $serialized['hasDigitalObject'] && QubitInformationObject::getById($this->id)->validCopyright();
    }
    self::sortFields($serialized);
    return $serialized;
  }

  public static function bulkGetDateMap($ids)
  {
    if (empty($ids))
    {
      return [];
    }

    $sql = 'SELECT event.id, event.object_id AS object_id
            FROM ' . QubitEvent::TABLE_NAME . ' event
            JOIN ' . QubitEventI18n::TABLE_NAME . ' i18n ON event.id = i18n.id
            WHERE event.object_id IN (' . implode(',', $ids) . ')';

    $stmt = self::$conn->prepare($sql);
    $stmt->execute();

    $dateMap = [];

    foreach ($stmt->fetchAll(PDO::FETCH_OBJ) as $item)
    {
      if (empty($dateMap[$item->object_id]))
      {
        $dateMap[$item->object_id] = [];
      }
      $dateMap[$item->object_id][] = $item->id;
    }
    return $dateMap;
  }

  protected static function bulkGetRelatedTermsOld($ids, $typeId)
  {
    $sql  = 'SELECT DISTINCT term.id, otr.object_id';
    $sql .= ' FROM ' . QubitObjectTermRelation::TABLE_NAME . ' otr';
    $sql .= ' JOIN ' . QubitTerm::TABLE_NAME . ' current
                ON otr.term_id = current.id';
    $sql .= ' JOIN ' . QubitTerm::TABLE_NAME . ' term
                ON term.lft <= current.lft AND term.rgt >= current.rgt';
    $sql .= ' WHERE otr.object_id IN (' . implode(',', $ids) . ')
               AND term.taxonomy_id = ?';

    $stmt = self::$conn->prepare($sql);
    $stmt->execute([$typeId]);
    $ret = [];

    foreach ($stmt->fetchAll(PDO::FETCH_OBJ) as $item)
    {
      if (empty($ret[$item->object_id]))
      {
        $ret[$item->object_id] = [];
      }

      $ret[$item->object_id][] = $item->id;
    }
    foreach ($ret as $k => $v) {
      sort($ret[$k]);
    }
    ksort($ret);

    return $ret;
  }
  protected static function bulkGetRelatedTerms($ids, $typeId)
  {
    $sql  = 'SELECT DISTINCT current.id, current.lft, current.rgt';
    $sql .= ' FROM ' . QubitObjectTermRelation::TABLE_NAME . ' otr';
    $sql .= ' JOIN ' . QubitTerm::TABLE_NAME . ' current
                ON otr.term_id = current.id';
    $sql .= ' WHERE otr.object_id  = ?
               AND current.taxonomy_id = ?';
    $stmt = self::$conn->prepare($sql);

    $sqlTerms = 'SELECT term.id from ' . QubitTerm::TABLE_NAME . ' term where term.lft <= ? AND term.rgt >= ? AND term.taxonomy_id = ?';
    $stmtTerms = self::$conn->prepare($sqlTerms);

    $ret = [];
    foreach ($ids as $id) {
      $stmt->execute([$id, $typeId]);
      $result = $stmt->fetchAll(PDO::FETCH_OBJ);
      foreach ($result as $item)
      {
        $addTerms = [];
        if (!empty(self::$cachedTerms[$id])) {
          $addTerms = self::$cachedTerms[$id];
        }
        else {
          $stmtTerms->execute([$item->lft, $item->rgt, $typeId]);
          $resultTerms = $stmtTerms->fetchAll(PDO::FETCH_OBJ);
          foreach ($resultTerms as $term) {
            $addTerms[] = $term->id;
          }
          self::$cachedTerms[$id] = $addTerms;
        }

        if (empty($ret[$id]))
        {
          $ret[$id] = [];
        }

        if (!in_array($item->id, $ret[$id])) {
          $ret[$id][] = $item->id;
        }
        foreach ($addTerms as $term) {
          if (!in_array($term, $ret[$id])) {
            $ret[$id][] = $term;
          }
        }
      }
    }

    foreach ($ret as $k => $v) {
      sort($ret[$k]);
    }
    ksort($ret);
    return $ret;
  }

  protected static function bulkGetDirectlyRelatedTerms($ids, $typeId)
  {
    $sql  = 'SELECT
               DISTINCT current.id,
                otr.object_id';
    $sql .= ' FROM '.QubitObjectTermRelation::TABLE_NAME.' otr';
    $sql .= ' JOIN '.QubitTerm::TABLE_NAME.' current
                ON otr.term_id = current.id';
    $sql .= ' WHERE otr.object_id IN ('.implode(',', $ids).')
                AND current.taxonomy_id = ?';

    $stmt = self::$conn->prepare($sql);
    $stmt->execute([$typeId]);
    $ret = [];

    foreach ($stmt->fetchAll(PDO::FETCH_OBJ) as $item)
    {
      if (empty($ret[$item->object_id]))
      {
        $ret[$item->object_id] = [];
      }
      $ret[$item->object_id][] = $item->id;
    }

    return $ret;
  }

  protected static function bulkGetAncestorsMap($ids, $depth = 0)
  {
    self::log('Obteniendo mapa de ancestors, nivel '.$depth);

    if ($depth > 1000)
    {
      self::log('Límite de profundidad alcanzado');

      return [];
    }

    $sql = 'SELECT parent_id, id
            FROM '.QubitInformationObject::TABLE_NAME.'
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


  public static function bulkSerializeGetAncestors($id)
  {
    // echo "Llamando con ID $id; ".microtime(true)."\n";
    if (array_key_exists($id, self::$ancestorMap))
    {
      return self::$ancestorMap[$id];
    }

    if (!empty(self::$idParentMap[$id]))
    {
      self::$ancestorMap[$id] = array_merge(self::bulkSerializeGetAncestors(self::$idParentMap[$id]), [self::$idParentMap[$id]]);
    }
    else
    {
      self::$ancestorMap[$id] = [];
    }

    return self::$ancestorMap[$id];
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

  private static function bulkSerializeGetDescendants($id)
  {
    if (!empty(self::$childrenMap[$id]))
    {
      return self::$childrenMap[$id];
    }

    $children = self::$parentMap[$id];

    if (!$children)
    {
      $children = [];
    }

    $subchildren = [];

    foreach ($children as $child)
    {
      $subchildren = array_merge($subchildren, self::bulkSerializeGetDescendants($child));
    }

    self::$childrenMap[$id] = array_merge($children, $subchildren);

    if (!(count(self::$childrenMap) % 1000))
    {
      self::log(count(self::$childrenMap));
    }

    return self::$childrenMap[$id];
  }

  public static function bulkGetActorMap($eventMap, $options = [])
  {
    $actorMap = [];

    if (!empty($eventMap))
    {
      foreach ($eventMap as $objectId => $events)
      {
        foreach ($events as $event)
        {
          if (!empty($event['actorId']))
          {
            if (!empty($options['typeId']) && $options['typeId'] != $event['typeId'])
            {
              continue;
            }

            $actorMap[$objectId][] = $event['actorId'];
          }
        }
      }
    }

    $actorIds = call_user_func_array('array_merge', $actorMap);

    if (empty($actorIds))
    {
      return [];
    }

    $sql  = 'SELECT
                actor.id,
                actor.entity_type_id,
                slug.slug';
    $sql .= ' FROM '.QubitActor::TABLE_NAME.' actor';
    $sql .= ' JOIN '.QubitSlug::TABLE_NAME.' slug
                ON actor.id = slug.object_id';
    $sql .= ' WHERE actor.id IN ('.implode(',', $actorIds).')';

    $stmt = self::$conn->prepare($sql);
    $stmt->execute();

    $actorSerials = [];

    foreach ($stmt->fetchAll(PDO::FETCH_OBJ) as $actor)
    {
      $actorSerials[$actor->id] = $actor;
    }

    $ret = [];

    foreach ($actorMap as $objectId => $thisActorIds)
    {
      $ret[$objectId] = $thisActorIds;
    }

    return $ret;
  }

  public static function bulkGetNameAccessPointMap($ids)
  {
    if (empty($ids)) return [];

    $sql  = 'SELECT actor.id, relation.subject_id';
    $sql .= ' FROM ' . QubitActor::TABLE_NAME . ' actor';
    $sql .= ' JOIN ' . QubitRelation::TABLE_NAME . ' relation
                ON actor.id = relation.object_id';
    $sql .= ' WHERE relation.subject_id IN (' . implode(',', $ids) . ')
                AND relation.type_id = :typeId';

    $stmt = self::$conn->prepare($sql);

    $stmt->execute([
      ':typeId' => QubitTerm::NAME_ACCESS_POINT_ID
    ]);

    $map = [];

    foreach ($stmt->fetchAll(PDO::FETCH_OBJ) as $item)
    {
      $map[$item->subject_id][] = $item->id;
    }

    foreach (self::bulkGetActorMap(self::$dateCache) as $objectId => $actors)
    {
      $map[$objectId] = $actors;
    }

    return $map;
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
    else
    {
      self::$parentMap = [];
      self::$childrenMap = [];
      self::$ancestorMap = [];
      self::$idParentMap = [];
      self::$dateCache = [];
    }

    $serials = [];
    $objects = [];

    self::log('Obteniendo InformationObjects (número de IDs: ' . count($objectIds) . ')');

    /* InformationObjects */
    $sql = 'SELECT node.*, object.created_at, object.updated_at, slug.slug,
              pubstat.status_id as publication_status_id,
              do.id as digital_object_id,
              do.media_type_id as media_type_id,
              do.path as path,
              do.usage_id,
              do.name as filename,
              highlight.id AS highlight,
              dig.id AS digitalized
           FROM ' . QubitInformationObject::TABLE_NAME . ' node
           LEFT JOIN digitalized dig ON dig.id = node.id
           LEFT JOIN highlight ON highlight.id = node.id
           LEFT JOIN ' . QubitObject::TABLE_NAME . ' object ON node.id = object.id
           LEFT JOIN ' . QubitSlug::TABLE_NAME . ' slug ON slug.object_id = object.id
           JOIN ' . QubitStatus::TABLE_NAME . ' pubstat ON node.id = pubstat.object_id
           LEFT JOIN ' . QubitDigitalObject::TABLE_NAME . ' do ON node.id = do.object_id
           WHERE node.id IN (' . implode(',', $objectIds) . ')';

    $stmt = self::$conn->prepare($sql);
    $stmt->execute();


//    $result = $stmt->fetchAll(PDO::FETCH_OBJ); 
    $recordCount = 0;
    $iniTime = microtime(true);
    while ($object = $stmt->fetch(PDO::FETCH_OBJ))
    {
      $update_time = 20;
      $object->id = intval($object->id);
      $objects[$object->id] = $object;
      $serials[$object->id] = [
        'findingAid' => array(
          'transcript' => null,
          'status' => null
        ),
        'id' => $object->id,
        'slug' => $object->slug,
        'parentId' => $object->parent_id,
        'identifier' => $object->identifier,
        'levelOfDescriptionId' => $object->level_of_description_id,
        'createdAt' => arElasticSearchPluginUtil::convertDate($object->created_at),
        'updatedAt' => arElasticSearchPluginUtil::convertDate($object->updated_at),
        'sourceCulture' => $object->source_culture,
        'publicationStatusId' => $object->publication_status_id,
        'highlight' => (bool) $object->highlight,
        'digitalIdentifier' => $object->digital_identifier,
        'elasticUpdate' => arElasticSearchPluginUtil::convertDate($update_time)
      ];
      if (++$recordCount % 10000 == 0) {
        $interval = intval(microtime(true) - $iniTime);
        //print "[$interval]Processing $recordCount record of " . count($objectIds) . "\n";
      }
      if ($recordCount == count($objectIds)) {
        $interval = intval(microtime(true) - $iniTime);
       // print "[$interval]Processing $recordCount record of " . count($objectIds) . "\n";
      }
    }

    /* Children */
    self::log('Creando mapa de padres');

    $sql = 'SELECT MIN(lft) AS min_lft, MAX(rgt) AS max_rgt
            FROM ' . QubitInformationObject::TABLE_NAME . '
            WHERE id IN (' . implode(',', $objectIds) . ')';

    $stmt = self::$conn->prepare($sql);
    $stmt->execute();

    $row = reset($stmt->fetchAll(PDO::FETCH_OBJ));
    $min_lft = $row->min_lft;
    $max_rgt = $row->max_rgt;
    $sql = 'SELECT id, parent_id FROM ' . QubitInformationObject::TABLE_NAME . '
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

    self::log('Obteniendo children');

    foreach ($serials as $serialId => &$serial)
    {
      $children = self::bulkSerializeGetDirectDescendants($serialId);

      if (!empty($children))
      {
        $serial['children'] = $children;
      }
    }

    self::log('Obteniendo AlternativeIdentifiers');

    /* AlternativeIdentifiers */
    $sql = 'SELECT node.name AS name,  i18n.value AS value, node.object_id as information_object_id
            FROM ' . QubitProperty::TABLE_NAME . ' node
            JOIN ' . QubitPropertyI18n::TABLE_NAME . ' i18n
            ON node.id = i18n.id
            WHERE node.source_culture = i18n.culture
            AND node.object_id IN (' . implode(',', $objectIds) . ')
            AND node.scope = "alternativeIdentifiers"';

    $stmt = self::$conn->prepare($sql);
    $stmt->execute();

    foreach ($stmt->fetchAll(PDO::FETCH_OBJ) as $item)
    {
      $altIdentifiers = &$serials[$item->information_object_id]['alternativeIdentifiers'];

      if (empty($altIdentifiers))
      {
        $altIdentifiers = [];
      }
      $altIdentifiers[] = [
        'label' => $item->name,
        'identifier' => $item->value
      ];
    }

    /* Ancestors */
    self::log('Creando mapa de Ancestors');
    $time = microtime(true);

    /* No se puede usar "lft" y "rgt" para esto, ya que lo que necesitamos
     * son todos los padres de todos los objectIds, de forma recursiva, y no
     * todos los padres *y sus hermanos*. Por lo tanto, hacemos una query
     * por cada nivel.
     */
    $ancestorsMap = self::bulkGetAncestorsMap($objectIds);
    $ancestorIds = call_user_func_array('array_merge', $ancestorsMap);
    self::log('Fin mapa de ancestors');

    $collectionRootCache = [];
    foreach ($serials as $serialId => &$serial)
    {
      $serial['ancestors'] = $ancestorsMap[$serialId];

      $collectionRootId = $serial['ancestors'][1];
      if (!isset(self::$collectionRootCache[$collectionRootId])) {
        $rootSlug = QubitPdo::fetchColumn('SELECT slug FROM slug WHERE object_id=?', array($collectionRootId));

        $rootSourceCulture = QubitPdo::fetchColumn( 'SELECT source_culture FROM information_object WHERE id=?',
                                                    array($collectionRootId));
        $i18nFields = arElasticSearchModelBase::serializeI18ns(
          $collectionRootId,
          array('QubitInformationObject'),
          array('fields' => array('title'))
        );
        self::$collectionRootCache[$collectionRootId]['rootSlug'] = $rootSlug;
        self::$collectionRootCache[$collectionRootId]['rootSourceCulture'] = $rootSourceCulture;
        self::$collectionRootCache[$collectionRootId]['i18nFields'] = $i18nFields;
      }
      else {
        $rootSlug = self::$collectionRootCache[$collectionRootId]['rootSlug'];
        $rootSourceCulture = self::$collectionRootCache[$collectionRootId]['rootSourceCulture'];
        $i18nFields = self::$collectionRootCache[$collectionRootId]['i18nFields'];
      }


      $serial['partOf']['id'] = $collectionRootId;
      $serial['partOf']['sourceCulture'] = $rootSourceCulture;
      $serial['partOf']['slug'] = $rootSlug;
      $serial['partOf']['i18n'] = $i18nFields;
    }

    /*
    Creando el árbol del nivel de descripción. 
    */
    $initime = microtime(true);
    $serialCounter = 0;
    foreach ($serials as $serialId => &$serial)
    {
      $serialCounter++;
      $serial['ancestors'] = $ancestorsMap[$serialId];

      $counter = 0;
      $length = sizeof($serial['ancestors']);
      while ($counter < $length){
        $collectionRootId = $serial['ancestors'][$counter];
        if (!isset(self::$collectionRootIdCache[$collectionRootId])){
          $rootSlug = QubitPdo::fetchColumn('SELECT slug FROM slug WHERE object_id=?', array($collectionRootId));
          $rootLevelOfDescriptionId = QubitPdo::fetchColumn('SELECT level_of_description_id FROM information_object WHERE id=?', array($collectionRootId));
          $rootSourceCulture = QubitPdo::fetchColumn( 'SELECT source_culture FROM information_object WHERE id=?', array($collectionRootId));
          $i18nFields = arElasticSearchModelBase::serializeI18ns(
            $collectionRootId,
            array('QubitInformationObject'),
            array('fields' => array('title'))
          );
 
          self::$collectionRootIdCache[$collectionRootId]['rootSlug'] = $rootSlug;
          self::$collectionRootIdCache[$collectionRootId]['rootLevelOfDescriptionId'] = $rootLevelOfDescriptionId;
          self::$collectionRootIdCache[$collectionRootId]['rootSourceCulture'] = $rootSourceCulture;
          self::$collectionRootIdCache[$collectionRootId]['i18nFields'] = $i18nFields;
        }
        else {
          $rootSlug = self::$collectionRootIdCache[$collectionRootId]['rootSlug'];
          $rootLevelOfDescriptionId = self::$collectionRootIdCache[$collectionRootId]['rootLevelOfDescriptionId'];
          $rootSourceCulture = self::$collectionRootIdCache[$collectionRootId]['rootSourceCulture'];
          $i18nFields = self::$collectionRootIdCache[$collectionRootId]['i18nFields'];
        }


        $serial['ancestorsInfo'][$counter]['id'] = $collectionRootId;
        $serial['ancestorsInfo'][$counter]['sourceCulture'] = $rootSourceCulture;
        $serial['ancestorsInfo'][$counter]['slug'] = $rootSlug;
        $serial['ancestorsInfo'][$counter]['i18n'] = $i18nFields;
        $serial['ancestorsInfo'][$counter]['level_of_description_id'] = $rootLevelOfDescriptionId;

        $counter++;
      }
    }
    $endtime = microtime(true);
    print 'Time in seconds: ' . ($endtime - $initime) . "\n";

    //self::log('Obteniendo identificadores de los ancestors');

    if (!empty($ancestorIds))
    {
      $ancestorIdentifierMap = [];
      $sql = 'SELECT identifier, id
              FROM ' . QubitInformationObject::TABLE_NAME . '
              WHERE id IN (' . implode(',', $ancestorIds) . ')';

      $stmt = self::$conn->prepare($sql);
      $stmt->execute();
      while ($item = $stmt->fetch(PDO::FETCH_OBJ))
      {
        $ancestorIdentifierMap[$item->id] = $item->identifier;
      }
    }
    else
    {
      self::log('ADVERTENCIA: no hay ancestors');
    }

    /* Repositories */
    self::log('Obteniendo Repositories');
    $repositoryMap = [];

    foreach ($objects as $object)
    {
      if (!empty($object->repository_id))
      {
        $repositoryMap[$object->id] = $object->repository_id;
      }
      else
      {
        foreach ($serials[$object->id]['ancestors'] as $ancestor)
        {
          if (!empty($ancestor->repository_id))
          {
            $repositoryMap[$object->id] = $ancestor->repository_id;
          }
        }
      }
    }

    $repositoryIds = array_filter(array_unique(array_values($repositoryMap)));
    $repositorySerials = arElasticSearchRepository::bulkSerialize($repositoryIds, $cache);

    foreach ($serials as $serialId => &$serial)
    {
      $serial['repository'] = $repositorySerials[$repositoryMap[$serialId]];
    }

    self::log('Obteniendo PrimaryContact de Repositories');
    $repositoryPrimaryContactMap = [];

    $sql = 'SELECT actor_id, id
            FROM ' . QubitContactInformation::TABLE_NAME . ' contact
            WHERE actor_id IN (' . implode(',', $repositoryIds) . ') AND contact.primary_contact = 1';

    $stmt = self::$conn->prepare($sql);
    $stmt->execute();

    while($item = $stmt->fetch(PDO::FETCH_OBJ))
    {
      $repositoryPrimaryContactMap[$item->actor_id] = $item->id;
    }

    self::log('Obteniendo CountryCode de Repositories');

    $repositoryCountryCodeMap = [];

    foreach ($repositorySerials as $repositoryId => $repositorySerial)
    {
      $primaryContactId = &$repositoryPrimaryContactMap[$repositoryId];
      $countryCode = false;

      foreach ($repositorySerial['contactInformations'] as $contactInformationId => $contactInformation)
      {
        $thisCountryCode = $contactInformation['countryCode'];
        if (!empty($primaryContactId) && $primaryContactId == $contactInformationId)
        {
          if (!empty($thisCountryCode))
          {
            $countryCode = $thisCountryCode;
            break;
          }
        }
        if (empty($countryCode))
        {
          $countryCode = $thisCountryCode;
        }
      }

      $repositoryCountryCodeMap[$repositoryId] = $countryCode;
    }

    /* InheritReferenceCodes */
    /* CountryCode del repository + ' ' + Identifier del repository + ' ' + implode(separador, Identifier de todos los ancestors) */
    foreach ($serials as $serialId => &$serial)
    {
      $serial['referenceCode'] = '';

      if (!empty($serial['repository']))
      {
        $serial['referenceCode'] .= $repositoryCountryCodeMap[$serial['repository']['id']] . ' ';
        $serial['referenceCode'] .= $serial['repository']['identifier'] . ' ';
      }

      $identifiers = [];
      $ancestors = $serial['ancestors'];
      $ancestors[] = $serialId;

      foreach ($ancestors as $ancestorId)
      {
        if (empty($ancestorIdentifierMap[$ancestorId]))
        {
          continue;
        }

        $identifiers[$ancestorId] = $ancestorIdentifierMap[$ancestorId];
      }

      $identifiers[$serialId] = $serial['identifier'];
      $serial['referenceCode'] .= implode(sfConfig::get('app_separator_character', '-'), $identifiers);
      $serial['referenceCodeWithoutCountryAndRepo'] = implode(sfConfig::get('app_separator_character', '-'), $identifiers);
    }

    /* Copyrights */
    self::log('Obteniendo Copyrights');
    $sql  = 'SELECT rights.copyright_status_id, rel.subject_id
             FROM ' . QubitRights::TABLE_NAME . ' rights
             JOIN ' . QubitRelation::TABLE_NAME . ' rel
             ON rights.id = rel.object_id
             WHERE rel.subject_id IN (' . implode(',', $objectIds) . ')
             AND rel.type_id = ' . QubitTerm::RIGHT_ID;

    $stmt = self::$conn->prepare($sql);
    $stmt->execute();

    $copyrightStatusIdMap = [];

    while ($item = $stmt->fetch(PDO::FETCH_OBJ))
    {
      if (empty($copyrightStatusIdMap[$item->subject_id]))
      {
        $copyrightStatusIdMap[$item->subject_id] = [];
      }
      $copyrightStatusIdMap[$item->subject_id][] = $item->copyright_status_id;
    }

    foreach ($serials as $serialId => &$serial)
    {
      $thisCopyrightStatusId = null;

      foreach ($copyrightStatusIdMap[$serialId] as $item)
      {
        if (isset($item))
        {
          $thisCopyrightStatusId = $item;
          break;
        }
      }

      if (!empty($thisCopyrightStatusId))
      {
        $serial['copyrightStatusId'] = $thisCopyrightStatusId;
      }
    }

   /* foreach ($stmt->fetchAll(PDO::FETCH_OBJ) as $item)
    {
      $copyrights[$item->subject_id] = $item->copyright_status_id;
    } */

    /* MaterialTypeIds */
/*    self::log('Obteniendo MaterialTypeIds');
    $sql = 'SELECT term_id, object_id
            FROM ' . QubitObjectTermRelation::TABLE_NAME . ' otr
            JOIN ' . QubitTerm::TABLE_NAME . ' term
            WHERE object_id IN (' . implode(',', $objectIds) . ')
            AND term.taxonomy_id = ' . QubitTaxonomy::MATERIAL_TYPE_ID;

    $stmt = self::$conn->prepare($sql);
    $stmt->execute();

    foreach ($stmt->fetchAll(PDO::FETCH_OBJ) as $item)
    {
      $materialTypeIds[$item->object_id] = $item->term_id;
    }
*/
    /* Media */
    self::log('Obteniendo Medias');
    $digitalObjects = [];

    foreach ($objects as $object)
    {
      if ($object->media_type_id)
      {
        $digitalObjects[$object->id] = [
          'mediaTypeId' => $object->media_type_id,
          'usageId' => $object->usage_id
        ];

        if (QubitTerm::EXTERNAL_URI_ID === $object->usage_id)
        {
          $digitalObjects[$object->id]['thumbnailPath'] = $object->path;
        }

        $serials[$object->id]['hasDigitalObject'] = true;
      }
      else
      {
        $serials[$object->id]['hasDigitalObject'] = !empty($object->digitalized);
      }
      
      $serials[$object->id]['digitalizedRight'] = $serials[$object->id]['hasDigitalObject'] && QubitInformationObject::getById($object->id)->validCopyright();
    }

    /* Dates
     * Access points necesita Actors, y Actors necesita Dates, así que
     * aquí se crea la caché de Dates
     */
    self::log('Obteniendo Dates');

    $dateMap = self::bulkGetDateMap($objectIds);
    $dateIds = call_user_func_array('array_merge', $dateMap);
    $dateSerials = arElasticSearchEvent::bulkSerialize($dateIds, $cache);

    foreach ($serials as $serialId => &$serial)
    {
      foreach ($dateMap[$serialId] as $dateId)
      {
        if (empty($serial['dates']))
        {
          $serial['dates'] = [];
        }

        // The dates indexed above are nested objects and that complicates sorting.
        // Additionally, we only show the first populated dates on the search
        $serial['dates'][] = $dateSerials[$dateId];
        self::$dateCache[$serialId][] = $dateSerials[$dateId];

        // results. Indexing the first populated dates on different fields makes
        // sorting easier and more intuitive.
        if (isset($serial['startDateSort']) || isset($serial['endDateSort']))
        {
          continue;
        }

        if (!empty($dateSerials[$dateId]['startDate']))
        {
          $date = new DateTime($dateSerials[$dateId]['startDate']);
          $serial['startDateSort'] = arElasticSearchPluginUtil::normalizeDateWithoutMonthOrDay($date->format('Y-m-d'));
        }

        if (!empty($dateSerials[$dateId]['endDate']))
        {
          $date = new DateTime($dateSerials[$dateId]['endDate']);
          $serial['endDateSort'] = arElasticSearchPluginUtil::normalizeDateWithoutMonthOrDay($date->format('Y-m-d'), true);
        }
      }
   }

   /* Places */
    self::log('Obteniendo Places (placeMap)');
//    $placeMap = self::bulkGetRelatedTermsOld($objectIds, QubitTaxonomy::PLACE_ID);
//    self::log('Obteniendo Places (placeMap) NEW');
    $placeMap = self::bulkGetRelatedTerms($objectIds, QubitTaxonomy::PLACE_ID);

    self::log('Obteniendo Places (placeIds)');

    $placeIds = call_user_func_array('array_merge', $placeMap);

    self::log('Llamando a bulkSerialize');

    $placeSerials = arElasticSearchTermPdo::bulkSerialize($placeIds, $cache);

    foreach ($serials as $serialId => &$serial)
    {
      if (empty($serial['places']) && !empty($placeMap[$serialId]))
      {
        $serial['places'] = [];
      }

      foreach ($placeMap[$serialId] as $thisPlaceId)
      {
        $serial['places'][] = $placeSerials[$thisPlaceId];
      }
    }

    /* DirectPlaces */
    self::log('Obteniendo DirectPlaces');
    $placeMap = self::bulkGetDirectlyRelatedTerms($objectIds, QubitTaxonomy::PLACE_ID);

    $placeIds = call_user_func_array('array_merge', $placeMap);

    //self::log('Llamando a bulkSerialize');

    $placeSerials = arElasticSearchTermPdo::bulkSerialize($placeIds, $cache);

    foreach ($serials as $serialId => &$serial)
    {
      if (empty($serial['directPlaces']) && !empty($placeMap[$serialId]))
      {
        $serial['directPlaces'] = [];
      }

      foreach ($placeMap[$serialId] as $thisPlaceId)
      {
        $serial['directPlaces'][] = $placeSerials[$thisPlaceId];
      }
    }

   /* Subjects */
    self::log('Obteniendo Subjects (subjectMap)');
//    $subjectMap = self::bulkGetRelatedTermsOld($objectIds, QubitTaxonomy::SUBJECT_ID);
//    self::log('Obteniendo Subjects (subjectMap) NEW');
    $subjectMap = self::bulkGetRelatedTerms($objectIds, QubitTaxonomy::SUBJECT_ID);

    self::log('Obteniendo Subjects (subjectIds)');

    $subjectIds = call_user_func_array('array_merge', $subjectMap);

    self::log('Llamando a bulkSerialize');

    $subjectSerials = arElasticSearchTermPdo::bulkSerialize($subjectIds, $cache);

    foreach ($serials as $serialId => &$serial)
    {
      if (empty($serial['subjects']) && !empty($subjectMap[$serialId]))
      {
        $serial['subjects'] = [];
      }
      foreach ($subjectMap[$serialId] as $thisSubjectId)
      {
        $serial['subjects'][] = $subjectSerials[$thisSubjectId];
      }
    }

    /* DirectSubjects 
    self::log('Obteniendo DirectSubjects');

    $subjectMap = self::bulkGetDirectlyRelatedTerms($objectIds, QubitTaxonomy::SUBJECT_ID);

    foreach ($serials as $serialId => &$serial)
    {
      if (empty($serial['directSubjects']) && !empty($subjectMap[$serialId]))
      {
        $serial['directSubjects'] = [];
      }

      foreach ($subjectMap[$serialId] as $thisSubjectId)
      {
        $serial['directSubjects'][] = $thisSubjectId;
      }
    }*/

    /* NameAccessPoints */
    self::log('Obteniendo NameAccessPoints');

    $accessPointMap = self::bulkGetNameAccessPointMap($objectIds);
    $accessPointIds = call_user_func_array('array_merge', $accessPointMap);
    $accessPointSerials = arElasticSearchActorPdo::bulkSerialize($accessPointIds, $cache);

    foreach ($serials as $serialId => &$serial)
    {
      foreach ($accessPointMap[$serialId] as $thisItemId)
      {
        $serial['names'][] = $accessPointSerials[$thisItemId];
      }
    }

    // Creators
    self::log('Obteniendo Creators');

    $creatorMap = self::bulkGetActorMap(self::$dateCache, ['typeId' => QubitTerm::CREATION_ID]);
    $creatorIds = call_user_func_array('array_merge', $creatorMap);

    $creatorSerials = arElasticSearchActorPdo::bulkSerialize($creatorIds, $cache);

    foreach ($serials as $serialId => &$serial)
    {
      foreach ($creatorMap[$serialId] as $thisItemId)
      {
        $serial['creators'][] = $creatorSerials[$thisItemId];
      }
    }

    // Publishers
    //self::log('Obteniendo Publishers');

    $publisherMap = self::bulkGetActorMap(self::$dateCache, ['typeId' => QubitTerm::PUBLICATION_ID]);
    $publisherIds = call_user_func_array('array_merge', $publisherMap);

    $publisherSerials = arElasticSearchActorPdo::bulkSerialize($publisherIds, $cache);

    foreach ($serials as $serialId => &$serial)
    {
      foreach ($publisherMap[$serialId] as $thisItemId)
      {
        $serial['publishers'][] = $publisherSerials[$thisItemId];
      }
    }

    // Contributors
    //self::log('Obteniendo Publishers');

    $contributorMap = self::bulkGetActorMap(self::$dateCache, ['typeId' => QubitTerm::CONTRIBUTION_ID]);
    $contributorIds = call_user_func_array('array_merge', $contributorMap);

    $contributorSerials = arElasticSearchActorPdo::bulkSerialize($contributorIds, $cache);

    foreach ($serials as $serialId => &$serial)
    {
      foreach ($contributorMap[$serialId] as $thisItemId)
      {
        $serial['contributors'][] = $contributorSerials[$thisItemId];
      }
    }

    // Physical objects
    self::log('Obteniendo Physical objects');
    $sql  = 'SELECT relation.object_id, phys.id, phys.source_culture
             FROM ' . QubitPhysicalObject::TABLE_NAME . ' phys
             JOIN ' . QubitRelation::TABLE_NAME . ' relation
                ON phys.id = relation.subject_id
             WHERE relation.object_id IN (' . implode(',', $objectIds) . ')
                AND relation.type_id = ' . QubitTerm::HAS_PHYSICAL_OBJECT_ID;

    $stmt = self::$conn->prepare($sql);
    $stmt->execute();

    $physicalObjectMap = [];
    $physicalObjectIds = [];

    while ($item = $stmt->fetch(PDO::FETCH_OBJ))
    {
      if (empty($physicalObjectMap[$item->object_id]))
      {
        $physicalObjectMap[$item->object_id] = [];
      }
      $physicalObjectMap[$item->object_id][] = $item->id;
      $physicalObjectIds[] = $item->id;
    }

    $physicalObjectIds = array_filter(array_unique($physicalObjectIds));
    $physicalObjectSerials = arElasticSearchPhysicalObjectPdo::bulkSerialize($physicalObjectIds, $cache);

    foreach ($serials as $serialId => &$serial)
    {
      $thisPhysicalObject = [];
      foreach ($physicalObjectMap[$serialId] as $physicalObjectId)
      {
        $thisPhysicalObject[] = $physicalObjectSerials[$physicalObjectId];
      }
      if (!empty($thisPhysicalObject))
      {
        $serial['physicalObjects'] = $thisPhysicalObject;
      }
    }

    // General notes
    self::log('Obteniendo General notes');
    $sql = 'SELECT id, source_culture, object_id
            FROM ' . QubitNote::TABLE_NAME . '
            WHERE object_id IN (' . implode(',', $objectIds) . ')
            AND type_id = ' . QubitTerm::GENERAL_NOTE_ID;

    $stmt = self::$conn->prepare($sql);
    $stmt->execute();

    $generalNotesMap = [];
    $generalNotesIds = [];

    while ($item = $stmt->fetch(PDO::FETCH_OBJ) )
    {
      if (empty($generalNotesMap[$item->object_id]))
      {
        $generalNotesMap[$item->object_id] = [];
      }
      $generalNotesMap[$item->object_id][] = $item->id;
      $generalNotesIds[] = $item->id;
    }

    $generalNotesIds = array_filter(array_unique($generalNotesIds));
    $generalNotesSerials = arElasticSearchNote::bulkSerialize($generalNotesIds, $cache);

    foreach ($serials as $serialId => &$serial)
    {
      $thisGeneralNotes = [];
      foreach ($generalNotesMap[$serialId] as $generalNotesId)
      {
        $thisGeneralNotes[] = $generalNotesSerials[$generalNotesId];
      }
      if (!empty($thisGeneralNotes))
      {
        $serial['generalNotes'] = $thisGeneralNotes;
      }
    }

    // Archivists notes
    self::log('Obteniendo Archivists notes');
    $sql = 'SELECT id, source_culture, object_id
            FROM ' . QubitNote::TABLE_NAME . '
            WHERE object_id IN (' . implode(',', $objectIds) . ')
            AND type_id = ' . QubitTerm::ARCHIVIST_NOTE_ID;

    $stmt = self::$conn->prepare($sql);
    $stmt->execute();

    $archivistsNotesMap = [];
    $archivistsNotesIds = [];

    while ($item = $stmt->fetch(PDO::FETCH_OBJ))
    {
      if (empty($archivistsNotesMap[$item->object_id]))
      {
        $archivistsNotesMap[$item->object_id] = [];
      }
      $archivistsNotesMap[$item->object_id][] = $item->id;
      $archivistsNotesIds[] = $item->id;
    }

    $archivistsNotesIds = array_filter(array_unique($archivistsNotesIds));
    $archivistsNotesSerials = arElasticSearchNote::bulkSerialize($archivistsNotesIds, $cache);

    foreach ($serials as $serialId => &$serial)
    {
      $thisArchivistsNotes = [];
      foreach ($archivistsNotesMap[$serialId] as $archivistsNotesId)
      {
        $thisArchivistsNotes[] = $archivistsNotesSerials[$archivistsNotesId];
      }
      if (!empty($thisArchivistsNotes))
      {
        $serial['archivistsNotes'] = $thisArchivistsNotes;
      }
    }

    // inheritedCreators
    self::log('Obteniendo inheritedCreators');
    $sql  = 'SELECT event.actor_id as id, event.object_id
             FROM '.QubitEvent::TABLE_NAME.' event
             WHERE event.actor_id IS NOT NULL
             AND event.object_id IN (' . implode(',', array_values(array_unique(array_values($ancestorIds))) ) . ')
             AND event.type_id = '.QubitTerm::CREATION_ID;

    $stmt = self::$conn->prepare($sql);
    $stmt->execute();

    while ($item = $stmt->fetch(PDO::FETCH_OBJ))
    {
      $node = new arElasticSearchActorPdo($item->id);
      $inheritedCreators[$item->object_id] = $node->serialize();
    }

    foreach ($serials as $id => &$serial)
    {
      $ancestorSerialized = [];
      foreach (array_reverse($ancestorsMap[$id]) as $item)
      {
        if (empty($inheritedCreators[$item]))
        {
          continue;
        }

        $ancestorSerialized[] = $inheritedCreators[$item];

        if (!empty($ancestorSerialized))
        {
          break;
        }
      }

      $serial['inheritedCreators'] = $ancestorSerialized;
    }

    // BasisRights
    self::log('Obteniendo basisRights');
    $sql  = 'SELECT rights.*, rightsi18n.*, rel.subject_id
             FROM '.QubitRights::TABLE_NAME.' rights
             JOIN '.QubitRightsI18n::TABLE_NAME.' rightsi18n
               ON rights.id = rightsi18n.id
             JOIN '.QubitRelation::TABLE_NAME.' rel
               ON rights.id = rel.object_id
             WHERE rel.subject_id IN (' . implode(',', $objectIds) . ')
             AND rel.type_id = '.QubitTerm::RIGHT_ID;

    $stmt = self::$conn->prepare($sql);
    $stmt->execute();

    $basisRightsMap = [];
    while ($item = $stmt->fetch(PDO::FETCH_OBJ))
    {
      if (empty($basisRightsMap[$item->subject_id]))
      {
        $basisRightsMap[$item->subject_id] = [];
      }
      $basisRightsMap[$item->subject_id][] = $item;
    }

    foreach ($serials as $serialId => &$serial)
    {
      $thisBasisRights = [];
      $i = 0;
      foreach ($basisRightsMap[$serialId] as $basisRight)
      {
        $thisBasisRights[$i] = [
          'startDate' => arElasticSearchPluginUtil::normalizeDateWithoutMonthOrDay($basisRight->start_date),
          'endDate' => arElasticSearchPluginUtil::normalizeDateWithoutMonthOrDay($basisRight->end_date, true),
          'rightsNote' => $item->rights_note,
          'licenseTerms' => $item->license_terms
        ];

        if ($basisRight->rigths_holder_id)
        {
          $thisBasisRights[$i]['rightsHolder'] = QubitActor::getById($basisRight->rights_holder_id)->getAuthorizedFormOfName();
        }

        if ($basisRight->basis_id)
        {
          $thisBasisRights[$i]['basis'] = QubitTerm::getById($basisRight->basis_id)->getName();
        }

        if ($basisRight->copyright_status_id)
        {
          $thisBasisRights[$i]['copyrightStatus'] = QubitTerm::getById($basisRight->copyright_status_id)->getName();
        }

        $i++;
      }

      $serial['basisRights'] = $thisBasisRights;
    }

    // ActRights
    self::log('Obteniendo actRights');
    $sql  = 'SELECT gr.*, rel.subject_id
             FROM '.QubitGrantedRight::TABLE_NAME.' gr
             JOIN '.QubitRelation::TABLE_NAME.' rel
               ON gr.rights_id = rel.object_id
             WHERE rel.subject_id IN (' . implode(',', $objectIds) . ')
             AND rel.type_id = '.QubitTerm::RIGHT_ID;

    $stmt = self::$conn->prepare($sql);
    $stmt->execute();

    $actRightsMap = [];

    while ($item = $stmt->fetch(PDO::FETCH_OBJ))
    {
      if (empty($actRightsMap[$item->subject_id]))
      {
        $actRightsMap[$item->subject_id] = [];
      }
      $actRightsMap[$item->subject_id][] = $item;
    }

    foreach ($serials as $serialId => &$serial)
    {
      $thisActRights = [];
      $i = 0;
      if (isset($actRightsMap[$serialId])) {
        foreach ($actRightsMap[$serialId] as $actRight)
        {
          if ($actRight->act_id)
          {
            $thisActRights[$i]['act'] =  QubitTerm::getById($actRight->act_id)->getName();
          }

          $thisActRights[$i]['restriction'] = QubitGrantedRight::getRestrictionString($actRight->restriction);
          $thisActRights[$i]['startDate'] = arElasticSearchPluginUtil::normalizeDateWithoutMonthOrDay($actRight->start_date, true);
          $thisActRights[$i]['endDate'] = arElasticSearchPluginUtil::normalizeDateWithoutMonthOrDay($actRight->end_date, true);

          $i++;
        }
      }

      $serial['actRights'] = $thisActRights;
    }

   /* I18ns */
   self::log('Obteniendo i18ns');

   $i18ns = arElasticSearchModelBase::bulkSerializeI18nsSql($objectIds, array('QubitInformationObject'));

   foreach ($serials as $id => &$serial)
   {
      $serial['i18n'] = $i18ns[$id];
   }

   // Xercode -> the fields in each object must be in the same order of single serialize

   foreach ($serials as &$serial ) {
    self::sortFields($serial);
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

  protected static function sortFields(&$object) {
    if (!is_array($object)) return;
    ksort($object);
    foreach ($object as &$obj) {
        self::sortFields($obj);
    }
  }
}
