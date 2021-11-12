<?php

/**
 * Fix nested set in Information Objects where lft, rgt properties are not right.
 * In all situation puts the Information Object as the last child for his parent
 *
 * @package    symfony
 * @subpackage task
 * @author     Edgar Rodriguez <edgar.rodriguez@xercode.es>
 */
class depoMoveInformationObjectsInstitutionTask extends sfBaseTask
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

        $this->addArguments(array(
            new sfCommandArgument('file', sfCommandArgument::REQUIRED,
                'The csv file with pairs old,new institution identifiers')
        ));

        $this->addOptions(array(
            new sfCommandOption('application', null,
                sfCommandOption::PARAMETER_REQUIRED, 'The application name',
                'qubit'),
            new sfCommandOption('env', null,
                sfCommandOption::PARAMETER_REQUIRED, 'The environment', 'cli'),
            new sfCommandOption('build', null,
                sfCommandOption::PARAMETER_OPTIONAL, 'Build nested set or not (TRUE | FALSE)', 'TRUE'),
            new sfCommandOption('update_search', null,
                sfCommandOption::PARAMETER_OPTIONAL, 'Update elastic search (INSTITUTION | ONLY_RECORD)', 'INSTITUTION'),
            new sfCommandOption('function', null,
                sfCommandOption::PARAMETER_OPTIONAL, 'Move and update identifier or only update identifier (MOVE | ONLY_IDENTIFIER)', 'MOVE'),

        ));

        $this->namespace           = 'depo';
        $this->name                = 'move-information-objects-institution';
        $this->briefDescription    = 'Move all the information objects with DEPO id in the range to the new parent and Change institution from csv file';
        $this->detailedDescription = <<<EOF
Move all the information objects with DEPO id in the range to the new parent and Change institution from csv file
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


        $instituciones = array();
        $fila   = 1;
        if (($gestor = fopen($arguments['file'], "r")) !== FALSE) {
            while (($datos = fgetcsv($gestor, 50, ",")) !== FALSE) {
                $numero = count($datos);
                if ($numero == 3) {
                    if ($options['function']=='MOVE') {
                        $this->reportLog("\n Lectura correcta [ Registro a mover => {$datos[0]} , Nuevo padre => {$datos[1]} , Nueva signatura / identificador => {$datos[2]} ]\n");
                        $instituciones[] = $this->changeDepoParent($datos[0], $datos[1], $datos[2]);
                    } else {
                        $this->reportLog("\n Lectura correcta [ Registro => {$datos[0]} , Padre => {$datos[1]} , Nueva signatura / identificador => {$datos[2]} ]\n");
                        $instituciones[] = $this->changeIdentifier($datos[0], $datos[2]);
                    }

                } else {
                    $this->reportLog("\n Lectura de línea errónea, no se procesa: [".serialize($datos)."]");
                }
                $fila++;
            }
            fclose($gestor);
        }

        $instituciones = array_unique($instituciones);

        foreach ($instituciones as $institucion){
            $repositoryObject = QubitRepository::getById($institucion);

            $arguments = array();

            if ($options['build']=='TRUE'){
                $parameters = array();

                $parameters['slug'] = $repositoryObject->slug;

                $buildNestedSet = new depoBuildNestedSetTask($this->dispatcher, $this->formatter);
                $buildNestedSet->setCommandApplication($this->commandApplication);
                $buildNestedSet->setConfiguration($this->configuration);
                $buildNestedSet->run($arguments,$parameters);
            }
            
            if ($options['update_search']=='INSTITUTION'){
                $parameters = array();

                $parameters['repository-slug'] = $repositoryObject->slug;

                $updateInformationObjet = new arUpdateInformationObjectTask($this->dispatcher, $this->formatter);
                $updateInformationObjet->setCommandApplication($this->commandApplication);
                $updateInformationObjet->setConfiguration($this->configuration);
                $updateInformationObjet->run($arguments,$parameters);
            }


        }

        $this->reportLog("{$fila} lineas revisadas");
    }

    protected function changeDepoParent($old, $newparent, $newidentifier)
    {

        $parentInformationObject = QubitInformationObject::getByInstitutionResponsibleIdentifier($newparent);

        if ($parentInformationObject == NULL)
        {
            throw new sfException('You must specify a right parent');
        }

        // $informationObjectNew = QubitInformationObject::getByInstitutionResponsibleIdentifier($newparent);

        $informationObject = QubitInformationObject::getByInstitutionResponsibleIdentifier($old);

        if ($informationObject != NULL) {
            $informationObject->parentId = $parentInformationObject->id;
            $informationObject->repositoryId = $parentInformationObject->repositoryId;
            $informationObject->identifier = $newidentifier;
            $informationObject->save();
            //QubitSearch::getInstance()->update($informationObject->fixNestedSet());
            $this->logSection('update-Information-Object', 'The information object ' . $old . ' - ' . $informationObject->id . ' was moved to (' . $newparent . ' - ' . $parentInformationObject->id . ')');
        } else {
            $this->logSection('update-Information-Object', 'The information object ' . $old . ' - ' . $informationObject->id . ' is not a valid information object');
        }

        return $informationObject->repositoryId;

    }

    protected function changeIdentifier($record, $newidentifier)
    {

        $informationObject = QubitInformationObject::getByInstitutionResponsibleIdentifier($record);

        if ($informationObject != NULL) {

            $informationObject->identifier = $newidentifier;
            $informationObject->save();
            QubitSearch::getInstance()->update($informationObject);
            $this->logSection('update-Information-Object', 'The information object ' . $record . ' - ' . $informationObject->id . ' was updated with (' . $newidentifier . ')');
        } else {
            $this->logSection('update-Information-Object', 'The information object ' . $record . ' - ' . $informationObject->id . ' is not a valid information object');
        }

        return $informationObject->repositoryId;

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
