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
 * Repository - editIsdiah
 *
 * @package    AccesstoMemory
 * @subpackage Actor - initialize an editIDIAH template for updating a repository
 * @author     Peter Van Garderen <peter@artefactual.com>
 */

class RepositoryEditPhysicalSettingsAction extends DefaultEditAction
{
  // Arrays not allowed in class constants
  public static
    $NAMES = array(
      'physicalIdentifierMaskEnabled',
      'physicalIdentifierMask',
      'physicalIdentifierCounter',
      'staticPhysicalStorage',
      'mobilePhysicalStorage');

  protected function earlyExecute()
  {
    $this->form->getValidatorSchema()->setOption('allow_extra_fields', true);

    $this->resource = new QubitRepository;

    // Make root repository the parent of new repositories
    $this->resource->parentId = QubitRepository::ROOT_ID;

    if (isset($this->getRoute()->resource))
    {
      $this->resource = $this->getRoute()->resource;

      // Check that this isn't the root
      if (!isset($this->resource->parent))
      {
        $this->forward404();
      }

      // Check user authorization
      if (!QubitAcl::check($this->resource, 'update') && !QubitAcl::check($this->resource, 'translate'))
      {
        QubitAcl::forwardUnauthorized();
      }

      // Add optimistic lock
      $this->form->setDefault('serialNumber', $this->resource->serialNumber);
      $this->form->setValidator('serialNumber', new sfValidatorInteger);
      $this->form->setWidget('serialNumber', new sfWidgetFormInputHidden);
    }
    else
    {
      // Check user authorization against ROOT repository
      if (!QubitAcl::check(QubitRepository::getById(QubitRepository::ROOT_ID), 'create'))
      {
        QubitAcl::forwardUnauthorized();
      }
    }

    $settingPhysicalIdentifierMaskEnabledName = $this->resource->id . '_physicalIdentifierMaskEnabled';

    $this->settingPhysicalIdentifierMaskEnabled = QubitSetting::getByName($settingPhysicalIdentifierMaskEnabledName);
    if (null === $this->settingPhysicalIdentifierMaskEnabled )
    {
      $this->settingPhysicalIdentifierMaskEnabled = new QubitSetting;
      $this->settingPhysicalIdentifierMaskEnabled->name = $settingPhysicalIdentifierMaskEnabledName;
      $this->settingPhysicalIdentifierMaskEnabled->scope = $this->resource->id;
    }

    $settingPhysicalIdentifierMaskName = $this->resource->id . '_physicalIdentifierMask';

    $this->settingPhysicalIdentifierMask = QubitSetting::getByName($settingPhysicalIdentifierMaskName);
    if (null === $this->settingPhysicalIdentifierMask)
    {
      $this->settingPhysicalIdentifierMask = new QubitSetting;
      $this->settingPhysicalIdentifierMask->name = $settingPhysicalIdentifierMaskName;
      $this->settingPhysicalIdentifierMask->scope = $this->resource->id;
    }

    $settingPhysicalIdentifierCounterName = $this->resource->id . '_physicalIdentifierCounter';

    $this->settingPhysicalIdentifierCounter = QubitSetting::getByName($settingPhysicalIdentifierCounterName);
    if (null === $this->settingPhysicalIdentifierCounter) {
      $this->settingPhysicalIdentifierCounter = new QubitSetting;
      $this->settingPhysicalIdentifierCounter->name = $settingPhysicalIdentifierCounterName;
      $this->settingPhysicalIdentifierCounter->scope = $this->resource->id;
    }

    $settingStaticName = $this->resource->id . '_staticPhysicalStorage' ;

    $this->settingStaticPhysicalStorage = QubitSetting::getByName($settingStaticName);
    if (null === $this->settingStaticPhysicalStorage)
    {
      $this->settingStaticPhysicalStorage = new QubitSetting;
      $this->settingStaticPhysicalStorage->name = $settingStaticName;
      $this->settingStaticPhysicalStorage->scope = $this->resource->id;
    }

    $settingMobileName = $this->resource->id . '_mobilePhysicalStorage';

    $this->settingMobilePhysicalStorage = QubitSetting::getByName($settingMobileName);
    if (null === $this->settingMobilePhysicalStorage)
    {
      $this->settingMobilePhysicalStorage = new QubitSetting;
      $this->settingMobilePhysicalStorage->name = $settingMobileName;
      $this->settingMobilePhysicalStorage->scope = $this->resource->id;
    }
  }

