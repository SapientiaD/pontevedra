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

class createCsvByQueryTask extends sfBaseTask
{
  /**
   * @see sfTask
   */
  protected static
        $conn;

  protected function configure()
  {
    $this->addArguments(array(
      new sfCommandArgument('query', sfCommandArgument::REQUIRED, 'SELECT id from information_object where [Query condition]'),
      new sfCommandArgument('path', sfCommandArgument::REQUIRED, 'Path for the file result')
    ));

    $this->addOptions(array(
      new sfCommandOption('application', null, sfCommandOption::PARAMETER_OPTIONAL, 'The application name', true),
      new sfCommandOption('env', null, sfCommandOption::PARAMETER_REQUIRED, 'The environment', 'cli'),
      new sfCommandOption('connection', null, sfCommandOption::PARAMETER_REQUIRED, 'The connection name', 'propel')
    ));

    $this->namespace = 'depo';
    $this->name = 'create-csv-by-query';
    $this->briefDescription = 'Create a csv file with a range of Information Objects with the info: referenceCode, physicalObjectName, title, creationDates, depoId, parentId';

    $this->detailedDescription = <<<EOF
Create a csv file with a range of Information Objects with the info: referenceCode, physicalObjectName, title, creationDates, depoId, parentId.
EOF;
  }

  /**
   * @see sfTask
   */
  public function execute($arguments = array(), $options = array())
  {

    if (empty($arguments['query']) || empty($arguments['path'])) {
        throw new sfException('You must specify a query condition and a valid path for the csv file');
    }

    sfContext::createInstance($this->configuration);
    $databaseManager = new sfDatabaseManager($this->configuration);
    self::$conn = $databaseManager->getDatabase('propel')->getConnection();

    $csv = fopen($arguments['path'], 'w');

    // Write CSV header
    //fputcsv($csv, array('id', 'referenceCode', 'physicalObjectName', 'title', 'creationDates', 'depoId', 'parent'));
    fputcsv($csv, array('id', 'referenceCode', 'title', 'creationDates', 'depoId', 'parent', 'tipo', 'scopeAndContent'));


    $sql = "SELECT id FROM information_object where ".$arguments['query'];
    $this->logSection('depo:createCsvByQuery kkkkkkkkkkkkkkkk  ', 'SQL=>'.$sql);

    foreach (self::$conn->query($sql, PDO::FETCH_ASSOC) as $row){
        if(empty($row['id']))   {
            $this->logSection("depo:createCsvByQuery", 'The id field is empty');
        }
        else
        {

            $informationObject = QubitInformationObject::getById($row['id']);
            $parent = QubitInformationObject::getById($informationObject->parentId);

            // Creation dates
            foreach ($informationObject->getDates(array('type_id' => QubitTerm::CREATION_ID)) as $item)
            {
              $creationDates[] = $item->startDate;
            }

    $this->logSection('depo:createCsvByQuery', 'id=>'.$informationObject->id);

  fputcsv($csv, array(
                $informationObject->id,
                $informationObject->referenceCode,
                $informationObject->__toString(),
                implode($creationDates, '|'),
                $informationObject->getInstitutionResponsibleIdentifier(array('cultureFallback' => true)),
                $parent->referenceCode . "  --  " .$parent->__toString() . " (". $parent->getInstitutionResponsibleIdentifier(array('cultureFallback' => true)) . ")"),
                $informationObject->levelOfDescription,
                $informationObject->getScopeAndContent(array('cultureFallback' => true)));

/*            // Write reference code, container name, title, creation dates
            foreach ($informationObject->getPhysicalObjects() as $item)
            {
              fputcsv($csv, array(
                $informationObject->id,
                $informationObject->referenceCode,
                $item->__toString(),
                $informationObject->__toString(),
                implode($creationDates, '|'),
                $informationObject->getInstitutionResponsibleIdentifier(array('cultureFallback' => true)),
                $parent->referenceCode . "  --  " .$parent->__toString() . " (". $parent->getInstitutionResponsibleIdentifier(array('cultureFallback' => true)) . ")"));
            }
*/
            unset($creationDates);
            }

    }

    fclose($csv);

    }
  }