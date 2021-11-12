<?php

class depoUpdateOaiBySlugTaskTask extends sfBaseTask
{
  protected function configure()
  {
    $this->addArguments(array(
      new sfCommandArgument('slug', sfCommandArgument::REQUIRED, 'Resource slug')
    ));

    $this->addOptions(array(
      new sfCommandOption('application', null, sfCommandOption::PARAMETER_REQUIRED, 'The application name', true),
      new sfCommandOption('env', null, sfCommandOption::PARAMETER_REQUIRED, 'The environment', 'cli'),
      new sfCommandOption('connection', null, sfCommandOption::PARAMETER_REQUIRED, 'The connection name', 'propel'),
      new sfCommandOption('ignore', 'i', sfCommandOption::PARAMETER_NONE, 'Ignore all descendants', null)    
    ));

    $this->namespace        = 'depo';
    $this->name             = 'update-oai-by-slug';
    $this->briefDescription = 'Actualiza OAI pasando como parámetro slug';
    $this->detailedDescription = <<<EOF
The [depoUpdateOaiBySlugTask|INFO] task does things.
Call it with:

  [php symfony depoUpdateOaiBySlugTask|INFO]
EOF;
  }

  protected function execute($arguments = array(), $options = array())
  {
    // initialize the database connection
    sfContext::createInstance($this->configuration);
    $databaseManager = new sfDatabaseManager($this->configuration);
    $connection = $databaseManager->getDatabase($options['connection'])->getConnection();

    $resource = QubitInformationObject::getBySlug( $arguments['slug'] );

    if ($resource->levelOfDescriptionId == QubitTerm::LEVEL_UNIDAD_DOC_COMPUESTA || $resource->levelOfDescriptionId == QubitTerm::LEVEL_UNIDAD_DOC_SIMPLE)
    {           
      if ($resource->getPublicationStatus() == "Publicado")
      {
        $this->logSection('depocheckOAI-index-', $resource->getInstitutionResponsibleIdentifier(array('cultureFallback' => true)) . "-" . substr($resource->getOaiIdentifier(), 6));
      }
      else
      {
        $this->logSection('depocheckOAI-delete-', $resource->getInstitutionResponsibleIdentifier(array('cultureFallback' => true))) ;
      }
    } 

    if (!$options['ignore'])
    {
  
      $sql = " SELECT io.id, io18n.institution_responsible_identifier, io.oai_local_identifier, st.status_id
               FROM information_object io 
               JOIN information_object_i18n io18n, status st  
               WHERE io.id = io18n.id AND io.id = st.object_id AND lft > $resource->lft AND rgt < $resource->rgt AND io.level_of_description_id IN (" . QubitTerm::LEVEL_UNIDAD_DOC_COMPUESTA .",".QubitTerm::LEVEL_UNIDAD_DOC_SIMPLE.")";

      $registros_index = 0;
  
      foreach ($connection->query($sql, PDO::FETCH_ASSOC) as $row)
      {
        if ($row['status_id'] == 160)
        {
          $this->logSection('depocheckOAI-index-', $row['institution_responsible_identifier'] . "-" . $row['oai_local_identifier']);
        }
        else
        {
          $this->logSection('depocheckOAI-delete-', $row['institution_responsible_identifier']);
        }
      }
    }
  }
}
