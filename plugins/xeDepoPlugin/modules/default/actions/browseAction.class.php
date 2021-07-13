<?php

/*
 * This file is part of the Access to Memory (AtoM) software.
 *
 * Access to Memory (AtoM) is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Access to Memory (AtoM) is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with Access to Memory (AtoM).  If not, see <http://www.gnu.org/licenses/>.
 */

class DefaultBrowseAction extends sfAction
{
  public function execute($request)
  {
    if (empty($request->limit))
    {
      // Fix Depo issue-5868. No implementado en plugin porque el sistema de plugin está
      // hackeado en Qubit para que no se sobreescriban los controladores.
      // Esta es la modificación de menor impacto conseguida
      $class = get_class($this);

      switch ($class)
      {
        case 'RepositoryBrowseAction':
          $request->limit = sfConfig::get('app_RepositoryBrowseAction_hits_per_page', 9);

          break;

        default:
          $request->limit = sfConfig::get('app_hits_per_page');

          break;
      }
    }

    if ($this->getUser()->isAuthenticated())
    {
      $this->sortSetting = sfConfig::get('app_sort_browser_user');
    }
    else
    {
      $this->sortSetting = sfConfig::get('app_sort_browser_anonymous');
    }

    if (!isset($request->sort))
    {
      $request->sort = $this->sortSetting;
    }

    $this->query = new \Elastica\Query();
    $this->query->setSize($request->limit);

    if (!empty($request->page))
    {
      $this->query->setFrom(($request->page - 1) * $request->limit);
    }

    $this->queryBool = new \Elastica\Query\BoolQuery();
    $this->filterBool = new \Elastica\Query\BoolQuery();

    if (isset($this::$FACETS))
    {
      $this->addFacets();
      $this->addFilters();
    }
  }

  protected function addFacets()
  {
    foreach ($this::$FACETS as $name => $item)
    {
      if (!is_array($item))
      {
        $aggregation = new \Elastica\Aggregation\Terms($item);
        $aggregation->setField($item);
        $aggregation->setSize(10);

        $this->query->addAggregation($aggregation);

        continue;
      }

      $filter = new \Elastica\Query\BoolQuery();

      switch ($item['type'])
      {
        case 'range':
          $aggregation = new \Elastica\Aggregation\Range($name);
          $aggregation->setField($item['field']);
          $aggregation->addRange($item['from'], $item['to']);

          break;

        case 'term':
          $aggregation = new \Elastica\Aggregation\Terms($name);
          $aggregation->setField($item['field']);

          break;

        case 'query':
          foreach ($item['field'] as $key => $value)
          {
            // Create the aggregation
            if (is_array($value))
            {
              $aggregation = new \Elastica\Aggregation\Filter($name, new \Elastica\Query\Terms($key, $value));
            }
            else
            {
              $aggregation = new \Elastica\Aggregation\Filter($name, new \Elastica\Query\Term(array($key => $value)));
            }
          }

          break;
      }

      // Sets the amount of terms to be returned
      if (isset($item['size']))
      {
        $aggregation->setSize($item['size']);
      }

      // Sets a filter for this facet
      if (isset($item['filter']))
      {
        if (is_array($item['filter']))
        {
          foreach ($item['filter'] as $filter_item)
          {
            switch ($filter_item)
            {
              case 'hideDrafts':
                QubitAclSearch::filterDrafts($filter);

                break;

              case 'hidePrivates':
                QubitAclSearch::filterPrivates($filter);

                break;
            }
          }
        }
        else
        {
          switch ($item['filter'])
          {
            case 'hideDrafts':
              QubitAclSearch::filterDrafts($filter);

              break;

            case 'hidePrivates':
              QubitAclSearch::filterPrivates($filter);

              break;
          }
        }
      }

      if ('languages' != $name)
      {
        $code = $this->request->getParameter('languages', sfConfig::get('sf_default_culture'));
        $term = new \Elastica\Query\Term(array('i18n.languages' => $code));
        $filter->addMust($term);
      }

      // Apply facet filter if exists
      if (0 < count($filter->toArray()))
      {
        $filterAggregation = new \Elastica\Aggregation\Filter($name, $filter);
        $filterAggregation->addAggregation($aggregation);
        $this->query->addAggregation($filterAggregation);
      }
      else
      {
        $this->query->addAggregation($aggregation);
      }
    }
  }

