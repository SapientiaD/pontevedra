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

class depoImportLoanTask extends sfBaseTask
{
    
  const ERROR_EJECUCION = 1;
  const ERROR_PROCESO   = 2;
  const INFO_EJECUCION  = 3;
  const INFO_PROCESO    = 4;
    
  protected $fileLog;
  protected $prefixBorrower = '';


  protected function configure()
  {
    $this->addArguments(array(
      new sfCommandArgument('file', sfCommandArgument::REQUIRED, 'The import file'),
      new sfCommandArgument('repository', sfCommandArgument::REQUIRED, 'The slug of repository parent of information objects loaned')
    ));

    $this->addOptions(array(
      new sfCommandOption('application', null, sfCommandOption::PARAMETER_REQUIRED, 'The application name', 'qubit'),
      new sfCommandOption('env', null, sfCommandOption::PARAMETER_REQUIRED, 'The environment', 'cli'),
      new sfCommandOption('prefix_borrower', null, sfCommandOption::PARAMETER_OPTIONAL, 'Prefix for institution responsible identifier')
    ));

    $this->namespace        = 'depo';
    $this->name             = 'import-loan';
    $this->briefDescription = 'Bulk import multiple XML files of loans';
    $this->detailedDescription = <<<EOF
Bulk import multiple XML/CSV of loans at once
EOF;
  }

  protected function execute($arguments = array(), $options = array())
  {
    $timer = new QubitTimer; // overall timing

    sfContext::createInstance($this->configuration);

    if (empty($arguments['file']) || !file_exists($arguments['file']))
    {
      throw new sfException('You must specify a valid import file');
    }

    $this->setFileLog(pathinfo($arguments['file'])['dirname']);
    
    if (empty($arguments['repository']))
    {
      throw new sfException('You must specify a repository slug');
    }
    
    if ($options['prefix_borrower'])
    {
       $this->prefixBorrower = $options['prefix_borrower'];
    }
    
    $this->xmlLoan = $this->checkFileExist($arguments['file']);
    
    if ($this->xmlLoan !== false)
    {
       $this->importLoans($this->xmlLoan, $arguments['repository']);        
    }
    
    
  }

  protected function importLoans($xml, $repoSlug)
  {
      $i = 1;
      foreach ($xml->ROW as $loan) 
      {
        $identifier = self::buildIdentifier($loan->unidade_instalacion, $loan->n_expediente);
        if ($identifier != null){
            $informationObjectId = self::locateInformationObjectByIdentifier($identifier, $repoSlug);
        } else {
            $this->reportLog(self::ERROR_EJECUCION, "[RECORDID = ".$loan->attributes()['RECORDID'] .
                                                    "] No se puede construir el identifier:". $identifier .
                                                    " || unidad instalacion = " . $loan->unidade_instalacion.
                                                    " || expediente = " . $loan->n_expediente);
            continue;
        }        
        if ($informationObjectId != null)
        {
            $this->reportLog(self::INFO_EJECUCION, "[RECORDID = ".$loan->attributes()['RECORDID']);
            $loanIdentifier = self::addLoan($informationObjectId, array(
                                'exitDate' => str_replace("/", "-", $loan->data_saida),
                                'returnDate' => str_replace("/", "-",$loan->data_entrada),
                                'publicNote' => $loan->descricion->DATA,
                                'department' => $loan->servizo_persoal,
                                'contactPerson' => $loan->nome_persoal,
                                'privateNote' => $loan->observacions,
                                'repositoryId' => QubitRepository::getBySlug($repoSlug)->id,
                                'identifier'    => $repoSlug . "_" . $i
                             ));
            $this->reportLog(self::INFO_EJECUCION, " LOAN_IDENTIFIER = ".$loanIdentifier);
        } else {
            
            $this->reportLog(self::ERROR_EJECUCION, "[RECORDID = ".$loan->attributes()['RECORDID'] .
                                                    "] No se puede localizar correctamente el identifier:". $identifier .
                                                    " || unidad instalacion = " . $loan->unidade_instalacion.
                                                    " || expediente = " . $loan->n_expediente);
        }
      $i++;
      }
  }
  
  protected function buildIdentifier($unidadInstalacion, $expediente)
  {
    if (isset($unidadInstalacion) && isset($expediente) && ($unidadInstalacion != "") && ($expediente!="")){
        $unidad = str_replace(".", "", $unidadInstalacion);
        return number_format($unidad, 0, ',', '.') . "/" . $expediente;
    } else {
        return null;
    }
  }
  
  protected function locateInformationObjectByIdentifier($identifier, $repoSlug)
  {
    $queryBool  = new \Elastica\Query\BoolQuery();
    $queryMatch = new \Elastica\Query\Match();
    $queryMatch->setField('QubitInformationObject.identifier', $identifier);
    $queryMatch1= new \Elastica\Query\Match();
    $queryMatch1->setField('QubitInformationObject.repository.slug', $repoSlug);
        
    $queryBool->addMust($queryMatch);
    $queryBool->addMust($queryMatch1);

    $resultSet = QubitSearch::getInstance()->index->getType('QubitInformationObject')->search($queryBool);
    
    if (1 == $resultSet->getTotalHits())
    {
        return $resultSet->current()->getId();        
    } else {
        return null;
    }    
  }
  
