<?php

/**
 * This file is part of Xercode Loan Plugin, made for manage loans in
 * Access to Memory (AtoM) software.
 *
 * @author Edgar Rodriguez <edgar.rodriguez@xercode.es>
 */

class HighlightBrowseAction extends DefaultBrowseAction
{

  public function execute($request)
  {
    if (!$this->context->user->hasCredential(array('contributor', 'editor', 'administrator'), FALSE))
    {
      QubitAcl::forwardUnauthorized();
    }

    if (!isset($request->limit))
    {
      $request->limit = sfConfig::get('app_hits_per_page');
    }
    parent::execute($request);

    $queryBool = new \Elastica\Query\BoolQuery();
    $queryBool->addShould(new \Elastica\Query\MatchAll());
    $queryBool->addMust(new \Elastica\Query\Term(array('highlight' => TRUE)));

    $this->search->query->setQuery($queryBool);

    $this->culture = $this->context->user->getCulture();
    $this->search->query->setSource(array('slug', 'referenceCode', sprintf('i18n.%s.title', $this->culture), sprintf('i18n.%s.institutionResponsibleIdentifier', $this->culture)));


    $resultSet = QubitSearch::getInstance()->index->getType('QubitInformationObject')->search($this->search->query);

    $this->pager = new QubitSearchPager($resultSet);
    $this->pager->setPage($request->page ? $request->page : 1);
    $this->pager->setMaxPerPage($request->limit);
    $this->pager->init();
  }
}
