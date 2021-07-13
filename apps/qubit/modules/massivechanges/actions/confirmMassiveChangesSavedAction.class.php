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

class MassiveChangesConfirmMassiveChangesSavedAction extends DefaultEditAction
{
  // Arrays not allowed in class constants
  public static
    $NAMES = array(
      'password',
      'massiveChangeId'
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

      case 'massiveChangeId':
        $this->form->setDefault('massiveChangeId', $this->params['massiveChangeId']);
        $this->form->setValidator('massiveChangeId', new sfValidatorString(array('required' => true)));
        $this->form->setWidget('massiveChangeId', new sfWidgetFormInputHidden());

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

    $criteria = new Criteria;
    $criteria->add(QubitMassiveChangesSave::ID, $this->params['massiveChangeId']);
    $massiveChangeSave  = QubitMassiveChangesSave::getOne($criteria);

    $this->parameters = unserialize($massiveChangeSave->parameters);

    $this->jobName = $massiveChangeSave->jobName;

    $this->fields = array(
      'title' => $this->context->i18n->__('Title'),
      'levelOfDescription' => $this->context->i18n->__('Level of description'),
      'extentAndMedium' => $this->context->i18n->__('Extent and medium'),
      'scopeAndContent' => $this->context->i18n->__('Scope and content'),
      'notes' => $this->context->i18n->__('Notes'),
      'subjectAccessPoints' => $this->context->i18n->__('Subject access points'),
      'placeAccessPoints' => $this->context->i18n->__('Place access points'),
      'nameAccessPoints' => $this->context->i18n->__('Name access points (subjects)'),
      'publicationStatus' => $this->context->i18n->__('Publication status')
    );

    $this->option = array(
      'total' => $this->context->i18n->__('Match to the full content of the field'),
      'partial' => $this->context->i18n->__('Find and replace part of the field')
    );

    if ($this->jobName === 'xeMassiveChangesJob')
    {
      if (isset($this->parameters['params']['levelOfDescriptionId']))
      {
        $criteria = new Criteria;
        $criteria->add(QubitTermI18n::ID, $this->parameters['params']['levelOfDescriptionId']);
        $criteria->add(QubitTermI18n::CULTURE, $this->context->user->getCulture());
        $this->levelOfDescriptionName = QubitTermI18n::getOne($criteria)->name;
      }

      if (isset($this->parameters['params']['subjectAccessPoints']))
      {
        $this->subjectAccessPointsNames = array();

        foreach ($this->parameters['params']['subjectAccessPoints'] as $item)
        {
          $criteria = new Criteria;
          $criteria->add(QubitTermI18n::ID, $item);
          $criteria->add(QubitTermI18n::CULTURE, $this->context->user->getCulture());
          $this->subjectAccessPointsNames[] = QubitTermI18n::getOne($criteria)->name;
        }
      }

      if (isset($this->parameters['params']['placeAccessPoints']))
      {
        $this->placeAccessPointsNames = array();

        foreach ($this->parameters['params']['placeAccessPoints'] as $item)
        {
          $criteria = new Criteria;
          $criteria->add(QubitTermI18n::ID, $item);
          $criteria->add(QubitTermI18n::CULTURE, $this->context->user->getCulture());
          $this->placeAccessPointsNames[] = QubitTermI18n::getOne($criteria)->name;
        }
      }

      if (isset($this->parameters['params']['nameAccessPoints']))
      {
        $this->nameAccessPointsNames = array();

        foreach ($this->parameters['params']['nameAccessPoints'] as $item)
        {
          $criteria = new Criteria;
          $criteria->add(QubitActorI18n::ID, $item);
          $this->nameAccessPointsNames[] = QubitActorI18n::getOne($criteria)->authorizedFormOfName;
        }
      }

      if (isset($this->parameters['params']['publicationStatus'])) {
        $criteria = new Criteria;
        $criteria->add(QubitTermI18n::ID, $this->parameters['params']['publicationStatus']);
        $criteria->add(QubitTermI18n::CULTURE, $this->context->user->getCulture());
        $this->publicationStatusName = QubitTermI18n::getOne($criteria)->name;
      }

    }

    if ($this->jobName === 'xeMassiveChangesMultipleFieldsJob')
    {
      if (isset($this->parameters['params']['levelOfDescriptionId']))
      {
        $criteria = new Criteria;
        $criteria->add(QubitTermI18n::ID, $this->parameters['params']['levelOfDescriptionId']);
        $criteria->add(QubitTermI18n::CULTURE, $this->context->user->getCulture());
        $this->levelOfDescriptionName = QubitTermI18n::getOne($criteria)->name;
      }

      if (isset($this->parameters['params']['termsSubjectAccessPointsId']))
      {
        $this->subjectAccessPointsNames = array();

        foreach ($this->parameters['params']['termsSubjectAccessPointsId'] as $item)
        {
          $criteria = new Criteria;
          $criteria->add(QubitTermI18n::ID, $item);
          $criteria->add(QubitTermI18n::CULTURE, $this->context->user->getCulture());
          $this->subjectAccessPointsNames[] = QubitTermI18n::getOne($criteria)->name;
        }
      }

      if (isset($this->parameters['params']['termsPlaceAccessPointsId']))
      {
        $this->placeAccessPointsNames = array();

        foreach ($this->parameters['params']['termsPlaceAccessPointsId'] as $item)
        {
          $criteria = new Criteria;
          $criteria->add(QubitTermI18n::ID, $item);
          $criteria->add(QubitTermI18n::CULTURE, $this->context->user->getCulture());
          $this->placeAccessPointsNames[] = QubitTermI18n::getOne($criteria)->name;
        }
      }

      if (isset($this->parameters['params']['termsNameAccessPointsId']))
      {
        $this->nameAccessPointsNames = array();

        foreach ($this->parameters['params']['termsNameAccessPointsId'] as $item)
        {
          $criteria = new Criteria;
          $criteria->add(QubitActorI18n::ID, $item);
          $this->nameAccessPointsNames[] = QubitActorI18n::getOne($criteria)->authorizedFormOfName;
        }
      }

      if (isset($this->parameters['params']['publicationStatus'])) {
        $criteria = new Criteria;
        $criteria->add(QubitTermI18n::ID, $this->parameters['params']['publicationStatus']);
        $criteria->add(QubitTermI18n::CULTURE, $this->context->user->getCulture());
        $this->publicationStatusName = QubitTermI18n::getOne($criteria)->name;
      }

    }

    if ($request->isMethod('post'))
    {
      $this->form->bind($request->getPostParameters());

      if ($this->form->isValid())
      {
        $this->processForm();

        $this->parameters['params']['password'] = $this->params['password'];
        $options = array('params' => $this->parameters['params']);

        QubitJob::runJob($this->jobName, $options);

        // Let user know export has started
        sfContext::getInstance()->getConfiguration()->loadHelpers(array('Url'));
        $jobManageUrl = url_for(array('module' => 'jobs', 'action' => 'browse'));

        $messageText = '<strong>The massive changes task started.</strong> Check <a href="%1%">job management</a> page to download the results when it has completed.';
        $message = $this->context->i18n->__($messageText, array('%1%' => $jobManageUrl));

        $this->context->getUser()->setFlash('notice', $message);
        $this->redirect(array('module' => 'massivechanges', 'action' => 'browse'));

      }

      $this->context->getUser()->setFlash('error', $this->context->i18n->__('A clipboard ID and a field are required.'));
      $this->redirect(array('module' => 'massivechanges', 'action' => 'browse'));
    }
  }
}
