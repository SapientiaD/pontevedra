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

class PhysicalObjectIndexAction extends sfAction
{
  public function execute($request)
  {
    $this->resource = $this->getRoute()->resource;

    if (!isset($this->resource))
    {
      $this->forward404();
    }

    if (1 > strlen($title = $this->resource->__toString()))
    {
      $title = $this->context->i18n->__('Untitled');
    }

    $this->response->setTitle("$title - {$this->response->getTitle()}");

    $this->itemRelations = array();

    $criteria = new Criteria;
    $criteria->add(QubitPhysicalObject::REPOSITORY_ID, $this->resource->repositoryId);
    $criteria->add(QubitPhysicalObject::LFT, $this->resource->lft, Criteria::GREATER_THAN);
    $criteria->add(QubitPhysicalObject::RGT, $this->resource->rgt, Criteria::LESS_THAN);

    foreach (QubitRelation::getRelatedObjectsBySubjectId('QubitInformationObject', $this->resource->id, array('typeId' => QubitTerm::HAS_PHYSICAL_OBJECT_ID)) as $item)
    {
      $this->itemRelations[$item->id] = $item;
    }

    foreach (QubitPhysicalObject::get($criteria) as $child)
    {
      foreach (QubitRelation::getRelatedObjectsBySubjectId('QubitInformationObject', $child->id, array('typeId' => QubitTerm::HAS_PHYSICAL_OBJECT_ID)) as $childItem)
      {
        $this->itemRelations[$childItem->id] = $childItem;
      }
    }
  }
}
