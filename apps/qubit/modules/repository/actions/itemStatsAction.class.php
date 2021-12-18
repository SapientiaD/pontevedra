<?php


class RepositoryItemStatsAction extends sfAction
{
  // Arrays not allowed in class constants
  public static
    $NAMES = array(
      'levelOfDescription'
    );

  protected function addField($name)
  {
    switch ($name)
    {
      case 'levelOfDescription':

        $choices = array();
        
        foreach (QubitTaxonomy::getTaxonomyTerms(QubitTaxonomy::LEVEL_OF_DESCRIPTION_ID) as $item)
        {
          if (($item->id != QubitTerm::LEVEL_UNIDAD_DOC_COMPUESTA) && ($item->id != QubitTerm::LEVEL_UNIDAD_DOC_SIMPLE))
          {
            $choices[$this->context->routing->generate(null, array($item, 'module' => 'term'))] = $item;
          }
        }        
        
        $this->form->setValidator($name, new sfValidatorChoice(array('choices' => array_keys($choices), 'multiple' => true)));
        $this->form->setWidget($name, new sfWidgetFormChoice(array('choices' => $choices, 'multiple' => true, 'expanded' => true)));

        break;
    }
  }

  public function execute($request)
  {
    $this->resource = $this->getRoute()->resource;
    if (!isset($this->resource))
    {
      $this->forward404();
    }

    $this->form = new sfForm;

    foreach ($this::$NAMES as $name)
    {
      $this->addField($name);
    }

    if ($request->isMethod('post'))
    {
      $this->form->bind($request->getPostParameters());
      if ($this->form->isValid())
      {
        $this->generateReport($request);        
        
        if (0 < count($this->stats))
        {
          $this->culture = $this->context->user->getCulture(); 
          return sfView::SUCCESS;
        }
        else
        {
          return sfView::ERROR;
        }
      }
    }

    return 'Criteria';
  }

  public function generateReport($request)
  {
    $levelOfDescription = $this->form->getValue('levelOfDescription');
    if (count($levelOfDescription) > 0)
    {       
        $levelKeys = array();
        foreach($levelOfDescription as $level){
            $param = $this->context->routing->parse(Qubit::pathInfo($level));
            $levelKeys[] = $param['_sf_route']->resource->id;            
        }
    }
    
   $this->stats = $this->getLevelHeaders($levelKeys);
    
   
  }
  
  public function getLevelHeaders($levelKeys = array())
  {
    $sql = "SELECT  `information_object`.`id` , identifier, title, lft, rgt, parent_id, repository_id";
    $sql.= "  FROM  `information_object` ";
    $sql.= "  JOIN  `information_object_i18n` ";
    $sql.= "    WHERE  `information_object`.`id` =  `information_object_i18n`.`id` ";
    $sql.= "    AND `repository_id` = " . $this->resource->id;
    $sql.= "    AND level_of_description_id IN (".implode(',',$levelKeys).")";
    $sql.= "    ORDER BY SUBSTRING_INDEX(`information_object`.`identifier`, '/',1) ASC, SUBSTRING_INDEX(`information_object`.`identifier`, '/',-1) ASC";
    
    $resultSet =  QubitPdo::fetchAll($sql);
    
    $headersArray = array();
    foreach($resultSet as $row)
    {
        $headersArray[$row->id]['identifier'] = $row->identifier;
        $headersArray[$row->id]['title'] = $row->title;
        $headersArray[$row->id]['item'] = $this->countDescendants($row->lft, $row->rgt, $this->resource->id, QubitTerm::LEVEL_UNIDAD_DOC_SIMPLE);
        $headersArray[$row->id]['file'] = $this->countDescendants($row->lft, $row->rgt, $this->resource->id, QubitTerm::LEVEL_UNIDAD_DOC_COMPUESTA);
    }
    return $headersArray;
  }
  
  public function countDescendants($lft, $rgt, $repositoryId, $levelOfDescriptionId)
  {

    $sql = '
      SELECT count(1) FROM information_object
      WHERE lft > ? AND rgt < ? AND repository_id = ? AND level_of_description_id = ?
      ';
    
    return QubitPdo::fetchColumn($sql, array($lft, $rgt, $repositoryId, $levelOfDescriptionId));
  }
}
