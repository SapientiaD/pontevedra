<?php

/**
 * This file is part of Xercode Loan Plugin, made for manage loans in
 * Access to Memory (AtoM) software.
 *
 * @author Edgar Rodriguez <edgar.rodriguez@xercode.es>
 */

class BorrowerRequestAction extends sfAction
{
  public function execute($request)
  {
    $request->setRequestFormat('xml');

    $getParams = $this->request->getGetParameters();
    if (!isset($getParams['cardnumber']))
    {
      $request->setParameter('errorCode', 'cardnumberPresent');
      $request->setParameter('errorMsg', 'cardnumber is required');
      $this->forward('loan', 'error');
    }

    $borrower = new QubitBorrower;

    $borrower->authorizedFormOfName = $getParams['cardnumber'];

    $borrowerCheck = QubitBorrower::getByAuthorizedFormOfName($getParams['cardnumber']);
    if (NULL !== $borrowerCheck)
    {
      $this->statusResponse = "Not Ok";
      $this->idBorrower = $borrowerCheck->id;
    }
    else
    {

      $contactInformation = new QubitContactInformation;

      $contactInformation->contactPerson = $getParams['firstname'];
      $contactInformation->firstSurname = $getParams['lastname'];
      $contactInformation->streetAddress = $getParams['address'];
      $contactInformation->telephone = $getParams['phone'];
      $contactInformation->primaryContact = '1';

      $borrower->contactInformations[] = $contactInformation;
      $borrower->save();

      $this->statusResponse = "Ok";
      $this->idBorrower = $borrower->id;
    }

    $this->date = QubitOai::getDate();

  }
}