  protected function addField($name)
  {
    switch ($name)
    {
      case 'physicalIdentifierMaskEnabled':
        $default = 1;
        if (null !== $this->settingPhysicalIdentifierMaskEnabled)
        {
          $default = $this->settingPhysicalIdentifierMaskEnabled->getValue(array('sourceCulture' => true));
        }

        $this->form->setDefault($name, $default);
        $this->form->setValidator($name, new sfValidatorInteger(array('required' => false)));
        $this->form->setWidget($name, new sfWidgetFormSelectRadio(array('choices' => array(1 => 'yes', 0 => 'no')), array('class' => 'radio')));

        break;

    case 'physicalIdentifierMask':
        $this->form->setDefault($name, (isset($this->settingPhysicalIdentifierMask)) ? $this->settingPhysicalIdentifierMask->getValue(array('sourceCulture' => true)): null);
        $this->form->setValidator($name, new sfValidatorString(array('required' => true)));
        $this->form->setWidget($name, new sfWidgetFormInput);

        break;

      case 'physicalIdentifierCounter':
        $this->form->setDefault($name, (isset($this->settingPhysicalIdentifierCounter)) ? $this->settingPhysicalIdentifierCounter->getValue(array('sourceCulture' => true)) : 1);
        $this->form->setValidator($name, new sfValidatorString(array('required' => true)));
        $this->form->setWidget($name, new sfWidgetFormInput);

        break;

      case 'staticPhysicalStorage':
        $value = unserialize($this->settingStaticPhysicalStorage->getValue());
        if (false !== $value)
        {
          foreach ($value as $key => $item)
          {
            if (null === QubitTerm::getById($item))
            {
              $this->unknownValueDetected = true;
              unset($value[$key]);
            }
          }

          $this->form->setDefault('staticPhysicalStorage', $value);
        }

        $this->form->setValidator('staticPhysicalStorage', new sfValidatorPass);

        $choices = array();
        foreach (QubitTerm::getPhysicalObjectLocationTypes() as $item)
        {
          $choices[$item->id] = $item;
        }

        $size = count($choices);
        if ($size === 0) {
          $size = 4;
        }

        $this->form->setWidget('staticPhysicalStorage', new sfWidgetFormSelect(array('choices' => $choices, 'multiple' => true), array('size' => $size)));

        break;

      case 'mobilePhysicalStorage':
        $value = unserialize($this->settingMobilePhysicalStorage->getValue());
        if (false !== $value)
        {
          foreach ($value as $key => $item)
          {
            if (null === QubitTerm::getById($item))
            {
              $this->unknownValueDetected = true;
              unset($value[$key]);
            }
          }

          $this->form->setDefault('mobilePhysicalStorage', $value);
        }

        $this->form->setValidator('mobilePhysicalStorage', new sfValidatorPass);

        $choices = array();
        foreach (QubitTerm::getPhysicalObjectContainerTypes() as $item)
        {
          $choices[$item->id] = $item;
        }

        $size = count($choices);
        if ($size === 0)
        {
          $size = 4;
        }

        $this->form->setWidget('mobilePhysicalStorage', new sfWidgetFormSelect(array('choices' => $choices, 'multiple' => true), array('size' => $size)));

        break;
    }
  }

  protected function processField($field)
  {
    switch ($field->getName())
    {
      case 'physicalIdentifierMaskEnabled':
        $settingPhysicalIdentifierMaskEnabled = $this->form->getValue('physicalIdentifierMaskEnabled');

        $this->settingPhysicalIdentifierMaskEnabled->value = $settingPhysicalIdentifierMaskEnabled;

      case 'physicalIdentifierMask':
        $settingPhysicalIdentifierMask = $this->form->getValue('physicalIdentifierMask');

        $this->settingPhysicalIdentifierMask->value = $settingPhysicalIdentifierMask;

        break;

      case 'physicalIdentifierCounter':
        $settingPhysicalIdentifierCounter = $this->form->getValue('physicalIdentifierCounter');
        if (ctype_digit($settingPhysicalIdentifierCounter) && $settingPhysicalIdentifierCounter > -1)
        {
          $this->settingPhysicalIdentifierCounter->value = $settingPhysicalIdentifierCounter;
        }

        break;

      case 'staticPhysicalStorage':
        $staticPhysicalStorage = $this->form->getValue('staticPhysicalStorage');
        if (empty($staticPhysicalStorage))
        {
          $staticPhysicalStorage = array();
        }

        $this->settingStaticPhysicalStorage->value = serialize($staticPhysicalStorage);

        break;

      case 'mobilePhysicalStorage':
        $mobilePhysicalStorage = $this->form->getValue('mobilePhysicalStorage');
        if (empty($mobilePhysicalStorage))
        {
          $mobilePhysicalStorage = array();
        }

        $this->settingMobilePhysicalStorage->value = serialize($mobilePhysicalStorage);

        break;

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

        if (null !== $this->settingPhysicalIdentifierMaskEnabled->value)
        {
          $this->settingPhysicalIdentifierMaskEnabled->save();
        }
        if (null !== $this->settingPhysicalIdentifierMask->value)
        {
          $this->settingPhysicalIdentifierMask->save();
        }
        if (null !== $this->settingPhysicalIdentifierCounter->value)
        {
          $this->settingPhysicalIdentifierCounter->save();
        }
        if (null !== $this->settingStaticPhysicalStorage->value)
        {
          $this->settingStaticPhysicalStorage->save();
        }
        if (null !== $this->settingMobilePhysicalStorage->value)
        {
          $this->settingMobilePhysicalStorage->save();
        }

        QubitCache::getInstance()->removePattern('settings:i18n:*');

        $notice = sfContext::getInstance()->i18n->__('Physical settings saved.');
        $this->getUser()->setFlash('notice', $notice);

        $this->redirect(array($this->resource, 'module' => 'repository'));
      }
    }
  }
}
