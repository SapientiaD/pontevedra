<?php
/**
 * PhysicalStorageSearchForm
 *
 * Provides a simple search form for querying the physical storage records
 * using a free‑text query string. It can be extended later to support
 * more granular search filters (for example, searching by specific
 * hierarchy levels or date ranges) in line with the tender's search
 * requirements【989512024530743†L633-L644】.
 */
class PhysicalStorageSearchForm extends BaseForm
{
  public function configure()
  {
    $this->setWidgets(array(
      'query' => new sfWidgetFormInputText(array(), array('size' => 40)),
    ));
    $this->setValidators(array(
      'query' => new sfValidatorString(array('required' => true)),
    ));
    $this->widgetSchema->setNameFormat('search[%s]');
  }
}