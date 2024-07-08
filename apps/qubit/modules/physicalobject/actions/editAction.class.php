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

/**
 * Physical Object edit
 *
 * @package    AccesstoMemory
 * @subpackage physicalobject
 * @author     David Juhasz <david@artefactual.com>
 */
class PhysicalObjectEditAction extends DefaultEditAction
{
  public static
    $NAMES = array(
      'containers',
      'location',
      'name',
      'type',
      'physicalSize',
      'physicalIdentifier',
      'parentId',
      'description',
      'repository',
      'repositoryCustodial',
      'physicalPreservationStatus',
      'digitalPreservationStatus',
      'digitalStatus'
    );

  protected function earlyExecute()
  {
    $this->resource = new QubitPhysicalObject;

    if (isset($this->getRoute()->resource))
    {
      $this->resource = $this->getRoute()->resource;
      if (1 > strlen($title = $this->resource->__toString()))
      {
        $title = $this->context->i18n->__('Untitled');
      }

      $title = $this->context->i18n->__('Edit %1%', array('%1%' => $title));
    }
    else if (isset($this->request->source)) // copy
    {
      $this->resource = QubitPhysicalObject::getById($this->request->source);

      // Check that object exists and that it is not the root
      if (!isset($this->resource) || !isset($this->resource->parent))
      {
        $this->forward404();
      }

      // Check user authorization
      if (!QubitAcl::check($this->resource, 'create'))
      {
        QubitAcl::forwardUnauthorized();
      }


      // Generate new pyhysicalIdentifier
      $this->resource->physicalIdentifier = QubitPhysicalObject::generatePhysicalIdentifier(false, $this->resource->repository->id);
      $this->resource->name = $this->resource->generateNextName();
      // Remove identifier
      unset($this->resource->identifier);

    }

    else {// add
      $title = $this->context->i18n->__('Add new physical storage');
    }


    if ($this->getRequest()->hasParameter('repository'))
    {
      $this->resource->repository = QubitRepository::getById($this->getRequest()->getParameter('repository'));
      $this->form->setDefault('repository', $this->context->routing->generate(null, array($this->resource->repository, 'module' => 'repository')));
    }
    elseif ($this->getRequest()->hasParameter('repositorySlug'))
    {
      $this->resource->repository = QubitRepository::getBySlug($this->getRequest()->getParameter('repositorySlug'));
      $this->form->setDefault('repository', $this->context->routing->generate(null, array($this->resource->repository, 'module' => 'repository')));
    }
    elseif ($this->getRequest()->hasParameter('parent'))
    {
      $this->resource->repository = QubitRepository::getById(QubitPhysicalObject::getById($this->getRequest()->getParameter('parent'))->repository->id);
      $this->form->setDefault('repository', $this->context->routing->generate(null, array($this->resource->repository, 'module' => 'repository')));
    }

    $this->response->setTitle("$title - {$this->response->getTitle()}");

    $this->typeStorage = $this->getRequest()->getParameter('typeStorage');

    if (!isset($this->typeStorage))
    {
      if (QubitTerm::getById($this->resource->type->id)->parentId  == 145)
      {
        $this->typeStorage = 'mobile';
      }
      elseif (QubitTerm::getById($this->resource->type->id)->parentId  == 144)
      {
        $this->typeStorage = 'static';
      }
      else
      {
        $this->typeStorage = 'mobile';
      }
    }

    $this->termsStatic = array();

    foreach (unserialize(QubitSetting::getByName($this->resource->repository->id . '_staticPhysicalStorage')->value) as $item)
    {
      $this->termsStatic[$item] = QubitTerm::getById($item)->name;
    }

    $this->termsMobile = array();

    foreach (unserialize(QubitSetting::getByName($this->resource->repository->id . '_mobilePhysicalStorage')->value) as $item)
    {
      $this->termsMobile[$item] = QubitTerm::getById($item)->name;
    }
  }

