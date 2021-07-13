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

class xeMassiveChangesMultipleFieldsJob extends arBaseJob
{
  /**
   * @see arBaseJob::$requiredParameters
   */
  protected $extraRequiredParameters = array('params');  // Search params
  protected $downloadFileExtension = 'zip';
  protected $search;            // arElasticSearchPluginQuery instance
  protected $archivalStandard;  // Which CSV export configuration to use: either "rad" or "isad"
  protected $params = array();

  public function runJob($parameters)
  {
    $tempPath = $this->createJobTempDir();

    // Export CSV to temp directory
    $this->info($this->i18n->__('Starting export to %1.', array('%1' => $tempPath)));
    $itemsExported = $this->changeAndExportResults($parameters, $tempPath, $this);
    $this->info($this->i18n->__('Exported %1 descriptions.', array('%1' => $itemsExported)));

    if ($itemsExported)
    {
      // Compress CSV export files as a ZIP archive
      $this->info($this->i18n->__('Creating ZIP file %1.', array('%1' => $this->getDownloadFilePath())));
      $success = $this->createZipForDownload($tempPath);
      $this->job->downloadPath = $this->getDownloadRelativeFilePath();

      if ($success !== true)
      {
        $this->error($this->i18n->__('Failed to create ZIP file.'));

        return false;
      }

      $this->info($this->i18n->__('Export and archiving complete.'));
    }
    else
    {
      $this->info($this->i18n->__('No relevant archival descriptions were found to export.'));
    }

    $this->job->setStatusCompleted();
    $this->job->save();

    $massiveChangeSaved = new QubitMassiveChangesSave;

    $massiveChangeSaved->userId = $this->job->userId;
    $massiveChangeSaved->clipboardSavePassword = $parameters['params']['password'];
    $massiveChangeSaved->executedAt = $this->job->getCreationDateString();
    $massiveChangeSaved->jobName = $this->job;
    $massiveChangeSaved->parameters = serialize($parameters);

    $massiveChangeSaved->save();

    return true;
  }

  /**
   * Get the current archival standard
   *
   * @return arElasticSearchPluginQuery  AtoM Elasticsearch query
   */
  static public function getCurrentArchivalStandard()
  {
    // If not using RAD, default to ISAD CSV export format
    $archivalStandard = 'isad';
    if (QubitSetting::getByNameAndScope('informationobject', 'default_template') == 'rad')
    {
      $archivalStandard = 'rad';
    }

    return $archivalStandard;
  }

  /**
   * Create AtoM Elasticsearch query from export parameters
   *
   * @param array $parameters  Export parameters
   *
   * @return arElasticSearchPluginQuery  AtoM Elasticsearch query
   */
  static public function searchFromParameters($parameters)
  {
    $criteria = new Criteria;
    $criteria->add(QubitClipboardSave::PASSWORD, $parameters['params']['password']);
    $save = QubitClipboardSave::getOne($criteria);

    $criteria = new Criteria;
    $criteria->add(QubitClipboardSaveItem::SAVE_ID, $save->id);
    $items = QubitClipboardSaveItem::get($criteria);

    $slugs = array();
    foreach ($items as $item)
    {
      $slugs[] = $item->slug;
    }

    // Create query
    $search = new arElasticSearchPluginQuery(arElasticSearchPluginUtil::SCROLL_SIZE);

    $search->queryBool->addMust(new \Elastica\Query\Terms('slug', $slugs));

    $search->query->setSort(array('lft' => 'asc'));

    return $search;
  }

