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
class InformationObjectInventoryPublicationStatusAction extends sfAction
{
  private $levelsAvailables = [];
  private $statusAvailables = [];
  private static $conn;
  private $statusMap = [];

  public function execute($request)
  {
    $this->resource = $this->getRoute()->resource;
    if (!isset($this->resource))
    {
      $this->forward404();
    }

    self::$conn = Propel::getConnection();

    $culture = $culture = $this->context->user->getCulture();
    $this->levelsAvailables = $this->getLevelAvailables($culture);
    $this->statusAvailables = $this->getStatusAvailables($culture);
    $this->statusMap = [
      QubitTerm::PUBLICATION_STATUS_PUBLISHED_ID => 'public',
      QubitTerm::PUBLICATION_STATUS_PRIVATE_ID => 'private',
      QubitTerm::PUBLICATION_STATUS_DRAFT_ID => 'draft'
    ];

    $this->inventory = current($this->getInventory($this->resource->id, $culture));
    $this->repository = QubitRepository::getById($this->resource->repositoryId);
    $this->repoAddress= QubitInformationObject::getPrimaryContactByPDO($this->repository->id);

  }

  private function getInventory($id, $culture, $base = true)
  {
    $where = $base ? 'io.id = :id' : 'io.parent_id = :id';
    $sql = 'SELECT io.id, io_i18n.title, io.identifier, io.level_of_description_id AS levelOfDescriptionId,
                   io_i18n.institution_responsible_identifier AS institutionResponsibleIdentifier,
                   status.status_id AS publicationStatusId
            FROM information_object io
            LEFT JOIN information_object_i18n io_i18n ON io_i18n.id = io.id
            LEFT JOIN status ON status.object_id = io.id
            WHERE io.level_of_description_id <> :simple AND io.level_of_description_id <> :compound
            AND '.$where.' AND io_i18n.culture = :culture';

    $stmt = self::$conn->prepare($sql);
    $stmt->execute([
      'simple' => QubitTerm::LEVEL_UNIDAD_DOC_SIMPLE,
      'compound' => QubitTerm::LEVEL_UNIDAD_DOC_COMPUESTA,
      'id' => $id,
      'culture' => $culture
    ]);
    $ios = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $inventories = [];
    if (!empty($ios))
    {
      foreach ($ios as $io)
      {
        $children = $this->getInventory($io['id'], $culture, false);
        $statuses = $this->countChildrenStatus($io);
        foreach ($children as $child)
        {
          $childStatuses = $child['childStatus'];
          foreach ($childStatuses as $childStatusId => $childStatusCount)
          {
            $statuses[$childStatusId] += $childStatusCount;
          }
        }
        $inventories[$io['id']] = [
          'data' => $this->fillData($io),
          'child' => $children,
          'childStatus' => $statuses
        ];
      }
    }

    return $inventories;
  }

  private function countChildrenStatus($io) {
    $sql = 'SELECT COUNT(*) count, status.status_id FROM information_object io 
            LEFT JOIN status ON status.object_id = io.id 
            WHERE parent_id = :id AND status.status_id IS NOT NULL GROUP BY status.status_id';
    $stmt = self::$conn->prepare($sql);
    $stmt->execute([
      'id' => $io['id']
    ]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $ret = [
      'private' => 0,
      'draft' => 0,
      'public' => 0
    ];
    foreach ($results as $result)
    {
      $ret[$this->statusMap[$result['status_id']]] = $result['count'];
    }

    return $ret;
  }

  private function fillData($doc)
  {
    return [
      'institutionResponsibleIdentifier' => $doc['institutionResponsibleIdentifier'],
      'levelOfDescription' => $this->levelsAvailables[$doc['levelOfDescriptionId']],
      'title' => $doc['identifier'] . ' ' . $doc['title'],
      'publicationStatus' => $this->statusAvailables[$doc['publicationStatusId']],
      'publicationStatusId' => $doc['publicationStatusId']
    ];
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
    $levels[QubitTerm::LEVEL_SUBSERIE] = QubitTerm::getById(QubitTerm::LEVEL_SUBSERIE)->getName(array('culture' => $culture));
    $levels[QubitTerm::LEVEL_UNIDAD_DOC_COMPUESTA] = QubitTerm::getById(QubitTerm::LEVEL_UNIDAD_DOC_COMPUESTA)->getName(array('culture'=>$culture));
    $levels[QubitTerm::LEVEL_UNIDAD_DOC_SIMPLE] = QubitTerm::getById(QubitTerm::LEVEL_UNIDAD_DOC_SIMPLE)->getName(array('culture'=>$culture));

    return $levels;
  }

  private function getStatusAvailables($culture)
  {
    $status = array();
    $status[QubitTerm::PUBLICATION_STATUS_DRAFT_ID] = QubitTerm::getById(QubitTerm::PUBLICATION_STATUS_DRAFT_ID)->getName(array('culture'=>$culture));
    $status[QubitTerm::PUBLICATION_STATUS_PRIVATE_ID] = QubitTerm::getById(QubitTerm::PUBLICATION_STATUS_PRIVATE_ID)->getName(array('culture'=>$culture));
    $status[QubitTerm::PUBLICATION_STATUS_PUBLISHED_ID] = QubitTerm::getById(QubitTerm::PUBLICATION_STATUS_PUBLISHED_ID)->getName(array('culture'=>$culture));

    return $status;
  }
}
