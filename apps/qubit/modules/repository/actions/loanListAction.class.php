<?php


class RepositoryLoanListAction extends sfAction
{
  // Arrays not allowed in class constants
  public static
    $NAMES = array(
      'sortBy',
      'loanStatus',
      'loanType',
      'beginDate',
      'endDate',
      'compareWith'
    );

  protected function addField($name)
  {
    switch ($name)
    {
      case 'sortBy':
      case 'compareWith';
        $choices = array(        
          null    => null,
          'exitDate' => $this->context->i18n->__('Exit date'),
          'returnDate' => $this->context->i18n->__('Return date'),
          'requestDate' => $this->context->i18n->__('Request date')
        );

        if ($this->getUser()->isAuthenticated())
        {
            // @TODO
        }

        $this->form->setValidator($name, new sfValidatorChoice(array('choices' => array_keys($choices))));
        $this->form->setWidget($name, new sfWidgetFormChoice(array('choices' => $choices)));

        break;
      case 'loanStatus':
          $this->form->setValidator('loanStatus', new sfValidatorString);
          
          $choices = array();
          $choices[null] = null;
          foreach (QubitTaxonomy::getTermsById(QubitTaxonomy::LOAN_STATUS_ID) as $item)
          {
              $choices[$this->context->routing->generate(null, array($item, 'module' => 'term'))] = $item;
          }
          
          $this->form->setWidget('loanStatus', new sfWidgetFormSelect(array('choices' => $choices)));
        break;
      case 'loanType':
          $this->form->setValidator('loanType', new sfValidatorString);
          $choices = array();
          $choices[null] = null;
          foreach (QubitTaxonomy::getTermsById(QubitTaxonomy::LOAN_TYPE_ID) as $item)
          {
            $choices[$this->context->routing->generate(null, array($item, 'module' => 'term'))] = $item;
          }

          $this->form->setWidget('loanType', new sfWidgetFormSelect(array('choices' => $choices)));

          break;
      case 'beginDate':
      case 'endDate':
          $dt = new DateTime;
          $this->form->setDefault($name, $dt->format('d-m-Y'));
          $this->form->setValidator($name, new sfValidatorDate());
          $this->form->setWidget($name, new sfWidgetFormInput);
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
        
        if (0 < count($this->loans))
        {
          $this->culture = $this->context->user->getCulture(); 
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
      
    $queryBool = new \Elastica\Query\BoolQuery();
    $queryBool->addShould(new \Elastica\Query\MatchAll());
    $queryBool->addMust(new \Elastica\Query\Term(array('repository.id' => $this->resource->id)));
    
    $this->filterString = array();
    
    $loanStatus = $this->form->getValue('loanStatus');
    if ($loanStatus != NULL)
    {        
        $params = $this->context->routing->parse(Qubit::pathInfo($loanStatus));
        $statusTypeId = $params['_sf_route']->resource->id;
        $this->filterString['Status of the loan'] = QubitTerm::getById($statusTypeId);
        $queryBool->addMust(new \Elastica\Query\Term(array('statusTypeId'=> $statusTypeId)));
    }
    
    $loanType = $this->form->getValue('loanType');
    if ($loanType != NULL)
    {        
        $params = $this->context->routing->parse(Qubit::pathInfo($loanType));
        $loanTypeId = $params['_sf_route']->resource->id;
        $this->filterString['Status of the loan'] = QubitTerm::getById($loanTypeId);
        $queryBool->addMust(new \Elastica\Query\Term(array('loanTypeId'=> $loanTypeId)));
    }
    
    $query = new \Elastica\Query($queryBool);
    // $query->setSize(0) for unlimitted size of results doesn't work. 10000 is a very big size in this case.
    $query->setSize(10000);

    $orderBy = $this->form->getValue('sortBy');
    if ($orderBy != NULL){
        $this->filterString['Order by'] = $orderBy;
        $query->addSort(array($orderBy => array('order' => 'asc')));
    }
    
    $dateField = $this->form->getValue('compareWith');
    if ($dateField != NULL) {        
        $this->filterString['Date range'] = "[" . $this->form->getValue('beginDate') . " <=> " . $this->form->getValue('endDate') . "]";
        $queryFilter = new \Elastica\Query\Range($dateField, array('from' => $this->form->getValue('beginDate'),
                                                                    'to' => $this->form->getValue('endDate')));
        $query->setPostFilter($queryFilter);
    }
    
    
    $this->loans = QubitSearch::getInstance()->index->getType('QubitLoan')->search($query);
    
//    foreach ($informationObjects->getResults() as $hit)
//    {
//        $doc = $hit->getData();
//        $loans = QubitRelation::getRelationsBySubjectId($hit->getId(), array('typeId' => QubitTerm::LOAN_ID));        
//        
//        foreach($loans as $item)
//        {
//            $this->results[$doc['identifier']][] = QubitLoan::getById($item->object->id);
//            $this->resultCount++;
//        }
//    }
   
  }
}
