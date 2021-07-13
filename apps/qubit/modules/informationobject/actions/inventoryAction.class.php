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

/**
 * Inventory report
 *
 * @package    AccesstoMemory
 * @subpackage informationobject
 * @author     Edgar Rodríguez <edgar.rodriguez@xercode.es>
 */
class InformationObjectInventoryAction extends sfAction
{

  private $levelsAvailables = array();

  public function execute($request)
  {
    $this->resource = $this->getRoute()->resource;
    if (!isset($this->resource))
    {
      $this->forward404();
    }

    $culture = $culture = $this->context->user->getCulture();
    $this->levelsAvailables = $this->getLevelAvailables($culture);

    $this->inventory = $this->getInventory($this->resource->id, $culture);
    $this->repository = QubitRepository::getById($this->resource->repositoryId);
    $this->repoAddress= QubitInformationObject::getPrimaryContactByPDO($this->repository->id);

  }

  private function getInventory($id, $culture, $processedParentIds = [])
  {
    $doc = QubitSearch::getInstance()->index->getType('QubitInformationObject')->getDocument($id)->getData();
    $inventory = array();
    $processedParentIds[] = $id;
    if (!empty($doc['children']))
    {
      switch ($doc['levelOfDescriptionId'])
      {
        case QubitTerm::LEVEL_FONDO:
        case QubitTerm::LEVEL_SECCION:
        case QubitTerm::LEVEL_SECCION_DIVISION_1:
        case QubitTerm::LEVEL_SECCION_DIVISION_2:
        case QubitTerm::LEVEL_SECCION_DIVISION_3:
        case QubitTerm::LEVEL_SECCION_DIVISION_4:
          $inventory = $this->fillData($doc, $culture);
          $inventory['udc'] = $this->countChildren($id, QubitTerm::LEVEL_UNIDAD_DOC_COMPUESTA);
          $inventory['uds'] = $this->countChildren($id, QubitTerm::LEVEL_UNIDAD_DOC_SIMPLE);
          $inventory['box'] = $this->countBoxes($id);
          foreach($doc['children'] as $idChild)
          {
            if (in_array($idChild, $processedParentIds))
            {
              $this->logMessage('Recursive structure when calling getInventory with ID '.$id.', child '.$idChild.' is parent of itself.', 'warning');

              continue;
            }

            $child = $this->getInventory($idChild, $culture, $processedParentIds);

            if (!empty($child))
            {
              $inventory['child'][$idChild] = $child;
            }
          }

          break;

        case QubitTerm::LEVEL_SERIE:
          $inventory = $this->fillData($doc, $culture);
          $inventory['udc'] = $this->countChildren($id, QubitTerm::LEVEL_UNIDAD_DOC_COMPUESTA);
          $inventory['uds'] = $this->countChildren($id, QubitTerm::LEVEL_UNIDAD_DOC_SIMPLE);
          $inventory['box'] = $this->countBoxes($id);

          break;

        default:
          return null;
        }

        return $inventory;
    }
    else
    {
      return $this->fillData($doc, $culture);
    }
  }

  private function fillData($doc, $culture)
  {
    $inventoryItem = array();
    // ES ES.GA.36001.AM.ARB. ES.GA.36001.AM.ARB.-3-1-1-1  => ['ES', 'ES.GA.36001.AM.ARB.', 'ES.GA.36001.AM.ARB.-3-1-1-1']
    $referenceSplit = explode(' ', $doc['referenceCode']);
    // 'ES.GA.36001.AM.ARB.-3-1-1-1'
    $lastCodes = $referenceSplit[count($referenceSplit)-1];
    // 'ES.GA.36001.AM.ARB.-3-1-1-1' => ['ES.GA.36001.AM.ARB.', '3', '1', '1,' '1']
    $lastCodesSplit = explode('-', $lastCodes);
    // ['3', '1', '1', '1']
    unset($lastCodesSplit[0]);
    // 3.1.1.1
    $reducedReferenceCode = implode('.', $lastCodesSplit);

    $inventoryItem['reducedReferenceCode'] = $reducedReferenceCode;
    $inventoryItem['institutionResponsibleIdentifier'] = $doc['i18n'][$culture]['institutionResponsibleIdentifier'];
    $inventoryItem['levelOfDescription'] = $this->levelsAvailables[$doc['levelOfDescriptionId']];
    $inventoryItem['title'] = $doc['i18n'][$culture]['title'];
    $inventoryItem['dates'] = $this->getDates($doc);

    return $inventoryItem;
  }

