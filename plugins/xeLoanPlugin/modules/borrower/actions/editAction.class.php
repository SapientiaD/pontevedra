<?php

/**
 * This file is part of Xercode Loan Plugin, made for manage loans in
 * Access to Memory (AtoM) software.
 *
 * @author Edgar Rodriguez <edgar.rodriguez@xercode.es>
 */

class BorrowerEditAction extends DefaultEditAction
{
  public static
    $NAMES = array(
      'authorizedFormOfName',
      'city',
      'contactPerson',
      'firstSurname',
      'secondSurname',
      'institutionResponsibleIdentifier',
      'email',
      'fax',
      'note',
      'region',
      'postalCode',
      'telephone',
      'streetAddress',
      'institution',
      'department',
      'website'
    );

  protected function earlyExecute()
  {
    $this->form->getValidatorSchema()->setOption('allow_extra_fields', true);

    $this->resource = new QubitBorrower;

    // Edit
    if (isset($this->getRoute()->resource))
    {
      $this->resource = $this->getRoute()->resource;

      $this->contactInformation = $this->resource->getPrimaryContact();

      if (!QubitAcl::check($this->resource, 'update'))
      {
        QubitAcl::forwardUnauthorized();
      }

      // Add optimistic lock
      $this->form->setDefault('serialNumber', $this->resource->serialNumber);
      $this->form->setValidator('serialNumber', new sfValidatorInteger);
      $this->form->setWidget('serialNumber', new sfWidgetFormInputHidden);
    }
    else
    {
      $this->contactInformation = new QubitContactInformation;
      $this->contactInformation->primaryContact = '1';
      $this->resource->contactInformations[] = $this->contactInformation;

      if (!QubitAcl::check($this->resource, 'create'))
      {
        QubitAcl::forwardUnauthorized();
      }
    }

    $title = $this->context->i18n->__('Add new borrower');
    if (isset($this->getRoute()->resource))
    {
      if (1 > strlen($title = $this->resource->__toString()))
      {
        $title = $this->context->i18n->__('Untitled');
      }
      $title = $this->context->i18n->__('Edit %1%', array('%1%' => $title));
    }

    $this->response->setTitle("$title - {$this->response->getTitle()}");
  }

  protected function addField($name)
  {
    switch ($name)
    {
      case 'authorizedFormOfName':
        $this->form->setDefault('authorizedFormOfName', $this->resource->authorizedFormOfName);
        $this->form->setValidator('authorizedFormOfName', new sfValidatorString);
        $this->form->setWidget('authorizedFormOfName', new sfWidgetFormInput);

        break;

      case 'city':
      case 'contactPerson':
      case 'firstSurname':
      case 'secondSurname':
      case 'email':
      case 'fax':
      case 'region':
      case 'postalCode':
      case 'telephone':
      case 'streetAddress':
      case 'website':
      case 'department':
      case 'institution':

        if (isset($this->resource->id))
        {
          $this->form->setDefault($name, $this->contactInformation->$name);
        }
        $this->form->setValidator($name, new sfValidatorString);
        $this->form->setWidget($name, new sfWidgetFormInput);

        break;

      case 'note':
        if (isset($this->resource->id))
        {
          $this->form->setDefault('note', $this->contactInformation->note);
        }
        $this->form->setValidator('note', new sfValidatorString);
        $this->form->setWidget('note', new sfWidgetFormTextArea(array(), array('rows' => 2)));

        break;

      case 'institutionResponsibleIdentifier':

        $this->form->setDefault('institutionResponsibleIdentifier', $this->resource->institutionResponsibleIdentifier);

        if (!isset($this->resource->id))
        {
          $this->form->setDefault('institutionResponsibleIdentifier', QubitBorrower::generateInstitutionIdentifier());
        }

        $this->form->setWidget('institutionResponsibleIdentifier', new sfWidgetFormInput(array(), array('disabled' => 'disabled')));

        break;

      default:

        return parent::addField($name);
    }
  }

  protected function processField($field)
  {
    switch ($field->getName())
    {

      case 'city':
        $this->contactInformation[$field->getName()] = $this->form->getValue($field->getName());
        break;
      case 'contactPerson':
        $this->contactInformation[$field->getName()] = $this->form->getValue($field->getName());
        break;
      case 'firstSurname':
        $this->contactInformation[$field->getName()] = $this->form->getValue($field->getName());
        break;
      case 'secondSurname':
        $this->contactInformation[$field->getName()] = $this->form->getValue($field->getName());
        break;
      case 'email':
        $this->contactInformation[$field->getName()] = $this->form->getValue($field->getName());
        break;
      case 'fax':
        $this->contactInformation[$field->getName()] = $this->form->getValue($field->getName());
        break;
      case 'note':
        $this->contactInformation[$field->getName()] = $this->form->getValue($field->getName());
        break;
      case 'region':
        $this->contactInformation[$field->getName()] = $this->form->getValue($field->getName());
        break;
      case 'postalCode':
        $this->contactInformation[$field->getName()] = $this->form->getValue($field->getName());
        break;
      case 'telephone':
        $this->contactInformation[$field->getName()] = $this->form->getValue($field->getName());
        break;
      case 'streetAddress':
        $this->contactInformation[$field->getName()] = $this->form->getValue($field->getName());
        break;
      case 'website':
        $this->contactInformation[$field->getName()] = $this->form->getValue($field->getName());
        break;
      case 'department':
        $this->contactInformation[$field->getName()] = $this->form->getValue($field->getName());
        break;
      case 'institutionResponsibleIdentifier':
        $this->form->setDefault('institutionResponsibleIdentifier', ($this->resource->institutionResponsibleIdentifier));

        if (!isset($this->resource->id))
        {
          $this->form->setDefault('institutionResponsibleIdentifier', QubitBorrower::generateInstitutionIdentifier());
        }

        break;

      case 'institution':
        $this->contactInformation[$field->getName()] = $this->form->getValue($field->getName());
        break;

      default:
        return parent::processField($field);
    }
  }

  public function execute($request)
  {
    parent::execute($request);

    if ($request->isMethod('post'))
    {
      $this->form->bind($request->getPostParameters());

      if ($this->form->isValid())
      {
        $this->processForm();

        $this->resource->save();

        $this->contactInformation->save();

        $this->redirect(array($this->resource, 'module' => 'borrower'));
      }
    }
  }
}
