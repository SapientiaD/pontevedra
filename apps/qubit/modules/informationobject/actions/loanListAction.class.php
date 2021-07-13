<?php


class InformationObjectLoanListAction extends sfAction
{
  // Arrays not allowed in class constants
  public static
    $NAMES = array(
      'sortBy',
      'compareWith',
      'beginDate',
      'endDate',
      'loanStatus'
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
      case 'endDate':
        $dt = new DateTime;
        $this->form->setDefault($name, $dt->format('d-m-Y'));
        $this->form->setValidator($name, new sfValidatorDate());
        $this->form->setWidget($name, new sfWidgetFormInput);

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

        if (0 < count($this->results))
        {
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
    $this->results = array();
    $this->resultCount = 0;
    $loans = QubitRelation::getRelationsBySubjectId($this->resource->id, array('typeId' => QubitTerm::LOAN_ID));
    
    foreach($loans as $item)
    {
      $this->results[$item->object->id] = QubitLoan::getById($item->object->id)->toArray();
      $this->results[$item->object->id]['informationObjects'] = QubitSearch::getInstance()->index->getType('QubitLoan')->getDocument($item->object->id)->getData()['informationObjects'];
      $this->resultCount++;
    }   
    
    // filter by date interval
    $dateField = $this->form->getValue('compareWith');
    if ($dateField != NULL)
    {
      $arrayResult = $this->filterByDateInterval(
        $this->results,
        $dateField,
        $this->form->getValue('beginDate'),
        $this->form->getValue('endDate'));
        
      $this->results = $arrayResult;
    }
    
    // filter by the loanStatus selected
    $loanStatus = $this->form->getValue('loanStatus');
    if ($loanStatus != NULL) 
    {
      $params = $this->context->routing->parse(Qubit::pathInfo($loanStatus));
      $statusTypeId = $params['_sf_route']->resource->id;
        
      $arrayResult = array_filter($this->results, function($item) use ($statusTypeId){
        return ($item['statusTypeId'] == $statusTypeId);            
      });
        
      $this->results = $arrayResult;
    }    
    else 
    { // filter by any of the "Active loan" status: loaned, renewed or expired
      $arrayResult = array_filter($this->results, function($item) {
        return (($item['statusTypeId'] != QubitTerm::LOAN_STATUS_RETURNED) &&
                ($item['statusTypeId'] != QubitTerm::LOAN_STATUS_REQUESTED));            
      });
        
      $this->results = $arrayResult;
       
    }
    
    
    // Sort items by selected criteria
    $sortBy = $this->form->getValue('sortBy');
    uasort($this->results, function($a, $b) use ($sortBy) {
      $dateA = new DateTime($a[$sortBy]);
      $dateB = new DateTime($b[$sortBy]);
      if ($dateA == $dateB)
      {
        return 0;
      }

      return ($dateA < $dateB) ? -1 : 1;
    });
    
  }
  
  // Filter an array of QubitLoan by the date field in $fieldate, in the range of dates 
  // between $beginDate and $endDate
  protected function filterByDateInterval($arrayLoans, $fieldDate = 'exitDate', $beginDate = null, $endDate = null) 
  {
    if (is_array($arrayLoans) && (count($arrayLoans)>0))
    {
      if ($beginDate && $endDate)
      {
        $dtBegin = new DateTime($beginDate);
        $dtEnd   = new DateTime($endDate); 
        
        foreach ($arrayLoans as $key => $loan)
        {
          $dateLoan = new DateTime($loan[$fieldDate]);
          if ( ($dateLoan < $dtBegin) ||
               ($dateLoan > $dtEnd) )
          {
            unset($arrayLoans[$key]);
          }
        }
      }        
      if ($beginDate && !$endDate)
      {
        $dtBegin = new DateTime($beginDate);            
        
        foreach ($arrayLoans as $key => $loan)
        {
          $dateLoan = new DateTime($loan[$fieldDate]);
          if ($dateLoan < $dtBegin)
          {
            unset($arrayLoans[$key]);
          }
        }
      }
      if (!$beginDate && $endDate)
      {
        $dtEnd = new DateTime($endDate);            
        
        foreach ($arrayLoans as $key => $loan)
        {
          $dateLoan = new DateTime($loan[$fieldDate]);
          if ($dateLoan > $dtEnd)
          {
            unset($arrayLoans[$key]);
          }
        }
      }
        
      return $arrayLoans;
    }
  }
}
