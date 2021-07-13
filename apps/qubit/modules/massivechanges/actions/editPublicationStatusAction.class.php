<?php

/*
 * This file is part of the Access to Memory (AtoM) software.
 *
 * Access to Memory (AtoM) is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Access to Memory (AtoM) is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with Access to Memory (AtoM).  If not, see <http://www.gnu.org/licenses/>.
 */

class MassiveChangesEditPublicationStatusAction extends DefaultEditAction
{
  // Arrays not allowed in class constants
  public static
    $NAMES = array(
      'password',
      'field',
      'fieldType',
      'publicationStatus'
    );

  protected function addField($name)
  {
    $this->params = $this->context->user->getFlash('params');

    if ($this->params === null)
    {
      $this->params = $this->getRequest()->getPostParameters();
    }

    switch ($name)
    {
      case 'password':
        $this->form->setDefault('password', $this->params['password']);
        $this->form->setValidator('password', new sfValidatorString(array('required' => true)));
        $this->form->setWidget('password', new sfWidgetFormInputHidden());

        break;

      case 'field':
        $this->form->setDefault('field', $this->params['field']);
        $this->form->setValidator('field', new sfValidatorString(array('required' => true)));
        $this->form->setWidget('field', new sfWidgetFormInputHidden());

        break;

      case 'fieldType':
        $this->form->setDefault('fieldType', $this->params['fieldType']);
        $this->form->setValidator('fieldType', new sfValidatorString(array('required' => true)));
        $this->form->setWidget('fieldType', new sfWidgetFormInputHidden());

        break;

      case 'publicationStatus':
        $this->form->setDefault('publicationStatus', sfConfig::get('app_defaultPubStatus'));
        $this->form->setValidator('publicationStatus', new sfValidatorString);

        $choices = array();
        $choices[null] = null;
        foreach (QubitTaxonomy::getTaxonomyTerms(QubitTaxonomy::LEVEL_OF_DESCRIPTION_ID) as $item)
        {
          $choices[$this->context->routing->generate(null, array($item, 'module' => 'term'))] = $item;
        }

        $choices = array();
        $items = QubitTaxonomy::getTermsById(QubitTaxonomy::PUBLICATION_STATUS_ID);
        if (is_array($items) || $items instanceof Traversable)
        {
          foreach ($items as $item)
          {
            $choices[$item->id] = $item;
          }
        }

        $this->form->setWidget('publicationStatus', new sfWidgetFormSelect(array('choices' => $choices)));

        break;
    }
  }

  protected function processField($field)
  {
    switch ($field->getName())
    {
      case 'password':
        $this->password = $this->form->getValue($field->getName());

        break;

      case 'field':
        $this->field = $this->form->getValue($field->getName());

        break;

      case 'fieldType':
        $this->fieldType = $this->form->getValue($field->getName());

        break;

      case 'publicationStatus':
        $this->pubStatusId = $this->form->getValue('publicationStatus');

        break;
    }
  }

  public function execute($request)
  {
    parent::execute($request);

    $this->user = $this->context->user;

    if (!$this->user || !$this->user->isAuthenticated())
    {
      QubitAcl::forwardUnauthorized();
    }

    if ($request->isMethod('post'))
    {
      $this->form->bind($request->getPostParameters());

      if ($this->form->isValid())
      {
        $this->processForm();

        $options = array('params' => array(
          'fromMassiveChanges' => true,
          'password' => $this->password,
          'field' => $this->field,
          'fieldType' => $this->fieldType,
          'publicationStatus' => $this->pubStatusId
        ));

        QubitJob::runJob('xeMassiveChangesJob', $options);

        // Let user know export has started
        sfContext::getInstance()->getConfiguration()->loadHelpers(array('Url'));
        $jobManageUrl = url_for(array('module' => 'jobs', 'action' => 'browse'));

        $messageText = '<strong>The massive changes task started.</strong> Check <a href="%1%">job management</a> page to download the results when it has completed.';
        $message = $this->context->i18n->__($messageText, array('%1%' => $jobManageUrl));

        $this->context->getUser()->setFlash('notice', $message);
        $this->redirect(array('module' => 'massivechanges', 'action' => 'browse'));
      }

      $this->context->getUser()->setFlash('error', $this->context->i18n->__('Field value is required'));
      $this->redirect(array('module' => 'massivechanges', 'action' => 'browse'));
    }
  }
}
