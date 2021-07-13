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

class MassiveChangesSelectClipboardAndSaveIdAction extends DefaultEditAction
{
  // Arrays not allowed in class constants
  public static
    $NAMES = array(
      'password',
      'massiveChangeId'
    );

  protected function addField($name)
  {
    switch ($name)
    {
      case 'password':
        $criteria = new Criteria;
        $criteria->add(QubitClipboardSave::USER_ID, $this->context->user->getUserId());
        $clipboard  = QubitClipboardSave::get($criteria);

        $choices = array();
        $choices[null] = null;
        foreach ($clipboard as $item)
        {
          $choices[$item->getpassword()] = $item->getpassword();
        }

        $this->form->setValidator('password', new sfValidatorString(array('required' => true)));
        $this->form->setWidget('password', new sfWidgetFormSelect(array('choices' => $choices)));

        break;

      case 'massiveChangeId':
        $criteria = new Criteria;
        $criteria->add(QubitMassiveChangesSave::USER_ID, $this->context->user->getUserId());
        $massiveChangesSave  = QubitMassiveChangesSave::get($criteria);

        $choices = array();
        $choices[null] = null;
        foreach ($massiveChangesSave as $item)
        {
          $choices[$item->getId()] = $item->getId();
        }

        $this->form->setValidator('massiveChangeId', new sfValidatorString(array('required' => true)));
        $this->form->setWidget('massiveChangeId', new sfWidgetFormSelect(array('choices' => $choices)));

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

      case 'massiveChangeId':
        $this->massiveChangeId = $this->form->getValue($field->getName());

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


        $this->user->setFlash('params', array('password' => $this->password, 'massiveChangeId' => $this->massiveChangeId));

        $this->redirect(array('module' => 'massivechanges', 'action' => 'confirmMassiveChangesSaved'));
      }
      
      $this->context->getUser()->setFlash('error', $this->context->i18n->__('A clipboard ID and a field are required.'));
      $this->redirect(array('module' => 'massivechanges', 'action' => 'browse'));
    }
  }
}
