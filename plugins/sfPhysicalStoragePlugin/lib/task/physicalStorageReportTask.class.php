<?php
/**
 * physical-storage:report
 *
 * Generates a simple console report summarising the number of physical
 * storage records in the system.  The tender requires the module to
 * produce various reports (listings, statistics and breakdowns)【989512024530743†L655-L663】; this
 * CLI task demonstrates how such functionality might be exposed via
 * Symfony tasks.
 */
class physicalStorageReportTask extends sfBaseTask
{
  protected function configure()
  {
    $this->namespace        = 'physical-storage';
    $this->name             = 'report';
    $this->briefDescription = 'Generates a basic report for the Physical Storage module';
    $this->detailedDescription = <<<EOF
The [physical-storage:report] task queries the database for all physical
storage records and outputs simple statistics.  In future iterations
this task can be extended to export CSV or PDF reports and include
aggregated data as required by the pliego.
EOF;
  }

  protected function execute($arguments = array(), $options = array())
  {
    $databaseManager = new sfDatabaseManager($this->configuration);
    $collection = Doctrine_Core::getTable('PhysicalStorage')->createQuery('ps')->execute();
    $count = count($collection);
    $this->logSection('physical-storage', sprintf('Total physical storage entries: %d', $count));
    // Output each record title.  Additional fields and groupings could be
    // printed here to satisfy report requirements.
    foreach ($collection as $storage) {
      $this->log(sprintf('  [%d] %s', $storage->getId(), $storage->getTitle()));
    }
  }
}