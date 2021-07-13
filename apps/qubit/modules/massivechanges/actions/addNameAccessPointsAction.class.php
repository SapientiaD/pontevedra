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

class MassiveChangesAddNameAccessPointsAction extends DefaultEditAction
{
  // Arrays not allowed in class constants
  public static
    $NAMES = array(
      'password',
      'field',
      'fieldType',
      'nameAccessPoints',
      'relatedMaterialDescriptions'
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

      case 'nameAccessPoints':
      case 'relatedMaterialDescriptions':
        $criteria = new Criteria;
        $criteria->add(QubitRelation::SUBJECT_ID, '');

        $value = $choices = array();
        switch ($name)
        {
          case 'nameAccessPoints':
            $criteria->add(QubitRelation::TYPE_ID, QubitTerm::NAME_ACCESS_POINT_ID);

            foreach ($this->nameAccessPoints = QubitRelation::get($criteria) as $item)
            {
              $choices[$value[] = $this->context->routing->generate(null, array($item->object, 'module' => 'actor'))] = $item->object;
            }

            break;

          case 'relatedMaterialDescriptions':
            $criteria->add(QubitRelation::TYPE_ID, QubitTerm::RELATED_MATERIAL_DESCRIPTIONS_ID);

            foreach ($this->relatedMaterialDescriptions = QubitRelation::get($criteria) as $item)
            {
              $choices[$value[] = $this->context->routing->generate(null, array($item->object, 'module' => 'informationobject'))] = $item->object;
            }

            // Add also relations where it's the object
            $criteria = new Criteria;
            $criteria->add(QubitRelation::OBJECT_ID, '');
            $criteria->add(QubitRelation::TYPE_ID, QubitTerm::RELATED_MATERIAL_DESCRIPTIONS_ID);

            foreach (QubitRelation::get($criteria) as $item)
            {
              $this->relatedMaterialDescriptions[] = $item;
              $choices[$value[] = $this->context->routing->generate(null, array($item->subject, 'module' => 'informationobject'))] = $item->subject;
            }

            break;
        }

        $this->form->setDefault($name, $value);
        $this->form->setValidator($name, new sfValidatorPass);
        $this->form->setWidget($name, new sfWidgetFormSelect(array('choices' => $choices, 'multiple' => true)));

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

      case 'nameAccessPoints':
      case 'relatedMaterialDescriptions':
        $this->termsId = array();
        $items = $this->form->getValue($field->getName());
        if (is_array($items))
        {
          foreach ($items as $item)
          {
            $params = $this->context->routing->parse(Qubit::pathInfo($item));
            $resource = $params['_sf_route']->resource;
            $this->termsId[] = $resource->id;
          }
        }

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
          'nameAccessPoints' => $this->termsId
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
