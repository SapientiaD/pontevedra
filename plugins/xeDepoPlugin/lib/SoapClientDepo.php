<?php

/**
 * Description of SoapClientDepo.
 *
 * @author Edgar
 */
class SoapClientDepo 
{
  static $soapClient = null;
  public function __construct()
  {
    $wsdl = sfConfig::get('sf_soap_server');
    if (self::$soapClient === null)
      self::$soapClient = new \SoapClient($wsdl, array( 'cache_wsdl' => WSDL_CACHE_NONE ));
  }

  public function leerFondo(string $digitalIdentifier, string $type = 'Miniatura'){
    # TODO hacer que función haga algo
    $params = [
      'arg0' => $digitalIdentifier,
      'arg1' => $type
    ];
    $result = self::$soapClient->__soapCall('leerFondo', 
      [
        'parameters' => $params
      ]
    );
    return $result;
  }
}
