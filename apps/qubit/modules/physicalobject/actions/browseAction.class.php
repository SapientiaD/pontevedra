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
class PhysicalObjectBrowseAction extends DefaultBrowseAction
{
  const INDEX_TYPE = 'QubitPhysicalObject';

  public static
    $NAMES = array(
      'containers',
      'location',
      'name',
      'type',
      'typeStorage',
      'physicalSize',
      'physical_identifier',
      'parentId',
      'description',
      'repository',
      'repositoryCustodial',
      'physicalPreservationStatus',
      'digitalPreservationStatus',
      'digitalStatus',
      'emptyField'
    ),

    $FILTERTAGS = array(
      'repository' => array('model' => 'QubitRepository'),
      'type'  => array('model' => 'QubitTerm'),
      'typeStorage'  => array('model' => 'QubitTerm'),
      'physicalPreservationStatus' => array('model' => 'QubitTerm'),
      'digitalPreservationStatus'  => array('model' => 'QubitTerm'),
      'digitalStatus'  => array('model' => 'QubitTerm'),
      'emptyField' => array()
    ),

    $AGGS = array(
      'languages' =>
      array(
        'type' => 'term',
        'field' => 'i18n.languages',
        'size' => 10
      ),
      'type' =>
      array(
        'type' => 'term',
        'field' => 'type_id.keyword',
        'size' => 10
      ),
      'typeStorage' =>
      array(
        'type' => 'term',
        'field' => 'type_storage.keyword',
        'size' => 10
      ),
      'physicalPreservationStatus' =>
      array(
        'type' => 'term',
        'field' => 'physical_preservation_status_id.keyword',
        'size' => 10
      ),
      'digitalPreservationStatus' =>
      array(
        'type' => 'term',
        'field' => 'digital_preservation_status_id.keyword',
        'size' => 10
      ),
      'digitalStatus' =>
      array(
        'type' => 'term',
        'field' => 'digital_status_id.keyword',
        'size' => 10
      ),
      'repository' =>
      array(
        'type' => 'term',
        'field' => 'repository_id.keyword',
        'filter' => array('hideDrafts', 'hidePrivates'),
        'size' => 10
      ),
      'repositoryCustodial' =>
      array(
        'type' => 'term',
        'field' => 'repository.id',
        'filter' => array('hideDrafts', 'hidePrivates'),
        'size' => 10
      )
    );

  protected function addField($name, $request)
  {
    switch ($name)
    {
      case 'type':
        $this->form->setValidator($name, new sfValidatorString);
        $choices = [];
        $choices[null] = null;
        foreach (QubitTaxonomy::getTaxonomyTerms(QubitTaxonomy::PHYSICAL_OBJECT_TYPE_ID) as $item)
        {
          $choices[$item->id] = $item->__toString();
        }
        $this->form->setWidget($name, new sfWidgetFormSelect(['choices' => $choices]));

        break;

      case 'typeStorage':
        $this->form->setValidator($name, new sfValidatorString);
        $choices = [];
        $choices[null] = null;
        $choices['144'] = 'Static';
        $choices['145'] = 'Mobile';
        $this->form->setWidget($name, new sfWidgetFormSelect(['choices' => $choices]));

        break;

      case 'physicalPreservationStatus':
        $this->form->setValidator($name, new sfValidatorString);
        $choices = [];
        $choices[null] = null;
        foreach (QubitTaxonomy::getTaxonomyTerms(QubitTaxonomy::PHYSICAL_PRESERVATION_STATUS) as $item)
        {
          $choices[$item->id] = $item->__toString();
        }
        $this->form->setWidget($name, new sfWidgetFormSelect(['choices' => $choices]));

        break;

      case 'digitalPreservationStatus':
        $this->form->setValidator($name, new sfValidatorString);
        $choices = [];
        $choices[null] = null;
        foreach (QubitTaxonomy::getTaxonomyTerms(QubitTaxonomy::DIGITAL_PRESERVATION_STATUS) as $item)
        {
          $choices[$item->id] = $item->__toString();
        }
        $this->form->setWidget($name, new sfWidgetFormSelect(['choices' => $choices]));

        break;

      case 'digitalStatus':
        $this->form->setValidator($name, new sfValidatorString);
        $choices = [];
        $choices[null] = null;
        foreach (QubitTaxonomy::getTaxonomyTerms(QubitTaxonomy::DIGITAL_STATUS) as $item)
        {
          $choices[$item->id] = $item->__toString();
        }
        $this->form->setWidget($name, new sfWidgetFormSelect(['choices' => $choices]));

        break;
      // Repository
      case 'repository':
        // Get list of repositories
        $criteria = new Criteria;
        // Do source culture fallback
        $criteria = QubitCultureFallback::addFallbackCriteria($criteria, 'QubitActor');
        // Ignore root repository
        $criteria->add(QubitActor::ID, QubitRepository::ROOT_ID, Criteria::NOT_EQUAL);
        $criteria->addAscendingOrderByColumn('authorized_form_of_name');
        $cache = QubitCache::getInstance();
        $cacheKey = 'search:list-of-repositories:'. $this->context->user->getCulture();

        if ($cache->has($cacheKey))
        {
          $choices = $cache->get($cacheKey);
        }
        else
        {
          $choices = array(null => null);

          foreach (QubitRepository::get($criteria) as $repository)
          {
            $choices[$repository->id] = $repository->__toString();
          }

          $cache->set($cacheKey, $choices, 3600);
        }

        $this->form->setValidator($name, new sfValidatorChoice(array('choices' => array_keys($choices))));
        $this->form->setWidget($name, new sfWidgetFormSelect(array('choices' => $choices)));

        // Set field defaults based on filter data values
        if (!empty($this->getFilterTagObject('repository')))
        {
          $this->form->setDefault('repository', $this->getFilterTagObject('repository')->id);
        }

        break;

      case 'emptyField':
        $choices = array(null => null);

        foreach ($this->fieldOptions as $field => $label)
        {
          $choices[$field] = $label;
        }

        $this->form->setValidator($name, new sfValidatorChoice(array('choices' => array_keys($choices))));
        $this->form->setWidget($name, new sfWidgetFormSelect(array('choices' => $choices)));

        if (!empty($request->emptyField))
        {
          $this->form->setDefault('emptyField', $request->emptyField);
        }

        break;
    }
  }

