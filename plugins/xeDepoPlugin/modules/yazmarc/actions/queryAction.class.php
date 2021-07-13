<?php

/*
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */


/**
 * Description of queryAction
 *
 * @author Edgar
 */
class YazmarcQueryAction extends sfAction
{
  public static
    $NAMES = array(
      'authtypecode',
      'operator',
      'value_mainentry',
      'orderby'
    );

  protected function addField($name)
  {
    switch ($name)
    {
      case 'authtypecode':
        if (isset($this->params['type']))
        {
          switch ($this->params['type'])
          {
            case QubitTaxonomy::SUBJECT_ID:
              $this->form->setDefault('authtypecode', 'TOPIC_TERM');
              $this->form->setDefault('inputField', 'useFor');
              $this->form->setWidget('authtypecode', new sfWidgetFormInputHidden);

              break;

            case QubitTaxonomy::PLACE_ID:
              $this->form->setDefault('authtypecode', 'GEOGR_NAME');
              $this->form->setDefault('inputField', 'useFor');
              $this->form->setWidget('authtypecode', new sfWidgetFormInputHidden);

              break;

            case 'isaar':
              $this->form->setDefault('authtypecode', 'CORPO_NAME');
              $this->form->setDefault('inputField', "otherName");
              $this->form->setWidget('authtypecode', new sfWidgetFormSelectRadio(
                array('choices' => array(
                  'CORPO_NAME' => $this->context->i18n->__('Corporate name'),
                  'PERSO_NAME' => $this->context->i18n->__('Personal name'))),
                array('class' => 'radio')));
              $this->form->getWidgetSchema()->authtypecode->setLabel($this->context->i18n->__('Authority type'));

              break;
          }

          $this->form->setDefault('type', $this->params['type']);
          $this->form->setWidget('type', new sfWidgetFormInputHidden);
        }

        $this->form->setWidget('inputField', new sfWidgetFormInputHidden);

        break;

      case 'operator':
        $this->form->setDefault('operator', 'contains');
        $this->form->setValidator('operator', new sfValidatorString);

        $choices = array();
        $choices['contains']  = 'conten';
        $choices['start']     = 'comeza por';
        $choices['is']        = 'é exactamente';

        $this->form->setWidget('operator', new sfWidgetFormSelect(array('choices' => $choices)));
        $this->form->getWidgetSchema()->operator->setLabel('Operador');

        break;

      case 'value_mainentry':
        $this->form->setValidator($name, new sfValidatorString);
        $this->form->setWidget($name, new sfWidgetFormInput);
        $this->form->getWidgetSchema()->value_mainentry->setLabel('Texto');

        break;

      case 'orderby':
        $this->form->setDefault('orderby','HeadincAsc');
        $this->form->setValidator('orderby',  new sfValidatorString);

        $choices = array();
        $choices['HeadingAsc'] = 'A-Z';
        $choices['HeadingDsc'] = 'Z-A';
        $choices['']    = 'none';

        $this->form->setWidget('orderby', new sfWidgetFormSelect(array('choices' => $choices)));
        $this->form->getWidgetSchema()->orderby->setLabel('Orden');

        break;
    }
  }

  public function execute($request)
  {
    $this->params = $request->getParameterHolder()->getAll();
    $this->form = new sfForm;

    foreach ($this::$NAMES as $name)
    {
      $this->addField($name);
    }

    if ($request->isMethod('post'))
    {
      $this->form->bind($this->params);
      $this->results = YazMarc::Query(
        'and','',
        $this->params["operator"],
        $this->params["value_mainentry"],
        1,
        20,
        $this->params["authtypecode"],
        $this->params["orderby"]);
    }
  }
}
