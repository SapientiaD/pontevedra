<?php



class depoImportInformationObjectDescendantsTask extends sfBaseTask
{
    
  const ERROR_EJECUCION = 1;
  const ERROR_PROCESO   = 2;
  const INFO_EJECUCION  = 3;
  const INFO_PROCESO    = 4;
    
  protected $fileLog;

  protected function configure()
  {
    $this->addArguments(array(
      new sfCommandArgument('file', sfCommandArgument::REQUIRED, 'The xml import file'),
      new sfCommandArgument('parent', sfCommandArgument::REQUIRED, 'The serie institution identifier, parent institution identifier for the information objects  '),
      new sfCommandArgument('poolId', sfCommandArgument::REQUIRED, 'First sequential institution identifier for the importation')
    ));

    $this->namespace        = 'depo';
    $this->name             = 'import-information-object-descendants';
    $this->briefDescription = 'Import information objects descendants of one existent information object';
    $this->detailedDescription = <<<EOF
Import information objects descendants of one existent information object
EOF;
  }

  protected function execute($arguments = array(), $options = array())
  {

    if (empty($arguments['file']) || !file_exists($arguments['file']))
    {
      throw new sfException('You must specify a valid import file');
    }

    $this->setFileLog(pathinfo($arguments['file'])['dirname']);
    
    if (empty($arguments['parent']))
    {
      throw new sfException('You must specify a parent institution identifier');
    }
    
    if (empty($arguments['poolId']))
    {
      throw new sfException('You must specify the first institution identifier for descendants');
    }
    
    $this->xmlLoan = $this->checkFileExist($arguments['file']);
    
    if ($this->xmlLoan !== false)
    {
       $this->importIO($this->xmlLoan, $arguments['parent'], $arguments['poolId'], self::nombreSerie(pathinfo($arguments['file'])['filename']));        
    }
    
    
  }

  protected function importIO($xml, $parent, $poolId, $title)
  {
      $i = 1;
      foreach ($xml->ROW as $item) 
      {
        $identifier = self::buildIdentifier($item->unidad_instalacion, $item->n_expediente);
        if ($identifier == null){
            $this->reportLog(self::ERROR_EJECUCION, "[RECORDID = ".$item->attributes()['RECORDID'] .
                                                    "] No se puede construir el identifier:". $identifier .
                                                    " || unidad instalacion = " . $item->unidade_instalacion.
                                                    " || expediente = " . $item->n_expediente);
            continue;
        }        
        
        $this->reportLog(self::INFO_EJECUCION, "[RECORDID = ".$item->attributes()['RECORDID']);
        $newInstitutionIdentifier = self::newInstitutionIdentifier($poolId, $i);
        $newIO = array(
                    'parentInstitutionIdentifier' => $parent,
                    'newInstitutionIdentifier' => $newInstitutionIdentifier,
                    'physicalUnit' => $identifier,
                    'levelOfDescription' => 'file',
                    'title' => $title,
                    'scopeAndContent' => htmlentities($item->descricion),
                    'dates' => self::normalizeDate($item->data));
      
        if (self::createIO($newIO)){
            $this->reportLog(self::INFO_EJECUCION, "Creado IO =>".$newInstitutionIdentifier);
            $i++;
        } else {
             $this->reportLog(self::ERROR_EJECUCION, "[RECORDID = ".$item->attributes()['RECORDID']."] No se ha podido crear ");
        }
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
  
  protected static function createIO($newIOData)
  {
    $sClient = new SoapClient("http://catalogodocumental.depo.es/index.php/soap?wsdl");

    $response = $sClient->__call('xeSoapPlugin.addNewRecord',$newIOData);

    if ($response == "Success") {
        return true;
    } else {
        return false;
    }
         
  }
  
  protected static function nombreSerie($i)
  {
      $series = array(
          1 => 'Expedientes de sesións e borradores de actas de órganos colexiados',
          2 => 'Resolucións, informes, comunicacións e circulares da Dirección e da Tesouraría',
          3 => 'Expedientes xurídicos de Secretaría',
          4 => 'Expedientes xudiciais',
          5 => 'Expedientes de persoal',
          6 => 'Expedientes do Imposto sobre Actividades Económicas',
          7 => 'Expedientes do Imposto sobre Bens Inmobles',
          8 => 'Expedientes do Imposto sobre o Incremento do Valor dos Terreos de Natureza Urbana',
          9 => 'Expedientes do Imposto sobre Vehículos de Tracción Mecánica',
          10=> 'Expedientes de Taxas e Prezos Públicos',
          11=> 'Expedientes de baixas',
          12=> 'Expedientes de ingresados',
          13=> 'Providencias de embargo e premas colectivas',
          14=> 'Seguridade Social Agraria',
          15=> 'Solicitudes de información',
          16=> 'Resolucións',
          17=> 'Comunicacións e oficios',
          18=> 'Rexistro de entrada e saída de documentos',
          19=> 'Nóminas',
          20=> 'Operacións de recursos doutros entes públicos'
      );
      return htmlentities($series[$i]);
  }
  
  protected static function newInstitutionIdentifier($poolInit, $increment)
  {
      $pre = substr($poolInit, 0, 7);
      $num = substr($poolInit, 7);
      $newNum = (int)$num + $increment;
      
      return $pre . str_pad($newNum, 8, "0", STR_PAD_LEFT);
      
  }
  
  protected static function normalizeDate($date)
  {
      $date_clean = str_replace(',','/',str_replace(' ', '', $date));
      $valores = split('/', $date_clean);
      foreach($valores as $valor){
          if (!is_numeric($valor)){
              return "";
          }
      }
      return $date_clean;
      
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
        $fecha = new DateTime("now", new DateTimeZone('Europe/Madrid') );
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
