<?php
/**
 * This file is part of Xercode Loan Plugin, made for managing loans in
 * Access to Memory (AtoM) software.
 *
 * @author Edgar Rodriguez <edgar.rodriguez@xercode.es>
 */
class LoanEditAction extends DefaultEditAction
{

  public static $NAMES = array(
    'requestDate',
    'exitDate',
    'returnDate',
    'identifier',
    'loanTypeId',
    'informationObject',
    'informationObjects',
    'repositoryId'
  );

  /*
     * Comprueba la existencia de al menos un solicitante
     */
  public function checkBorrowers($validator, $values)
  {
    if (!$this->relatedBorrowerComponent->validResources)
    {
      //throw new sfValidatorError($validator, $this->context->i18n->__('At least one borrower is required'));
    }

    return $values;
  }

  /*
    * Comprueba que los informationObjects existan
    */
  public function checkInformationObjects($validator, $values)
  {
    if (empty($values) || !is_array($values))
    {
      throw new sfValidatorError($validator, $this->context->i18n->__('At least one information object is required'));
    }

    foreach ($values as $value)
    {
      $params = $this->context->routing->parse(Qubit::pathInfo($value));
      $resource = !empty($params['_sf_route']->resource) ? $params['_sf_route']->resource : false;
      if (empty($resource->id) || !($resource instanceof QubitInformationObject))
      {
        throw new sfValidatorError($validator, $this->context->i18n->__('This information object does not exist'));
      }
    }

    return $values;
  }

  public function earlyExecute()
  {
    $this->form->getValidatorSchema()->setOption('allow_extra_fields', true);

    $onlyRequestDate = new sfValidatorAnd([
      new sfValidatorSchemaCompare('requestDate', sfValidatorSchemaCompare::NOT_EQUAL, ''),
      new sfValidatorSchemaCompare('exitDate', sfValidatorSchemaCompare::EQUAL, ''),
      new sfValidatorSchemaCompare('returnDate', sfValidatorSchemaCompare::EQUAL, '')
    ]);

    $allDates = new sfValidatorAnd([
      new sfValidatorSchemaCompare('requestDate', sfValidatorSchemaCompare::NOT_EQUAL, ''),
      new sfValidatorSchemaCompare('exitDate', sfValidatorSchemaCompare::NOT_EQUAL, ''),
      new sfValidatorSchemaCompare('returnDate', sfValidatorSchemaCompare::NOT_EQUAL, ''),
      new sfValidatorSchemaCompare(
        'exitDate',
        sfValidatorSchemaCompare::GREATER_THAN_EQUAL,
        'requestDate',
        [],
        ['invalid' => $this->context->i18n->__('Request date "%right_field%" must be earlier or equal '
          . 'than exit date "%left_field%"')]
      ),
      new sfValidatorSchemaCompare(
        'returnDate',
        sfValidatorSchemaCompare::GREATER_THAN_EQUAL,
        'exitDate',
        [],
        ['invalid' => $this->context->i18n->__('Exit date "%right_field%" must be earlier or equal '
          . 'than return date "%left_field%"')]
      )
    ]);

    $requestAndExitDate = new sfValidatorAnd([
      new sfValidatorSchemaCompare('requestDate', sfValidatorSchemaCompare::NOT_EQUAL, ''),
      new sfValidatorSchemaCompare('exitDate', sfValidatorSchemaCompare::NOT_EQUAL, ''),
      new sfValidatorSchemaCompare('returnDate', sfValidatorSchemaCompare::EQUAL, ''),
      new sfValidatorSchemaCompare(
        'exitDate',
        sfValidatorSchemaCompare::GREATER_THAN_EQUAL,
        'requestDate',
        [],
        ['invalid' => $this->context->i18n->__('Request date "%right_field%" must be earlier or equal '
          . 'than exit date "%left_field%"')]
      )
    ]);

    $datesValidator = new sfValidatorOr([
      $onlyRequestDate,
      $allDates,
      $requestAndExitDate
    ], [], ['invalid' => $this->context->i18n->__('Invalid dates, request date is required')]);

    $this->form->getValidatorSchema()->setPreValidator($datesValidator);

    $this->form->getValidatorSchema()->setPostValidator(
      new sfValidatorCallback(array('callback' => array($this, 'checkBorrowers')))
    );

    $this->resource = new QubitLoan;

    // Edit
    if (isset($this->getRoute()->resource))
    {
      $this->resource = $this->getRoute()->resource;

      $arrayRelations = QubitRelation::getRelationsByObjectId($this->resource->id, array('typeId' => QubitTerm::LOAN_ID));
      $this->actualIOs = array();
      foreach ($arrayRelations as $arrayRelationsItem)
      {
        $this->actualIOs[] = $arrayRelationsItem->subject;
      }

      if (!$this->resource->repositoryId)
      {
        QubitAcl::forwardUnauthorized();
      }

      $repository = QubitRepository::getById($this->resource->repositoryId);
      if (!QubitAcl::check($repository, 'loan'))
      {
        QubitAcl::forwardUnauthorized();
      }
    }
    // Create
    else {
      if (!QubitAcl::check($this->resource, 'create'))
      {
        QubitAcl::forwardUnauthorized();
      }

      if ($this->getRequest()->isMethod('GET'))
      {
        $getParams = $this->request->getGetParameters();
        if (isset($getParams['io']))
        {
          $param = $this->context->routing->parse(Qubit::pathInfo($getParams['io']));
          $this->informationObject = $param['_sf_route']->resource;
          $this->resource->repositoryId = $this->informationObject->getRepository(array('inherit' => true))->id;
        }
        if (isset($getParams['po']))
        {
          $param = $this->context->routing->parse(Qubit::pathInfo($getParams['po']));
          $this->physicalObject = $param['_sf_route']->resource;
          $this->ios = $this->physicalObject->getInformationObjects();
          $this->resource->repositoryId = $this->ios[0]->getRepository(array('inherit' => true))->id;
        }

        if (!$this->resource->repositoryId)
        {

          if (isset($getParams['repos']))
          {
            $this->resource->repositoryId = $getParams['repos'];
          }
          else
          {
            $this->redirect(array('module' => 'loan', 'action' => 'selectRepo'));
          }
        }
      }
    }

    $title = $this->context->i18n->__('Add new loan record');
    if (isset($this->getRoute()->resource))
    {
      if (1 > strlen($title = $this->resource->__toString()))
      {
        $title = $this->context->i18n->__('Untitled');
      }

      $title = $this->context->i18n->__('Edit %1%', array('%1%' => $title));
    }

    $this->response->setTitle("$title - {$this->response->getTitle()}");

    $this->relatedBorrowerComponent = new LoanRelatedBorrowerComponent($this->context, 'loan', 'relatedBorrower');
    $this->relatedBorrowerComponent->resource = $this->resource;
    $this->relatedBorrowerComponent->execute($this->request);

    $this->notesComponent = new InformationObjectNotesComponent($this->context, 'informationobject', 'notes');
    $this->notesComponent->resource = $this->resource;
    $this->notesComponent->execute($this->request, $options = array('type' => 'loanPublicNotes'));

    $this->privateNotesComponent = new InformationObjectNotesComponent($this->context, 'informationobject', 'notes');
    $this->privateNotesComponent->resource = $this->resource;
    $this->privateNotesComponent->execute($this->request, $options = array('type' => 'loanPrivateNotes'));
  }

