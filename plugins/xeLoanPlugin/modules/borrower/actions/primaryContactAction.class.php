<?php

/*
 * This file is part of Xercode Loan Plugin, made for manage loans in
 * Access to Memory (AtoM) software.
 *
 * @author Edgar Rodriguez <edgar.rodriguez@xercode.es>
 */

class BorrowerPrimaryContactAction extends sfAction
{
  public function execute($request)
  {
    $resource = $this->getRoute()->resource;

    // Check user authorization
    if (!QubitAcl::check($resource, 'read'))
    {
      QubitAcl::forwardToSecureAction();
    }

    // Return 404 if the primary contact doesn't exist
    if (null === $primaryContactInformation = $resource->getPrimaryContact())
    {
      $this->forward404();
    }

    $data = array();

    foreach (array(
      'streetAddress',
      'region',
      'countryCode',
      'postalCode',
      'telephone',
      'email',
      'contactPerson') as $field)
    {
      if (isset($primaryContactInformation->$field))
      {
        $data[$field] = $primaryContactInformation->$field;
      }
    }

    $this->response->setHttpHeader('Content-Type', 'application/json; charset=utf-8');

    return $this->renderText(json_encode($data));
  }
}