  /**
   * Change and export results as CSV
   *
   * @param string  $path path of file to write CSV data to
   * @param array  $parameters selected parameters
   * @return int  Number of descriptions exported
   */
  protected function changeAndExportResults($parameters, $path = false, $job = false)
  {
    $itemsExported = 0;
    // If no path supplied, just a count of what would be exported is desired so don't actually set up an export

    if ($path)
    {
      // Exporter will create a new file each 10,000 rows
      $writer = new csvInformationObjectExport($path, self::getCurrentArchivalStandard(), 10000);

      // store export options for use in csvInformationObjectExport
      $writer->setOptions($parameters);

      // Force loading of information object configuration, then modify writer
      // configuration
      $writer->loadResourceSpecificConfiguration('QubitInformationObject');
      array_unshift($writer->columnNames, 'referenceCode');
      array_unshift($writer->standardColumns, 'referenceCode');
    }

    $search = self::searchFromParameters($parameters);

    $search = QubitSearch::getInstance()->index->getType('QubitInformationObject')->createSearch($search->getQuery(false, false));

    $selectedFields = unserialize($parameters['params']['selectedFields']);
    // Scroll through results then iterate through resulting IDs
    foreach (arElasticSearchPluginUtil::getScrolledSearchResultIdentifiers($search) as $id)
    {

      $resource = QubitInformationObject::getById($id);

      $this->object = QubitInformationObject::getById($resource->id);

      if (in_array('title', array_values($selectedFields)))
      {
        if (isset($parameters['params']['updateTitle']))
        {
          if ($parameters['params']['concatenateTitle'] === true)
          {
            foreach ($this->object->getDates() as $item)
            {
              if (!empty($item->getDate(array('cultureFallback' => true))))
              {
                $this->object->title = $parameters['params']['updateTitle'] . " (" . str_replace(' ','',$item->getDate(array('cultureFallback' => true))) . ")";
              }

              if (empty($item->getDate(array('cultureFallback' => true))))
              {
                $this->object->title = $parameters['params']['updateTitle'];
              }
            }
          }
          else
          {
            $this->object->title = $parameters['params']['updateTitle'];
          }
        }

        if (isset($parameters['params']['searchTitle']) && isset($parameters['params']['replaceTitle']))
        {
          if ($parameters['params']['optionTitle'] === 'total')
          {
            if (((strcmp($this->object->title, $parameters['params']['searchTitle']) == 0) && ($parameters['params']['caseSensitiveTitle'] === true)) || ((strcasecmp($this->object->title, $parameters['params']['searchTitle']) == 0) && ($parameters['params']['caseSensitiveTitle'] !== true)))
            {
              if ($parameters['params']['concatenateTitle'] === true)
              {
                foreach ($this->object->getDates() as $item)
                {
                  if (!empty($item->getDate(array('cultureFallback' => true))))
                  {
                    $this->object->title = $parameters['params']['replaceTitle'] . " (" . str_replace(' ','',$item->getDate(array('cultureFallback' => true))) . ")";
                  }

                  if (empty($item->getDate(array('cultureFallback' => true))))
                  {
                    $this->object->title = $parameters['params']['replaceTitle'];
                  }
                }
              }
              else
              {
                $this->object->title = $parameters['params']['replaceTitle'];
              }
            }
          }

          if ($parameters['params']['optionTitle'] === 'partial')
          {
            $oldValue = $this->object->title;

            if ($parameters['params']['caseSensitiveTitle'] === true)
            {
              $newValue = str_replace($parameters['params']['searchTitle'], $parameters['params']['replaceTitle'], $oldValue);
            }
            else
            {
              $newValue = str_ireplace($parameters['params']['searchTitle'], $parameters['params']['replaceTitle'], $oldValue);
            }

            if ($parameters['params']['concatenateTitle'] === true)
            {
              foreach ($this->object->getDates() as $item)
              {
                if (!empty($item->getDate(array('cultureFallback' => true))))
                {
                  $this->object->title = $newValue . " (" . str_replace(' ','',$item->getDate(array('cultureFallback' => true))) . ")";
                }

                if (empty($item->getDate(array('cultureFallback' => true))))
                {
                  $this->object->title = $newValue;
                }
              }
            }
            else
            {
              $this->object->title = $newValue;
            }
          }
        }

        if (isset($parameters['params']['concatenateDate']))
        {
          foreach ($this->object->getDates() as $item)
          {
            if (!empty($item->getDate(array('cultureFallback' => true))))
            {
              $this->object->title = $this->object->title . " (" . str_replace(' ','',$item->getDate(array('cultureFallback' => true))) . ")";
            }
          }
        }
      }

      if (in_array('levelOfDescription', array_values($selectedFields)))
      {
        $this->object->levelOfDescriptionId = $parameters['params']['levelOfDescriptionId'];
      }

      if (in_array('extentAndMedium', array_values($selectedFields)))
      {
        if (isset($parameters['params']['updateExtentAndMedium']))
        {
          $this->object->extentAndMedium = $parameters['params']['updateExtentAndMedium'];
        }

        if ((isset($parameters['params']['searchExtentAndMedium'])) && (isset($parameters['params']['replaceExtentAndMedium'])))
        {
          if ($parameters['params']['optionExtentAndMedium'] === 'total')
          {
            if (((strcmp($this->object->extentAndMedium, $parameters['params']['searchExtentAndMedium']) == 0) && ($parameters['params']['caseSensitiveExtentAndMedium'] === true)) || ((strcasecmp($this->object->extentAndMedium, $parameters['params']['searchExtentAndMedium']) == 0) && ($parameters['params']['caseSensitiveExtentAndMedium'] !== true)))
            {
              $this->object->extentAndMedium = $parameters['params']['replaceExtentAndMedium'];
            }
          }

          if ($parameters['params']['optionExtentAndMedium'] === 'partial')
          {
            $oldValue = $this->object->extentAndMedium;

            if ($parameters['params']['caseSensitiveExtentAndMedium'] === true)
            {
              $newValue = str_replace($parameters['params']['searchExtentAndMedium'], $parameters['params']['replaceExtentAndMedium'], $oldValue);
            }
            else
            {
              $newValue = str_ireplace($parameters['params']['searchExtentAndMedium'], $parameters['params']['replaceExtentAndMedium'], $oldValue);
            }

            $this->object->extentAndMedium = $newValue;
          }
        }
      }

      if (in_array('scopeAndContent', array_values($selectedFields)))
      {
        if (isset($parameters['params']['updateScopeAndContent']))
        {
          $this->object->scopeAndContent = $parameters['params']['updateScopeAndContent'];
        }

        if ((isset($parameters['params']['replaceScopeAndContent'])) && (isset($parameters['params']['searchScopeAndContent'])))
        {
          if ($parameters['params']['optionScopeAndContent'] === 'total')
          {
            if (((strcmp($this->object->scopeAndContent, $parameters['params']['searchScopeAndContent']) == 0) && ($parameters['params']['caseSensitiveScopeAndContent'] === true)) || ((strcasecmp($this->object->scopeAndContent, $parameters['params']['searchScopeAndContent']) == 0) && ($parameters['params']['caseSensitiveScopeAndContent'] !== true)))
            {
              $this->object->scopeAndContent = $parameters['params']['replaceScopeAndContent'];
            }
          }

          if ($parameters['params']['optionScopeAndContent'] === 'partial')
          {
            $oldValue = $this->object->scopeAndContent;

            if ($parameters['params']['caseSensitiveScopeAndContent'] === true)
            {
              $newValue = str_replace($parameters['params']['searchScopeAndContent'], $parameters['params']['replaceScopeAndContent'], $oldValue);
            }
            else
            {
              $newValue = str_ireplace($parameters['params']['searchScopeAndContent'], $parameters['params']['replaceScopeAndContent'], $oldValue);
            }

            $this->object->scopeAndContent = $newValue;
          }
        }
      }

      if (in_array('note', array_values($selectedFields)))
      {
        $this->object->notes[] = $this->note = new QubitNote;
        $this->note->sourceCulture = $resource->sourceCulture;
        $this->note['typeId'] = '125';
        $this->note['content'] = $parameters['params']['noteContent'];
      }

      if (in_array('subjectAccessPoints', array_values($selectedFields)))
      {
        foreach ($parameters['params']['termsSubjectAccessPointsId'] as $item)
        {
          $relation = new QubitObjectTermRelation;
          $relation->term = QubitTerm::getById($item);

          $criteria = new Criteria;
          $criteria->add(QubitObjectTermRelation::OBJECT_ID, $this->object->id);
          $criteria->addAnd(QubitObjectTermRelation::TERM_ID, $item);

          $objectTermId = array();

          foreach (QubitObjectTermRelation::get($criteria) as $term)
          {
            $objectTermId[] = $term->id;
          }

          if (1 > count($objectTermId))
          {
            $this->object->objectTermRelationsRelatedByobjectId[] = $relation;
          }
        }
      }

      if (in_array('placeAccessPoints', array_values($selectedFields)))
      {
        foreach ($parameters['params']['termsPlaceAccessPointsId'] as $item)
        {
          $relation = new QubitObjectTermRelation;
          $relation->term = QubitTerm::getById($item);

          $criteria = new Criteria;
          $criteria->add(QubitObjectTermRelation::OBJECT_ID, $this->object->id);
          $criteria->addAnd(QubitObjectTermRelation::TERM_ID, $item);

          $objectTermId = array();

          foreach (QubitObjectTermRelation::get($criteria) as $term)
          {
            $objectTermId[] = $term->id;
          }

          if (1 > count($objectTermId))
          {
            $this->object->objectTermRelationsRelatedByobjectId[] = $relation;
          }
        }
      }

      if (in_array('nameAccessPoints', array_values($selectedFields)))
      {
        foreach ($parameters['params']['termsNameAccessPointsId'] as $item)
        {
          $relation = new QubitRelation;
          $relation->object = QubitActor::getById($item);
          $relation->typeId = QubitTerm::NAME_ACCESS_POINT_ID;

          $criteria = new Criteria;
          $criteria->add(QubitRelation::SUBJECT_ID, $this->object->id);
          $criteria->addAnd(QubitRelation::OBJECT_ID, $item);

          $subjectObjectId = array();
          foreach (QubitRelation::get($criteria) as $subject)
          {
            $subjectObjectId[] = $subject->id;
          }

          if (1 > count($subjectObjectId))
          {
            $this->object->relationsRelatedBysubjectId[] = $relation;
          }
        }
      }

      if (in_array('publicationStatus', array_values($selectedFields)))
      {
        if (!QubitAcl::check($this->object, 'publish'))
        {
          $pubStatusId = sfConfig::get('app_defaultPubStatus', QubitTerm::PUBLICATION_STATUS_DRAFT_ID);
        }
        else
        {
          $pubStatusId = $parameters['params']['publicationStatus'];
        }

        if (!empty($pubStatusId) && (empty($oldStatus) || $pubStatusId !== $oldStatus->statusId))
        {
          $this->object->setPublicationStatus($pubStatusId);
        }
      }

      $this->object->save();

      // If ElasticSearch document is stale (corresponding MySQL data deleted), ignore
      if ($resource !== null)
      {
        $writer->exportResource($resource);

        // Log progress every 1000 rows
        if ($itemsExported && ($itemsExported % 1000 == 0))
        {
          $job->info($job->i18n->__('%1 items exported.', array('%1' => $itemsExported)));
        }

        $itemsExported++;
      }
    }

    return $itemsExported;
  }
}
