<?php

/**
 * This file is part of Xercode Loan Plugin, made for manage loans in
 * Access to Memory (AtoM) software.
 *
 * @author Edgar Rodriguez <edgar.rodriguez@xercode.es>
 */

class LoanListAction extends sfAction
{
  public function execute($request)
  {
    if (!$this->context->user->hasCredential(array('contributor','editor','administrator'), false))
    {
      QubitAcl::forwardUnauthorized();
    }

    if (!isset($request->limit))
    {
      $request->limit = sfConfig::get('app_hits_per_page');
    }

    $criteria = new Criteria;
    $criteria->addDescendingOrderByColumn(QubitObject::UPDATED_AT);

    $this->redirect(array('module' => 'loan', 'action' => 'browse'));

    //        if (isset($request->subquery))
    //        {
    //
    //        }

  }
}
