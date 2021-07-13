<?php

/**
 * This file is part of Xercode Loan Plugin, made for manage loans in
 * Access to Memory (AtoM) software.
 *
 * @author Edgar Rodriguez <edgar.rodriguez@xercode.es>
 */

class LoanSelectRepoAction extends sfAction
{
  public function execute($request)
  {
    if (!$this->getUser()->isAuthenticated())
    {
      return sfView::NONE;
    }

    $this->repositories = QubitRepository::getAllowedRepos('update');
  }
}
