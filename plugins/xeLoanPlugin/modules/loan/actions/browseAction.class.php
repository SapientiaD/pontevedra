<?php

/**
 * This file is part of Xercode Loan Plugin, made for manage loans in
 * Access to Memory (AtoM) software.
 *
 * @author Edgar Rodriguez <edgar.rodriguez@xercode.es>
 */

class LoanBrowseAction extends DefaultBrowseAction
{
  const INDEX_TYPE = 'QubitLoan';

  public static
    $AGGS = array(
      'loantypes' =>
      array(
        'type'  => 'term',
        'field' => 'loanTypeId',
        'size'  => 10
      ),
      'loanstatus' =>
      array(
        'type' => 'term',
        'field' => 'statusTypeId',
        'size' => 10
      ),
      'repos' =>
      array(
        'type' => 'term',
        'field' => 'repository_loan.id.keyword',
        'filter' => array('hideDrafts', 'hidePrivates'),
        'size' => 10
      )
    );

  protected function populateAgg($name, $buckets)
  {
    switch ($name)
    {
      case 'repos':
        $ids = array_column($buckets, 'key');
        $criteria = new Criteria;
        $criteria->add(QubitRepository::ID, $ids, Criteria::IN);

        foreach (QubitRepository::get($criteria) as $item)
        {
          $buckets[array_search($item->id, $ids)]['display'] = $item->__toString();
        }

        break;

      case 'loantypes':

      case 'loanstatus':
        $ids = array_column($buckets, 'key');
        $criteria = new Criteria;
        $criteria->add(QubitTerm::ID, $ids, Criteria::IN);

        foreach (QubitTerm::get($criteria) as $item)
        {
          $buckets[array_search($item->id, $ids)]['display'] = $item->getName(array('cultureFallback' => true));
        }

        break;

      default:
        return parent::populateFacet($name, $buckets);
    }

    return $buckets;
  }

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

    if (1 === preg_match('/^[\s\t\r\n]*$/', $request->subquery))
    {
      $this->search->queryBool->addMust(new \Elastica\Query\MatchAll());
    }
    else
    {
      $queryText = new \Elastica\Query\QueryString($request->subquery);
      $queryText->setDefaultOperator('OR');
      $queryText->setDefaultField('_all');

      $this->search->queryBool->addMust($queryText);
    }

    if (!($this->context->user->hasCredential(array('administrator'), FALSE)))
    {
      //Only filter by repo for non administrator users
      $repositoryAccess = QubitAcl::getRepositoryAccess('loan');

      $queryOr = new \Elastica\Query\BoolQuery();
      $orFlag = false;

      foreach ($repositoryAccess as $repository)
      {
        if ($repository['access'] == 2)
        {
          $queryOr->addShould(new \Elastica\Query\Term(array('repository.id' => $repository['id'])));
          $orFlag = TRUE;
        }
      }
      if (!$orFlag)
      {
        $queryOr->addShould(new \Elastica\Query\Term(array('repository.id' => '0')));
      }

      $this->search->queryBool->addMust($queryOr);
    }

    if (empty($request->sort) || strpos($request->sort, '.') === false)
    {
      $request->sort = 'updatedAt.desc';
    }
    $sortSplit = explode('.', $request->sort);
    $sortField = $sortSplit[0];
    $sortDirection = $sortSplit[1];
    // Filter invalid input
    if (!in_array($sortDirection, ['asc', 'desc']) || !in_array($sortField, ['updatedAt', 'createdAt', 'identifier', 'exitDate', 'returnDate', 'requestDate']))
    {
      $sortDirection = 'desc';
      $sortField = 'updatedAt';
    }

    switch ($sortField)
    {
      case 'identifier':
        $field = 'identifier.untouched';
        $this->search->query->setSort(array($field => $sortDirection));

        break;

    default:
        $this->search->query->setSort([$sortField => $sortDirection]);
    }

    $this->search->query->setQuery($this->search->queryBool);

    $this->culture = $this->context->user->getCulture();

    // // Set filter
    // if (0 < count($this->filterBool->toArray()))
    // {
    //   $this->query->setPostFilter($this->filterBool);
    // }

    $resultSet = QubitSearch::getInstance()->index->getType('QubitLoan')->search($this->search->query);

    $this->pager = new QubitSearchPager($resultSet);
    $this->pager->setPage($request->page ? $request->page : 1);
    $this->pager->setMaxPerPage($this->limit);
    $this->pager->init();

    $this->populateAggs($resultSet);
  }
}
