<?php

/**
 * This file is part of Xercode Loan Plugin, made for manage loans in
 * Access to Memory (AtoM) software.
 *
 * @author Edgar Rodriguez <edgar.rodriguez@xercode.es>
 */

class LoanRelatedBorrowerAction extends RelationIndexAction
{
  public function extraQueries($value)
  {
    if (null !== $contact = $this->resource->object->getPrimaryContact())
    {
      if (isset($contact->streetAddress))
      {
        $value['streetAddress'] = $contact->streetAddress;
      }

      if (isset($contact->region))
      {
        $value['region'] = $contact->region;
      }

      if (isset($contact->countryCode))
      {
        $value['countryCode'] = $contact->countryCode;
      }

      if (isset($contact->postalCode))
      {
        $value['postalCode'] = $contact->postalCode;
      }

      if (isset($contact->telephone))
      {
        $value['telephone'] = $contact->telephone;
      }
      if (isset($contact->fax))
      {
        $value['fax'] = $contact->fax;
      }

      if (isset($contact->email))
      {
        $value['email'] = $contact->email;
      }

      if (isset($contact->contactPerson))
      {
        $value['contactPerson'] = $contact->contactPerson;
      }
      if (isset($contact->firstSurname))
      {
        $value['firstSurname'] = $contact->firstSurname;
      }
      if (isset($contact->secondSurname))
      {
        $value['secondSurname'] = $contact->secondSurname;
      }
      if (isset($contact->institution))
      {
        $value['institution'] = $contact->institution;
      }
      if (isset($contact->department))
      {
        $value['department'] = $contact->department;
      }
    }

    return $value;
  }
}
