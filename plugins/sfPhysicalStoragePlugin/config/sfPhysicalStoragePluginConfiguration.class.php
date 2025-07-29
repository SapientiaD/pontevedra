<?php

/**
 * sfPhysicalStoragePluginConfiguration
 *
 * Clase de configuración de plugin para el módulo de almacenamiento físico.
 * Se encarga de inicializar recursos como los esquemas de base de datos
 * cuando el plugin se carga. Extiende la configuración base de Symfony.
 */
class sfPhysicalStoragePluginConfiguration extends sfPluginConfiguration
{
  /** @var array Ruta donde se encuentran los scripts del plugin */
  protected static $taskPaths = array(
    'lib/task'
  );

  public function initialize()
  {
    // Cargar tasks personalizados en la CLI de Symfony
    $this->dispatcher->connect('command.filter_commands', array($this, 'filterCommands'));
  }

  /**
   * Añade las tareas del plugin a la lista de tareas disponibles
   *
   * @param sfEvent $event
   * @param array   $commands
   * @return array
   */
  public function filterCommands(sfEvent $event, array $commands)
  {
    foreach (self::$taskPaths as $path) {
      $dir = dirname(__FILE__).'/../'.$path;
      if (is_dir($dir)) {
        $finder = sfFinder::type('file')->name('*.class.php');
        foreach ($finder->in($dir) as $file) {
          require_once $file;
        }
      }
    }
    return $commands;
  }
}