  protected function addField($name)
  {
    switch ($name)
    {
      case 'repositoryId':

        $this->form->setDefault('repositoryId', $this->resource->repositoryId);
        $this->form->setValidator('repositoryId', new sfValidatorInteger);
        $this->form->setWidget('repositoryId', new sfWidgetFormInputHidden);

        break;

      case 'requestDate':
        if (!isset($this->resource->id))
        {
          $dt = new DateTime;
          $this->form->setDefault($name, $dt->format('Y-m-d'));
        }
        else
        {
          $dt = DateTime::createFromFormat('Y-m-d H:i:s', $this->resource[$name]);
          if ($dt)
          {
            $this->form->setDefault($name, $dt->format('Y-m-d'));
          }
        }

        $this->form->setValidator($name, new sfValidatorDate());
        $this->form->setWidget($name, new sfWidgetFormInput);

        break;

      case 'returnDate':
        $dt = DateTime::createFromFormat('Y-m-d H:i:s', $this->resource[$name]);
        if ($dt)
        {
          $this->form->setDefault($name, $dt->format('Y-m-d'));
        }
        $this->form->setValidator($name, new sfValidatorDate());
        $this->form->setWidget($name, new sfWidgetFormInput);

        break;

      case 'exitDate':
        $dt = DateTime::createFromFormat('Y-m-d H:i:s', $this->resource[$name]);
        if ($dt)
        {
          $this->form->setDefault($name, $dt->format('Y-m-d'));
        }
        $this->form->setValidator($name, new sfValidatorDate());
        $this->form->setWidget($name, new sfWidgetFormInput);

        break;

      case 'identifier':
        $this->form->setDefault('identifier', $this->resource['identifier']);

        if (!isset($this->resource->id))
        {
          $this->form->setDefault('identifier', QubitLoan::generateLoanIdentifier());
        }

        $this->form->setValidator('identifier', new sfValidatorString);
        $this->form->setWidget('identifier', new sfWidgetFormInput(array(), array('disabled' => 'disabled')));

        break;

      case 'loanTypeId':
        $this->form->setValidator($name, new sfValidatorString);
        $choices = array();
        $choices[null] = null;
        foreach (QubitTaxonomy::getTermsById(QubitTaxonomy::LOAN_TYPE_ID) as $item)
        {
          $choices[$item->id] = $item;
        }
        $this->form->setWidget('loanTypeId', new sfWidgetFormSelect(array('choices' => $choices)));

        break;

      case 'informationObjects':
        $this->form->setValidator($name, new sfValidatorCallback(['required' => true, 'callback' => array($this, 'checkInformationObjects')]));
        $criteria = new Criteria;
        $criteria->add(QubitRelation::OBJECT_ID, $this->resource->id);
        $criteria->add(QubitRelation::TYPE_ID, QubitTerm::LOAN_ID);

        ProjectConfiguration::getActive()->loadHelpers('Qubit');

        $value = $choices = array();
        foreach ($this->informationObjects = QubitRelation::get($criteria) as $item)
        {
          $choices[$value[] = $this->context->routing->generate(null, array($item->subject, 'module' => 'informationobject'))] = render_title($item->subject, false);
        }
        if (isset($this->informationObject))
        {
          $choices[$value[] = $this->context->routing->generate(null, array($this->informationObject, 'module' => 'informationobject'))] = render_title($this->informationObject, false);
        }

        if (isset($this->ios))
        {
          foreach ($this->ios as $io)
          {
            $choices[$value[] = $this->context->routing->generate(null, array($io, 'module' => 'informationobject'))] = render_title($io, false);
          }
        }
        $this->form->setDefault($name, $value);
        $this->form->setWidget($name, new sfWidgetFormSelect(array('choices' => $choices, 'multiple' => true)));

        break;

      default:

        return parent::addField($name);
    }
  }

