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


class LoanAdvancedAction extends DefaultBrowseAction
{
  public static
    $NAMES = array(
      'type',
      'status',
      'repository',
      'search',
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
    );

  protected $processedDates = [];

  protected function dateWidget()
  {
    $widget = new sfWidgetFormInput;
    $widget->setAttribute('data-attach-datepicker', 'true');
    return $widget;
  }

  protected function addField($name)
  {
    switch ($name)
    {
      // List of terms of specific taxonomy
      case 'type':
        $this->form->setValidator($name, new sfValidatorString);
        $choices = [];
        $choices[null] = null;
        foreach (QubitTaxonomy::getTaxonomyTerms(QubitTaxonomy::LOAN_TYPE_ID) as $item)
        {
          $choices[$item->id] = $item->__toString();
        }
        $this->form->setWidget($name, new sfWidgetFormSelect(['choices' => $choices]));

        break;

      case 'status':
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
        $cacheKey = 'advanced-search:list-of-repositories:'.$this->context->user->getCulture();
        if ($cache->has($cacheKey))
        {
          $choices = $cache->get($cacheKey);
        }
        else
        {
          $choices = array();
          $choices[null] = null;
          foreach (QubitRepository::get($criteria) as $repository)
          {
            $choices[$repository->id] = $repository->__toString();
          }

          $cache->set($cacheKey, $choices, 3600);
        }

        $this->form->setValidator($name, new sfValidatorChoice(array('choices' => array_keys($choices))));
        $this->form->setWidget($name, new sfWidgetFormSelect(array('choices' => $choices)));

        break;

      // Range
      case 'exitStart':
      case 'exitEnd':
      case 'returnStart':
      case 'returnEnd':
      case 'expirationStart':
      case 'expirationEnd':
      case 'requestStart':
      case 'requestEnd':
        $this->form->setValidator($name, new sfValidatorString);
        $this->form->setWidget($name, $this->dateWidget());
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

  protected function getDateRangeConfiguration($dateFieldPrefix)
  {
    $fieldName = $dateFieldPrefix.ucfirst('overlapping');
    $overlapping = !!($this->form->getValue($fieldName));
    return [
        'overlapping' => $overlapping
    ];
  }

  protected function processField($field)
  {
    if (null === $value = $this->form->getValue($field->getName()))
    {
      return;
    }

    $name = $field->getName();
    $prefix = str_replace(['Start', 'End'], '', $name);
    if (!empty($prefix) && $prefix !== $name && empty($this->processedDates[$prefix]))
    {
      $this->processedDates[$prefix] = true;

      $start = $this->form->getValue($prefix.'Start');
      $end = $this->form->getValue($prefix.'End');

      $startDateQuery = null;
      if (!empty($start)) {
        $startDateQuery = new \Elastica\Query\Range($prefix.'Date', [
          'gte' => $start
        ]);
      }

      $endDateQuery = null;
      if (!empty($end)) {
        $endDateQuery = new \Elastica\Query\Range($prefix.'Date', [
          'lte' => $end
        ]);
      }

      if (empty($startDateQuery) || empty($endDateQuery))
      {
        if (!empty($startDateQuery))
        {
          $this->search->queryBool->addMust($startDateQuery);
        } else if (!empty($endDateQuery))
        {
          $this->serarhc->queryBool->addMust($endDateQuery);
        }
        return;
      }

      $dateQuery = new \Elastica\Query\BoolQuery();
      $conf = $this->getDateRangeConfiguration($prefix);

      if ($conf['overlapping'])
      {
        $dateQuery->addShould($startDateQuery);
        $dateQuery->addShould($endDateQuery);
        $dateQuery->setMinimumNumberShouldMatch(1);
      }
      else
      {
        $dateQuery->addMust($startDateQuery);
        $dateQuery->addMust($endDateQuery);
      }

      $this->search->queryBool->addMust($dateQuery);

      return;
    }

    switch ($name)
    {
      // Terms
      case 'type':
        $query = new \Elastica\Query\Term;
        $query->setTerm('loanTypeId', $value);
        $this->search->queryBool->addMust($query);
        break;

      case 'status':
        $query = new \Elastica\Query\Term;
        $query->setTerm('statusTypeId', $value);
        $this->search->queryBool->addMust($query);
        break;

      // Repository
      case 'repository':
        $query = new \Elastica\Query\Term;
        $query->setTerm('repository.id', $value);
        $this->search->queryBool->addMust($query);
        break;
    }
  }

  protected function parseQuery()
  {
    $this->search->queryBool = new \Elastica\Query\BoolQuery();
    $culture = $this->context->user->getCulture();
    $this->criterias = [];

    $count = -1;
    while (null !== $query = $this->request->getParameter('sq'.++$count))
    {
      if (empty($query)) continue;

      $field = $this->request->getParameter('sf'.$count, '_all');
      $operator = $this->request->getParameter('so'.$count, 'or');

      switch ($field)
      {
        case 'identifier':
          $queryField = new \Elastica\Query\QueryString($query);
          $queryField->setDefaultField('identifier');
          $queryField->setDefaultOperator('OR');

          break;

        case 'description':
          $queryField = new \Elastica\Query\QueryString($query);
          $queryField->setDefaultField('i18n.'.$culture.'.description');
          $queryField->setDefaultOperator('OR');

          break;

        case 'institutionResponsibleIdentifier':
          $queryField = new \Elastica\Query\QueryString($query);
          $queryField->setDefaultField('borrower.i18n.'.$culture.'.institutionResponsibleIdentifier');
          $queryField->setDefaultOperator('OR');

          break;

        case 'authorizedFormOfName':
          $queryField = new \Elastica\Query\QueryString($query);
          $queryField->setDefaultField('borrower.i18n.'.$culture.'.authorizedFormOfName');
          $queryField->setDefaultOperator('OR');

          break;

        case 'informationObjects':
          $queryField = new \Elastica\Query\QueryString($query);
          $queryField->setDefaultField('informationObjects');
          $queryField->setDefaultOperator('OR');

          break;

        case '_all':

        default:
          $queryField = new \Elastica\Query\QueryString($query);
          $queryField->setDefaultOperator('OR');
          arElasticSearchPluginUtil::setAllFields($queryField, $options = array('type' => 'loan'));

          break;
      }

      switch ($operator)
      {
        case 'not':
          $this->search->queryBool->addMustNot($queryField);

          break;

        case 'or':
          // Build boolean query with all the previous queries
          // and the new one as 'shoulds'
          $queryOr = new \Elastica\Query\BoolQuery();
          $queryOr->addShould($queryBool);
          $queryOr->addShould($queryField);

          $this->search->queryBool = new \Elastica\Query\BoolQuery();
          $this->search->queryBool->addMust($queryOr);

          break;

        case 'and':

        default: // First criteria falls here
          $this->search->queryBool->addMust($queryField);

          break;
      }

      $this->criterias[] = array(
        'query' => $query,
        'field' => $field,
        'operator' => $operator);
    }

    if (0 == count($this->search->queryBool->getParams()))
    {
      return;
    }

    return $this->search->queryBool;
  }

  public function processInput($input)
  {

    foreach ($input as $key => &$value)
    {
      if (strpos($key, 'Start') !== false || strpos($key, 'End') !== false)
      {
        // 2016 -> 2016-01-01
        if (strlen($value) == 4 && intval($value))
        {
          if (strpos($key, 'Start') !== false)
          {
            $value = substr($value, 0, 4).'-01-01';
          }
          else
          {
            $value = substr($value, 0, 4).'-12-31';
          }
        }
      }
    }
    return $input;
  }

  public function execute($request)
  {
    parent::execute($request);

    if ('print' == $request->getGetParameter('media'))
    {
      $this->getResponse()->addStylesheet('print-preview', 'last');
    }

    $this->form = new sfForm;
    $this->form->getValidatorSchema()->setOption('allow_extra_fields', true);

    foreach ($this::$NAMES as $name)
    {
      $this->addField($name);
    }

    // Bulding a \Elastica\Query\Bool object from the search criterias
    if (null !== $criterias = $this->parseQuery())
    {
      $this->queryBool->addMust($criterias);
    }

    // Process the input
    $input = $this->processInput($request->getRequestParameters() + $request->getGetParameters());

    // Stop if the input is not valid
    $this->form->bind($input);
    if (!$this->form->isValid())
    {
      return;
    }

    // Process sidebar filters (as sfForm fields)
    foreach ($this->form as $field)
    {
      if (isset($this->request[$field->getName()]))
      {
        $this->processField($field);
      }
    }

    // Stop execution if the query is empty
    //if (1 > count($this->search->query->queryBool->getParams()))
    //{
    //  return;
    //}

    if (empty($request->sort) || strpos($request->sort, '.') === false)
    {
      $request->sort = 'relevance.desc';
    }
    $sortSplit = explode('.', $request->sort);
    $sortField = $sortSplit[0];
    $sortDirection = $sortSplit[1];
    // Filter invalid input
    if (!in_array($sortDirection, ['asc', 'desc']) || !in_array($sortField, ['updatedAt', 'createdAt', 'identifier', 'exitDate', 'returnDate', 'requestDate'])) {
      $sortDirection = 'desc';
      $sortField = 'relevance';
    }
    switch ($sortField)
    {
      case 'relevance':
        break;
      case 'identifier':
        $field = 'identifier.untouched';
        $this->search->query->setSort(array($field => $sortDirection));
        break;
      default:
        $this->search->query->setSort([$sortField => $sortDirection]);
    }

    $this->search->query->setQuery($this->search->queryBool);

    // Filter drafts
    QubitAclSearch::filterDrafts($this->search->queryBool);

    // Filter Privates
    //QubitAclSearch::filterPrivates($this->search->queryBool);

    $this->culture = $this->context->user->getCulture();

    // Set filter
    //if (0 < count($this->filterBool->toArray()))
    //{
    //  $this->search->query->setPostFilter($this->filterBool);
    //}

    $resultSet = QubitSearch::getInstance()->index->getType('QubitLoan')->search($this->search->query);



    if ($request->getGetParameter('printReport')) {
        $this->setTemplate('printReport');
        $this->pager = new QubitSearchPager($resultSet);
        $this->pager->setPage($request->page ? $request->page : 1);
        $this->pager->setMaxPerPage($request->limit);
        $this->pager->init();
        return sfView::SUCCESS;
    }

    // Page results
    $this->pager = new QubitSearchPager($resultSet);
    $this->pager->setPage($request->page ? $request->page : 1);
    $this->pager->setMaxPerPage($request->limit);
    $this->pager->init();

  }
}
