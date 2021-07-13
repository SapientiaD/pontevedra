<?php

/**
 * This file is part of Xercode Loan Plugin, made for manage loans in
 * Access to Memory (AtoM) software.
 *
 * @author Edgar Rodriguez <edgar.rodriguez@xercode.es>
 */

class BorrowerEditOLDAction extends DefaultEditAction
{
  public static
    $NAMES = array(
      'authorizedFormOfName'
    );

  protected function earlyExecute()
    {
      $this->form->getValidatorSchema()->setOption('allow_extra_fields', true);

      $this->resource = new QubitBorrower;

      if (isset($this->getRoute()->resource))
      {
        $this->resource = $this->getRoute()->resource;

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

      $this->contactInformationEditComponent = new ContactInformationEditBorrowerComponent($this->context, 'contactinformation', 'editBorrowerContactInformation');
      $this->contactInformationEditComponent->resource = $this->resource;
      $this->contactInformationEditComponent->execute($this->request);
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

      default:

        return parent::addField($name);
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
        $this->contactInformationEditComponent->processForm();

        $this->processForm();

        $this->resource->save();

        $this->redirect(array($this->resource, 'module' => 'borrower'));
      }
    }
  }
}
