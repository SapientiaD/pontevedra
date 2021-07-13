<?php


/**
 * Skeleton subclass for representing a row from the 'highlight' table.
 *
 *
 *
 * You should add additional methods to this class to meet the
 * application requirements.  This class will only be generated as
 * long as it does not already exist in the output directory.
 *
 * @package    plugins.xeHighlightsPlugin.lib.model
 */
class QubitHighlight extends BaseHighlight
{
  const
    UNHIGHLIGHTABLE = 0,
    HIGHLIGHT_ON  = 1,
    HIGHLIGHT_OFF = 2;

  public static function selectInformationObject($id)
  {
    $conn = Propel::getConnection();
    $statement = $conn->prepare('INSERT INTO highlight (id) VALUES (?)');
    $statement->execute(array($id));

    $node = new arElasticSearchInformationObjectPdo($id);
    QubitSearch::getInstance()->addDocument($node->serialize(), 'QubitInformationObject');
  }

  public static function unselectInformationObject($id)
  {
    $conn = Propel::getConnection();
    $statement = $conn->prepare('DELETE FROM highlight WHERE id = (?)');
    $statement->execute(array($id));

    $node = new arElasticSearchInformationObjectPdo($id);
    QubitSearch::getInstance()->addDocument($node->serialize(), 'QubitInformationObject');
  }

  public static function multipleUnselect($informationObjects)
  {
    foreach($informationObjects as $id)
    {
      self::unselectInformationObject($id);
    }
  }

  public static function checkInformationObject($id)
  {
    $criteria = new Criteria;
    $criteria->add(QubitHighlight::ID, $id);

    if (NULL == QubitHighlight::get($criteria)->current())
    {
      $informationObject = QubitInformationObject::getById($id);
      if (($informationObject->getPublicationStatus()->statusId == QubitTerm::PUBLICATION_STATUS_PUBLISHED_ID) &&
          (($informationObject->levelOfDescriptionId == QubitTerm::LEVEL_UNIDAD_DOC_SIMPLE) || ($informationObject->levelOfDescriptionId == QubitTerm::LEVEL_UNIDAD_DOC_COMPUESTA)))
      {
        return QubitHighlight::HIGHLIGHT_OFF;
      }
      else
      {
        return QubitHighlight::UNHIGHLIGHTABLE;
      }
    }
    else
    {
      return QubitHighlight::HIGHLIGHT_ON;
    }
  }
} // QubitHighlight
