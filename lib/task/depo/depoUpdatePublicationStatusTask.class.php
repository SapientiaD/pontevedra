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

class depoUpdatePublicationStatusTask extends sfBaseTask
{
  protected function configure()
  {
    //$this->addArguments(array(
    //  new sfCommandArgument('slug', sfCommandArgument::REQUIRED, 'Resource slug')
    //));

    $this->addOptions(array(
      new sfCommandOption('application', null, sfCommandOption::PARAMETER_OPTIONAL, 'The application name', true),
      new sfCommandOption('env', null, sfCommandOption::PARAMETER_REQUIRED, 'The environment', 'cli'),
      new sfCommandOption('connection', null, sfCommandOption::PARAMETER_REQUIRED, 'The connection name', 'propel'),
      new sfCommandOption('depo', null, sfCommandOption::PARAMETER_NONE, 'Force update of updated_at field', null),
      new sfCommandOption('force', 'f', sfCommandOption::PARAMETER_NONE, 'Force update of descendants', null),
      new sfCommandOption('ignore-descendants', 'i', sfCommandOption::PARAMETER_NONE, 'Don\'t update descendants', null),
      new sfCommandOption('no-confirm', 'y', sfCommandOption::PARAMETER_NONE, 'No confirmation message', null),
      new sfCommandOption('repo', 'r', sfCommandOption::PARAMETER_NONE, 'Update all description in given repository', null),
      new sfCommandOption('repository-slug', null, sfCommandOption::PARAMETER_OPTIONAL, 'The slug of repository')
    ));

    $this->namespace = 'depo';
    $this->name = 'update-publication-status';
    $this->briefDescription = 'Actualiza estado publicacion a Borrador de UD_simples y Ud_compuestas y a Publicado todo lo demas';
    $this->detailedDescription = <<<EOF
FIXME
EOF;
  }

  protected function execute($arguments = array(), $options = array())
  {
    sfContext::createInstance($this->configuration);
    $databaseManager = new sfDatabaseManager($this->configuration);
    $conn = $databaseManager->getDatabase('propel')->getConnection();


  $sqlBlock ='';
        $sqlBlock .= ' FROM status, information_object, object';
        $sqlBlock .= ' WHERE status.STATUS_ID = '.QubitTerm::PUBLICATION_STATUS_DRAFT_ID;
        $sqlBlock .= '   AND (information_object.level_of_description_id !='.QubitTerm::LEVEL_UNIDAD_DOC_COMPUESTA;
        $sqlBlock .= '        AND information_object.level_of_description_id !='.QubitTerm::LEVEL_UNIDAD_DOC_SIMPLE.')';
        $sqlBlock .= '   AND information_object.ID=status.OBJECT_ID AND information_object.ID=object.ID';

$sqlCount = 'SELECT count(object_id) as c' . $sqlBlock;
$sqlData = 'SELECT object_id as id' . $sqlBlock;

        $result = $conn->query($sqlCount)->fetch(PDO::FETCH_ASSOC);
        if ($result == NULL){
            return;
        } else {
            $this->logSection ('SQL-Debug', 'Objetos publicados'.$result['c']);
        }

$timer = new QubitTimer;
    $i=1;
  $total = $result['c'];

        foreach($conn->query($sqlData, PDO::FETCH_ASSOC) as $item)
        {
            $resource = QubitInformationObject::getById($item['id']);

            self::updatePubStatus($resource);
            $this->logSection('update-Information-Object', $resource->identifier.' has been updated ('.$timer->elapsed().' seg - '.$i.'/'.$total.')');

            $i++;
        }

        return;


$criteria = new Criteria;

    $criteria->addJoin(QubitInformationObject::ID, QubitStatus::OBJECT_ID);
    $criteria->add(QubitStatus::STATUS_ID, QubitTerm::PUBLICATION_STATUS_PUBLISHED_ID);
    
    $cS = $criteria->getNewCriterion(QubitInformationObject::LEVEL_OF_DESCRIPTION_ID, QubitTerm::LEVEL_UNIDAD_DOC_SIMPLE, Criteria::EQUAL);
    $cC = $criteria->getNewCriterion(QubitInformationObject::LEVEL_OF_DESCRIPTION_ID, QubitTerm::LEVEL_UNIDAD_DOC_COMPUESTA, Criteria::EQUAL);
    $cS->addOr($cC);
    $criteria->addAnd($cS);
          

    $criteria->addJoin(QubitInformationObject::ID, QubitObject::ID);
$bloque=20;
echo $criteria->toString();
return;
$criteria->setLimit($bloque);

//  $resource  = QubitInformationObject::getOne($criteria);

//        $this->logSection('update-Information-Object', $resource->slug);

//return 1;


    $timer = new QubitTimer;
    $i=1;
    $total = $bloque ;
    while (self::updateBatch($criteria) > 1){
        $this->logSection('updated-publication-status', ' - - - - - - BLOQUE ('.$i.' :: '.$timer->elapsed().' seg - TOTAL: '.$total.')');
        $i++;
        $total = $bloque + $total;
    }


/*    foreach(QubitInformationObject::get($criteria) as $item)
      {
            $this->updatePubStatus($item);
  
        $this->logSection('updated-publication-status', $item->slug. '('.$timer->elapsed().' seg - '.$i.'/'.$total.')');

        $i++;
      }
  */  
return 1;



    $criteria = new Criteria;
    $criteria->add(QubitSlug::SLUG, $arguments['slug']);
    $criteria->addJoin(QubitSlug::OBJECT_ID, QubitObject::ID);

    if (!$options['repo'])
    {
      $resource = QubitInformationObject::get($criteria)->__get(0);
    }
    else
    {
      $resource = QubitRepository::get($criteria)->__get(0);
    }

    // Check if the resource exists
   // if (!isset($resource))
   // {
   //   throw new sfException('Resource not found');
   // }

    // Do work
/*    if (!$options['repo'])
    {
      self::updatePublicationStatus($resource, $options);
    }
    else
    {
      $criteria = new Criteria;
      $criteria->add(QubitInformationObject::REPOSITORY_ID, $resource->id);

      foreach(QubitInformationObject::get($criteria) as $item)
      {
        self::updatePublicationStatus($item, $options);
      }
    }
*/
    if ($options['repository-slug'])
    {
        $sql = "SELECT object_id AS id FROM slug WHERE slug = '".$options['repository-slug']."'";
        $this->logSection('propel-depo', 'SQL=>'.$sql);
        $result = $conn->query($sql)->fetch(PDO::FETCH_ASSOC);
        if ($result == NULL){
            return;
        }
        $sql = 'SELECT id';
        $sql .= ' FROM information_object';
        $sql .= ' WHERE repository_id = '.$result['id'];
        $sql .= ' ORDER BY parent_id ASC, lft ASC';
        $this->logSection('propel-depo', 'SQL=>'.$sql);

        $timer = new QubitTimer;
          // Get count of all information objects
        $sql2  = 'SELECT COUNT(*)';
        $sql2 .= ' FROM '.QubitInformationObject::TABLE_NAME;
        $sql2 .= ' WHERE repository_id = ?';

        $total = QubitPdo::fetchColumn($sql2, array($result['id']));
        $i=1;

        foreach($conn->query($sql, PDO::FETCH_ASSOC) as $item)
        {
            $resource = QubitInformationObject::getById($item['id']);
            self::updatePubStatus($resource);
            $this->logSection('update-Information-Object', $resource->identifier.' has been updated ('.$timer->elapsed().' seg - '.$i.'/'.$total.')');

            $i++;
        }
    }

    echo "\n";
  }



