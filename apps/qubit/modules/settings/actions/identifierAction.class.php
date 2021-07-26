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

class SettingsIdentifierAction extends DefaultEditAction
{
  // Arrays not allowed in class constants
  public static
    $NAMES = array(
      'accession_mask_enabled',
      'accession_mask',
      'accession_counter',
      'identifier_mask_enabled',
      'identifier_mask',
      'identifier_counter',
      'institution_identifier_mask',
      'institution_identifier_counter',
      'loan_mask',
      'loan_counter',
      'borrower_identifier_mask',
      'borrower_identifier_counter',
      'separator_character',
      'inherit_code_informationobject',
      'inherit_code_dc_xml');

  protected function earlyExecute()
  {
    $this->i18n = sfContext::getInstance()->i18n;
  }

  protected function addField($name)
  {
    switch ($name)
    {
      case 'accession_mask':
        $accessionMask = QubitSetting::getByName('accession_mask');
        $this->form->setDefault($name, (isset($accessionMask)) ? $accessionMask->getValue(array('sourceCulture' => true)): null);
        $this->form->setValidator($name, new sfValidatorString(array('required' => true)));
        $this->form->setWidget($name, new sfWidgetFormInput);

        break;

      case 'accession_counter':
        $accessionCounter = QubitSetting::getByName('accession_counter');
        $this->form->setDefault($name, (isset($accessionCounter)) ? intval($accessionCounter->getValue(array('sourceCulture' => true))): 1);
        $this->form->setValidator($name, new sfValidatorString(array('required' => true)));
        $this->form->setWidget($name, new sfWidgetFormInput);

        break;

      case 'identifier_mask':
        $identifierMask = QubitSetting::getByName('identifier_mask');
        $this->form->setDefault($name, (isset($identifierMask)) ? $identifierMask->getValue(array('sourceCulture' => true)): null);
        $this->form->setValidator($name, new sfValidatorString(array('required' => true)));
        $this->form->setWidget($name, new sfWidgetFormInput());

        break;

      case 'identifier_counter':
        $identifierCounter = QubitSetting::getByName('identifier_counter');
        $this->form->setDefault($name, (isset($identifierCounter)) ? intval($identifierCounter->getValue(array('sourceCulrure' => true))): 1);
        $this->form->setValidator($name, new sfValidatorString(array('required' => true)));
        $this->form->setWidget($name, new sfWidgetFormInput());

        break;

      case 'institution_identifier_mask':
        $institutionIdentifierMask = QubitSetting::getByName('institution_identifier_mask');
        $this->form->setDefault($name, (isset($institutionIdentifierMask)) ? $institutionIdentifierMask->getValue(array('sourceCulture' => true)): null);
        $this->form->setValidator($name, new sfValidatorString(array('required' => true)));
        $this->form->setWidget($name, new sfWidgetFormInput);

        break;

      case 'institution_identifier_counter':
        $institutionIdentifierCounter = QubitSetting::getByName('institution_identifier_counter');
        $this->form->setDefault($name, (isset($institutionIdentifierCounter)) ? intval($institutionIdentifierCounter->getValue(array('sourceCulture' => true))): 1);
        $this->form->setValidator($name, new sfValidatorString(array('required' => true)));
        $this->form->setWidget($name, new sfWidgetFormInput);

        break;

      case 'loan_mask':
        $loanMask = QubitSetting::getByName('loan_mask');
        $this->form->setDefault($name, (isset($loanMask)) ? $loanMask->getValue(array('sourceCulture' => true)): null);
        $this->form->setValidator($name, new sfValidatorString(array('required' => true)));
        $this->form->setWidget($name, new sfWidgetFormInput);

        break;

      case 'loan_counter':
        $loanCounter = QubitSetting::getByName('loan_counter');
        $this->form->setDefault($name, (isset($loanCounter)) ? intval($loanCounter->getValue(array('sourceCulture'=>true))): 1);
        $this->form->setValidator($name, new sfValidatorString(array('required' => true)));
        $this->form->setWidget($name, new sfWidgetFormInput);

        break;

      case 'borrower_identifier_mask':
        $borrowerMask = QubitSetting::getByName('borrower_identifier_mask');
        $this->form->setDefault($name, (isset($borrowerMask)) ? $borrowerMask->getValue(array('sourceCulture' => true)): null);
        $this->form->setValidator($name, new sfValidatorString(array('required' => true)));
        $this->form->setWidget($name, new sfWidgetFormInput);

        break;

      case 'borrower_identifier_counter':
        $borrowerCounter = QubitSetting::getByName('borrower_identifier_counter');
        $this->form->setDefault($name, (isset($borrowerCounter)) ? intval($borrowerCounter->getValue(array('sourceCulture' => true))): 1);
        $this->form->setValidator($name, new sfValidatorString(array('required' => true)));
        $this->form->setWidget($name, new sfWidgetFormInput);

        break;

      case 'separator_character':
        // Determine default value
        $default = (null !== $this->$name = QubitSetting::getByName($name))
          ? $this->$name->getValue(array('sourceCulture' => true))
          : '';

        // Set default, validator, and widget
        $this->form->setDefault($name, $default);
        $this->form->setValidator($name, new sfValidatorString(array('required' => true)));
        $this->form->setWidget($name, new sfWidgetFormInput);

        break;

      case 'accession_mask_enabled':
      case 'identifier_mask_enabled':
      case 'inherit_code_informationobject':
      case 'inherit_code_dc_xml':
        // Determine default value
        // (accession mask enabled setting doesn't get created in DB by default)
        $defaults = array('accession_mask_enabled' => 1, 'inherit_code_dc_xml' => 0);

        $default = (null !== $this->$name = QubitSetting::getByName($name))
          ? $this->$name->getValue(array('sourceCulture' => true))
          : $defaults[$name];

        // Set default, validator, and widget
        $options = array($this->i18n->__('No'), $this->i18n->__('Yes'));
        $this->form->setDefault($name, $default);
        $this->form->setValidator($name, new sfValidatorString(array('required' => false)));
        $this->form->setWidget($name, new sfWidgetFormSelectRadio(array('choices' => $options), array('class' => 'radio')));

        break;
    }
  }