  protected function populateAgg($name, $buckets)
  {
    switch ($name)
    {
      case 'repository':
        $ids = array_column($buckets, 'key');
        $criteria = new Criteria;
        $criteria->add(QubitRepository::ID, $ids, Criteria::IN);

        foreach (QubitRepository::get($criteria) as $item)
        {
          $buckets[array_search($item->id, $ids)]['display'] = $item->__toString();
        }

        break;

      case 'type':
        $ids = array_column($buckets, 'key');
        $criteria = new Criteria;
        $criteria->add(QubitTerm::ID, $ids, Criteria::IN);

        foreach (QubitTerm::get($criteria) as $item)
        {
          $buckets[array_search($item->id, $ids)]['display'] = $item->getName(array('cultureFallback' => true));
        }

        break;

      case 'typeStorage':
        $ids = array_column($buckets, 'key');
        $criteria = new Criteria;
        $criteria->add(QubitTerm::ID, $ids, Criteria::IN);

        foreach (QubitTerm::get($criteria) as $item)
        {
          $buckets[array_search($item->id, $ids)]['display'] = $item->getName(array('cultureFallback' => true));
        }

        break;

      case 'physicalPreservationStatus':
        $ids = array_column($buckets, 'key');
        $criteria = new Criteria;
        $criteria->add(QubitTerm::ID, $ids, Criteria::IN);

        foreach (QubitTerm::get($criteria) as $item)
        {
          $buckets[array_search($item->id, $ids)]['display'] = $item->getName(array('cultureFallback' => true));
        }

        break;

      case 'digitalPreservationStatus':
        $ids = array_column($buckets, 'key');
        $criteria = new Criteria;
        $criteria->add(QubitTerm::ID, $ids, Criteria::IN);

        foreach (QubitTerm::get($criteria) as $item)
        {
          $buckets[array_search($item->id, $ids)]['display'] = $item->getName(array('cultureFallback' => true));
        }

        break;

      case 'digitalStatus':
        $ids = array_column($buckets, 'key');
        $criteria = new Criteria;
        $criteria->add(QubitTerm::ID, $ids, Criteria::IN);

        foreach (QubitTerm::get($criteria) as $item)
        {
          $buckets[array_search($item->id, $ids)]['display'] = $item->getName(array('cultureFallback' => true));
        }

        break;

      default:
        return parent::populateAgg($name, $buckets);
    }

    return $buckets;
  }

  protected function setFilterTags($request)
  {
    $this->populateFilterTags($request);

    if (!empty($request->emptyField))
    {
      // Set label for empty field filter tag
      $labelText = $this->i18n->__('Empty: %1%', array('%1%' => $this->fieldOptions[$request->emptyField]));
      $this->setFilterTagLabel('emptyField', $labelText);
    }
  }

