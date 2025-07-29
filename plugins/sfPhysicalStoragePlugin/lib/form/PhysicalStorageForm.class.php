<?php

/**
 * PhysicalStorageForm
 *
 * Formulario base para crear y editar almacenamientos físicos. Se
 * utiliza en las acciones new/create y edit/update. Ajusta los
 * widgets y validadores según los campos definidos en el esquema.
 */
class PhysicalStorageForm extends BasePhysicalStorageForm
{
  public function configure()
  {
    // Ajustar widgets
    $this->widgetSchema['information_object_id'] = new sfWidgetFormInputHidden();
    $this->widgetSchema['title'] = new sfWidgetFormInputText();
    $this->widgetSchema['mobile_storage_type'] = new sfWidgetFormInputText();
    $this->widgetSchema['physical_preservation_status'] = new sfWidgetFormChoice(array(
      'choices' => array('' => '', 1 => 'Bueno', 2 => 'Regular', 3 => 'Malo'),
    ));
    $this->widgetSchema['static_storage_type'] = new sfWidgetFormInputText();
    $this->widgetSchema['location'] = new sfWidgetFormInputText();
    $this->widgetSchema['creation_date'] = new sfWidgetFormDate();
    $this->widgetSchema['update_date'] = new sfWidgetFormDate();
    $this->widgetSchema['disposal_date'] = new sfWidgetFormDate();
    // Configurar validadores básicos
    $this->validatorSchema['title'] = new sfValidatorString(array('required' => true));
    $this->validatorSchema['information_object_id'] = new sfValidatorInteger(array('required' => true));
    // Otros validadores pueden añadirse según necesidad
    $this->useFields(array(
      'information_object_id', 'title', 'mobile_storage_type', 'physical_preservation_status',
      'static_storage_type', 'owner_institution_id', 'location', 'creation_date',
      'update_date', 'disposal_date'
    ));
  }
}