  protected function processField($field)
  {
    switch ($name = $field->getName())
    {
      case 'accession_mask_enabled':
      case 'accession_mask':
        if (null !== $accessionMask = $field->getValue('accession_mask'))
        {
          $this->$name = QubitSetting::getByName('accession_mask');

          // Force sourceCulture update to prevent discrepency in settings between cultures
          $this->$name->setValue($accessionMask, array('sourceCulture' => true));
          $this->$name->save();
        }

        break;

      case 'accession_counter':
        if (null !== $accessionCounter = $field->getValue('accession_counter'))
        {
          if (ctype_digit($accessionCounter) && $accessionCounter > -1)
          {
            $this->$name = QubitSetting::getByName('accession_counter');

            // Force sourceCulture update to prevent discrepency in settings between cultures
            $this->$name->setValue($accessionCounter, array('sourceCulture' => true));
            $this->$name->save();
          }
        }

        break;

      case 'identifier_mask_enabled':
      case 'identifier_mask':
        if (null !== $identifierMask = $field->getValue('identifier_mask'))
        {
          $this->$name = QubitSetting::getByName('identifier_mask');

          // Force sourceCulture update to prevent discrepency in settings between cultures
          $this->$name->setValue($identifierMask, array('sourceCulture' => true));
          $this->$name->save();
        }

        break;

      case 'identifier_counter':
        if (null !== $identifierCounter = $field->getValue('identifier_counter'))
        {
          if (ctype_digit($identifierCounter) && $identifierCounter > -1)
          {
            $this->$name = QubitSetting::getByName('identifier_counter');

            // Force sourceCulture update to prevent discrepency in settings between cultures
            $this->$name->setValue($identifierCounter, array('sourceCulture' => true));
            $this->$name->save();
          }
        }

      case 'institution_identifier_mask':
        if (null !== $institutuioIdentifierMask = $field->getValue('institution_identifier_mask'))
        {
          $this->$name = QubitSetting::getByName('institution_identifier_mask');

            // Force sourceCulture update to prevent discrepency in settings between cultures
          $this->$name->setValue($institutuioIdentifierMask, array('sourceCulture' => true));
          $this->$name->save();
        }

        break;

      case 'institution_identifier_counter':
        if (null !== $institutionIdentifierCounter = $field->getValue('institution_identifier_counter'))
        {
          if (ctype_digit($institutionIdentifierCounter) && $institutionIdentifierCounter > -1)
          {
            $this->$name = QubitSetting::getByName('institution_identifier_counter');

            // Force sourceCulture update to prevent discrepency in settings between cultures
            $this->$name->setValue($institutionIdentifierCounter, array('sourceCulture' => true));
            $this->$name->save();
          }
        }

        break;

      case 'loan_mask':
        if (null !== $loanMask = $field->getValue('loan_mask'))
        {
          $this->$name = QubitSetting::getByName('loan_mask');

            // Force sourceCulture update to prevent discrepency in settings between cultures
          $this->$name->setValue($loanMask, array('sourceCulture' => true));
          $this->$name->save();
        }

        break;

      case 'loan_counter':
        if (null !== $loanCounter = $field->getValue('laon_counter'))
        {
          if (ctype_digit($loanCounter) && $loanCounter > -1)
          {
            $this->$name = QubitSetting::getByName('loan_counter');

            // Force sourceCulture update to prevent discrepency in settings between cultures
            $this->$name->setValue($loanCounter, array('sourceCulture' => true));
            $this->$name->save();
          }
        }

        break;

      case 'borrower_identifier_mask':
        if (null !== $borrowerIdentifierMask = $field->getValue('borrower_identifier_mask'))
        {
          $this->$name = QubitSetting::getByName('borrower_identifier_mask');

            // Force sourceCulture update to prevent discrepency in settings between cultures
          $this->$name->setValue($borrowerIdentifierMask, array('sourceCulture' => true));
          $this->$name->save();
        }

        break;

      case 'borrower_identifier_counter':
        if (null !== $borrowerIdentifierCounter = $field->getValue('borrower_identifier_counter'))
        {
          if (ctype_digit($borrowerIdentifierCounter) && $borrowerIdentifierCounter > -1)
          {
            $this->$name = QubitSetting::getByName('borrower_identifier_counter');

            // Force sourceCulture update to prevent discrepency in settings between cultures
            $this->$name->setValue($borrowerIdentifierCounter, array('sourceCulture' => true));
            $this->$name->save();
          }
        }

        break;

      case 'separator_character':
      case 'inherit_code_informationobject':
      case 'inherit_code_dc_xml':
        if (null === $this->$name)
        {
          $this->$name = new QubitSetting;
          $this->$name->name = $name;
        }
        $this->$name->setValue($field->getValue(), array('sourceCulture' => true));
        $this->$name->save();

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

        QubitCache::getInstance()->removePattern('settings:i18n:*');

        $this->getUser()->setFlash('notice', $this->i18n->__('Identifier settings saved.'));

        $this->redirect(array('module' => 'settings', 'action' => 'identifier'));
      }
    }
  }
}
