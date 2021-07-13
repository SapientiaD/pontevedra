<?php
/**
 * This file is part of Xercode Loan Plugin, made for managing loans in
 * Access to Memory (AtoM) software.
 *
 * @author Edgar Rodriguez <edgar.rodriguez@xercode.es>
 */

class BorrowerBrowseAction extends sfAction
{
  public function execute($request)
  {
    if (!$this->context->user->hasCredential(array('contributor', 'editor', 'administrator'), false))
    {
      QubitAcl::forwardUnauthorized();
    }

    if (!isset($request->limit))
    {
      $request->limit = sfConfig::get('app_hits_per_page');
    }

    if (!isset($request->sort))
    {
      if ($this->getUser()->isAuthenticated())
      {
        $request->sort = sfConfig::get('app_sort_browser_user');
      }
      else
      {
        $request->sort = sfConfig::get('app_sort_browser_anonymous');
      }
    }

    $criteria = new Criteria;

    // Do source culture fallback
    $criteria = QubitCultureFallback::addFallbackCriteria($criteria, 'QubitActor');

    if (isset($request->subquery))
    {
      $criteria->addJoin(QubitBorrower::ID, QubitActorI18n::ID);
      $criteria->add(QubitActorI18n::CULTURE, $this->context->user->getCulture());
      $criteria->add(QubitActorI18n::AUTHORIZED_FORM_OF_NAME, "%$request->subquery%", Criteria::LIKE);
    }

    if (empty($request->sort) || strpos($request->sort, '.') === false)
    {
      $request->sort = 'updatedAt.desc';
    }

    $sortSplit = explode('.', $request->sort);
    $sortField = $sortSplit[0];
    $sortDirection = $sortSplit[1];
    // Filter invalid input
    if (!in_array($sortDirection, ['asc', 'desc']) || !in_array($sortField, ['updatedAt', 'createdAt', 'authorizedFormOfName'])) {
      $sortDirection = 'desc';
      $sortField = 'updatedAt';
    }
    switch ($sortField)
    {
      case 'authorizedFormOfName':
        $field = 'authorized_form_of_name';
        break;
      case 'createdAt':
        $field = QubitObject::CREATED_AT;
        break;
      case 'updatedAt':
      default:
        $field = QubitObject::UPDATED_AT;
    }

    if ($sortDirection === 'asc')
    {
      $criteria->addAscendingOrderByColumn($field);
    } else {
      $criteria->addDescendingOrderByColumn($field);
    }

    // Page results
    $this->pager = new QubitPager('QubitBorrower');
    $this->pager->setCriteria($criteria);
    $this->pager->setMaxPerPage($request->limit);
    $this->pager->setPage($request->page);
  }
}
