<?php
/**
 * Change Copyrights status
 *
 * @package    symfony
 * @subpackage task
 * @author     Miguel Tuimil G. <miguel.tuimil@xercode.es>
 */

class depoChgCopyright extends sfBaseTask
{
    protected function configure()
    {
        $this->addArguments(array(
            new sfCommandArgument('slug', sfCommandArgument::REQUIRED, 'Slug del objeto')
        ));

        $this->addOptions(array(
            new sfCommandOption('application', null, sfCommandOption::PARAMETER_REQUIRED, 'The application name', 'qubit'),
            new sfCommandOption('env', null, sfCommandOption::PARAMETER_REQUIRED, 'The environment', 'cli'),
            new sfCommandOption('right', null, sfCommandOption::PARAMETER_REQUIRED, 'Activa el derecho', 'true'),
            new sfCommandOption('i', null, sfCommandOption::PARAMETER_REQUIRED, 'ignora descendencia', 'false'),
        ));

        $this->namespace = 'depo';
        $this->name = 'chg-copyright';
        $this->briefDescription = 'Change Copyrights status';
        $this->detailedDescription = <<<EOF
FIXME
EOF;
    }

    protected function execute($arguments = array(), $options = array())
    {
        $file_logger = new sfFileLogger($this->dispatcher, array('file' => $this->configuration->getRootDir()."/log/$this->name.log"));
        $this->dispatcher->connect('command.log', array($file_logger, 'listenToLogEvent'));

        $strArguments = implode(' ', $arguments);
        $this->logSection('Arguments:', $strArguments, strlen($strArguments) + 17);

        foreach ($options as $option => $value)
        {
            $strOptions .= $option . '=' .  $value . ' ';
        }

        $this->logSection('Options:', $strOptions, strlen($strOptions) + 15);

        sfContext::createInstance($this->configuration);
        $databaseManager = new sfDatabaseManager($this->configuration);
        $conn = $databaseManager->getDatabase('propel')->getConnection();

        $resource = QubitInformationObject::getBySlug( $arguments['slug'] );

        if (!isset($resource))
        {
            $this->logSection('depo', 'slug no encontrado');
            die;
        }

        if ($options['i'] == "true")
        {
            if ($options['right'] == "false")
            {
                $deleted = $this->delCopyRights($resource);

                $this->logSection('depo', 'Copyright eliminado para ' . $arguments['slug']  );
                exit;
            }
            else if ($options['right'] == "true")
            {
                $relationId = $this->setCopyRights($resource);
                $this->logSection('depo', 'Copyright creado para ' . $arguments['slug']  );
                exit;
            }
        }
        // Apply to descendants the same Rights, whether true or false
        else if ($options['i'] == "false")
        {
            if ($options['right'] == "false")
            {
                $deleted = $this->delCopyRights($resource);

                // Delete copyright of descendants
                foreach ($resource->descendants as $descendant)
                {
                    $deleted = $this->delCopyRights($descendant);
                    echo '.';
                }

                $this->logSection('depo', 'Copyright eliminado para ' . $arguments['slug'] .' y su descendencia');
                exit;
            }
            else if ($options['right'] == "true")
            {
                $relationId = $this->setCopyRights($resource);

                // Creatate copyright of descendants
                foreach ($resource->descendants as $descendant)
                {
                    $relationId = $this->setCopyRights($descendant);
                    echo '.';
                }

                $this->logSection('depo', 'Copyright creado para ' . $arguments['slug'] . ' y su descendencia');
                exit;
            }
        }
        else
        {
            $this->logSection('depo', 'Error al crear Copyright para ' . $arguments['slug']);
            die;
        }
    }
    // Default for restriction is Allow = "Permitir" = TRUE = 1
    protected function setCopyRights($informationObject, $restriction = TRUE)
    {
        $right = new QubitRights;
        $right->basisId = QubitTerm::RIGHT_BASIS_COPYRIGHT_ID;
        $right->actId = '345';
        $right->copyrightStatusId = '351';
        $right->restriction = $restriction ? 1 : 0;
        $right->startDate = date('Y-m-d');
        $right->sourceCulture = 'gl';

        $right->save();

        $relationRight = new QubitRelation;
        $relationRight->object = $right;
        $relationRight->typeId = QubitTerm::RIGHT_ID;
        $relationRight->objectId = $right->id;
        $relationRight->subjectId = $informationObject->id;
        $relationRight->sourceCulture = $right->sourceCulture;

        $relationRight->save();

        return $relationRight->id;
    }

    protected function delCopyRights($informationObject)
    {
        foreach ($informationObject->getRights() as $relation)
        {
            if ($relation->object->basisId == QubitTerm::RIGHT_BASIS_COPYRIGHT_ID) {
                $right = QubitRights::getById($relation->objectId);
                $right->delete();
            }
        }
        if ($informationObject->validCopyright())
        {
            $this->setCopyRights($informationObject, FALSE);
        }
    }
}
