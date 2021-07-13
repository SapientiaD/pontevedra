<?php


/**
 * This class defines the structure of the 'loan' table.
 *
 *
 *
 * This map class is used by Propel to do runtime db structure discovery.
 * For example, the createSelectSql() method checks the type of a given column used in an
 * ORDER BY clause to know whether it needs to apply SQL to make the ORDER BY case-insensitive
 * (i.e. if it's a text column type).
 *
 * @package    plugins.xeLoanPlugin.lib.model.map
 */
class LoanTableMap extends TableMap {

	/**
	 * The (dot-path) name of this class
	 */
	const CLASS_NAME = 'plugins.xeLoanPlugin.lib.model.map.LoanTableMap';

	/**
	 * Initialize the table attributes, columns and validators
	 * Relations are not initialized by this method since they are lazy loaded
	 *
	 * @return     void
	 * @throws     PropelException
	 */
	public function initialize()
	{
	  // attributes
		$this->setName('loan');
		$this->setPhpName('loan');
		$this->setClassname('QubitLoan');
		$this->setPackage('plugins.xeLoanPlugin.lib.model');
		$this->setUseIdGenerator(false);
		// columns
		$this->addForeignPrimaryKey('ID', 'id', 'INTEGER' , 'object', 'ID', true, null, null);
		$this->addForeignKey('REPOSITORY_ID', 'repositoryId', 'INTEGER', 'repository', 'ID', false, null, null);
		$this->addForeignKey('LOAN_TYPE_ID', 'loanTypeId', 'INTEGER', 'term', 'ID', false, null, null);
		$this->addForeignKey('STATUS_TYPE_ID', 'statusTypeId', 'INTEGER', 'term', 'ID', false, null, null);
		$this->addColumn('EXIT_DATE', 'exitDate', 'TIMESTAMP', false, null, null);
		$this->addColumn('RETURN_DATE', 'returnDate', 'TIMESTAMP', false, null, null);
		$this->addColumn('EXPIRATION_DATE', 'expirationDate', 'TIMESTAMP', false, null, null);
		$this->addColumn('REQUEST_DATE', 'requestDate', 'TIMESTAMP', false, null, null);
		$this->addColumn('IDENTIFIER', 'identifier', 'VARCHAR', false, 255, null);
		$this->addColumn('CREATED_AT', 'createdAt', 'TIMESTAMP', true, null, null);
		$this->addColumn('UPDATED_AT', 'updatedAt', 'TIMESTAMP', true, null, null);
		$this->addColumn('SOURCE_CULTURE', 'sourceCulture', 'VARCHAR', true, 16, null);
		// validators
	} // initialize()

	/**
	 * Build the RelationMap objects for this table relationships
	 */
	public function buildRelations()
	{
    $this->addRelation('object', 'object', RelationMap::MANY_TO_ONE, array('id' => 'id', ), 'CASCADE', null);
    $this->addRelation('repository', 'repository', RelationMap::MANY_TO_ONE, array('repository_id' => 'id', ), 'CASCADE', null);
    $this->addRelation('termRelatedByloanTypeId', 'term', RelationMap::MANY_TO_ONE, array('loan_type_id' => 'id', ), 'SET NULL', null);
    $this->addRelation('termRelatedBystatusTypeId', 'term', RelationMap::MANY_TO_ONE, array('status_type_id' => 'id', ), 'SET NULL', null);
    $this->addRelation('loanI18n', 'loanI18n', RelationMap::ONE_TO_MANY, array('id' => 'id', ), 'CASCADE', null);
	} // buildRelations()

} // LoanTableMap
