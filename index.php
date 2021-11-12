<?php

require_once(dirname(__FILE__).'/config/ProjectConfiguration.class.php');

$configuration = ProjectConfiguration::getApplicationConfiguration('qubit', 'prod', false);

$maintenance = QubitSetting::getByName('maintenance');
if ($maintenance && $maintenance->getValue(['sourceCulture' => true])) {
  header('Location: /maintenance.php');
} else {
  sfContext::createInstance($configuration)->dispatch();
}
