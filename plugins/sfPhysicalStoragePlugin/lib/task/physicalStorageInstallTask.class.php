<?php
/**
 * physical-storage:install
 *
 * Installs the Physical Storage module by running the necessary Doctrine
 * tasks to build database schema.  In a more robust implementation this
 * command could also load fixtures or perform initial configuration.  The
 * task is declared in the plugin configuration so it becomes available
 * via the command line.
 */
class physicalStorageInstallTask extends sfBaseTask
{
  protected function configure()
  {
    $this->namespace        = 'physical-storage';
    $this->name             = 'install';
    $this->briefDescription = 'Installs the Physical Storage module';
    $this->detailedDescription = <<<EOF
The [physical-storage:install] task builds the Doctrine models and database
structure required by the Physical Storage plugin.  Run this task after
adding the plugin to your project to create the necessary tables and
columns.
EOF;
  }

  protected function execute($arguments = array(), $options = array())
  {
    // Initialize the database manager
    $databaseManager = new sfDatabaseManager($this->configuration);
    // Build the schema.  This uses Doctrine built-in tasks and logs output.
    $this->logSection('physical-storage', 'Building database schema');
    $buildSchemaTask = new sfDoctrineBuildDbTask($this->dispatcher, new sfFormatter());
    $buildSchemaTask->setConfiguration($this->configuration);
    $buildSchemaTask->run(array(), array());
    $this->logSection('physical-storage', 'Installation completed');
  }
}