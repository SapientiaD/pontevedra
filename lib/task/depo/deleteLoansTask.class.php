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

class deleteLoansTask extends sfBaseTask
{
  protected function configure()
  {
    $this->addOptions(array(
      new sfCommandOption('application', null, sfCommandOption::PARAMETER_OPTIONAL, 'The application name', true),
      new sfCommandOption('env', null, sfCommandOption::PARAMETER_REQUIRED, 'The environment', 'cli'),
      new sfCommandOption('connection', null, sfCommandOption::PARAMETER_REQUIRED, 'The connection name', 'propel'),
      new sfCommandOption('slug', null, sfCommandOption::PARAMETER_OPTIONAL, 'Identifier of loan'),
      new sfCommandOption('file', null, sfCommandOption::PARAMETER_OPTIONAL, 'csv file with multiple slug for loans to delete'),
    ));

    $this->namespace = 'depo';
    $this->name = 'delete-loans';
    $this->briefDescription = 'Delete loans. --slug for one loan slug to delete. --csv for one csv file with slugs to delete';
    $this->detailedDescription = <<<EOF
Delete loans
EOF;
  }

  protected function execute($arguments = array(), $options = array())
  {
    $configuration = ProjectConfiguration::getApplicationConfiguration('qubit', 'dev', true);
    $sf_context = sfContext::createInstance($configuration);

    $databaseManager = new sfDatabaseManager($this->configuration);
    $conn = $databaseManager->getDatabase('propel')->getConnection();


    if ($options['file']){
        $this->setFileLog(pathinfo($options['file'])['dirname']);

        if (!file_exists($options['file'])){
            throw new sfException('You must specify a valid csv file');
        } else {
            $fila=1;
            if (($gestor = fopen($options['file'], "r")) !== FALSE) {
                while (($dato = fgetcsv($gestor, 50, ",")) !== FALSE) {
                    $this->reportLog("\n Lectura ({$fila}) : ".$dato[0]);
                    $this->deleteLoanBySlug(trim($dato[0]));
                    $fila++;
                }
                fclose($gestor);
            }


        }
    } else {

        if ($options['slug']){
            $this->deleteLoanBySlug($options['slug']);
        } else {
            $this->logSection("delete-loans", "Deleting all loans");

            $choice = strtolower(trim(readline("Are you SURE you want to do this (y/n)? ")));
            $choice = ($choice) ? $choice : 'n';

            if ($choice !== 'y')
              die();

            $loans = QubitLoan::getAll();
            $n = 0;
            foreach($loans as $loan)
            {

              $loan->delete();
              $n++;
                if ($n % 10 == 0)
                 {
                   print '.';
                   fflush(STDOUT);
                 }
            }
            $this->logSection("delete-loans", "Finished! {$n} items deleted.");
        }
    
    }

    
  }

  protected function deleteLoanBySlug($slug)
  {
      $loan = QubitLoan::getBySlug($slug);
      if (isset($loan)){
          $this->logSection("delete-loans", "Deleting loan with slug ".$slug);
          $loan->delete();
          $this->logSection("delete-loans", "Deleted loan ");
      } else {
          $this->logSection("delete-loans", "Loan with slug ".$slug." not found");
      }
  }

  protected function setFileLog($path)
  {
    $fecha         = new DateTime();
    $this->fileLog = $path.'/'.$fecha->format('Y_m_d_H_i_s').'.log';
    $this->logSection('depo:delete-loans',
        'Log generado en '.$this->fileLog);
  }

    /**
     *
     * @param string $message
     */
    protected function reportLog($message)
    {
        error_log($message, 3, $this->fileLog);
    }
}