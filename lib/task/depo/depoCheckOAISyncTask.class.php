<?php

/**
 * Check the Information Objects are synced
 *
 * @package    symfony
 * @subpackage task
 * @author     Edgar Rodriguez <edgar.rodriguez@xercode.es>
 */
class depoCheckOAISyncTask extends sfBaseTask
{
protected static
        $conn,
        $statements;
  /**
   * @see sfTask
   */
  protected function configure()
  {
    $this->addArguments(array(
    ));

    $this->addOptions(array(
      new sfCommandOption('application', null, sfCommandOption::PARAMETER_OPTIONAL, 'The application name', true),
      new sfCommandOption('env', null, sfCommandOption::PARAMETER_REQUIRED, 'The environment', 'cli'),
      new sfCommandOption('connection', null, sfCommandOption::PARAMETER_REQUIRED, 'The connection name', 'propel'),
      new sfCommandOption('repository_id', null, sfCommandOption::PARAMETER_OPTIONAL, 'The  Id of the repository'),
      new sfCommandOption('depo_id', null, sfCommandOption::PARAMETER_OPTIONAL, 'The institution Id for the object'),
      new sfCommandOption('digitalized', null, sfCommandOption::PARAMETER_OPTIONAL, 'Only the digitalized objects'),
      new sfCommandOption('check_elastic', null, sfCommandOption::PARAMETER_OPTIONAL, 'Check database and ElasticSearch are synced'),
    ));

    $this->namespace = 'depo';
    $this->name = 'check-OAI';
    $this->briefDescription = 'Check objects not prepared to populate ElasticSearch';

    $this->detailedDescription = <<<EOF
Check objects not prepared to populate ElasticSearch.
EOF;
  }

  /**
   * @see sfTask
   */
  public function execute($arguments = array(), $options = array())
  {

    $file_logger = new sfFileLogger($this->dispatcher, array('file' => $this->configuration->getRootDir().'/log/checkOAI.log'));
    $this->dispatcher->connect('command.log', array($file_logger, 'listenToLogEvent'));

    sfContext::createInstance($this->configuration);
    $databaseManager = new sfDatabaseManager($this->configuration);
    self::$conn = $databaseManager->getDatabase('propel')->getConnection();

    if ($options['check_elastic']){
        $this->checkElastic();
    }
 
    $sql  = " SELECT io.id id, institution_responsible_identifier, oai_local_identifier FROM information_object io";
    $sql .= " JOIN information_object_i18n io18n, status st WHERE io.id = io18n.id ";
    $sql .= "   AND level_of_description_id IN (" . QubitTerm::LEVEL_UNIDAD_DOC_COMPUESTA .",".QubitTerm::LEVEL_UNIDAD_DOC_SIMPLE.")";
    $sql .= "   AND st.object_id = io.id AND st.status_id = " . QubitTerm::PUBLICATION_STATUS_PUBLISHED_ID;

    if ($options['repository_id']){
        $sql .= " AND io.repository_id = ".$options['repository_id'];
    }

    if ($options['depo_id']){
        $sql .= " AND institution_responsible_identifier = '" . $options['depo_id']."'";
    }

       $registros_index = 0;
    /**
     * Con la opcion digitalized saca todos los identificadores de OAI de registros digitalizados sin comprobar que estén en Solr o no
     */
    if ($options['digitalized']){
        $sql .= " AND io.id IN (select * from digitalized)";
        foreach (self::$conn->query($sql, PDO::FETCH_ASSOC) as $row)
        {
            if (empty($row['institution_responsible_identifier']))
            {
                continue;
            }
        //    else if (!$this->CopyrightExist($row['institution_responsible_identifier']))
      else if (!$this->CopyRightSynced($row['institution_responsible_identifier']))
            {
            $this->logSection('depocheckOAI-index-', $row['institution_responsible_identifier'] . "-" .$row['oai_local_identifier']);

            $registros_index++;
            }
        }

        $this->logSection('', 'Done!');
        $this->logSection('', 'Se necesitan indexar '.$registros_index);

        exit;

    } else {

        $solrdocs = $this->GetSolrDocs();
        $solrdocskeys = array_keys($solrdocs);
        $this->logSection("", "Found ".count($solrdocs)." in SOLR");
        $atomdocs = array();
        foreach (self::$conn->query($sql, PDO::FETCH_ASSOC) as $row)
        {
            if (empty($row['institution_responsible_identifier']))
            {
                continue;
            }
            $atomdocs[$row['institution_responsible_identifier']] = $row['oai_local_identifier'];
        }

        $atomdocskeys = array_keys($atomdocs);

        $this->logSection("", "Found ".count($atomdocs)." in ATOM");

        // Registros que no aparecen en SOLR y deberian estar
        $registros_index = 0;
        for ($i = 0; $i < count($atomdocskeys); $i++){
            if (!isset($solrdocs[$atomdocskeys[$i]])){
                $this->logSection('depocheckOAI-index-', $atomdocskeys[$i] . "-" . $atomdocs[$atomdocskeys[$i]]);
                $registros_index++;
            }
        }

        // Registros que aparecen en SOLR y no deberian estar
        $registros_delete = 0;
        for ($i = 0; $i < count($solrdocskeys); $i++){
            if (!isset($atomdocs[$solrdocskeys[$i]])){
                $this->logSection('depocheckOAI-delete-', $solrdocskeys[$i]);
                $registros_delete++;
            }
        }


        $this->logSection('', 'Done!');
        $this->logSection('', 'Se necesitan indexar '.$registros_index);
        $this->logSection('', 'Se necesitan borrar '.$registros_delete);



    }

    
  }