  private function getDates($doc)
  {
    if (array_key_exists('dates',$doc) && array_key_exists('startDateString', $doc['dates']))
    {
      return $doc['dates']['startDateString'] . "/" . $doc['dates']['endDateString'];
    }

    if (array_key_exists('dates', $doc))
    {
      foreach ($doc['dates'] as $dates)
      {
        if (array_key_exists('startDateString', $dates))
        {
          return $dates['startDateString'] . "/" . $dates['endDateString'];
        }
      }
    }
  }

  private function getLevelAvailables($culture)
  {
    $levels = array();

    $levels[QubitTerm::LEVEL_FONDO] = QubitTerm::getById(QubitTerm::LEVEL_FONDO)->getName(array('culture'=>$culture));
    $levels[QubitTerm::LEVEL_SECCION] = QubitTerm::getById(QubitTerm::LEVEL_SECCION)->getName(array('culture'=>$culture));
    $levels[QubitTerm::LEVEL_SECCION_DIVISION_1] = QubitTerm::getById(QubitTerm::LEVEL_SECCION_DIVISION_1)->getName(array('culture'=>$culture));
    $levels[QubitTerm::LEVEL_SECCION_DIVISION_2] = QubitTerm::getById(QubitTerm::LEVEL_SECCION_DIVISION_2)->getName(array('culture'=>$culture));
    $levels[QubitTerm::LEVEL_SECCION_DIVISION_3] = QubitTerm::getById(QubitTerm::LEVEL_SECCION_DIVISION_3)->getName(array('culture'=>$culture));
    $levels[QubitTerm::LEVEL_SECCION_DIVISION_4] = QubitTerm::getById(QubitTerm::LEVEL_SECCION_DIVISION_4)->getName(array('culture'=>$culture));
    $levels[QubitTerm::LEVEL_SERIE] = QubitTerm::getById(QubitTerm::LEVEL_SERIE)->getName(array('culture'=>$culture));

    return $levels;
  }

  private function countChildren($id, $levelOfDescription)
  {
    $sql = "SELECT lft, rgt, repository_id FROM information_object WHERE id = ?";

    $result = QubitPdo::fetchOne($sql, array($id));

    $sql = 'SELECT count(1) from information_object
              WHERE lft > ? and rgt < ? and repository_id = ? and level_of_description_id = ?';

    $params = array( $result->lft, $result->rgt, $result->repository_id, $levelOfDescription);

    return QubitPdo::fetchColumn($sql, $params);
  }

  private function countBoxes($id)
  {
    $sql = "SELECT lft, rgt, repository_id FROM information_object WHERE id = ?";

    $result = QubitPdo::fetchOne($sql, array($id));

    $sql = "SELECT count(distinct(substring_index(`identifier`,'/',1))) AS boxes
            FROM `information_object`
            WHERE (level_of_description_id = ?
            OR level_of_description_id = ?)
            AND repository_id = ? and lft > ? AND rgt < ?";

    $params = array( QubitTerm::LEVEL_UNIDAD_DOC_COMPUESTA, QubitTerm::LEVEL_UNIDAD_DOC_SIMPLE, $result->repository_id, $result->lft, $result->rgt);

    return QubitPdo::fetchColumn($sql, $params);
  }

  private function getListOfBoxes($id)
  {
    $sql = "SELECT lft, rgt, repository_id FROM information_object WHERE id = ?";

    $result = QubitPdo::fetchOne($sql, array($id));

    $sql = "SELECT count(substring_index(`identifier`,'/',1)) AS expedientes, "
            .   "substring_index(`identifier`,'/',1) AS box "
            . "FROM `information_object` "
            . "WHERE (level_of_description_id = ? OR level_of_description_id = ?) "
            .   "AND repository_id = ? "
            .   "AND lft > ? "
            .   "AND rgt < ? "
            . "GROUP BY substring_index(`identifier`,'/',1)";

    $params = array( QubitTerm::LEVEL_UNIDAD_DOC_COMPUESTA, QubitTerm::LEVEL_UNIDAD_DOC_SIMPLE, $result->repository_id, $result->lft, $result->rgt);

    $boxes = array();
    foreach(QubitPdo::fetchAll($sql, $params) as $row)
    {
      $boxes['totalExpedientes'] += $row->expedientes;

      $boxes['boxes'][] = array('expedientes' => $row->expedientes,
                                'box'         => $row->box);
    }

    return $boxes;
  }
}
