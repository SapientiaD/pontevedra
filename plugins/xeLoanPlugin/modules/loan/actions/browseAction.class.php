<?php

/**
 * This file is part of Xercode Loan Plugin, made for manage loans in
 * Access to Memory (AtoM) software.
 *
 * @author Edgar Rodriguez <edgar.rodriguez@xercode.es>
 */

class LoanBrowseAction extends DefaultBrowseAction
{
  const INDEX_TYPE = 'QubitLoan';

  public static
    $NAMES = array(
      'loantypes',
      'loanstatus',
      'repository',
      'emptyField',
      'exitStart',
      'exitEnd',
      'exitOverlapping',
      'returnStart',
      'returnEnd',
      'returnOverlapping',
      'expirationStart',
      'expirationEnd',
      'expirationOverlapping',
      'requestStart',
      'requestEnd',
      'requestOverlapping'
    ),

    $FILTERTAGS = array(
      'repository' => array('model' => 'QubitRepository'),
      'loantypes'  => array('model' => 'QubitTerm'),
      'loanstatus' => array('model' => 'QubitTerm'),
      'emptyField' => array()
    ),

    $AGGS = array(
      'loantypes' =>
      array(
        'type'  => 'term',
        'field' => 'loanTypeId',
        'size'  => 10
      ),
      'loanstatus' =>
      array(
        'type' => 'term',
        'field' => 'statusTypeId',
        'size' => 10
      ),
      'repository' =>
      array(
        'type' => 'term',
        'field' => 'repository.id',
        'filter' => array('hideDrafts', 'hidePrivates'),
        'size' => 10
      )
    );

  protected $processedDates = [];

  protected function dateWidget()
  {
    $widget = new sfWidgetFormInput;
    $widget->setAttribute('data-attach-datepicker', 'true');
    return $widget;
  }

  protected function addField($name, $request)
  {
    switch ($name)
    {
      // List of terms of specific taxonomy
      case 'loantypes':
        $this->form->setValidator($name, new sfValidatorString);
        $choices = [];
        $choices[null] = null;
        foreach (QubitTaxonomy::getTaxonomyTerms(QubitTaxonomy::LOAN_TYPE_ID) as $item)
        {
          $choices[$item->id] = $item->__toString();
        }
        $this->form->setWidget($name, new sfWidgetFormSelect(['choices' => $choices]));

        break;

      case 'loanstatus':
        $this->form->setValidator($name, new sfValidatorString);
        $choices = [];
        $choices[null] = null;
        foreach (QubitTaxonomy::getTaxonomyTerms(QubitTaxonomy::LOAN_STATUS_ID) as $item)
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

      // Range
      case 'exitStart':
        $this->form->setWidget($name, new sfWidgetFormInput(array(), array('placeholder' => 'AAAA-MM-DD')));
      case 'exitEnd':
      case 'returnStart':

      case 'returnEnd':
      case 'expirationStart':
      case 'expirationEnd':
      case 'requestStart':
      case 'requestEnd':
        $this->form->setValidator($name, new sfValidatorString);
        $this->form->setWidget($name, new sfWidgetFormInput(array(), array('placeholder' => 'AAAA-MM-DD')));
        $this->form->setValidator($name, new sfValidatorDate(array(
          'date_format' => '/^(?P<year>\d{4})-(?P<month>\d{2})-(?P<day>\d{2})$/',
          'date_format_error' => 'YYYY-MM-DD')));
        if (strpos($name, 'Start') !== false)
        {
          $this->form->getWidgetSchema()->{$name}->setLabel($this->context->i18n->__('Start'));
        }
        else
        {
          $this->form->getWidgetSchema()->{$name}->setLabel($this->context->i18n->__('End'));
        }

        break;

      case 'exitOverlapping':
      case 'returnOverlapping':
      case 'expirationOverlapping':
      case 'requestOverlapping':
        $choices = array(
          '' => $this->context->i18n->__('Non-overlapping (starting after start and ending before end)'),
          'overlapping' => $this->context->i18n->__('Overlapping (starting after start or ending before end)')
        );
        $this->form->setValidator($name, new sfValidatorChoice(array('choices' => array_keys($choices))));
        $this->form->setWidget($name, new sfWidgetFormSelectRadio(array('choices' => $choices, 'label' => false)));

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

      case 'loantypes':

      case 'loanstatus':
        $ids = array_column($buckets, 'key');
        $criteria = new Criteria;
        $criteria->add(QubitTerm::ID, $ids, Criteria::IN);

        foreach (QubitTerm::get($criteria) as $item)
        {
          $buckets[array_search($item->id, $ids)]['display'] = $item->getName(array('cultureFallback' => true));
        }

        break;

      default:
        return parent::populateFacet($name, $buckets);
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
        $this->search->query->addSort(array('identifier.untouched' => $request->sortDir));

        break;

      case 'referenceCode':
        $this->search->query->addSort(array('referenceCode.untouched' => $request->sortDir));

        break;

      case 'alphabetic':
        $field = sprintf('i18n.%s.title.alphasort', $this->selectedCulture);
        $this->search->query->addSort(array($field => $request->sortDir));

        break;

      case 'exitDate':
        $this->search->query->setSort(array('exitDate' => $request->sortDir));

        break;

      case 'returnDate':
        $this->search->query->setSort(array('returnDate' => $request->sortDir));

        break;

      case 'requestDate':
        $this->search->query->setSort(array('requestDate' => $request->sortDir));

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

    // Add advanced form filter to the query
    $this->search->addAdvancedSearchFilters($this::$NAMES + array_keys($this->fieldOptions), $this->request->getParameterHolder()->getAll(), 'loan');

    // Filter out results if a specific field isn't empty
    if (!empty($request->emptyField))
    {
      foreach ($this->getEsFields($request->emptyField) as $esField)
      {
        $this->search->queryBool->addMustNot(new \Elastica\Query\Exists($esField));
      }
    }

    $this->search->query->setQuery($this->search->queryBool);

    return QubitSearch::getInstance()->index->getType('QubitLoan')->search($this->search->getQuery(false));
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
      'identifier'                       => $this->i18n->__('Identifier'),
      'description'                      => $this->i18n->__('Description'),
      'institutionResponsibleIdentifier' => $this->i18n->__('Borrower identification'),
      'authorizedFormOfName'             => $this->i18n->__('Borrower name'),
      'informationObjects'               => $this->i18n->__('Archival description')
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
