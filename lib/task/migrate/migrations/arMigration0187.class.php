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

/*
 * Add taxonomy and terms for job statuses
 *
 * @package    AccesstoMemory
 * @subpackage migration
 */
class arMigration0187
{
  const
    VERSION = 187, // The new database version
    MIN_MILESTONE = 2; // The minimum milestone required

  public function up($configuration)
  {

    $alterTables = array(
      'ALTER TABLE physical_object ADD physical_identifier varchar(1024) AFTER id;',
      'ALTER TABLE physical_object ADD physical_preservation_status_id int AFTER type_id;',
      'ALTER TABLE physical_object ADD digital_preservation_status_id int AFTER physical_preservation_status_id;',
      'ALTER TABLE physical_object ADD digital_status_id int AFTER digital_preservation_status_id;',
      'ALTER TABLE physical_object ADD parent_id int AFTER physical_identifier;',
      'ALTER TABLE physical_object ADD repository_id int AFTER digital_status_id;',
      'ALTER TABLE physical_object ADD repository_custodial_id int AFTER repository_id;',
      'ALTER TABLE physical_object ADD lft int AFTER digital_status_id;',
      'ALTER TABLE physical_object ADD rgt int AFTER lft;',
      'ALTER TABLE physical_object_i18n ADD physical_size varchar(1024) AFTER location;',
      'ALTER TABLE physical_object ADD CONSTRAINT physical_object_FK_3 FOREIGN KEY (parent_id) REFERENCES physical_object(id);',
      'ALTER TABLE physical_object ADD CONSTRAINT physical_object_FK_4 FOREIGN KEY (physical_preservation_status_id) REFERENCES term(id);',
      'ALTER TABLE physical_object ADD CONSTRAINT physical_object_FK_5 FOREIGN KEY (digital_preservation_status_id) REFERENCES term(id);',
      'ALTER TABLE physical_object ADD CONSTRAINT physical_object_FK_6 FOREIGN KEY (digital_status_id) REFERENCES term(id);',
      'ALTER TABLE physical_object ADD CONSTRAINT physical_object_FK_7 FOREIGN KEY (repository_id) REFERENCES repository(id);',
      'ALTER TABLE physical_object ADD CONSTRAINT physical_object_FK_8 FOREIGN KEY (repository_custodial_id) REFERENCES repository(id);',
    );

    foreach ($alterTables as $sql)
    {
      QubitPdo::modify($sql);
    }

    $sql = sprintf("SELECT MAX(id) + 1 AS id FROM object");

    $new_object_id = QubitPdo::fetchAll($sql);

    $taxonomy = new QubitTaxonomy;
    $taxonomy->id = $new_object_id[0]->id;
    $taxonomy->parentId = QubitTaxonomy::ROOT_ID;
    $taxonomy->culture = 'en';
    $taxonomy->name = 'Physical preservation status';
    $taxonomy->note = 'Physical preservation states of container objects.';
    $taxonomy->save();

    $taxonomy = new QubitTaxonomy;
    $taxonomy->id = $new_object_id[0]->id + 1;
    $taxonomy->parentId = QubitTaxonomy::ROOT_ID;
    $taxonomy->culture = 'en';
    $taxonomy->name = 'Digital preservation status';
    $taxonomy->note = 'Digital preservation states of container objects.';
    $taxonomy->save();

    $taxonomy = new QubitTaxonomy;
    $taxonomy->id = $new_object_id[0]->id + 2;
    $taxonomy->parentId = QubitTaxonomy::ROOT_ID;
    $taxonomy->culture = 'en';
    $taxonomy->name = 'Digital status';
    $taxonomy->note = 'Digital states of container objects.';
    $taxonomy->save();

    foreach (array(
      array('en' => 'Not preserved', 'gl' => 'Non preservado'),
      array('en' => 'In Preservation Porecess', 'gl' => 'En proceso de preservación'),
      array('en' => 'Preserved', 'gl' => 'Preservado')
    ) as $termNames)
    {
      $term = new QubitTerm;
      $term->parentId = QubitTerm::ROOT_ID;
      $term->taxonomyId = $new_object_id[0]->id;
      $term->sourceCulture = 'en';
      foreach ($termNames as $key => $value)
      {
        $term->setName($value, array('culture' => $key));
      }
      $term->save();
    }

    foreach (array(
      array('en' => 'Not preserved', 'gl' => 'Non preservado'),
      array('en' => 'In Preservation Porecess', 'gl' => 'En proceso de preservación'),
      array('en' => 'Preserved', 'gl' => 'Preservado')
    ) as $termNames)
    {
      $term = new QubitTerm;
      $term->parentId = QubitTerm::ROOT_ID;
      $term->taxonomyId = $new_object_id[0]->id + 1;
      $term->sourceCulture = 'en';
      foreach ($termNames as $key => $value)
      {
        $term->setName($value, array('culture' => $key));
      }
      $term->save();
    }

    foreach (array(
      array('en' => 'Not digitalized', 'gl' => 'Non dixitalizado'),
      array('en' => 'In digitalized Porecess', 'gl' => 'En proceso de dixitalización'),
      array('en' => 'Digitalized', 'gl' => 'Dixitalizado')
    ) as $termNames)
    {
      $term = new QubitTerm;
      $term->parentId = QubitTerm::ROOT_ID;
      $term->taxonomyId = $new_object_id[0]->id + 2;
      $term->sourceCulture = 'en';
      foreach ($termNames as $key => $value)
      {
        $term->setName($value, array('culture' => $key));
      }
      $term->save();
    }

    foreach (array(
      array('en' => 'Building', 'gl' => 'Edificio'),
      array('en' => 'Floor', 'gl' => 'Planta' ),
      array('en' => 'Warehouse', 'gl' => 'Depósito'),
      array('en' => 'Companct', 'gl' => 'Compacto')
    ) as $termNames)
    {
      $term = new QubitTerm;
      $term->parentId = QubitTerm::ROOT_ID;
      $term->taxonomyId = QubitTaxonomy::PHYSICAL_OBJECT_TYPE_ID;
      $term->sourceCulture = 'en';
      foreach ($termNames as $key => $value)
      {
        $term->setName($value, array('culture' => $key));
      }
      $term->save();
    }

    return true;
  }
}
