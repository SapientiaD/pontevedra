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

class depoBulkEditTask extends sfBaseTask
{
  protected function configure()
  {
    $this->addOptions(array(
      new sfCommandOption('application', null, sfCommandOption::PARAMETER_OPTIONAL, 'The application name', true),
      new sfCommandOption('env', null, sfCommandOption::PARAMETER_REQUIRED, 'The environment', 'cli'),
      new sfCommandOption('connection', null, sfCommandOption::PARAMETER_REQUIRED, 'The connection name', 'propel')
    ));

    $this->namespace = 'depo';
    $this->name = 'bulk-edit';
    $this->briefDescription = 'Bulk edit ad-hoc task';
    $this->detailedDescription = <<<EOF
Bulk edit ad-hoc task
EOF;
  }

  protected function execute($arguments = array(), $options = array())
  {

    $databaseManager = new sfDatabaseManager($this->configuration);
    $conn = $databaseManager->getDatabase('propel')->getConnection();


    /*
     * Obtener ID de "Museo de Pontevedra" para excluir ese informationObject y sus hijos
     */
    $excludedId = QubitInformationObject::getBySlug('museo-de-pontevedra')->id;
    
    
    /*
     * Actualizar "volume e soporte" en las unidades documentales simples o compuestas
     * que tengan dicho campo vacío
     */
    
    $this->logSection('depo:bulk-edit','Actualizando volumen y soporte');
    $sql = '
      UPDATE information_object_i18n 
      LEFT JOIN information_object ON information_object.id = information_object_i18n.id
      SET extent_and_medium = :content
      WHERE (extent_and_medium IS NULL OR extent_and_medium = "")
      AND (level_of_description_id = :descriptionCompound OR level_of_description_id = :descriptionSimple)
      AND information_object.id <> :excludedId AND information_object.parent_id <> :excludedId';
    $stmt = $conn->prepare($sql);
    $stmt->execute([
        'content' => '1 expediente ou agrupación documental',
        'descriptionCompound' => QubitTerm::LEVEL_UNIDAD_DOC_COMPUESTA,
        'descriptionSimple' => QubitTerm::LEVEL_UNIDAD_DOC_SIMPLE,
        'excludedId' => $excludedId
    ]);
    
    
    
    /*
     * Obtener las IDs para la inserción de notas
     */
    $this->logSection('depo:bulk-edit', 'Obteniendo IDs');
    $noteContent = 'Descrición realizada polo persoal técnico do Arquivo da Deputación Provincial de Pontevedra e colaboradores';
    $sql = '
      SELECT DISTINCT information_object.id FROM information_object 
      LEFT JOIN note ON note.object_id = information_object.id 
      LEFT JOIN note_i18n ON note_i18n.id = note.id
      WHERE information_object.id <> :excludedId
      AND information_object.parent_id <> :excludedId
      AND note_i18n.content <> :content
      ';
    $stmt = $conn->prepare($sql);
    $stmt->execute([
        'content' => $noteContent,
        'excludedId' => $excludedId
    ]);
    $ids = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
    
    
    /* 
     * Incluir esta nota de archivador en todos los registros no excluidos
     */
    $this->logSection('depo:bulk-edit','Insertando notas');
    $sql = '
      INSERT INTO note (object_id, type_id, scope, source_culture)
      VALUES (?, ?, ?, ?)
      ';
    $stmt = $conn->prepare($sql);
    $sql = '
      INSERT INTO note_i18n (content, id, culture)
      VALUES (?, ?, ?)
      ';
    $stmt_i18n = $conn->prepare($sql);
    
    $i = 0;
    $j = 0;
    foreach ($ids as $id) {
      
      if ($j == 1000) {
        $this->logSection('depo:bulk-edit', "Nota $i de ".count($ids));
        $j = 0;
      }
      $stmt->execute([
          $id,
          QubitTerm::ARCHIVIST_NOTE_ID,
          'QubitInformationObject',
          'gl'
      ]);
      $id = $conn->lastInsertId();
      $stmt_i18n->execute([
          $noteContent,
          $id,
          'gl'
      ]);
      $i++;
      $j++;
      
    }
    
    
    /*
     * Actualizar "regras e/ou convencións usadas" en las descr. archiv.
     * que tengan dicho campo vacío
     */
    $this->logSection('depo:bulk-edit','Actualizando informationObject/rules');
    $sql = '
      UPDATE information_object_i18n 
      LEFT JOIN information_object ON information_object.id = information_object_i18n.id
      SET rules = :content
      WHERE (rules IS NULL OR rules = "")
      AND information_object.id <> :excludedId AND information_object.parent_id <> :excludedId';
    $stmt = $conn->prepare($sql);
    $stmt->execute([
        'content' => "General International Standard Archival description, Second Edition, ISAD (G).\nNorma Galega de Descrición Arquivística (NOGADA).",
        'excludedId' => $excludedId
    ]);
    
    
    /*
     * Actualizar "rules" en todos los registros de autoridad (que no "todos los actor")
     */
    $this->logSection('depo:bulk-edit','Actualizando actor/rules');
    $sql = '
      UPDATE actor_i18n
      LEFT JOIN object ON object.id = actor_i18n.id
      SET rules = :content
      WHERE object.class_name = :actorClassname OR object.class_name = :repositoryClassname
      ';
    $stmt = $conn->prepare($sql);
    $stmt->execute([
        'content' => 'International Standard Archival Authority Record of Corporate Bodies, Persons and Families, ISAAR (CPF)',
        'actorClassname' => 'QubitActor',
        'repositoryClassname' => 'QubitRepository'
    ]);

    
  }
}
