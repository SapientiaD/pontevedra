<?php

/**
 * This file is part of Xercode Loan Plugin, made for manage loans in
 * Access to Memory (AtoM) software.
 *
 * @author Edgar Rodriguez <edgar.rodriguez@xercode.es>
 */

class LoanDeleteAction extends sfAction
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
        if (!QubitAcl::check($this->resource, 'delete'))
        {
            QubitAcl::forwardUnauthorized();
        }**/

    //Check if Action is locked by loan
    if (QubitLoan::isLoaned($this->resource))
    {
      $this->redirect(array($this->resource, 'module' => 'informationobject', 'action' => 'locked'));
    }

    $criteria = new Criteria;
    $criteria->add(QubitRelation::OBJECT_ID, $this->resource->id);
    $criteria->addJoin(QubitRelation::SUBJECT_ID, QubitLoan::ID);

    if ($request->isMethod('delete'))
    {
      foreach (QubitRelation::getBySubjectOrObjectId($this->resource->id) as $item)
      {
        $item->delete();
      }

      $this->resource->delete();

      $this->redirect(array('module' => 'loan', 'action' => 'list'));
    }
  }
}
