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

class MassiveChangesSelectOptionsMultipleFieldsAction extends DefaultEditAction
{
  // Arrays not allowed in class constants
  public static
    $NAMES = array(
      'password',
      'selectedFields',
      'actionTitle',
      'actionExtentAndMedium',
      'actionScopeAndContent'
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

      case 'selectedFields':
        $this->form->setDefault('selectedFields', serialize($this->params['selectedFields']));
        $this->form->setValidator('selectedFields', new sfValidatorString(array('required' => true)));
        $this->form->setWidget('selectedFields', new sfWidgetFormInputHidden());

        break;

      case 'actionTitle':
        if (in_array('title', array_values($this->params['selectedFields'])) || isset($this->params['actionTitle']))
        {
          $choices = array(
            'update' => $this->context->i18n->__('Update the field'),
            'replace' => $this->context->i18n->__('Search and replace'),
            'concatenateDate' => $this->context->i18n->__('Concatenate date')
          );

          $this->form->setDefault('actionTitle', 'update');
          $this->form->setValidator('actionTitle', new sfValidatorString(array('required' => true)));
          $this->form->setWidget('actionTitle', new sfWidgetFormChoice(array('choices' => $choices, 'expanded' => true)));
        }

        break;

      case 'actionExtentAndMedium':
        if (in_array('extentAndMedium', array_values($this->params['selectedFields'])) || isset($this->params['actionExtentAndMedium']))
        {
          $choices = array(
            'update' => $this->context->i18n->__('Update the field'),
            'replace' => $this->context->i18n->__('Search and replace')
          );

          $this->form->setDefault('actionExtentAndMedium', 'update');
          $this->form->setValidator('actionExtentAndMedium', new sfValidatorString(array('required' => true)));
          $this->form->setWidget('actionExtentAndMedium', new sfWidgetFormChoice(array('choices' => $choices, 'expanded' => true)));
        }

        break;

      case 'actionScopeAndContent':
        if (in_array('scopeAndContent', array_values($this->params['selectedFields'])) || isset($this->params['actionScopeAndContent']))
        {
          $choices = array(
            'update' => $this->context->i18n->__('Update the field'),
            'replace' => $this->context->i18n->__('Search and replace')
          );

          $this->form->setDefault('actionScopeAndContent', 'update');
          $this->form->setValidator('actionScopeAndContent', new sfValidatorString(array('required' => true)));
          $this->form->setWidget('actionScopeAndContent', new sfWidgetFormChoice(array('choices' => $choices, 'expanded' => true)));
        }

        break;
    }
  }

  protected function processField($field)
  {
    switch ($field->getName()) {
      case 'password':
        $this->password = $this->form->getValue($field->getName());

        break;

      case 'selectedFields':
        $this->selectedFields =   $this->form->getValue($field->getName());

        break;

      case 'actionTitle':
        $this->actionTitle = $this->form->getValue($field->getName());

        break;

      case 'actionExtentAndMedium':
        $this->actionExtentAndMedium = $this->form->getValue($field->getName());

        break;

      case 'actionScopeAndContent':
        $this->actionScopeAndContent = $this->form->getValue($field->getName());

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

        $this->user->setFlash(
          'params',
          array(
            'password' => $this->password,
            'selectedFields' => $this->selectedFields,
            'actions' => array('actionTitle' => $this->actionTitle, 'actionExtentAndMedium' => $this->actionExtentAndMedium,  'actionScopeAndContent' => $this->actionScopeAndContent)
          )
        );

        $this->redirect(array('module' => 'massivechanges', 'action' => 'updateMultipleFields'));
      }

      $this->context->getUser()->setFlash('error', $this->context->i18n->__('Select action is required'));
      $this->redirect(array('module' => 'massivechanges', 'action' => 'browse'));
    }
  }
}
