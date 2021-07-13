<?php

/**
 * This file is part of Xercode Loan Plugin, made for manage loans in
 * Access to Memory (AtoM) software.
 *
 * @author Edgar Rodriguez <edgar.rodriguez@xercode.es>
 */

class BorrowerQueryAction extends sfAction
{
  public function execute($request)
  {
    $request->setRequestFormat('xml');

    $getParams = $this->request->getGetParameters();
    if (!isset($getParams['cardnumber']))
    {
      $request->setParameter('errorCode', 'cardNumberNotPresent');
      $request->setParameter('errorMsg', 'cardNumber is required');
      $this->forward('loan', 'error');
    }

    $this->borrower = QubitBorrower::getByAuthorizedFormOfName($getParams['cardnumber']);
    if (!isset($this->borrower))
    {
      $request->setParameter('errorCode', 'cardNumberNotValid');
      $request->setParameter('errorMsg', 'Cardnumber does not exist');
      $this->forward('loan', 'error');
    }

    $this->date = QubitOai::getDate();
    $this->cardnumber = $getParams['cardnumber'];

  }
}
