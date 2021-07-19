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
 * Generate  listIdentifiers response of the OAI-PMH protocol for the Access to Memory (AtoM)
 *
 * @package    AccesstoMemory
 * @subpackage oai
 * @author     Mathieu Fortin Library and Archives Canada <mathieu.fortin@lac-bac.gc.ca>
 */
abstract class arOaiPluginComponent extends sfComponent
{
  /**
   * Execute any application/business logic for this component.
   *
   * In a typical database-driven application, execute() handles application
   * logic itself and then proceeds to create a model instance. Once the model
   * instance is initialized it handles all business logic for the action.
   *
   * A model should represent an entity in your application. This could be a
   * user account, a shopping cart, or even a something as simple as a
   * single product.
   *
   * @param sfRequest $request The current sfRequest object
   *
   * @return mixed A string containing the view name associated with this action
   */
  public function execute($request)
  {
    parent::execute($request);
  }

  public function setUpdateParametersFromRequest($request)
  {
    // If limit dates are not supplied, define them as ''
    if (!isset($request->from))
    {
      $this->from = '';
    }
    else
    {
      $this->from = $request->from;
    }

    if (!isset($request->until))
    {
      $this->until = '';
    }
    else
    {
      $this->until = $request->until;
    }

    // If cursor not supplied, define as 0
    if (!isset($request->cursor))
    {
      $this->cursor = 0;
    }
    else
    {
      $this->cursor = $request->cursor;
    }
  }

  public function getUpdates($set = '')
  {
    $this->collectionsTable = QubitOai::getCollectionArray();

    // If set is not supplied, define it as ''
    if ($set == '')
    {
      $collection = '';
    }
    else
    {
      $collection = QubitOai::getCollectionInfo($set, $this->collectionsTable);
    }

    // Get the records according to the limit dates and collection
    $update = QubitInformationObject::getUpdatedRecords(
      $this->from,
      $this->until,
      $this->cursor,
      QubitSetting::getByName('resumption_token_limit')->__toString(),
      $collection
    );
    $this->publishedRecords = $update['data'];
    $this->remaining        = $update['remaining'];
    $this->recordsCount     = count($this->publishedRecords);
    $resumptionCursor       = $this->cursor + QubitSetting::getByName('resumption_token_limit')->__toString();
    $this->resumptionToken  = 'set='.$set.'&from='. $this->from .'&until='. $this->until .'&cursor='. $resumptionCursor;
  }

  public function getUpdatesAndDeletes($set = '')
  {
    $this->collectionsTable = QubitOai::getCollectionArray();

    // If set is not supplied, define it as ''
    if ($set == '')
    {
      $collection = '';
    }
    else
    {
      $collection = QubitOai::getCollectionInfo($set, $this->collectionsTable);
    }
    $totalUpdates = QubitInformationObject::countUpdatedRecords($this->from, $this->until, $collection);
    $limit = QubitSetting::getByName('resumption_token_limit')->__toString();

    // Get the records according to the limit dates and collection
    $update = QubitInformationObject::getUpdatedRecords(
      $this->from,
      $this->until,
      $this->cursor,
      $limit,
      $collection
    );

    $this->publishedRecords = $update['data'];
    $this->remaining        = $update['remaining'];
    $this->recordsCount     = count($this->publishedRecords);

    $this->deletedRecords = array();
    $offsetDeletes = 0;
    $limitDeletes  = 0;

    if (($this->cursor == 0) && ($this->remaining >= 0))
    {
      $resumptionCursor       = $this->cursor + $limit;
      $this->resumptionToken  = 'set='.$set.'&from='. $this->from .'&until='. $this->until .'&cursor='. $resumptionCursor;

      return;
    }
    else if (($this->cursor == 0) && ($this->remaining < 0))
    {
      // No se ha llegado al limite de registros a mostrar, los remaining negativos son los que quedan para mostrar de borrados
      $offsetDeletes = 0;
      $limitDeletes = $limit + $this->remaining;
    }
    else if (($this->cursor > 0) && ($this->remaining >= 0))
    {
      // aún faltan updates por mostrar o se ha alcanzado el limite para este resumptionToken
      $resumptionCursor       = $this->cursor + $limit;
      $this->resumptionToken  = 'set='.$set.'&from='. $this->from .'&until='. $this->until .'&cursor='. $resumptionCursor;

      return;
    }
    else if (($this->cursor > 0) && ($this->remaining < 0))
    {
      // Ya se han mostrado todos los updates, estamos en rango de deletes, y dentro del limite para esta página
      $offsetDeletes = $this->cursor - $totalUpdates;
      $limitDeletes  = (-1 * $this->remaining) > $limit ? $limit : $limit + $this->remaining;
    }

    $delete = QubitOaiDeleted::getDeletedRecords(
      $this->from,
      $this->until,
      $offsetDeletes,
      QubitSetting::getByName('resumption_token_limit')->__toString()
    );

    $this->deletedRecords   = $delete['data'];
    $this->remainingDeletes = $delete['remaining'];
    $this->deletesCount     = count($this->deletedRecords);

    $resumptionCursor       = $this->cursor + $limit;
    $this->resumptionToken  = 'set='.$set.'&from='. $this->from .'&until='. $this->until .'&cursor='. $resumptionCursor;
  }

  public function setRequestAttributes($request)
  {
    $this->attributes = $request->getGetParameters();
    $this->attributesKeys = array_keys($this->attributes);
    $this->requestAttributes = '';

    foreach ($this->attributesKeys as $key)
    {
      $this->requestAttributes .= ' '.$key.'="'.$this->attributes[$key].'"';
    }
  }
}