  public function GetSolrDocs()
  {
    $start = 0;
    $rows = 10000;

    $solrdocs = array();
    while (($docs = $this->CallSolr($start, $rows)) > 0){
        for ($i=0; $i < count($docs); $i++){
            $solrdocs[substr($docs[$i]['id'], 4)] = 1;
        }
        $start += $rows;
    }

    return $solrdocs;
  }

  public function CallSolr($start, $rows)
  {
    $url = "http://index-atopo.depo.es:8080/solr/biblio/select?q=id:arc.*&wt=json&fl=id&start=$start&rows=$rows";

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_URL,$url);
    $response = curl_exec($ch);
    $res = json_decode($response, true);
    curl_close($ch);

    if (count($res['response']['docs']) > 0){
        return $res['response']['docs'];
    }

    return 0;
  }


  /**
   *
   * @param string $institutionIdentifier
   *
   * Comprueba si en Atom y Atopo tienen el mismo copyright definido
   */
  public function CopyRightSynced($institutionIdentifier)
  {

    $copyRightAtopo = $this->CopyrightExist($institutionIdentifier);
    // $copyRightAtopo FALSE o contenido de copyright_str, que debe ser image/jpeg

    $informationObject = QubitInformationObject::getByInstitutionResponsibleIdentifier($institutionIdentifier);
    $copyRightAtom = $informationObject->validCopyright();
    // $copyRightAtom FALSE o TRUE

    if (!$copyRightAtopo)
    {
        // En Atopo no tiene CopyRight, verificamos si en Atom lo tiene o no

        if ($copyRightAtom){
            // No está sincronizado: Atom SI copyright válido, Atopo NO
            return FALSE;
        } else {
            // Está sincronizado: Atom NO copyright, Atopo NO
            return TRUE;
        }

    } else {
        // En Atopo tiene CopyRight, verificamos si en Atom lo tiene o no

        if ($copyRightAtom){
            // Está sincronizado: Atom SI copyright válido, Atopo Si
            return TRUE;
        } else {
            // No está sincronizado: Atom NO copyright, Atopo Si
            return FALSE;
        }
    }

  }

  public function CopyrightExist($institutionIdentifier)
  {
    $url = "http://index-atopo.depo.es:8080/solr/biblio/select?q=id:arc.$institutionIdentifier&wt=json";

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_URL,$url);
    $response = curl_exec($ch);
    $res = json_decode($response, true);
    curl_close($ch);


    if (count($res['response']['docs'][0]) > 0)
    {
        return array_key_exists('copyright_str', $res['response']['docs'][0]);
    }
    else
    {
        return FALSE;
    }
  }

  public function checkElastic(){
     $sql  = " SELECT io.id id FROM information_object io, status st";
     $sql .= "   WHERE level_of_description_id IN (" . QubitTerm::LEVEL_UNIDAD_DOC_COMPUESTA .",".QubitTerm::LEVEL_UNIDAD_DOC_SIMPLE.")";
     $sql .= "   AND st.object_id = io.id AND st.status_id = " . QubitTerm::PUBLICATION_STATUS_PUBLISHED_ID;

     $this->logSection('check-oai - Checking-elastic', 'Verificando ElasticSearch vs DDBB ');
     $i=$u=0;

     foreach (self::$conn->query($sql, PDO::FETCH_ASSOC) as $row)
     {
         try{
             $doc = QubitSearch::getInstance()->index->getType('QubitInformationObject')->getDocument($row['id'])->getData();
         } catch (NotFoundException $ex) {
             // no lo encontró en el motor de búsqueda, hay que indexarlo
             $node = new arElasticSearchInformationObjectPdo($row['id']);
             QubitSearch::getInstance()->addDocument($node->serialize(), 'QubitInformationObject');
             $this->logSection('check-oai - Checking-elastic', $node->identifier.' has been added ');
         }
         // Verificar que está publicado
         if (($doc['publicationStatusId']) != QubitTerm::PUBLICATION_STATUS_PUBLISHED_ID)
         {
            $io = QubitInformationObject::getById($row['id']);
            QubitSearch::getInstance()->update($io);
            $this->logSection('check-oai - Checking-elastic', $io->id.' has been updated ');
            $u++;
         }
         $i++;
         if (($i%1000)==0){
            $this->logSection('check-oai - Checking-elastic', "$i checked");
         }

     }
     $this->logSection('check-oai - Checking-elastic', "Completed!!");
     $this->logSection('check-oai - Checking-elastic', "$i checked");
     $this->logSection('check-oai - Checking-elastic', "$u updated");

  }
}