  protected static function updatePublicationStatus($resource, $options)
  {

    $publicationStatus = QubitTerm::PUBLICATION_STATUS_DRAFT_ID; // Por defecto a borrador
    
    if (($resource->levelOfDescriptionId == QubitTerm::LEVEL_UNIDAD_DOC_COMPUESTA) ||
        ($resource->levelOfDescriptionId == QubitTerm::LEVEL_UNIDAD_DOC_SIMPLE))
    {
        $publicationStatus = QubitTerm::PUBLICATION_STATUS_DRAFT_ID; // Por defecto a borrador
        echo "b";
    }

    else {
        $publicationStatus = QubitTerm::PUBLICATION_STATUS_PUBLISHED_ID; 
        echo "p";
    }
    // Start work
    $resource->setPublicationStatus($publicationStatus);
    $resource->save();
    echo '+';


    // Update pub status of descendants
    if (!$options['ignore-descendants'])
    {
      foreach ($resource->descendants as $descendant)
      {

        if (($descendant->levelOfDescriptionId == QubitTerm::LEVEL_UNIDAD_DOC_COMPUESTA) ||
            ($descendant->levelOfDescriptionId == QubitTerm::LEVEL_UNIDAD_DOC_SIMPLE))
        {
            $publicationStatus = QubitTerm::PUBLICATION_STATUS_DRAFT_ID; // Por defecto a borrador
            echo "b";
        }

        else {
            $publicationStatus = QubitTerm::PUBLICATION_STATUS_PUBLISHED_ID; // Por defecto a borrador
            echo "p";
        }


        $descendant->setPublicationStatus($publicationStatus);
        $descendant->save();
        echo '+';

        if ($options['depo'])
        {
            $descendant->setPublicationStatus($publicationStatus);
            $descendant->save();
            echo 'd';
        } else {
            if (null === $descendantPubStatus = $descendant->getPublicationStatus())
            {
              $descendantPubStatus = new QubitStatus;
              $descendantPubStatus->typeId = QubitTerm::STATUS_TYPE_PUBLICATION_ID;
              $descendantPubStatus->objectId = $descendant->id;
            }

            if ($options['force'] || $publicationStatus->id != $descendantPubStatus->statusId)
            {
              $descendantPubStatus->statusId = $publicationStatus;
              $descendantPubStatus->save();
              echo '^';
            }
        }

      }
    }
  }

  protected function updateBatch($criteria)
  {
    $i=1;
    $data = QubitInformationObject::get($criteria);
    
    foreach($data as $item)
    {
        self::updatePubStatus($item);

        $this->logSection('updated-publication-status', $item->slug);

        $i++;
    }
    return $i;
  }

  protected static function updatePubStatus($resource)
  {

    $publicationStatus = QubitTerm::PUBLICATION_STATUS_DRAFT_ID; // Por defecto a borrador

    if (($resource->levelOfDescriptionId == QubitTerm::LEVEL_UNIDAD_DOC_COMPUESTA) ||
        ($resource->levelOfDescriptionId == QubitTerm::LEVEL_UNIDAD_DOC_SIMPLE))
    {
        $publicationStatus = QubitTerm::PUBLICATION_STATUS_DRAFT_ID; // Por defecto a borrador
        echo "b";
    }

    else {
        $publicationStatus = QubitTerm::PUBLICATION_STATUS_PUBLISHED_ID;
        echo "p";
    }
    // Start work
    $resource->setPublicationStatus($publicationStatus);
    $resource->save();
    echo '+';

  }

}