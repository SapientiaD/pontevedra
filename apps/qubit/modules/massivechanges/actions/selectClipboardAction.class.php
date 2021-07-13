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

class MassiveChangesSelectClipboardAction extends DefaultEditAction
{
  // Arrays not allowed in class constants
  public static
    $NAMES = array(
      'password',
      'field'
    );

  public static
    $FIELDS = array(
      'standard' => array(
        'title',
        'levelOfDescription',
        'extentAndMedium',
        'scopeAndContent',
        'publicationStatus',
      ),
      'repeteable' => array(
        'notes',
        'subjectAccessPoints',
        'placeAccessPoints',
        'nameAccessPoints',
      )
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

      case 'field':

        $choices = array(
          '' => null,
          $this->context->i18n->__('1. Identity area') =>  array(
            'title' => $this->context->i18n->__('Title'),
            'levelOfDescription' => $this->context->i18n->__('Level of description'),
            'extentAndMedium' => $this->context->i18n->__('Extent and medium')
          ),
          $this->context->i18n->__('Content and structure area') => array(
            'scopeAndContent' => $this->context->i18n->__('Scope and content')
          ),
          $this->context->i18n->__('6. Notes area') => array(
            'notes' => $this->context->i18n->__('Notes')
          ),
          $this->context->i18n->__('Accesss points') => array(
            'subjectAccessPoints' => $this->context->i18n->__('Subject access points'),
            'placeAccessPoints' => $this->context->i18n->__('Place access points'),
            'nameAccessPoints' => $this->context->i18n->__('Name access points (subjects)')
          ),
          $this->context->i18n->__('Administration area') => array(
            'publicationStatus' => $this->context->i18n->__('Publication status')
          ),
        );

        $this->form->setValidator('field', new sfValidatorString(array('required' => true)));
        $this->form->setWidget('field', new sfWidgetFormSelect(array('choices' => $choices)));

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

        foreach (array_keys(self::$FIELDS) as $key)
        {
          $type = $key;
          if (array_search($this->field, self::$FIELDS[$key]) !== false)
          {
            $fieldType = $type;
          }
        }

        if ($fieldType === 'standard')
        {
          $this->user->setFlash('params', array('password' => $this->password, 'field' => $this->field, 'fieldType' => $fieldType));

          if ($this->field === 'levelOfDescription')
          {
            $this->redirect(array('module' => 'massivechanges', 'action' => 'editLevelOfDescription'));
          }

          if ($this->field === 'publicationStatus')
          {
            $this->redirect(array('module' => 'massivechanges', 'action' => 'editPublicationStatus'));
          }

          $this->redirect(array('module' => 'massivechanges', 'action' => 'selectOption'));
        }

        if ($fieldType === 'repeteable')
        {
          if ($this->field === 'notes')
          {
            $this->user->setFlash('params', array('password' => $this->password, 'field' => $this->field, 'fieldType' => $fieldType, 'noteType' => 'isadPublicationNotes'));

            $this->redirect(array('module' => 'massivechanges', 'action' => 'addNotes'));
          }

          if ($this->field === 'subjectAccessPoints')
          {
            $this->user->setFlash('params', array('password' => $this->password, 'field' => $this->field, 'fieldType' => $fieldType));
            $this->redirect(array('module' => 'massivechanges', 'action' => 'addSubjectAccessPoints'));
          }

          if ($this->field === 'placeAccessPoints')
          {
            $this->user->setFlash('params', array('password' => $this->password, 'field' => $this->field, 'fieldType' => $fieldType));
            $this->redirect(array('module' => 'massivechanges', 'action' => 'addPlaceAccessPoints'));
          }

          if ($this->field === 'nameAccessPoints')
          {
            $this->user->setFlash('params', array('password' => $this->password, 'field' => $this->field, 'fieldType' => $fieldType));
            $this->redirect(array('module' => 'massivechanges', 'action' => 'addNameAccessPoints'));
          }
        }
      }

      $this->context->getUser()->setFlash('error', $this->context->i18n->__('A clipboard ID and a field are required.'));
      $this->redirect(array('module' => 'massivechanges', 'action' => 'browse'));
    }
  }
}