  protected function setSort($request)
  {
    switch ($request->sort)
    {
      // Sort by highest ES score
      case 'relevance':
        $this->search->query->addSort(array('_score' => $request->sortDir));

        break;

      case 'identifier':
        $this->search->query->addSort(array('physical_identifier.keyword' => $request->sortDir));

        break;

      case 'alphabetic':
        $field = sprintf('i18n.%s.name.alphasort', $this->selectedCulture);
        $this->search->query->addSort(array($field => $request->sortDir));

        break;

      case 'lastCreated':
        $this->search->query->setSort(array('createdAt' => $request->sortDir));

        break;

      case 'lastUpdated':
      default:
        $this->search->query->setSort(array('updatedAt' => $request->sortDir));
    }
  }

  protected function setFilterTagsAndForm($request)
  {
    $this->setFilterTags($request);

    // Set search realm, if needed
    if (isset($request->repository) && ctype_digit($request->repository))
    {
      // Add repo to the user session as realm
      if (sfConfig::get('app_enable_institutional_scoping'))
      {
        $this->context->user->setAttribute('search-realm', $request->repository);
      }
    }
    else if (sfConfig::get('app_enable_institutional_scoping'))
    {
      // Remove search realm
      $this->context->user->removeAttribute('search-realm');
    }

    // Set up form, using the request, and data fetched by filter tags, to provide defaults
    $this->form = new sfForm;
    $this->form->getValidatorSchema()->setOption('allow_extra_fields', true);

    foreach ($this::$NAMES as $name)
    {
      $this->addField($name, $request);
    }

    // Set which values will be relayed as hidden fields via the advanced search form
    $allowed = array_merge(
      array_keys($this::$AGGS),
      array('sort', 'sortDir')
    );

    // These get relayed as form field default values
    $ignored = array('repository');

    $this->setHiddenFields($request, $allowed, $ignored);
  }

  public function doSearch($request)
  {
    $this->setSort($request);

    $this->search->addAdvancedSearchFilters($this::$NAMES + array_keys($this->fieldOptions), $this->request->getParameterHolder()->getAll(), 'physicalObject');

    if (!empty($request->emptyField))
    {
      foreach ($this->getEsFields($request->emptyField) as $esField)
      {
        $this->search->queryBool->addMustNot(new \Elastica\Query\Exists($esField));
      }
    }

    $this->search->query->setQuery($this->search->queryBool);

    return QubitSearch::getInstance()->index->getType('QubitPhysicalObject')->search($this->search->getQuery(false));
  }

  public function execute($request)
  {
    if (!$this->context->user->hasCredential(array('contributor', 'editor', 'administrator'), FALSE))
    {
      QubitAcl::forwardUnauthorized();
    }

    if (!isset($request->limit))
    {
      $this->limit = sfConfig::get('app_hits_per_page');
    }

    $this->i18n = $this->context->i18n;

    $this->fieldOptions = array(
      'name'                         => $this->i18n->__('Nombre'),
      'physical_identifier'          => $this->i18n->__('Physical Identifier'),
      'type'                         => $this->i18n->__('Typo'),
      'typeStorage'                  => $this->i18n->__('Type storage'),
      'pyisicalPreservationStatus'   => $this->i18n->__('Physical preservation status'),
      'digitalPreservationStatus'    => $this->i18n->__('Digital preservation status'),
      'digitalStatus'                => $this->i18n->__('Digital status')
    );

    // If a global search has been requested, translate that into an advanced search
    if (isset($request->subquery))
    {
      $request->sq0 = $request->subquery;
    }

    parent::execute($request);

    // Prepare filter tags, form, and hidden fields/values
    $this->setFilterTagsAndForm($request);

    $resultSet = $this->doSearch($request);

    if ($request->getGetParameter('printReport'))
    {
      $this->setTemplate('printReportLoanObjects');

      $this->pager = new QubitSearchPager($resultSet);
      $this->pager->setPage($request->page ? $request->page : 1);
      $this->pager->setMaxPerPage($this->limit);
      $this->pager->init();
      return sfView::SUCCESS;
    }

    $this->pager = new QubitSearchPager($resultSet);
    $this->pager->setPage($request->page ? $request->page : 1);
    $this->pager->setMaxPerPage($this->limit);
    $this->pager->init();

    $this->populateAggs($resultSet);
  }
}
