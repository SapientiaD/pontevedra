<?php

/**
 * This file is part of Xercode Loan Plugin, made for manage loans in
 * Access to Memory (AtoM) software.
 *
 * @author Edgar Rodriguez <edgar.rodriguez@xercode.es>
 */
class LoanPrintAction extends sfAction
{
  public function execute($request)
  {
    $this->resource = $this->getRoute()->resource;

    if (!$this->resource->repositoryId)
    {
      QubitAcl::forwardUnauthorized();
    }

    $repository = QubitRepository::getById($this->resource->repositoryId);
    if (!QubitAcl::check($repository, 'loan'))
    {
      QubitAcl::forwardUnauthorized();
    }
    /**
        if (!QubitAcl::check($this->resource, 'read'))
        {
            QubitAcl::forwardToSecureAction();
        }**/

    if (1 > strlen($title = $this->resource->__toString()))
    {
      $title = $this->context->i18n->__('Untitled');
    }

    $this->response->setTitle("$title - {$this->response->getTitle()}");

    $this->borrower = $this->resource->getBorrower()->getPrimaryContact();
    $this->borrowerDNI = $this->resource->getBorrower()->institutionResponsibleIdentifier;

    $this->notes = array();
    foreach ($this->resource->getNotesByType(array('noteTypeId' => QubitTerm::GENERAL_NOTE_ID)) as $note)
    {
      $this->notes[] = $note;
    }

    $this->informationObjects = array();
    foreach (QubitRelation::getRelationsByObjectId($this->resource->id, array('typeId' => QubitTerm::LOAN_ID)) as $item)
    {
      $this->informationObjects[] = $item->subject;
    }

    $this->repository = $this->informationObjects[0]->getRepository(array('inherit' => true));
    if (!isset($this->repository->id))
    {
      $this->redirect(array($this->resource, 'module' => 'loan', 'action' => 'forbidden'));
    }
    $this->repoAddress = QubitInformationObject::getPrimaryContactByPDO($this->repository->id);

    $this->personal = $this->getPersonalNameString();
    $this->date = date("d/m/Y");

    $logMsg = "[PrintLoan] Identifier: " . $this->resource->identifier;
    $logMsg .= " // Status: " . $this->resource->getLoanStatus();
    if (isset($this->resource->exitDate))
    {
      $logMsg .= " // Exit date: " . $this->resource->exitDate;
    }
    if (isset($this->resource->returnDate))
    {
      $logMsg .= " // Return date: " . $this->resource->exitDate;
    }
    $logMsg .= " // User: " . $this->context->user->user->username;
    $this->logMessage($logMsg, 'err');
  }

  public function getPersonalNameString()
  {
    $username = str_replace(".", " ", trim($this->context->user->user->username));
    return ucwords($username);
  }
}
