<?php


class BorrowerLoanListAction extends sfAction
{
  // Arrays not allowed in class constants
  public static
    $NAMES = array(
      'sortBy',
        'compareWith',
        'beginDate',
        'endDate',
        'loanStatus',
        'repository'
    );

  protected function addField($name)
  {
    switch ($name)
    {
      case 'sortBy':
      case 'compareWith':
        $choices = array(
          'requestDate' => $this->context->i18n->__('Request date'),
          'exitDate' => $this->context->i18n->__('Exit date'),
          'returnDate' => $this->context->i18n->__('Return date'),
          'expirationDate' => $this->context->i18n->__('ExpirationDate')
        );

        if ($this->getUser()->isAuthenticated())
        {
            // @TODO
        }

        $this->form->setDefault($name, 'exitDate');
        $this->form->setValidator($name, new sfValidatorChoice(array('choices' => array_keys($choices))));
        $this->form->setWidget($name, new sfWidgetFormChoice(array(
          'expanded' => true,
          'choices' => $choices)));

        break;

      case 'beginDate':
        $dt = new DateTime;
        $this->form->setValidator($name, new sfValidatorDate(array(
          'date_format' => '/^(?P<year>\d{4})-(?P<month>\d{2})-(?P<day>\d{2})$/',
          'date_format_error' => 'AAAA-MM-DD')));
        $this->form->setWidget($name, new sfWidgetFormInput);

        break;

      case 'endDate':
        $dt = new DateTime;
        $this->form->setValidator($name, new sfValidatorDate());
        $this->form->setValidator($name, new sfValidatorDate(array(
          'date_format' => '/^(?P<year>\d{4})-(?P<month>\d{2})-(?P<day>\d{2})$/',
          'date_format_error' => 'AAAA-MM-DD')));
        $this->form->setWidget($name, new sfWidgetFormInput);

        break;

      case 'loanStatus':
        $this->form->setValidator('loanStatus', new sfValidatorString);

        $choices = array();
        $choices[null] = null;
        foreach (QubitTaxonomy::getTermsById(QubitTaxonomy::LOAN_STATUS_ID) as $item)
        {
          $choices[$item->id] = $item;
        }

        $this->form->setWidget('loanStatus', new sfWidgetFormSelect(array('choices' => $choices)));

        break;

      case 'repository':
        // Get list of repositories
        $criteria = new Criteria;

        // Do source culture fallback
        $criteria = QubitCultureFallback::addFallbackCriteria($criteria, 'QubitActor');

        // Ignore root repository
        $criteria->add(QubitActor::ID, QubitRepository::ROOT_ID, Criteria::NOT_EQUAL);

        $criteria->addAscendingOrderByColumn('authorized_form_of_name');

        $cache = QubitCache::getInstance();
        $cacheKey = 'loan-list:list-of-repositories:'.$this->context->user->getCulture();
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

    }
  }

  public function execute($request)
  {
    $this->resource = $this->getRoute()->resource;
    if (!isset($this->resource))
    {
      $this->forward404();
    }

    $this->form = new sfForm;

    foreach ($this::$NAMES as $name)
    {
      $this->addField($name);
    }

    if ($request->isMethod('post'))
    {
      $this->form->bind($request->getPostParameters());
      if ($this->form->isValid())
      {
        $this->generateReport($request);

        if (0 < $this->pager->getNbResults())
        {
          $this->params = $this->form->getValues();
          $this->culture = $this->context->user->getCulture();
          $this->setTemplate('printReport');
          return sfView::SUCCESS;
        }
        else
        {
          return sfView::ERROR;
        }
      }
    }

    return 'Criteria';
  }

  public function generateReport($request)
  {
    $query = new \Elastica\Query();
    $queryBool = new \Elastica\Query\BoolQuery();

    // Filter by this borrower
    $queryBool->addMust(new \Elastica\Query\Term(['borrower.id' =>$this->resource->id]));

    // Filter by date interval
    $dateField = $this->form->getValue('compareWith');
    $beginDate = $this->form->getValue('beginDate');
    $endDate = $this->form->getValue('endDate');
    if (!empty($dateField) && (!empty($beginDate) || !empty($endDate)))
    {
      $dateFilter = $this->filterByDateInterval($dateField, $beginDate, $endDate);
      $queryBool->addMust($dateFilter);
    }

    // Filter by loanStatus
    $loanStatus = $this->form->getValue('loanStatus');
    if (!empty($loanStatus))
    {
      $queryBool->addMust(new \Elastica\Query\Term(['statusTypeId' => $loanStatus]));
    }

    // Filter by repository
    $repositoryId = $this->form->getValue('repository');
    if (!empty($repositoryId))
    {
      $queryBool->addMust(new \Elastica\Query\Term(['repository.id' => $repositoryId]));
    }

    // Sorting
    $sortBy = $this->form->getValue('sortBy');
    $query->setSort([$sortBy => 'desc']);

    $query->setQuery($queryBool);
    $resultSet = QubitSearch::getInstance()->index->getType('QubitLoan')->search($query);

    $this->resultados = QubitSearch::getInstance()->index->getType('QubitLoan')->search($query,10000);
    // Page results
    $this->pager = new QubitSearchPager($resultSet);

    $this->pager->setPage($request->page ? $request->page : 1);
    $this->pager->setMaxPerPage($request->limit);
    $this->pager->init();
  }

  protected function filterByDateInterval($fieldDate = 'exitDate', $beginDate = null, $endDate = null)
  {
    $params = [];
    if (!empty($beginDate) && ($beginDateDT = new DateTime($beginDate)))
    {
      $params['gte'] = arElasticSearchPluginUtil::convertDate($beginDateDT);
    }
    if (!empty($endDate) && ($endDateDT = new DateTime($endDate)))
    {
      $params['lte'] = arElasticSearchPluginUtil::convertDate($endDateDT);
    }

    return new \Elastica\Query\Range($fieldDate, $params);
  }
}
