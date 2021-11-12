<?php

/**
 * Update Institution Responsible Identifier
 *
 * @author    Edgar Rodriguez <edgar.rodriguez@xercode.es>
 */
class depoUpdateInstitutionIdentifierTask extends sfBaseTask
{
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
    ));

    $this->namespace = 'depo';
    $this->name = 'update-institution-identifier';
    $this->briefDescription = 'Update institution responsible identifier';

    $this->detailedDescription = <<<EOF
Update institution responsible identifier.
EOF;
  }

  /**
   * @see sfTask
   */
  public function execute($arguments = array(), $options = array())
  {
    $databaseManager = new sfDatabaseManager($this->configuration);
    $conn = $databaseManager->getDatabase('propel')->getConnection();
  
    $configuration = ProjectConfiguration::getApplicationConfiguration('qubit', 'prod', false);
    $sf_context = sfContext::createInstance($configuration);

    $io = array();
    $sql = "SELECT id, institution_responsible_identifier FROM information_object_i18n ORDER BY id";
    foreach ($conn->query($sql, PDO::FETCH_ASSOC) as $row)
    {
      $newInstitutionIdentifier = self::replaceInstitutionIdentifier($row['institution_responsible_identifier']);
      if ($newInstitutionIdentifier) 
      {
        $io[$row['id']] = $newInstitutionIdentifier;
        $this->logSection('depo', 'Replace: '.$row['institution_responsible_identifier'].' by '.$newInstitutionIdentifier);
      }
    }


      // Do updates
      foreach ($io as $key => $item)
      {
        $sql = "UPDATE information_object_i18n SET institution_responsible_identifier = '".$item."' WHERE id='".$key."'";

        $conn->exec($sql);
      }
  }
  
  public static function replaceInstitutionIdentifier($oldInstitutionIdentifier)
  {
      $pattern = "/ADP_.*|ADP_SES.*|BIB_.*|BOP_DIA_.*|CAR_.*|GRA_.*|HEM_REV_.*|MUN_3_.*|SES_3_.*|MUN_12_.*|SES_12_.*|MUN_13_.*|SES_13_.*|MUN_21_.*|SES_21_.*|MUN_25_.*|SES_25_.*|MUN_38_.*|SES_38_.*|MUN_38_.*|SES_38_.*|MUN_47_.*|SES_47_.*/";
      if (!(preg_match($pattern, $oldInstitutionIdentifier)))
      {
        return QubitInformationObject::generateInstitutionIdentifier(true);
      }
  }

}
