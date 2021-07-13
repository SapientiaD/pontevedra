<?php

/**
 * This file is part of Xercode Loan Plugin, made for manage loans in
 * Access to Memory (AtoM) software.
 *
 * @author Edgar Rodriguez <edgar.rodriguez@xercode.es>
 */

class LoanQueryAction extends sfAction
{
  public function execute($request)
  {
    $request->setRequestFormat('xml');

    $getParams = $this->request->getGetParameters();
    if (!isset($getParams['borrower']))
    {
      $request->setParameter('errorCode', 'borrowerNotPresent');
      $request->setParameter('errorMsg', 'Borrower identifier is required');
      $this->forward('loan', 'error');
    }
    $borrower = QubitBorrower::getByAuthorizedFormOfName($getParams['borrower']);
    if (!isset($borrower))
    {
      $request->setParameter('errorCode', 'borrowerNotValid');
      $request->setParameter('errorMsg', 'Borrower identifier not valid');
      $this->forward('loan', 'error');
    }

    $this->date = QubitOai::getDate();
    $this->idBorrower = $borrower->id;
  }
}
