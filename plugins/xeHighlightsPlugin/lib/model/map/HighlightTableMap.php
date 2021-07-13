<?php


/**
 * This class defines the structure of the 'highlight' table.
 *
 *
 *
 * This map class is used by Propel to do runtime db structure discovery.
 * For example, the createSelectSql() method checks the type of a given column used in an
 * ORDER BY clause to know whether it needs to apply SQL to make the ORDER BY case-insensitive
 * (i.e. if it's a text column type).
 *
 * @package    plugins.xeHighlightsPlugin.lib.model.map
 */
class HighlightTableMap extends TableMap
{
  /**
   * The (dot-path) name of this class
   */
  const CLASS_NAME = 'plugins.xeHighlightsPlugin.lib.model.map.HighlightTableMap';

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
    $this->setName('highlight');
    $this->setPhpName('highlight');
    $this->setClassname('QubitHighlight');
    $this->setPackage('plugins.xeHighlightsPlugin.lib.model');
    $this->setUseIdGenerator(false);
    // columns
    $this->addForeignPrimaryKey('ID', 'id', 'INTEGER' , 'information_object', 'ID', true, null, null);
    // validators
  } // initialize()

  /**
   * Build the RelationMap objects for this table relationships
   */
  public function buildRelations()
  {
    $this->addRelation('informationObject', 'informationObject', RelationMap::MANY_TO_ONE, array('id' => 'id', ), 'CASCADE', null);
  } // buildRelations()

} // HighlightTableMap
