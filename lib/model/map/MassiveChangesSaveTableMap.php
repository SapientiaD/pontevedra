<?php


/**
 * This class defines the structure of the 'massive_changes_save' table.
 *
 *
 *
 * This map class is used by Propel to do runtime db structure discovery.
 * For example, the createSelectSql() method checks the type of a given column used in an
 * ORDER BY clause to know whether it needs to apply SQL to make the ORDER BY case-insensitive
 * (i.e. if it's a text column type).
 *
 * @package    lib.model.map
 */
class MassiveChangesSaveTableMap extends TableMap {

	/**
	 * The (dot-path) name of this class
	 */
	const CLASS_NAME = 'lib.model.map.MassiveChangesSaveTableMap';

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
		$this->setName('massive_changes_save');
		$this->setPhpName('massiveChangesSave');
		$this->setClassname('QubitMassiveChangesSave');
		$this->setPackage('lib.model');
		$this->setUseIdGenerator(true);
		// columns
		$this->addPrimaryKey('ID', 'id', 'INTEGER', true, null, null);
		$this->addForeignKey('USER_ID', 'userId', 'INTEGER', 'user', 'ID', false, null, null);
		$this->addColumn('CLIPBOARD_SAVE_PASSWORD', 'clipboardSavePassword', 'VARCHAR', false, 255, null);
		$this->addColumn('OBJECT_ID', 'objectId', 'INTEGER', false, null, null);
		$this->addColumn('PARENT_ID', 'parentId', 'INTEGER', false, null, null);
		$this->addColumn('EXECUTED_AT', 'executedAt', 'TIMESTAMP', false, null, null);
		$this->addColumn('JOB_NAME', 'jobName', 'VARCHAR', false, 255, null);
		$this->addColumn('PARAMETERS', 'parameters', 'LONGVARCHAR', false, null, null);
		// validators
	} // initialize()

	/**
	 * Build the RelationMap objects for this table relationships
	 */
	public function buildRelations()
	{
    $this->addRelation('user', 'user', RelationMap::MANY_TO_ONE, array('user_id' => 'id', ), 'SET NULL', null);
	} // buildRelations()

} // MassiveChangesSaveTableMap
