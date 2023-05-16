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
 * Digital Object coverflow component.
 *
 * @author     david juhasz <david@artefactual.com>
 */
class DigitalObjectImageflowComponent extends sfComponent
{
  public function execute($request)
  {
    $response = sfContext::getInstance()->getResponse();

    $response->addJavascript('/plugins/xeDepoPlugin/js/jquery.jcarousel.min.js');
    $response->addJavascript('/plugins/xeDepoPlugin/js/jcarousel.js');
    $response->addJavascript('/plugins/xeDepoPlugin/js/lightgallery.js');
    $response->addJavascript('/plugins/xeDepoPlugin/js/lg-thumbnail.js');
    $response->addJavascript('/plugins/xeDepoPlugin/js/lg-fullscreen.js');
    $response->addJavascript('/plugins/xeDepoPlugin/js/lg-zoom.js');

    $response->addStylesheet('/plugins/xeDepoPlugin/css/lightgallery.css');

    if (
      !((QubitTerm::LEVEL_UNIDAD_DOC_SIMPLE == $this->resource->levelOfDescriptionId)
        || (QubitTerm::LEVEL_UNIDAD_DOC_COMPUESTA == $this->resource->levelOfDescriptionId)
        || (QubitTerm::LEVEL_FONDO == $this->resource->levelOfDescriptionId))
      || (!(isset($this->resource->institutionResponsibleIdentifier)))
      || (!(isset($this->resource->digitalIdentifier)))
      || (!$this->resource->digitalized())
    )
    {
      return;
    }

    $this->objects = array();

    try
    {
      $depoService = new DepoService();
    }
    catch (Exception $ex)
    {
      return;
    }

    $this->pdf = $depoService->getPdfLink($this->resource->digitalIdentifier);

    if (false == $this->pdf)
    {
      $this->pdf = null;

      return;
    }

    $images = $depoService->GetCoverImages($this->resource->digitalIdentifier);

    if (false == $images)
    {
      return;
    }

    foreach ($images as $item)
    {
      $this->objects[] = array(
        'ruta' => $this->resource->digitalIdentifier,
        'thumbnail' => $item->thumbnail,
        'reference' => $item->cover,
      );
    }

    $this->total = count($this->objects);

    if (1 > count($this->objects))
    {
      return sfView::NONE;
    }
  }
}
