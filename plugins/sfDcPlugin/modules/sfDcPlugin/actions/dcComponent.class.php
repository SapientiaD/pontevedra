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

class sfDcPluginDcComponent extends sfComponent
{
  public function execute($request)
  {
    $this->iso639convertor = new fbISO639_Map;

    $this->dc = new sfDcPlugin($this->resource);

    $this->isad = new sfIsadPlugin($this->resource);

    // Campos adicionales creados especificamente para el OAI de Vufind en la depo
    if (isset($this->resource->levelOfDescriptionId))
    {
      $this->levelOfDescription = QubitTerm::getById($this->resource->levelOfDescriptionId)->__toString();
    }

    $this->levelsChain = $this->makeLevelChain();
    $this->institutionIdentifier = $this->resource->institutionResponsibleIdentifier;
    $this->institutionCreator = "I#" . $this->getRepository();
    $this->relations = $this->getRelations();
    $this->digitalized = ($this->resource->digitalized(TRUE) && $this->resource->validCopyright());

    foreach ($this->resource->ancestors->andSelf()->orderBy('rgt') as $this->ancestor)
    {
      if (0 < count($this->ancestor->getCreators()))
      {
        break;
      }
    }
  }

  public function makeLevelChain()
  {
      $levelChain = "M#";

      if (QubitInformationObject::ROOT_ID != $this->resource->parentId)
      {
        $ancestors = $this->resource->getAncestors()->orderBy('lft');

        foreach ($ancestors as $parent)
        {
          if (QubitInformationObject::ROOT_ID != $parent->id)
          {
            $informationObject = QubitInformationObject::getById($parent->id);
            $levelChain .= "[". QubitTerm::getById($informationObject->levelOfDescriptionId) . "]";
            $levelChain .= $informationObject->__toString() . ";" ;
          }
        }
      }
      return $levelChain;
  }

  public function getRepository()
  {
    if (isset($this->resource->repository))
    {
      return $this->resource->repository->__toString();
    }

    foreach ($this->resource->ancestors->orderBy('rgt') as $item)
    {
      if (isset($item->repository))
      {
        return $item->repository->__toString();
      }
    }
  }

  public function getRelations()
  {
    $relatedIO = array();

    foreach ($this->resource->relationsRelatedBysubjectId as $item)
    {
      if (isset($item->type) && QubitTerm::RELATED_MATERIAL_DESCRIPTIONS_ID == $item->type->id)
      {
        $relatedIO[] = $item->object;
      }
    }

    foreach ($this->resource->relationsRelatedByobjectId as $item)
    {
      if (isset($item->type) && QubitTerm::RELATED_MATERIAL_DESCRIPTIONS_ID == $item->type->id)
      {
        $relatedIO[] = $item->subject;
      }
    }

    if (count($relatedIO) > 0)
    {
      $relations = array();
      foreach ($relatedIO as $item)
      {
        $informationObject = QubitInformationObject::getById($item->id);
        $isad = new sfIsadPlugin($informationObject);
        $ioString = "ID#" . $isad->referenceCode ."-". $informationObject->identifier;
        $ioString.= ";" . $informationObject->__toString();
        $relations[] = $ioString;
      }
      return $relations;
    }
    else
    {
      return null;
    }
  }
}