  protected function addFilters()
  {
    $this->filters = array();

    // Filter languages only if the languages facet is being used
    if (isset($this::$FACETS['languages']))
    {
      $code = $this->request->getParameter('languages', sfConfig::get('sf_default_culture'));
      $this->filters['languages'] = $code;
      $term = new \Elastica\Query\Term(array($this::$FACETS['languages']['field'] => $code));

      $this->filterBool->addMust($term);
    }

    foreach ($this->request->getGetParameters() as $param => $value)
    {
      if ('languages' == $param || !array_key_exists($param, $this::$FACETS) || ('repos' == $param && (!ctype_digit($value) || null === QubitRepository::getById($value))))
      {
        continue;
      }

      foreach (explode(',', $value) as $facetValue)
      {
        // Don't include empty filters
        if (1 === preg_match('/^[\s\t\r\n]*$/', $facetValue))
        {
          continue;
        }

        $this->filters[$param][] = $facetValue;

        $term = new \Elastica\Query\Term(array($this::$FACETS[$param]['field'] => $facetValue));

        $this->queryBool->addMust($term);
      }
    }
  }

  protected function populateBucketFacet($name, $facet)
  {
    $ret = array();
    $ids = array();

    foreach ($facet['buckets'] as $item)
    {
      $ids[$item['key']] = $item['doc_count'];
    }

    $this->populateFacet($name, $ids);

    foreach ($facet['buckets'] as $term)
    {
      $ret['terms'][$term['key']] = array(
        'count' => $term['doc_count'],
        'term' => $this->types[$term['key']],
      );
    }

    return $ret;
  }

  protected function populateFacets($resultSet)
  {
    // Stop if no facets available
    if (!$resultSet->hasAggregations())
    {
      return;
    }

    // Create a map of facets containing the id and its string representation
    $this->types = array();

    $facets = array();

    foreach ($resultSet->getAggregations() as $name => $facet)
    {
      // Pass if the facet is empty
      if (empty($facet['doc_count']) && empty($facet['buckets']))
      {
        continue;
      }

      // Pass if this facet should not be populated
      if (isset($this::$FACETS[$name]['populate']) && false === $this::$FACETS[$name]['populate'])
      {
        $facets[$name] = $facet;

        continue;
      }

      // Build a map of facet results
      // If it contains a "buckets" key, it is a normal bucket agg
      if (!empty($facet['buckets']))
      {
        $facets[$name] = $this->populateBucketFacet($name, $facet);
      }
      elseif (!empty($facet['doc_count']))
      {
        // If it contains "doc_count" and its name inside itself,
        // it is a filtered agg
        if (!empty($facet[$name]))
        {
          $subfacet = $facet[$name];

          if (!empty($subfacet['buckets']))
          {
            $facets[$name] = $this->populateBucketFacet($name, $subfacet);
          }
          elseif (!empty($subfacet['doc_count']))
          {
            $facets[$name]['count'] = $subfacet['doc_count'];
          }
        }
        else
        {
          $facets[$name]['count'] = $facet['doc_count'];
        }
      }
    }

    $this->pager->facets = $facets;
  }

  protected function populateFacet($name, $ids)
  {
    switch ($name)
    {
      case 'languages':
        foreach ($ids as $code => $count)
        {
          $this->types[$code] = sfCultureInfo::getInstance(sfContext::getInstance()->user->getCulture())->getLanguage($code);
        }

        break;
    }
  }
}
