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

class depoChangeInstitutionIdentifierTask extends sfBaseTask
{
    protected $fileLog;

    protected function configure()
    {
        $this->addArguments(array(
            new sfCommandArgument('file', sfCommandArgument::REQUIRED,
                'The csv file with pairs old,new institution identifiers')
        ));

        $this->addOptions(array(
            new sfCommandOption('application', null,
                sfCommandOption::PARAMETER_REQUIRED, 'The application name',
                'qubit'),
            new sfCommandOption('env', null,
                sfCommandOption::PARAMETER_REQUIRED, 'The environment', 'cli')
        ));

        $this->namespace           = 'depo';
        $this->name                = 'change-institution-identifier';
        $this->briefDescription    = 'Change institution identifiers received in pairs old,new from csv file';
        $this->detailedDescription = <<<EOF
Change institution identifiers received in pairs old,new from csv file
EOF;
    }

    protected function execute($arguments = array(), $options = array())
    {
        sfContext::createInstance($this->configuration);

        if (empty($arguments['file']) || !file_exists($arguments['file'])) {
            throw new sfException('You must specify a valid csv file');
        }

        $this->setFileLog(pathinfo($arguments['file'])['dirname']);



        $fila   = 1;
        if (($gestor = fopen($arguments['file'], "r")) !== FALSE) {
            while (($datos = fgetcsv($gestor, 32, ",")) !== FALSE) {
                $numero = count($datos);
                if ($numero == 2) {
                    $this->reportLog("\n Lectura correcta [ old => {$datos[0]} , new => {$datos[1]} ]\n");
                    $this->changeDepo($datos[0], $datos[1]);
                } else {
                    $this->reportLog("\n Lectura de línea errónea, no se procesa: [".serialize($datos)."]");
                }
                $fila++;
            }
            fclose($gestor);
        }
        $this->reportLog("{$fila} lineas revisadas");
    }

    protected function changeDepo($old, $new)
    {
        $cleanNew = str_replace(" ", "", $new);
        if ($this->validateIdentifier($cleanNew) == FALSE) {
            $this->reportLog("\t [ERROR] Identificador [{$cleanNew}] no es válido");
            return;
        }
        $io = QubitInformationObject::getByInstitutionResponsibleIdentifier($old);
        if ($io) {
            if (!QubitInformationObject::getByInstitutionResponsibleIdentifier($cleanNew)) {
                $io->institutionResponsibleIdentifier = $cleanNew;
                $io->save();
                $this->reportLog("\t [Ok] Identificador viejo {$old}  => Cambiado por {$cleanNew}");
            } else {
                $this->reportLog("\t [ERROR] Identificador {$cleanNew} ya estaba asignado");
            }
        } else {
            $this->reportLog("\t [ERROR] No se localiza objeto con identificador {$old}");
        }
    }

    protected function validateIdentifier($depo)
    {

        if (strlen($depo) < 14)
        {
            return FALSE;
        }
        return TRUE;
    }


    protected function setFileLog($path)
    {
        $fecha         = new DateTime();
        $this->fileLog = $path.'/'.$fecha->format('Y_m_d_H_i_s').'.log';
        $this->logSection('depo:change-institution-identifier',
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