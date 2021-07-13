<?php

/**
 * This file is part of Xercode Loan Plugin, made for manage loans in
 * Access to Memory (AtoM) software.
 *
 * @author Edgar Rodriguez <edgar.rodriguez@xercode.es>
 */

class LoanAnularAction extends sfAction
{
  public function execute($request)
  {
    $request->setRequestFormat('xml');

    $getParams = $this->request->getGetParameters();
    if (!isset($getParams['loan']))
    {
      $request->setParameter('errorCode', 'loanIdNotPresent');
      $request->setParameter('errorMsg', 'Loan id is required');
      $this->forward('loan', 'error');
    }

    $loan = QubitLoan::getById($getParams['loan']);

    //Check if Action is locked by loan
    if (!in_array($loan->statusTypeId, array(QubitTerm::LOAN_STATUS_REQUESTED)))
    {
      $request->setParameter('errorCode', 'actionForbidden');
      $request->setParameter('errorMsg', 'This loan is locked, it can`t be annulled');
      $this->forward('loan', 'error');
    }

    $this->date = QubitOai::getDate();
    $loan->annul();
    $this->idLoan = $loan->id;
    $this->status = $loan->getLoanStatus();
  }
}
