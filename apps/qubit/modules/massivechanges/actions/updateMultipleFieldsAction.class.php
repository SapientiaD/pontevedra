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

class MassiveChangesUpdateMultipleFieldsAction extends DefaultEditAction
{
  // Arrays not allowed in class constants
  public static
    $NAMES = array(
      'password',
      'selectedFields',
      'updateTitle',
      'searchTitle',
      'replaceTitle',
      'optionTitle',
      'concatenateTitle',
      'concatenateDate',
      'caseSensitiveTitle',
      'levelOfDescription',
      'updateExtentAndMedium',
      'searchExtentAndMedium',
      'replaceExtentAndMedium',
      'optionExtentAndMedium',
      'caseSensitiveExtentAndMedium',
      'updateScopeAndContent',
      'searchScopeAndContent',
      'replaceScopeAndContent',
      'optionScopeAndContent',
      'caseSensitiveScopeAndContent',
      'noteType',
      'noteContent',
      'subjectAccessPoints',
      'placeAccessPoints',
      'nameAccessPoints',
      'relatedMaterialDescriptions',
      'publicationStatus'
    );

  protected function addField($name)
  {
    $this->params = $this->context->user->getFlash('params');

    if ($this->params === null)
    {
      $this->params = $this->getRequest()->getPostParameters();
    }

    $this->selectedFields = array('fields' => unserialize($this->params['selectedFields']));

    switch ($name)
    {
      case 'password':
        $this->form->setDefault('password', $this->params['password']);
        $this->form->setValidator('password', new sfValidatorString(array('required' => true)));
        $this->form->setWidget('password', new sfWidgetFormInputHidden());

        break;

      case 'selectedFields':
        $this->form->setDefault('selectedFields', $this->params['selectedFields']);
        $this->form->setValidator('selectedFields', new sfValidatorString(array('required' => true)));
        $this->form->setWidget('selectedFields', new sfWidgetFormInputHidden());

        break;

      case 'updateTitle':
        if (($this->params['actions']['actionTitle'] === 'update') || isset($this->params['updateTitle']))
        {
          $this->form->setValidator('updateTitle', new sfValidatorString(array('required' => true)));
          $this->form->setWidget('updateTitle', new sfWidgetFormTextarea());
        }

        break;

      case 'searchTitle':
        if (($this->params['actions']['actionTitle'] === 'replace') || isset($this->params['searchTitle']))
        {
          $this->form->setValidator('searchTitle', new sfValidatorString(array('required' => true)));
          $this->form->setWidget('searchTitle', new sfWidgetFormTextarea());
        }

        break;

      case 'replaceTitle':
        if (($this->params['actions']['actionTitle'] === 'replace') || isset($this->params['replaceTitle']))
        {
          $this->form->setValidator('replaceTitle', new sfValidatorString(array('required' => true)));
          $this->form->setWidget('replaceTitle', new sfWidgetFormTextarea());
        }

        break;

      case 'optionTitle':
        if (($this->params['actions']['actionTitle'] === 'replace') || isset($this->params['optionTitle']))
        {
          $choices = array(
            'total' => $this->context->i18n->__('Match to the full content of the field'),
            'partial' => $this->context->i18n->__('Find and replace part of the field')
          );
          $this->form->setValidator('optionTitle', new sfValidatorString(array('required' => true)));
          $this->form->setWidget('optionTitle', new sfWidgetFormSelectRadio(array('choices' => $choices)));
        }

        break;

      case 'concatenateTitle':
        if (isset($this->params['actions']['actionTitle']) || isset($this->params['concatenateTitle']))
        {
          $this->form->setValidator('concatenateTitle', new sfValidatorBoolean);
          $this->form->setWidget('concatenateTitle', new sfWidgetFormInputCheckbox);
        }

        break;

      case 'concatenateDate':
        if (($this->params['actions']['actionTitle'] === 'concatenateDate') || isset($this->params['concatenateDate']))
        {
          $this->form->setDefault('concatenateDate', $this->params['actions']['actionTitle']);
          $this->form->setValidator('concatenateDate', new sfValidatorString(array('required' => true)));
          $this->form->setWidget('concatenateDate', new sfWidgetFormInputHidden());
        }

        break;

      case 'caseSensitiveTitle':
        $this->form->setDefault('caseSensitiveTitle', false);
        $this->form->setValidator('caseSensitiveTitle', new sfValidatorBoolean);
        $this->form->setWidget('caseSensitiveTitle', new sfWidgetFormInputCheckbox);

        break;

      case 'levelOfDescription':
        if ((in_array('levelOfDescription', array_values($this->selectedFields['fields']))) || isset($this->params['levelOfDescripcion']))
        {
          $this->form->setDefault('levelOfDescription', $this->context->routing->generate(null, array($this->resource->levelOfDescription, 'module' => 'term')));
          $this->form->setValidator('levelOfDescription', new sfValidatorString);

          $choices = array();
          $choices[null] = null;
          foreach (QubitTaxonomy::getTaxonomyTerms(QubitTaxonomy::LEVEL_OF_DESCRIPTION_ID) as $item)
          {
            $choices[$this->context->routing->generate(null, array($item, 'module' => 'term'))] = $item;
          }

          $this->form->setWidget('levelOfDescription', new sfWidgetFormSelect(array('choices' => $choices)));
        }

        break;

      case 'updateExtentAndMedium':
        if (($this->params['actions']['actionExtentAndMedium'] === 'update') || isset($this->params['updateExtentAndMedium']))
        {
          $this->form->setValidator('updateExtentAndMedium', new sfValidatorString(array('required' => true)));
          $this->form->setWidget('updateExtentAndMedium', new sfWidgetFormTextarea());
        }

        break;

      case 'searchExtentAndMedium':
        if (($this->params['actions']['actionExtentAndMedium'] === 'replace') || isset($this->params['searchExtentAndMedium']))
        {
          $this->form->setValidator('searchExtentAndMedium', new sfValidatorString(array('required' => true)));
          $this->form->setWidget('searchExtentAndMedium', new sfWidgetFormTextarea());
        }

        break;

      case 'replaceExtentAndMedium':
        if (($this->params['actions']['actionExtentAndMedium'] === 'replace') || isset($this->params['replaceExtentAndMedium']))
        {
          $this->form->setValidator('replaceExtentAndMedium', new sfValidatorString(array('required' => true)));
          $this->form->setWidget('replaceExtentAndMedium', new sfWidgetFormTextarea());
        }

        break;

      case 'optionExtentAndMedium':
        if (($this->params['actions']['actionExtentAndMedium'] === 'replace') || isset($this->params['optionExtentAndMedium']))
        {
          $choices = array(
            'total' => $this->context->i18n->__('Match to the full content of the field'),
            'partial' => $this->context->i18n->__('Find and replace part of the field')
          );
          $this->form->setValidator('optionExtentAndMedium', new sfValidatorString(array('required' => true)));
          $this->form->setWidget('optionExtentAndMedium', new sfWidgetFormSelectRadio(array('choices' => $choices)));
        }

        break;

      case 'caseSensitiveExtentAndMedium':
        $this->form->setDefault('caseSensitiveExtentAndMedium', false);
        $this->form->setValidator('caseSensitiveExtentAndMedium', new sfValidatorBoolean);
        $this->form->setWidget('caseSensitiveExtentAndMedium', new sfWidgetFormInputCheckbox);

        break;

      case 'updateScopeAndContent':
        if (($this->params['actions']['actionScopeAndContent'] === 'update') || isset($this->params['updateScopeAndContent']))
        {
          $this->form->setValidator('updateScopeAndContent', new sfValidatorString(array('required' => true)));
          $this->form->setWidget('updateScopeAndContent', new sfWidgetFormTextarea());
        }

        break;

      case 'searchScopeAndContent':
        if (($this->params['actions']['actionScopeAndContent'] === 'replace') || isset($this->params['searchScopeAndContent']))
        {
          $this->form->setValidator('searchScopeAndContent', new sfValidatorString(array('required' => true)));
          $this->form->setWidget('searchScopeAndContent', new sfWidgetFormTextarea());
        }

        break;

      case 'replaceScopeAndContent':
        if (($this->params['actions']['actionScopeAndContent'] === 'replace') || isset($this->params['replaceScopeAndContent']))
        {
          $this->form->setValidator('replaceScopeAndContent', new sfValidatorString(array('required' => true)));
          $this->form->setWidget('replaceScopeAndContent', new sfWidgetFormTextarea());
        }

        break;

      case 'optionScopeAndContent':
        if (($this->params['actions']['actionScopeAndContent'] === 'replace') || isset($this->params['optionScopeAndContent']))
        {
          $choices = array(
            'total' => $this->context->i18n->__('Match to the full content of the field'),
            'partial' => $this->context->i18n->__('Find and replace part of the field')
          );
          $this->form->setValidator('optionScopeAndContent', new sfValidatorString(array('required' => true)));
          $this->form->setWidget('optionScopeAndContent', new sfWidgetFormSelectRadio(array('choices' => $choices)));
        }

        break;

      case 'caseSensitiveScopeAndContent':
        $this->form->setDefault('caseSensitiveScopeAndContent', false);
        $this->form->setValidator('caseSensitiveScopeAndContent', new sfValidatorBoolean);
        $this->form->setWidget('caseSensitiveScopeAndContent', new sfWidgetFormInputCheckbox);

        break;

      case 'noteType':
        if ((in_array('note', array_values($this->selectedFields['fields']))) || isset($this->params['noteType']))
        {
          $this->form->setDefault('noteType', 'isadPublicationNotes');
          $this->form->setValidator('noteType', new sfValidatorString(array('required' => true)));
          $this->form->setWidget('noteType', new sfWidgetFormInputHidden());
        }

        break;

      case 'noteContent':
        if ((in_array('note', array_values($this->selectedFields['fields']))) || isset($this->params['noteContent']))
        {
          $this->form->setValidator('noteContent', new sfValidatorString(array('required' => true)));
          $this->form->setWidget('noteContent', new sfWidgetFormTextarea());
        }

        break;

      case 'subjectAccessPoints':
      case 'placeAccessPoints':
        $criteria = new Criteria;
        $criteria->add(QubitObjectTermRelation::OBJECT_ID, '');
        $criteria->addJoin(QubitObjectTermRelation::TERM_ID, QubitTerm::ID);
        switch ($name)
        {
          case 'subjectAccessPoints':
            $criteria->add(QubitTerm::TAXONOMY_ID, QubitTaxonomy::SUBJECT_ID);

            break;

          case 'placeAccessPoints':
            $criteria->add(QubitTerm::TAXONOMY_ID, QubitTaxonomy::PLACE_ID);

            break;
        }

        $value = $choices = array();
        foreach ($this[$name] = QubitObjectTermRelation::get($criteria) as $item)
        {
          $choices[$value[] = $this->context->routing->generate(null, array($item->term, 'module' => 'term'))] = $item->term;
        }

        if ((in_array('subjectAccessPoints', array_values($this->selectedFields['fields'])) && $name === 'subjectAccessPoints') || (in_array('placeAccessPoints', array_values($this->selectedFields['fields'])) && $name === 'placeAccessPoints') || (isset($this->params['subjectAccessPoints'])) || (isset($this->params['placeAccessPoints'])))
        {
          $this->form->setDefault($name, $value);
          $this->form->setValidator($name, new sfValidatorPass);
          $this->form->setWidget($name, new sfWidgetFormSelect(array('choices' => $choices, 'multiple' => true)));
        }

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

        if ((in_array('nameAccessPoints', array_values($this->selectedFields['fields'])) && $name === 'nameAccessPoints') || isset($this->params['nameAccessPoints']))
        {
          $this->form->setDefault($name, $value);
          $this->form->setValidator($name, new sfValidatorPass);
          $this->form->setWidget($name, new sfWidgetFormSelect(array('choices' => $choices, 'multiple' => true)));
        }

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

      case 'selectedFields':
        $this->selectedFields['fields'] = $this->form->getValue($field->getName());

        break;

      case 'updateTitle':
        $this->updateTitle = $this->form->getValue($field->getName());

        break;

      case 'searchTitle':
        $this->searchTitle = $this->form->getValue($field->getName());

        break;

      case 'replaceTitle':
        $this->replaceTitle = $this->form->getValue($field->getName());

        break;

      case 'optionTitle':
        $this->optionTitle = $this->form->getValue($field->getName());

        break;

      case 'concatenateTitle':
        $this->concatenateTitle = $this->form->getValue($field->getName());

        break;

      case 'concatenateDate':
        $this->concatenateDate = $this->form->getValue($field->getName());

        break;

      case 'caseSensitiveTitle':
        $this->caseSensitiveTitle = $this->form->getValue($field->getName());

        break;

      case 'levelOfDescription':
        $levelOfDescription = $this->form->getValue($field->getName());
        $params =   $this->context->routing->parse(Qubit::pathInfo($levelOfDescription));
        $resource = $params['_sf_route']->resource;
        $this->levelOfDescriptionId = $resource->id;

        break;

      case 'updateExtentAndMedium':
        $this->updateExtentAndMedium = $this->form->getValue($field->getName());

        break;

      case 'searchExtentAndMedium':
        $this->searchExtentAndMedium = $this->form->getValue($field->getName());

        break;

      case 'replaceExtentAndMedium':
        $this->replaceExtentAndMedium = $this->form->getValue($field->getName());

        break;

      case 'optionExtentAndMedium':
        $this->optionExtentAndMedium = $this->form->getValue($field->getName());

        break;

      case 'caseSensitiveExtentAndMedium':
        $this->caseSensitiveExtentAndMedium = $this->form->getValue($field->getName());

        break;

      case 'updateScopeAndContent':
        $this->updateScopeAndContent = $this->form->getValue($field->getName());

        break;

      case 'searchScopeAndContent':
        $this->searchScopeAndContent = $this->form->getValue($field->getName());

        break;

      case 'replaceScopeAndContent':
        $this->replaceScopeAndContent = $this->form->getValue($field->getName());

        break;

      case 'optionScopeAndContent':
        $this->optionScopeAndContent = $this->form->getValue($field->getName());

        break;

      case 'caseSensitiveScopeAndContent':
        $this->caseSensitiveScopeAndContent = $this->form->getValue($field->getName());

        break;

      case 'noteType':
        $this->noteType = $this->form->getValue($field->getName());

        break;

      case 'noteContent':
        $this->noteContent = $this->form->getValue($field->getName());

        break;

      case 'subjectAccessPoints':
        $this->termsSubjectAccessPointsId = array();
        $items = $this->form->getValue($field->getName());
        if (is_array($items))
        {
          foreach ($items as $item)
          {
            $params = $this->context->routing->parse(Qubit::pathInfo($item));
            $resource = $params['_sf_route']->resource;
            $this->termsSubjectAccessPointsId[] = $resource->id;
          }
        }

        break;

      case 'placeAccessPoints':

        $this->termsPlaceAccessPointsId = array();
        $items = $this->form->getValue($field->getName());
        if (is_array($items))
        {
          foreach ($items as $item)
          {
            $params = $this->context->routing->parse(Qubit::pathInfo($item));
            $resource = $params['_sf_route']->resource;
            $this->termsPlaceAccessPointsId[] = $resource->id;
          }
        }

        break;

      case 'nameAccessPoints':
      case 'relatedMaterialDescriptions':
        $this->termsNameAccessPointsId = array();
        $items = $this->form->getValue($field->getName());
        if (is_array($items))
        {
          foreach ($items as $item)
          {
            $params = $this->context->routing->parse(Qubit::pathInfo($item));
            $resource = $params['_sf_route']->resource;
            $this->termsNameAccessPointsId[] = $resource->id;
          }
        }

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
          'selectedFields' => $this->selectedFields['fields'],
          'updateTitle' => $this->updateTitle,
          'searchTitle' => $this->searchTitle,
          'replaceTitle' => $this->replaceTitle,
          'optionTitle' => $this->optionTitle,
          'concatenateTitle' => $this->concatenateTitle,
          'concatenateDate' => $this->concatenateDate,
          'caseSensitiveTitle' => $this->caseSensitiveTitle,
          'levelOfDescriptionId' => $this->levelOfDescriptionId,
          'updateExtentAndMedium' => $this->updateExtentAndMedium,
          'searchExtentAndMedium' => $this->searchExtentAndMedium,
          'replaceExtentAndMedium' => $this->replaceExtentAndMedium,
          'optionExtentAndMedium' => $this->optionExtentAndMedium,
          'caseSensitiveExtentAndMedium' => $this->caseSensitiveExtentAndMedium,
          'updateScopeAndContent' => $this->updateScopeAndContent,
          'searchScopeAndContent' => $this->searchScopeAndContent,
          'replaceScopeAndContent' => $this->replaceScopeAndContent,
          'optionScopeAndContent' => $this->optionScopeAndContent,
          'caseSensitiveScopeAndContent' => $this->caseSensitiveScopeAndContent,
          'noteType' => $this->noteType,
          'noteContent' => $this->noteContent,
          'termsSubjectAccessPointsId' => $this->termsSubjectAccessPointsId,
          'termsPlaceAccessPointsId' => $this->termsPlaceAccessPointsId,
          'termsNameAccessPointsId' => $this->termsNameAccessPointsId,
          'publicationStatus' => $this->pubStatusId
        ));

        QubitJob::runJob('xeMassiveChangesMultipleFieldsJob', $options);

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
