<?php

/**
 * Regenerate nested set column values using repository_id as scope term
 *
 * @package    symfony
 * @subpackage task
 * @author     Edgar Rodriguez <edgar.rodriguez@xercode.es>
 */
class depoCheckDigitalizedObjectsTask extends sfBaseTask
{

  protected $conn;
  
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
      new sfCommandOption('total', null, sfCommandOption::PARAMETER_OPTIONAL, 'Total of information objects queried'),
      new sfCommandOption('fromId', null, sfCommandOption::PARAMETER_OPTIONAL, 'Search from the ID'),
    ));

    $this->namespace = 'depo';
    $this->name = 'check-digitalized-objects';
    $this->briefDescription = 'Check digitalized objects stored in filenet';

    $this->detailedDescription = <<<EOF
Check digitalized objects stored in filenet.
EOF;
  }

  /**
   * @see sfTask
   */
   public function execute($arguments = array(), $options = array())
   {
    sfContext::createInstance($this->configuration);
    
    $timer = new QubitTimer();
    
    $databaseManager = new sfDatabaseManager($this->configuration);
    $this->conn = $databaseManager->getDatabase('propel')->getConnection();

    if ($options['total']){
       $total = $options['total'];
    } else {
       $total = 100;
    }

        $sql = "SELECT id, digital_identifier FROM information_object io WHERE";

    if ($options['fromId']) 
    {
        $sql .= " AND io.id > ".$options['fromId'];
    }    
    
    $sql .= "  AND io.id NOT IN (SELECT id FROM digitalized) limit ".$total;

        $sClient = new SoapClientDepo();
        $no = $yes = 0;
        foreach ($this->conn->query($sql, PDO::FETCH_ASSOC) as $row) {
            if (empty($row['digital_identifier'])) {
                continue;
            }
            $params = array(
                'arg0' => $row['digital_identifier'],
                'arg1' => 'Miniatura'
            );

            $pre = $timer->elapsed();
            try {
                $response = $sClient->leerFondo($params);
            } catch (Exception $ex) {
            $this->logSection('depo-check-digitalized-objects', $ex . 'Tiempo: '.($timer->elapsed() - $pre));
                continue;
            }

            $pre = $timer->elapsed();
            if (isset($response->return)) {
                $io = QubitInformationObject::getByDigitalIdentifier($row['digital_identifier']);
                if ($io != NULL) {
                    $this->insertDigitalized($io);
                    $yes++;
                    $this->logSection('depo-check-digitalized-objects', 'NEW digitalized -> ' .
                        $row['digital_identifier'] . ' :: ' . $row['id'] .
                        ' [' . $timer->elapsed() . '] Carga de objeto:: ' . ($timer->elapsed() - $pre));
                }
            } else {
                $no++;
                $this->logSection('depo-check-digitalized-objects', '(' . $no . ') Not digitalized -> ' . $row['digital_identifier'] .
                    ' :: ' . $row['id'] . '[' . $timer->elapsed() . ']');
            }

        }

        $this->logSection('depo-check-digitalized-objects', 'Done!');
        $this->logSection('depo-check-digitalized-objects', 'Digitalized :: ' . $yes .'/'.$total );
        $this->logSection('depo-check-digitalized-objects', 'Elapsed time: '.$timer->elapsed() . ' s.');
    }
  
    public function insertDigitalized($informationObject)
    {
        $sql = "INSERT INTO digitalized (id) VALUES (" . $informationObject->id . ")";
        $this->logSection('depo-check-digitalized-objects', 'Saved [' . $informationObject->digitalIdentifier . '] id=>' . $informationObject->id);
        $this->conn->exec($sql);
        arElasticSearchInformationObject::update($informationObject);
    }
}