  protected function processField($field)
  {
    switch ($field->getName())
    {
      case 'identifier':

        break;

      case 'loanTypeId':
        $loanTypeId = $this->form->getValue('loanTypeId');
        if (empty($loanTypeId))
        {
          $loanTypeId = QubitTerm::LOAN_TYPE_LOAN;
        }
        $this->resource['loanTypeId'] = $loanTypeId;

        break;

      case 'informationObjects':
        $value = $filtered = array();
        $items = $this->form->getValue('informationObjects');
        if (!empty($items))
        {
          foreach ($items as $item)
          {
            $params = $this->context->routing->parse(Qubit::pathInfo($item));
            $resource = $params['_sf_route']->resource;
            $value[$resource->id] = $filtered[$resource->id] = $resource;
          }
        }
        foreach ($this->informationObjects as $item)
        {
          if (isset($value[$item->objectId]))
          {
            unset($filtered[$item->objectId]);
          }
          else
          {
            $item->delete();
          }
        }
        foreach ($filtered as $item)
        {
          $relation = new QubitRelation;
          $relation->subject = $item;
          $relation->typeId = QubitTerm::LOAN_ID;
          $this->resource->relationsRelatedByobjectId[] = $relation;
        }

        break;

      default:
        return parent::processField($field);
    }
  }

  protected function processForm()
  {
    $this->privateNotesComponent->processForm();
    $this->notesComponent->processForm();

    parent::processForm();
  }

  protected function updateNotes()
  {
    foreach ((array) $this->request->new_note as $content)
    {
      if (0 < strlen($content))
      {
        $note = new QubitNote;
        $note->content = $content;
        $note->typeId = QubitTerm::GENERAL_NOTE_ID;
        $note->userId = $this->context->user->getAttribute('user_id');

        $this->resource->notes[] = $note;
      }
    }

    foreach ((array) $this->request->new_loan_private_note as $content)
    {
      if (0 < strlen($content))
      {
        $note = new QubitNote;
        $note->content = $content;
        $note->typeId = QubitTerm::LOAN_PRIVATE_NOTE_ID;
        $note->userId = $this->context->user->getAttribute('user_id');

        $this->resource->notes[] = $note;
      }
    }
  }

  // Checks if the Loan create or update is valid
  public function checkLoan()
  {
  }

  public function logLoanInAdminNote()
  {
    $content = date("Y/m/d");
    $content .= " // Status: " . QubitTerm::getById($this->resource->generateLoanStatus())->getName(array('cultureFallback' => true));
    $content .= " // Personal: " . ucwords(str_replace(".", " ", trim($this->context->user->user->username)));

    $note = new QubitNote;
    $note->content = $content;
    $note->typeId = QubitTerm::LOAN_ADMIN_NOTE_ID;
    $note->userId = $this->context->user->getAttribute('user_id');
    $this->resource->notes[] = $note;

    $logMsg = "[EditLoan] Identifier: " . $this->resource->identifier;
    $logMsg .= " // Fecha: " . $content;
    $this->logMessage($logMsg, 'err');
  }

  public function execute($request)
  {
    parent::execute($request);

    if ($request->isMethod('post'))
    {
      $this->relatedBorrowerComponent->processForm();
      if (!empty($this->request->deleteRelations))
      {
        foreach ($this->request->deleteRelations as $item)
        {
          $params = $this->context->routing->parse(Qubit::pathinfo($item));
          $params['_sf_route']->resource->delete();
        }
      }
      $this->resource->save();
      $this->form->bind($request->getPostParameters());
      if ($this->form->isValid())
      {
        $this->processForm();
        $this->checkLoan();
        $this->logLoanInAdminNote();
        $this->resource->save();
        $this->redirect(array($this->resource, 'module' => 'loan'));
      }
    }

    QubitDescription::addAssets($this->response);
  }
}
