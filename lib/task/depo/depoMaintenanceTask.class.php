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
 * arElasticSearchPlugin main class
 *
 * @package     AccesstoMemory
 * @subpackage  search
 */
class depoMaintenanceTask extends sfBaseTask
{
  protected function configure()
  {
    $this->addArguments(array(
      new sfCommandArgument('mantenimiento', sfCommandArgument::REQUIRED, 'Define si la aplicación está en mantenimiento')
    ));
    
    $this->addOptions(array(
      new sfCommandOption('application', null, sfCommandOption::PARAMETER_OPTIONAL, 'The application name', 'qubit'),
      new sfCommandOption('env', null, sfCommandOption::PARAMETER_REQUIRED, 'The environment', 'cli'),
      new sfCommandOption('verbose', 'v', sfCommandOption::PARAMETER_NONE, 'If passed, progress is displayed for each object indexed')));

    $this->namespace = 'depo';
    $this->name = 'maintenance';

    $this->briefDescription = 'Puts the application into maintenance mode';

  }

  public function execute($arguments = array(), $options = array())
  {
    sfContext::createInstance($this->configuration);
    
    $value = (bool)$arguments['mantenimiento'];

    $setting = QubitSetting::getByName('maintenance');
    if (!$setting) {
      $setting = QubitSetting::createNewSetting('maintenance', $value);
      $setting->save();
    } else {
      $setting->setValue($value);
      $setting->save();
    }
    
    if ($value) {
      $this->logSection('depo-maintenance', 'La aplicación está ahora en mantenimiento');
    } else {
      $this->logSection('depo-maintenance', 'La aplicación ya no está en mantenimiento');
    }
    
  }
}
