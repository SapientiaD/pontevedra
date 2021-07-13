<?php

/**
 * Description of SoapClientDepo.
 *
 * @author Edgar
 */
class SoapClientDepo extends SoapClient
{
  public function __construct()
  {
    $wsdl = sfConfig::get('sf_soap_server');
    parent::__construct($wsdl);
  }
}
