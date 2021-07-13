<?php


/**
 * This class defines the structure of the 'oai_deleted' table.
 *
 *
 *
 * This map class is used by Propel to do runtime db structure discovery.
 * For example, the createSelectSql() method checks the type of a given column used in an
 * ORDER BY clause to know whether it needs to apply SQL to make the ORDER BY case-insensitive
 * (i.e. if it's a text column type).
 *
 * @package    plugins.arOaiPlugin.lib.model.map
 */
class OaiDeletedTableMap extends TableMap {

	/**
	 * The (dot-path) name of this class
	 */
	const CLASS_NAME = 'plugins.arOaiPlugin.lib.model.map.OaiDeletedTableMap';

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
		$this->setName('oai_deleted');
		$this->setPhpName('oaiDeleted');
		$this->setClassname('QubitOaiDeleted');
		$this->setPackage('plugins.arOaiPlugin.lib.model');
		$this->setUseIdGenerator(true);
		// columns
		$this->addColumn('INSTITUTION_IDENTIFIER', 'institutionIdentifier', 'VARCHAR', false, 255, null);
		$this->addColumn('CREATED_AT', 'createdAt', 'TIMESTAMP', true, null, null);
		$this->addPrimaryKey('ID', 'id', 'INTEGER', true, null, null);
		$this->addColumn('SERIAL_NUMBER', 'serialNumber', 'INTEGER', true, null, 0);
		// validators
	} // initialize()

	/**
	 * Build the RelationMap objects for this table relationships
	 */
	public function buildRelations()
	{
	} // buildRelations()

} // OaiDeletedTableMap
