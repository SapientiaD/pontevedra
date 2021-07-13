<?php

/**
 * This file is part of Xercode Loan Plugin, made for manage loans in
 * Access to Memory (AtoM) software.
 *
 * @author Edgar Rodriguez <edgar.rodriguez@xercode.es>
 */

class LoanRequestAction extends sfAction
{
  public function execute($request)
  {
    $request->setRequestFormat('xml');

    $getParams = $this->request->getGetParameters();
    if (!isset($getParams['io']))
    {
      $request->setParameter('errorCode', 'ioNotPresent');
      $request->setParameter('errorMsg', 'Information Object identifier is required');
      $this->forward('loan', 'error');
    }
    if (!isset($getParams['borrower']))
    {
      $request->setParameter('errorCode', 'borrowerNotPresent');
      $request->setParameter('errorMsg', 'Borrower identifier is required');
      $this->forward('loan', 'error');
    }

    $informationObject = QubitInformationObject::getByInstitutionResponsibleIdentifier($getParams['io']);
    if (!isset($informationObject))
    {
      $request->setParameter('errorCode', 'ioNotValid');
      $request->setParameter('errorMsg', 'Information Object identifier not valid');
      $this->forward('loan', 'error');
    }

    $borrower = QubitBorrower::getByAuthorizedFormOfName($getParams['borrower']);
    if (!isset($borrower))
    {
      $request->setParameter('errorCode', 'borrowerNotValid');
      $request->setParameter('errorMsg', 'Borrower identifier not valid');
      $this->forward('loan', 'error');
    }

    $this->resource = new QubitLoan;
    $this->resource->requestDate = date('Y-m-d');
    $this->resource->loanTypeId = QubitTerm::LOAN_STATUS_REQUESTED;

    $relationIo = new QubitRelation;
    $relationIo->subjectId = $informationObject->id;
    $relationIo->typeId = QubitTerm::LOAN_ID;
    $this->resource->relationsRelatedByobjectId[] = $relationIo;

    $relationBorrower = new QubitRelation;
    $relationBorrower->objectId = $borrower->id;
    $relationBorrower->typeId = QubitTerm::BORROWER_ID;
    $this->resource->relationsRelatedBysubjectId[] = $relationBorrower;

    if (isset($getParams['notes']))
    {
      $note = new QubitNote;
      $note->content = $getParams['notes'];
      $note->typeId = QubitTerm::LOAN_PRIVATE_NOTE_ID;
      $note->userId = QubitUser::getSystemAdmin()->id;

      $this->resource->notes[] = $note;
    }

    $this->resource->save();

    $this->date = QubitOai::getDate();
    $this->idLoan = $this->resource->id;
  }
}
