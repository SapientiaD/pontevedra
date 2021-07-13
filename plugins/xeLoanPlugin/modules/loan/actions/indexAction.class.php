<?php

/**
 * This file is part of Xercode Loan Plugin, made for manage loans in
 * Access to Memory (AtoM) software.
 *
 * @author Edgar Rodriguez <edgar.rodriguez@xercode.es>
 */
class LoanIndexAction extends sfAction
{
  public function execute($request)
  {
    $this->resource = $this->getRoute()->resource;

    if (!$this->resource->repositoryId)
    {
      QubitAcl::forwardUnauthorized();
    }

    $repository = QubitRepository::getById($this->resource->repositoryId);
    if ((!$this->context->user->isAdministrator()) &&  (!QubitAcl::check($repository, 'loan')))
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

    /* if (QubitAcl::check($this->resource, 'update'))
       {
         $value['exitDate']=$this->resource->exitDate;
         $value['returnDate'] = $this->resource->returnDate;
         $v = new sfValidatorSchemaCompare('exitDate', sfValidatorSchemaCompare::LESS_THAN_EQUAL, 'returnDate',
                    array('throw_global_error' => false), array('invalid' => $this->context->i18n->__('Warning: Exit date must be before return date')));
         try
         {
           $v->clean($value);
         }
         catch (sfValidatorErrorSchema $e)
         {
           $this->errorSchema = $e;
         }
       }*/
  }
}