  protected function addField($name)
  {
    switch ($name)
    {
      case 'containers':
        $this->form->setValidator('containers', new sfValidatorPass);
        $this->form->setWidget('containers', new sfWidgetFormSelect(array('choices' => array(), 'multiple' => true)));

        break;

      case 'location':
      case 'name':
        $this->form->setDefault($name, $this->resource[$name]);
        $this->form->setValidator($name, new sfValidatorString);
        $this->form->setWidget($name, new sfWidgetFormInput);

        break;

      case 'type':
        $this->form->setDefault('type', $this->context->routing->generate(null, array($this->resource->type, 'module' => 'term')));
        $this->form->setValidator('type', new sfValidatorString);

        if ( $this->typeStorage == 'static' )
        {
          $choices = $this->termsStatic;
        }
        if ( $this->typeStorage == 'mobile' )
        {
          $choices = $this->termsMobile;
        }

        $this->form->setWidget('type', new sfWidgetFormSelect(array('choices' => $choices)));

        break;

      case 'physicalSize':
        $this->form->setDefault('physicalSize', $this->resource['physicalSize']);
        $this->form->setValidator('physicalSize', new sfValidatorString);
        $this->form->setWidget('physicalSize', new sfWidgetFormInput);

        break;

      case 'physicalIdentifier':
        $this->form->setDefault('physicalIdentifier', $this->resource['physicalIdentifier']);

        if (!isset($this->resource->id))
        {
          $this->form->setDefault('physicalIdentifier', QubitPhysicalObject::generatePhysicalIdentifier(false, $this->resource->repository->id));
        }

        $this->form->setValidator('physicalIdentifier', new sfValidatorString);
        $this->form->setWidget('physicalIdentifier', new sfWidgetFormInput(array(), array('disabled' => 'disabled')));

        break;

      case 'parentId':
        if (isset($this->resource->parentId))
        {
          $this->form->setDefault('parentId', $this->resource['parentId']);
        }
        elseif (isset($_GET['parent']))
        {
          $this->form->setDefault('parentId', $_GET['parent']);
        }
        else
        {
          $this->form->setDefault('parentId', QubitPhysicalObject::ROOT_ID);
        }
        $this->form->setValidator('parentId', new sfValidatorString);
        $this->form->setWidget('parentId', new sfWidgetFormInputHidden);

        break;

      case 'description':
        $this->form->setDefault('description', $this->resource['description']);
        $this->form->setValidator('description', new sfValidatorString);
        $this->form->setWidget('description', new sfWidgetFormInput);

        break;

      case 'repository':
        $this->form->setDefault('repository', $this->context->routing->generate(null, array($this->resource->repository, 'module' => 'repository')));
        $this->form->setValidator('repository', new sfValidatorString);

        $choices = array();
        if (isset($this->resource->repository))
        {
          $choices[$this->context->routing->generate(null, array($this->resource->repository, 'module' => 'repository'))] = $this->resource->repository;
        }

        $this->form->setWidget('repository', new sfWidgetFormSelect(array('choices' => $choices)));

        if (isset($this->getRoute()->resource))
        {
          $this->repoAcParams = array('module' => 'repository', 'action' => 'autocomplete', 'aclAction' => 'update');
        }
        else
        {
          $this->repoAcParams = array('module' => 'repository', 'action' => 'autocomplete', 'aclAction' => 'create');
        }

        break;

      case 'repositoryCustodial':
        $this->form->setDefault('repositoryCustodial', $this->context->routing->generate(null, array($this->resource->repositoryCustodial, 'module' => 'repository')));
        $this->form->setValidator('repositoryCustodial', new sfValidatorString);

        $choices = array();
        if (isset($this->resource->repositoryCustodial))
        {
          $choices[$this->context->routing->generate(null, array($this->resource->repositoryCustodial, 'module' => 'repository'))] = $this->resource->repositoryCustodial;
        }

        $this->form->setWidget('repositoryCustodial', new sfWidgetFormSelect(array('choices' => $choices)));

        if (isset($this->getRoute()->resource))
        {
          $this->repoAcParams = array('module' => 'repository', 'action' => 'autocomplete', 'aclAction' => 'update');
        }
        else
        {
          $this->repoAcParams = array('module' => 'repository', 'action' => 'autocomplete', 'aclAction' => 'create');
        }

        break;

      case 'physicalPreservationStatus':
        $this->form->setDefault('physicalPreservationStatus', $this->context->routing->generate(null, array($this->resource->physicalPreservationStatus, 'module' => 'term')));
        $this->form->setValidator('physicalPreservationStatus', new sfValidatorString);
        $this->form->setWidget('physicalPreservationStatus', new sfWidgetFormSelect(array('choices' => QubitTaxonomy::getTaxonomyTerms(QubitTaxonomy::PHYSICAL_PRESERVATION_STATUS, '&nbsp;', array('returnObjectInstances' => true)))));

        break;

      case 'digitalPreservationStatus':
        $this->form->setDefault('digitalPreservationStatus', $this->context->routing->generate(null, array($this->resource->digitalPreservationStatus, 'module' => 'term')));
        $this->form->setValidator('digitalPreservationStatus', new sfValidatorString);
        $this->form->setWidget('digitalPreservationStatus', new sfWidgetFormSelect(array('choices' => QubitTaxonomy::getTaxonomyTerms(QubitTaxonomy::DIGITAL_PRESERVATION_STATUS, '&nbsp;', array('returnObjectInstances' => true)))));

        break;

      case 'digitalStatus':
        $this->form->setDefault('digitalStatus', $this->context->routing->generate(null, array($this->resource->digitalStatus, 'module' => 'term')));
        $this->form->setValidator('digitalStatus', new sfValidatorString);
        $this->form->setWidget('digitalStatus', new sfWidgetFormSelect(array('choices' => QubitTaxonomy::getTaxonomyTerms(QubitTaxonomy::DIGITAL_STATUS, '&nbsp;', array('returnObjectInstances' => true)))));

        break;

      default:

        return parent::addField($name);
    }
  }

