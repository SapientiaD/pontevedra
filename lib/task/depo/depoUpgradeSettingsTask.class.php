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

class depoUpgradeSettingsTask extends sfBaseTask
{
    


  protected function configure()
  {

    $this->addOptions(array(
      new sfCommandOption('application', null, sfCommandOption::PARAMETER_REQUIRED, 'The application name', 'qubit'),
      new sfCommandOption('env', null, sfCommandOption::PARAMETER_REQUIRED, 'The environment', 'cli'),
      new sfCommandOption('fix_id', null, sfCommandOption::PARAMETER_OPTIONAL, '')
    ));

    $this->namespace        = 'depo';
    $this->name             = 'upgrade-settings';
    $this->briefDescription = 'Upgrade settings for changes made in one fix';
    $this->detailedDescription = <<<EOF
Upgrade settings for changes made in one fix
EOF;
  }

  protected function execute($arguments = array(), $options = array())
  {

    sfContext::createInstance($this->configuration);

    if (empty($options['fix_id']))
    {
      throw new sfException('You must specify a valid fix_id');
    }

    switch ($options['fix_id']) {
        case 'issue-5868':
            $this->addSetting(RepositoryBrowserAction_hits_per_page, 9, 'gl');
            $this->logSection('upgrade-settings', 'Agregado setting RepositoryBrowserAction_hits_per_page = 9');
            break;

        default:
            break;
    }
    
    
  }

  protected function addSetting($name, $value, $culture)
  {
    if (0 < count(QubitSetting::getByName($name)))
    {
        $this->logSection('upgrade-settings', "QubitSetting with name = $name already exists");
    } else {
        $setting = new QubitSetting;

        $setting->name  = $name;
        $setting->value = $value;
        $setting->culture = $culture;

        $setting->save();
    }
  }
}
