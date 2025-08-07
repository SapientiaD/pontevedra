<?php
use Elastica\Exception\NotFoundException;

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

/**
 * arElasticSearchPlugin main class
 *
 * @subpackage  search
 */
class arUpdateLoansTask extends sfBaseTask
{
  protected function configure()
  {
    $this->addOptions(array(
      new sfCommandOption('application', null, sfCommandOption::PARAMETER_OPTIONAL, 'The application name', 'qubit'),
      new sfCommandOption('env', null, sfCommandOption::PARAMETER_REQUIRED, 'The environment', 'cli'),
      new sfCommandOption('verbose', 'v', sfCommandOption::PARAMETER_NONE, 'If passed, progress is displayed for each object indexed'),
      new sfCommandOption('id', null, sfCommandOption::PARAMETER_OPTIONAL, 'The id of the Information Object'),
      new sfCommandOption('slug', null, sfCommandOption::PARAMETER_OPTIONAL, 'The loan slug'),
      new sfCommandOption('all', null, sfCommandOption::PARAMETER_NONE, 'Update all loans')
    ));

    $this->namespace = 'search';
    $this->name = 'update-loans';

    $this->briefDescription = 'Updates the search index of one id or all loans';
    $this->detailedDescription = <<<EOF
    Updates the search index of one id or all loans"
EOF;
  }

  public function execute($arguments = array(), $options = array())
  {
    sfContext::createInstance($this->configuration);

    $databaseManager = new sfDatabaseManager($this->configuration);
    $conn = $databaseManager->getDatabase('propel')->getConnection();

    if ($options['id'] || $options['slug'])
    {
        $loanid = 0;
        if ($options['id']) {
            $loanid = $options['id'];  
            $loan = QubitLoan::getById($loanid);
        }
        else {
            $loan = QubitLoan::getBySlug($options['slug']);
            $loanid = $loan->getId();
        }

        if ($loan != NULL)
        {
            QubitSearch::getInstance()->update($loan);
            $this->logSection('update-loan', 'The id '.$loanid.' has been updated');
        }
        else
        {
        // Si no se encuentra el documento en la base de datos lo buscamos en el motor de búsqueda por si queda basura
        try{
            $doc = QubitSearch::getInstance()->index->getType('QubitLoan')->getDocument($loanid);
            // si no salta la excepción lo encontró en el motor de búsqueda pero no estaba en la bbdd, por tanto borramos el documento
            $io = new QubitLoan();
            $io->id = $loanid;
            QubitSearch::getInstance()->delete($io);
            $this->logSection('update-loan', 'The id '.$loanid.' is not a valid loan, it was deleted');
        }
        catch (NotFoundException $ex)
        {
            // no lo encontró tampoco en el motor de búsqueda, no se hace nada
            $this->logSection('update-loan', 'The id '.$loanid.' is not a valid loan');
        }

        }
    }

    
    if ($options['all'])
    {
        $timer = new QubitTimer;
        // Get count of all loans
        $sql2  = 'SELECT COUNT(*)';
        $sql2 .= ' FROM '.QubitLoan::TABLE_NAME;
        $total = QubitPdo::fetchColumn($sql2);
        $i=1;

        /* Obtener todos los préstamos */
        $sql = "SELECT id FROM ".QubitLoan::TABLE_NAME;

        $this->logSection('update-loans', 'Getting loans IDs');
        $this->logSection('propel-depo', 'SQL=>'.$sql);

        $loanIds = [];
        foreach ($conn->query($sql, PDO::FETCH_ASSOC) as $item)
        {
          $loanIds[] = $item['id'];
        }

        /* Serializarlos */
        $this->logSection('update-loans', sprintf('Serializing %d loans', count($loanIds)));
        $serializedLoans = arElasticSearchLoan::bulkSerialize($loanIds);

        /* Indexarlos */
        $this->logSection('update-loans', sprintf('Indexing %d documents', count($serializedLoans)));
        foreach ($serializedLoans as $serializedLoan)
        {
          // var_dump($serializedInformationObject);

          QubitSearch::getInstance()->addDocument($serializedLoan, 'QubitLoan');
          $this->logSection('update-loans', $serializedLoan['identifier'].' ['.$serializedLoan['id']. '] has been updated ('.$timer->elapsed().' seg - '.$i.'/'.$total.')');
          $i++;
        }
    }

  }
}

