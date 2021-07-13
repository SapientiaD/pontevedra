<?php

/**
 * This file is part of Xercode Loan Plugin, made for manage loans in
 * Access to Memory (AtoM) software.
 *
 * @author Edgar Rodriguez <edgar.rodriguez@xercode.es>
 */
class LoanRelatedBorrowerComponent extends RelationEditComponent
{
  public static
    $NAMES = array(
      'authorizedFormOfName',
      'type',
      // Must be processed before the contact information fields
      // because sets $this->contactInformation property
      'resource',

      // Contact information
      'city',
      'contactPerson',
      'firstSurname',
      'secondSurname',
      'institution',
      'department',
      'countryCode',
      'email',
      'postalCode',
      'region',
      'streetAddress',
      'fax',
      'telephone',
      'primaryContact'
    );

  protected function addField($name)
  {

    switch ($name)
    {
      case 'authorizedFormOfName':
        $this->form->setValidator('authorizedFormOfName', new sfValidatorString);
        $this->form->setWidget('authorizedFormOfName', new sfWidgetFormSelect(array('choices' => array())));

        break;

      case 'type':
        $this->form->setDefault('type', $this->context->routing->generate(null, array(QubitTerm::getById(QubitTerm::BORROWER_ID), 'module' => 'term')));
        $this->form->setValidator('type', new sfValidatorString);
        $this->form->setWidget('type', new sfWidgetFormInputHidden);

        break;

      case 'countryCode':
        $this->form->setValidator('countryCode', new sfValidatorI18nChoiceCountry);
        $this->form->setWidget('countryCode', new sfWidgetFormI18nChoiceCountry(array('add_empty' => true, 'culture' => $this->context->user->getCulture())));

        break;

      case 'primaryContact':
        $this->form->setDefault('primaryContact', true);
        $this->form->setValidator('primaryContact', new sfValidatorBoolean);
        $this->form->setWidget('primaryContact', new sfWidgetFormInputHidden);

        break;

      case 'city':
      case 'contactPerson':
      case 'firstSurname':
      case 'secondSurname':
      case 'institution':
      case 'department':
      case 'email':
      case 'postalCode':
      case 'region':
      case 'streetAddress':
      case 'telephone':
      case 'fax':
        $this->form->setValidator($name, new sfValidatorString);
        $this->form->setWidget($name, new sfWidgetFormInput);

      default:
        return parent::addField($name);
    }
  }

  protected function processField($field)
  {
    switch ($field->getName())
    {
      // Override RelationEditComponent
      case 'resource':
        unset($this->relation->object);

        $value = $this->form->getValue('resource');
        if (isset($value))
        {
          $params = $this->context->routing->parse(Qubit::pathInfo($value));
          $this->relation->object = $params['_sf_route']->resource;

          if (null === $this->contactInformation = $this->relation->object->getPrimaryContact())
          {
            $this->contactInformation = new QubitContactInformation;
          }
        }

        break;

      case 'city':
      case 'contactPerson':
      case 'firstSurname':
      case 'secondSurname':
      case 'institution':
      case 'department':
      case 'countryCode':
      case 'email':
      case 'postalCode':
      case 'region':
      case 'streetAddress':
      case 'telephone':
      case 'fax':
      case 'primaryContact':
        $this->contactInformation[$field->getName()] = $this->form->getValue($field->getName());

        break;

      default:
        parent::processField($field);
    }
  }

  public function processForm()
  {
    parent::processForm();

    if (
      isset($this->contactInformation->city) ||
      isset($this->contactInformation->contactPerson) ||
      isset($this->contactInformation->firstSurname) ||
      isset($this->contactInformation->secondSurname) ||
      isset($this->contactInformation->institution) ||
      isset($this->contactInformation->department) ||
      isset($this->contactInformation->email) ||
      isset($this->contactInformation->postalCode) ||
      isset($this->contactInformation->region) ||
      isset($this->contactInformation->streetAddress) ||
      isset($this->contactInformation->telephone) ||
      isset($this->contactInformation->fax) ||
      isset($this->contactInformation->countryCode)
    )
    {
      $this->contactInformation->actor = $this->relation->object;
      $this->contactInformation->save();
    }
  }

  public function execute($request)
  {
    parent::execute($request);

    $this->form->getWidgetSchema()->setNameFormat('relatedBorrower[%s]');

    $this->relatedBorrowerRecord = QubitRelation::getRelationsBySubjectId($this->resource->id, array('typeId' => QubitTerm::BORROWER_ID));

    /*
     * The initial validResources value is equal to the resources that are already
     * associated minus the resources that should be deleted
     */
    $toBeDeleted = !empty($request->deleteRelations) ? count($request->deleteRelations) : 0;
    $this->validResources = $this->relatedBorrowerRecord->count() - $toBeDeleted;
  }
}
