<?php
/**
 * PhysicalStorageFilterForm
 *
 * This form provides basic filtering capabilities for the physical storage
 * list view. It exposes several optional fields allowing users to narrow
 * down results by title, storage type, preservation status and location.
 *
 * The pliego de prescripciones técnicas exige que el módulo permita
 * búsquedas por distintos niveles jerárquicos y estados de conservación
 *【989512024530743†L633-L644】.  Los campos definidos aquí pueden ampliarse
 * fácilmente en el futuro para incluir más atributos (por ejemplo,
 * referencia de libro, caja o estantería) según evolucione el modelo.
 */
class PhysicalStorageFilterForm extends BaseForm
{
  public function configure()
  {
    // Widget definitions. Titles are free text, while type and status
    // selections are driven by existing Doctrine models and simple arrays.
    $this->setWidgets(array(
      'title'                     => new sfWidgetFormInputText(),
      'storage_type_id'           => new sfWidgetFormDoctrineChoice(array(
        'model'     => 'PhysicalStorageType',
        'add_empty' => true,
      )),
      'physical_preservation_status' => new sfWidgetFormChoice(array(
        // A basic set of preservation states. These values may be
        // expanded or localised via the i18n system.
        'choices' => array(
          ''      => '',
          'good'  => 'Good',
          'fair'  => 'Fair',
          'poor'  => 'Poor',
        ),
      )),
      'location' => new sfWidgetFormInputText(),
    ));

    // Validators mirror the widget definitions and mark fields as optional.
    $this->setValidators(array(
      'title'                     => new sfValidatorString(array('required' => false)),
      'storage_type_id'           => new sfValidatorDoctrineChoice(array('model' => 'PhysicalStorageType', 'required' => false)),
      'physical_preservation_status' => new sfValidatorChoice(array(
        'choices'  => array('', 'good', 'fair', 'poor'),
        'required' => false,
      )),
      'location' => new sfValidatorString(array('required' => false)),
    ));

    // Define the naming format to avoid collisions with other forms.
    $this->widgetSchema->setNameFormat('filter[%s]');
  }
}