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

class arElasticSearchPhysicalObject extends arElasticSearchModelBase
{
  public function populate()
  {
    $errors = array();

    $sql = 'SELECT physical_object.id';
    $sql .= ' FROM '.QubitPhysicalObject::TABLE_NAME.' physical_object';
    $sql .= ' JOIN '.QubitObject::TABLE_NAME.' object ON physical_object.id = object.id';
    $sql .= ' WHERE object.class_name = ?';

    $stmt = self::$conn->prepare($sql);
    $stmt->execute(['QubitPhysicalObject']);
    $objectIds = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
    $this->count = count($objectIds);
    $i = 1;

    $ids_split = array_chunk($objectIds, 50000);

    try
    {
      foreach ($ids_split as $key => $ids)
      {
        self::log('Llamando a bulkSerialize (fragmento: '.$key.')');
        $serials = arElasticSearchPhysicalObjectPdo::bulkSerialize($ids, false);

        foreach ($serials as $serial)
        {
          QubitSearch::getInstance()->addDocument($serial, 'QubitPhysicalObject');
          self::log($serial['id'].' actualizado ('.$i.' de '.$this->count.')');
          $i++;
        }
      }
    }
    catch (sfException $e)
    {
      $errors[] = $e->getMessage();
    }
  }

  public static function update($object)
  {
    $node = new arElasticSearchPhysicalObjectPdo($object->id);

    QubitSearch::getInstance()->addDocument($node->serialize(), 'QubitPhysicalObject');

    return true;
  }
}
