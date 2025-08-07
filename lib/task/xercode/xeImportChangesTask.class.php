<?php

/**
 * Fix nested set in Information Objects where lft, rgt properties are not right.
 * In all situation puts the Information Object as the last child for his parent
 *
 * @package    symfony
 * @subpackage task
 * @author
 */

class xeImportChangesTask extends sfBaseTask
{
    protected static
        $conn;
    /**
     * @see sfTask
     */
    protected function configure()
    {
        $this->addArguments(array());

        $this->addArguments(array(
            new sfCommandArgument(
                'file',
                sfCommandArgument::REQUIRED,
                'The csv file with id of Information Objects'
            )
        ));

        $this->addOptions(array(
            new sfCommandOption(
                'application',
                null,
                sfCommandOption::PARAMETER_REQUIRED,
                'The application name',
                'qubit'
            ),
            new sfCommandOption(
                'env',
                null,
                sfCommandOption::PARAMETER_REQUIRED,
                'The environment',
                'cli'
            ),

        ));

        $this->namespace           = 'xercode';
        $this->name                = 'import-changes';
        $this->briefDescription    = 'Import changes from csv file';
        $this->detailedDescription = <<<EOF
Import changes from csv file using any type of parameter (remember to change file when using different parameters.
EOF;
    }

    /**
     * @see sfTask
     */
    protected function execute($arguments = array(), $options = array())
    {
        sfContext::createInstance($this->configuration);

        if (empty($arguments['file']) || !file_exists($arguments['file'])) {
            throw new sfException('You must specify a valid csv file');
        }

        $this->setFileLog(pathinfo($arguments['file'])['dirname']);


        if (($gestor = fopen($arguments['file'], "r")) !== FALSE) {
            while (($datos = fgetcsv($gestor, 300, ",")) !== FALSE) {
                $numero = count($datos);
                if ($numero >= 1) {
                    if (null === $informationObject = QubitInformationObject::getByInstitutionResponsibleIdentifier($datos[0])) {
                        $this->reportLog("\n Lectura incorrecta, no existe Information Object con id {$datos[0]}\n");
                    } else {
                        $this->reportLog("\n Lectura correcta [ Registro => {$datos[0]} -> " . $informationObject->institutionResponsibleIdentifier . "] actualizado");

                        $informationObject->identifier = $datos[1];

                        $informationObject->save();
                    }
                } else {
                    $this->reportLog("\n Lectura de línea errónea, no se procesa: [" . serialize($datos) . "]");
                }
            }
            fclose($gestor);
        }
    }

    protected function setFileLog($path)
    {
        $fecha         = new DateTime();
        $this->fileLog = $path . '/' . $fecha->format('Y_m_d_H_i_s') . '.log';
        $this->logSection(
            'depo:delete-description',
            'Log generado en ' . $this->fileLog
        );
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
