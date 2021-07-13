<?php


class SoapIndexAction extends sfAction
{

  public function execute($request)
  {
    $appRoot = dirname(__FILE__) .'/../../../../..';
    require_once ($appRoot . "/plugins/xeSoapPlugin/lib/vendor/sfNuSoapPlugin-1.0.6/lib/model/nusoap.php");

    $server = new soap_server();
    $server->configureWSDL("soapAtom", "urn:soapAtom");

    $server->wsdl->addComplexType(
      'ArrayOfstring',
      'complexType',
      'array',
      '',
      'SOAP-ENC:Array',
      array(),
      array(array('ref'=>'SOAP-ENC:arrayType','wsdl:arrayType'=>'xsd:string[]')),
      'xsd:string'
     );

    $server->wsdl->addComplexType(
        'itemInfo',
        'complextType',
        'struct',
        'sequence',
        '',
        array(
            'title' => array('name' => 'title', 'type' => 'xsd:string'),
            'institutionIdentifier' => array('name' => 'institutionIdentifier', 'type' => 'xsd:string'),
            'institution' => array('name' => 'institution', 'type' => 'xsd:string')
            )
    );

    $server->wsdl->addComplexType(
        'itemInfoArray',
        'complexType',
        'array',
        '',
        'SOAP-ENC:Array',
        array(),
        array(
            array(
                'ref'=>'SOAP-ENC:arrayType',
                'wsdl:arrayType' => 'tns:itemInfo[]'
                )
        )
    );

    $server->register("xeSoapPlugin.addNote",
        array("institutionIdentifier" => "xsd:string", "note" => "tns:ArrayOfstring"),
        array("return" => "xsd:string"),
        "urn:soapAtom",
        "urn:soapAtom#addNote",
        "rpc",
        "encoded",
        "Add a new note to a information object");

    $server->register("xeSoapPlugin.updateLevelOfDescription",
        array("institutionIdentifier" => "xsd:string", "levelOfDescription" => "xsd:string"),
        array("return" => "xsd:string"),
        "urn:soapAtom",
        "urn:soapAtom#updateLevelOfDescription",
        "rpc",
        "encoded",
        "Updates level of description. Accepts [item|file]");

    $server->register("xeSoapPlugin.addNewRecord",
        array("parentInstitutionIdentifier" => "xsd:string",
              "newInstitutionIdentifier"    => "xsd:string",
              "physicalUnit"                => "xsd:string",
              "levelOfDescription"          => "xsd:string",
              "title"                       => "xsd:string",
              "scopeAndContent"             => "xsd:string",
              "dates"                       => "xsd:string",
              "note"                        => "tns:ArrayOfstring"),
        array("return" => "xsd:string"),
        "urn:soapAtom",
        "urn:soapAtom#addNewRecord",
        "rpc",
        "encoded",
        "Add new record. Level of description accepts [item|file]");

    $server->register("xeSoapPlugin.getHighlights",
        array(),
        array("return" => "tns:itemInfoArray"),
        "urn:soapAtom",
        "urn:soapAtom#gethighlights",
        "rpc",
        "encoded",
        "Retrieve the highlights");

    $server->service(file_get_contents('php://input'));
    $this->getResponse()->setContentType('text/xml');
    return sfView::NONE;
  }
}