  protected function processField($field)
  {
    switch ($field->getName())
    {
      case 'containers':
        unset($this->resource[$field->getName()]);
        $value = $this->form->getValue($field->getName());
        $cleanUri = str_replace('/index.php/', '', $value[0]);
        $this->containers = QubitPhysicalObject::getBySlug($cleanUri)['id'];

        break;

      case 'parent':
        unset($this->resource[$field->getName()]);
        $value = $this->form->getValue($field->getName());

        if (isset($value))
        {
          $params = $this->context->routing->parse(Qubit::pathInfo($value));
          $this->resource[$field->getName()] = $params['_sf_route']->resource;
        }

        break;

      case 'type':
        unset($this->resource->type);
        $value = $this->form->getValue('type');
        $this->resource->type = QubitTerm::getById($value);

        break;

      case 'physicalSize':
        unset($this->resource->physicalSize);
        $this->resource->physicalSize = $this->form->getValue('physicalSize');

        break;

      case 'physicalIdentifier':

        break;

      case 'parentId':
        unset($this->resource->parentId);
        $this->resource->parentId = $this->form->getValue('parentId');
	
        if (isset($this->containers))
        {
          $this->resource->parentId = $this->containers;
        }

        break;

      case 'description':
        unset($this->resource->description);
        $this->resource->description = $this->form->getValue('description');

        break;

      case 'repository':
        unset($this->resource[$field->getName()]);
        $value = $this->form->getValue($field->getName());

        if (isset($value))
        {
          $params = $this->context->routing->parse(Qubit::pathInfo($value));
          $this->resource[$field->getName()] = $params['_sf_route']->resource;
        }

        break;

      case 'repositoryCustodial':
        unset($this->resource[$field->getName()]);
        $value = $this->form->getValue($field->getName());

        if (isset($value))
        {
          $params = $this->context->routing->parse(Qubit::pathInfo($value));
          $this->resource[$field->getName()] = $params['_sf_route']->resource;
        }

        break;

      case 'physicalPreservationStatus':
        unset($this->resource->physicalPreservationStatus);
        $value = $this->form->getValue('physicalPreservationStatus');

        if ($value == 0)
        {
          $termId = QubitTerm::PHYSICAL_PRESERVATION_IN_PROGRESS; // In preservation process
        }
        elseif ($value == 1)
        {
          $termId = QubitTerm::PHYSICAL_PRESERVATION_NOT_PRESERVED; // Not preserved
        }
        elseif ($value == 2)
        {
          $termId = QubitTerm::PHYSICAL_PRESERVATION_PRESERVED; // Preserved
        }

        $this->resource->physicalPreservationStatusId = $termId;

        break;

      case 'digitalPreservationStatus':
        unset($this->resource->digitalPreservationStatus);
        $value = $this->form->getValue('digitalPreservationStatus');

        if ($value == 0)
        {
          $termId = QubitTerm::DIGITAL_PRESERVATION_IN_PROGRESS; // In preservation process
        }
        elseif ($value == 1)
        {
          $termId = QubitTerm::DIGITAL_PRESERVATION_NOT_PRESERVED; // Not preserved
        }
        elseif ($value == 2)
        {
          $termId = QubitTerm::DIGITAL_PRESERVATION_PRESERVED; // Preserved
        }

        $this->resource->digitalPreservationStatusId = $termId;

        break;

      case 'digitalStatus':
        unset($this->resource->digitalStatus);
        $value = $this->form->getValue('digitalStatus');

        if ($value == 0)
        {
          $termId = QubitTerm::DIGITAL_STATUS_DIGITALIZED; // Digitalized
        }
        elseif ($value == 1)
        {
          $termId = QubitTerm::DIGITAL_STATUS_IN_PROGRESS; // In Digitalized process
        }
        elseif ($value == 2)
        {
          $termId = QubitTerm::DIGITAL_STATUS_NOT_DIGITALIZED; // Not digitalized
        }

        $this->resource->digitalStatusId = $termId;

        break;

      default:

        return parent::processField($field);
    }
  }

  public function execute($request)
  {
    parent::execute($request);

    if ($request->isMethod('post'))
    {
      $this->form->bind($request->getPostParameters());
      if ($this->form->isValid())
      {
        $this->processForm();

        $this->resource->save();

        if (null !== $next = $this->form->getValue('next'))
        {
          $this->redirect($next);
        }

        $this->redirect(array($this->resource, 'module' => 'physicalobject'));
      }
    }
  }
}