  protected function addLoan($informationObjectId, $loanParams) 
  {
  
    if (!isset($loanParams['contactPerson'])){
         $this->reportLog(self::ERROR_EJECUCION, "[ADD_LOAN]".
                                                  "] No se importa el préstamo, no hay persona de contacto");
         return;
    } else {
        $idBorrower = $this->getBorrower($loanParams['contactPerson'], $loanParams['department']);
    }
    
    $loan = new QubitLoan;
    $loan->repositoryId = $loanParams['repositoryId'];
    if (isset($loanParams['exitDate']) && $loanParams['exitDate'] != ''){
        $loan->requestDate  = date('Y-m-d',  strtotime($loanParams['exitDate']));
        $loan->exitDate     = $loan->requestDate;
    }
    $loan->loanTypeId   = QubitTerm::LOAN_TYPE_HISTORIC;
    if (isset($loanParams['returnDate']) && $loanParams['returnDate'] != ''){
        $loan->returnDate   = date('Y-m-d',  strtotime($loanParams['returnDate']));
    }
    
    $relationIo = new QubitRelation;
    $relationIo->subjectId = $informationObjectId;
    $relationIo->typeId = QubitTerm::LOAN_ID;
    $loan->relationsRelatedByobjectId[] = $relationIo;
    
    $relationBorrower = new QubitRelation;
    $relationBorrower->objectId = $idBorrower;
    $relationBorrower->typeId = QubitTerm::BORROWER_ID;
    $loan->relationsRelatedBysubjectId[] = $relationBorrower;
    
    if (isset($loanParams['publicNote'])){
        $note = new QubitNote;
        $note->content = $loanParams['publicNote'];
        $note->typeId = QubitTerm::GENERAL_NOTE_ID;
        $note->userId = QubitUser::getSystemAdmin()->id;

        $loan->notes[] = $note;    
    }
    if (isset($loanParams['privateNote'])){
        $note = new QubitNote;
        $note->content = $loanParams['privateNote'];
        $note->typeId = QubitTerm::LOAN_PRIVATE_NOTE_ID;
        $note->userId = QubitUser::getSystemAdmin()->id;

        $loan->notes[] = $note;    
    }
    
    $loan->identifier = $loanParams['identifier'];    
    $loan->save();
    return $loan->identifier;
  }
  
  
  protected function getBorrower($contactPerson, $department)
  {
      $borrower = QubitBorrower::getByAuthorizedFormOfName($contactPerson);
      if (isset($borrower))
      {
        return $borrower->id;
      } else {
          
        $newBorrower = new QubitBorrower;
        $newBorrower->authorizedFormOfName = $contactPerson;
        $newBorrower->institutionResponsibleIdentifier = $this->prefixBorrower . QubitBorrower::generateInstitutionIdentifier(true);

        $contactInformation = new QubitContactInformation;

        $contactInformation->contactPerson = $contactPerson;
        $contactInformation->department = $department;
        $contactInformation->primaryContact = '1';

        $newBorrower->contactInformations[] = $contactInformation;
        $newBorrower->save();

        return $newBorrower->id;     
      }
      
  }
  
  protected function checkFileExist($path)
  {
    if (file_exists($path)) {
        // read file contents
        libxml_use_internal_errors(true);

        $xmlFileToStr = file_get_contents($path);
        $xmlFileCleaned = $this->cleanStrXML($xmlFileToStr);

        $xmlToObject = simplexml_load_string($xmlFileCleaned);
        if ($xmlToObject === FALSE){
            $errors = libxml_get_errors();
            $str_error = "";
            foreach ($errors as $error){                    
                $str_error .= "\n xmlError:: ".$error->message." Linea:".$error->line." Columna:".$error->column;
            }
            $this->reportLog(self::ERROR_EJECUCION, "Error al cargar el fichero xml $path: ".$str_error);
            return FALSE;
        } else {
            return $xmlToObject;
        }

    } else {
        $this->reportLog(self::ERROR_EJECUCION, "No se encuentra el fichero $path");
        return FALSE;
    }
  }
  
        
    protected function setFileLog($path)
    {
        $fecha = new DateTime();
        $this->fileLog = $path . '/' . $fecha->format('Y_m_d_H_i_s') . '.log';
       
        $this->errores = array(
            'proceso'=>0,
            'ejecucion'=>0
            );
    }
    
   /**
     * 
     * @param string $string
     * @return string
     */
    protected static function utf8_for_xml($string)
    {
        return preg_replace ('/[^\x{0009}\x{000a}\x{000d}\x{0020}-\x{D7FF}\x{E000}-\x{FFFD}]+/u', ' ', $string);
    }
           
    protected static function subStrAmp($string)
    {
        return preg_replace('/&(?!#?[a-z0-9]+;)/', '&amp;', $string);
    }
    
    protected static function cleanStrXML($string)
    {
        $str = self::utf8_for_xml($string);
        return self::subStrAmp($str);
    }
    
  /**
     * Comprueba que el fichero XML existe y lo carga en un objeto SimpleXMLElement
     * @param string $path 
     * @return SimpleXMLElement $xmlToObject
     */
    
    /**
     * 
     * @param int $tipoMensaje
     * @param string $message
     */
    protected function reportLog($tipoMensaje, $message) 
    {        
        $report = $message;
        switch ($tipoMensaje) {
            case self::ERROR_EJECUCION :
                $report = "\n[ERROR_EJECUCION] "
                        . $report
                        . ''; 
                $this->errores['ejecucion']++;
                break;
            
            case self::ERROR_PROCESO :
                $report = "\n[ERROR_PROCESO] "
                        . $report
                        . ''; 
                $this->errores['proceso']++;
                break;

            case self::INFO_EJECUCION :
                $report = "\n[INFO_EJECUCION] "
                        . $report
                        . '';    
                break;
            
            case self::INFO_PROCESO :        
                $report = "\n[INFO_PROCESO] "
                        . $report
                        . ''; 
                break;            
        }

        
        echo "\n".$message;                    
        
        error_log($report, 3, $this->fileLog);
    }
}
