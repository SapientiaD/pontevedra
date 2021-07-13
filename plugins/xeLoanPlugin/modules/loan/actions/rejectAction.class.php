<?php

/**
 * This file is part of Xercode Loan Plugin, made for manage loans in
 * Access to Memory (AtoM) software.
 *
 * @author Edgar Rodriguez <edgar.rodriguez@xercode.es>
 */

class LoanRejectAction extends sfAction
{
  public function execute($request)
  {
    $this->form = new sfForm;

    $this->resource = $this->getRoute()->resource;

    if (!$this->resource->repositoryId)
    {
      QubitAcl::forwardUnauthorized();
    }

    $repository = QubitRepository::getById($this->resource->repositoryId);
    if (!QubitAcl::check($repository, 'loan'))
    {
      QubitAcl::forwardUnauthorized();
    }
    /**
        if (!QubitAcl::check($this->resource, 'update'))
        {
            QubitAcl::forwardUnauthorized();
        }
     **/
    //Check if Action is locked by loan
    if (!in_array($this->resource->statusTypeId, array(QubitTerm::LOAN_STATUS_REQUESTED)))
    {
      $this->redirect(array($this->resource, 'module' => 'loan', 'action' => 'forbidden'));
    }

    $criteria = new Criteria;
    $criteria->add(QubitRelation::OBJECT_ID, $this->resource->id);
    $criteria->addJoin(QubitRelation::SUBJECT_ID, QubitLoan::ID);

    if ($request->isMethod('post'))
    {
      $this->resource->reject();

      $this->redirect(array($this->resource, 'module' => 'loan'));
    }
  }
}
