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

class MassiveChangesSelectOptionAction extends DefaultEditAction
{
  // Arrays not allowed in class constants
  public static
    $NAMES = array(
      'password',
      'field',
      'fieldType',
      'action'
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

      case 'action':
        if ($this->params['field'] === 'title')
        {
          $choices = array(
            'update' => $this->context->i18n->__('Update the field'),
            'replace' => $this->context->i18n->__('Search and replace'),
            'concatenateDate' => $this->context->i18n->__('Concatenate date')
          );
        }
        else
        {
          $choices = array(
            'update' => $this->context->i18n->__('Update the field'),
            'replace' => $this->context->i18n->__('Search and replace'),
          );
        }

        $this->form->setValidator('action', new sfValidatorString(array('required' => true)));
        $this->form->setWidget('action', new sfWidgetFormSelectRadio(array('choices' => $choices)));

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

    case 'action':
        $this->action = $this->form->getValue($field->getName());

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

        $this->user->setFlash('params', array('password' => $this->password, 'field' => $this->field, 'fieldType' => $this->fieldType, 'action' => $this->action));

        if ($this->action === 'update')
        {
          $this->redirect(array('module' => 'massivechanges', 'action' => 'editUpdate'));
        }

        if ($this->action === 'replace')
        {
          $this->redirect(array('module' => 'massivechanges', 'action' => 'editSearchAndReplace'));
        }

        if ($this->action === 'concatenateDate')
        {
          $this->redirect(array('module' => 'massivechanges', 'action' => 'concatenateDate'));
        }

      }

      $this->context->getUser()->setFlash('error', $this->context->i18n->__('Select action is required'));
      $this->redirect(array('module' => 'massivechanges', 'action' => 'browse'));
    }
  }
}
