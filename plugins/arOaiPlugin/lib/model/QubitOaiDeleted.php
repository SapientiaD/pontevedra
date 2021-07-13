<?php


/**
 * Skeleton subclass for representing a row from the 'oai_deleted' table.
 *
 * 
 *
 * You should add additional methods to this class to meet the
 * application requirements.  This class will only be generated as
 * long as it does not already exist in the output directory.
 *
 * @package    plugins.arOaiPlugin.lib.model
 */
class QubitOaiDeleted extends BaseOaiDeleted {

	/**
	 * Initializes internal state of QubitOaiDeleted object.
	 * @see        parent::__construct()
	 */
	public function __construct()
	{
		// Make sure that parent constructor is always invoked, since that
		// is where any default values for this object are set.
		parent::__construct();
	}

   public static function oaiDelete($institutionIdentifier)
   {
     $oaiDeleted = new QubitOaiDeleted;
     $oaiDeleted->institutionIdentifier = $institutionIdentifier;
     $oaiDeleted->save();
   }
   
   public static function oaiClean($institutionIdentifier)
   {
       $criteria = new Criteria;
       $criteria->add(QubitOaiDeleted::INSTITUTION_IDENTIFIER, $institutionIdentifier);
       
       $oaiDeleteRows = QubitOaiDeleted::get($criteria);
       foreach($oaiDeleteRows as $item){
           $item->delete();
       }
   }
   
   public static function countDeletedRecords($from = '', $until = '')
   {
    $criteria = new Criteria;    
    $criteria->setPrimaryTableName(QubitOaiDeleted::TABLE_NAME);
    
    if ($from != '')
    {
      $criteria->add(QubitOaiDeleted::CREATED_AT, $from, Criteria::GREATER_EQUAL);
    }

    if ($until != '')
    {
      $criteria->addAnd(QubitOaiDeleted::CREATED_AT, $until, Criteria::LESS_EQUAL);
    }
        
    $c2 = clone $criteria;
    return BasePeer::doCount($c2)->fetchColumn(0);

   }
   /**
   * Get all information objects deleted between two dates
   * @date from, the inferior limit date
   * @date util, the superior limit date
   * @return QubitQuery collection of QubitOaiDeleted objects
   */
  public static function getDeletedRecords($from = '', $until = '', $offset = 0, $limit = 10)
  {
    $criteria = new Criteria;    
    $criteria->setPrimaryTableName(QubitOaiDeleted::TABLE_NAME);
    
    if ($from != '')
    {
      $criteria->add(QubitOaiDeleted::CREATED_AT, $from, Criteria::GREATER_EQUAL);
    }

    if ($until != '')
    {
      $criteria->addAnd(QubitOaiDeleted::CREATED_AT, $until, Criteria::LESS_EQUAL);
    }
        
    $c2 = clone $criteria;
    $count = BasePeer::doCount($c2)->fetchColumn(0);
    $remaining = $count - ($offset + $limit);

    $criteria->setOffset($offset);
    $criteria->setLimit($limit);

    return array(
      'data'      => QubitOaiDeleted::get($criteria),
      'remaining' => $remaining
    );
  }
  
} // QubitOaiDeleted
