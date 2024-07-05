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

abstract class arElasticSearchModelBase
{
  protected
    $timer = null,
    $count = 0;

  protected static
    $conn,
    $termParentList,
    $allowedLanguages,
    $bulkSerializeCache = [],
    $logTimerLast = 0,
    $logTimerStart = 0;

  protected static function bulkSerializeGetUncachedIds($objectIds)
  {
    $class = get_called_class();

    if (!array_key_exists($class, self::$bulkSerializeCache))
    {
      self::$bulkSerializeCache[$class] = [];
    }

    return array_diff($objectIds, array_keys(self::$bulkSerializeCache[$class]));
  }

  protected static function bulkSerializeGetCache($objectIds)
  {
    self::log('Obteniendo cache de serialización');
    $class = get_called_class();

    if (!array_key_exists($class, self::$bulkSerializeCache))
    {
      self::$bulkSerializeCache[$class] = [];
    }

    $cache = [];

    foreach ($objectIds as $objectId)
    {
      $cache[$objectId] = self::$bulkSerializeCache[$class][$objectId];
    }

    return $cache;
  }

  protected static function bulkSerializePopulateCache($serials)
  {
    $class = get_called_class();

    if (!array_key_exists($class, self::$bulkSerializeCache))
    {
      self::$bulkSerializeCache[$class] = [];
    }

    $count = count(self::$bulkSerializeCache[$class]);

    self::log('Populando cache de serialización con ' . count($serials) . ' elementos (hay ' . $count . ' elementos ahora)');
    self::$bulkSerializeCache[$class] = self::$bulkSerializeCache[$class] + $serials;
  }

  public function __construct()
  {
    if (!isset(self::$conn))
    {
      self::$conn = Propel::getConnection();
    }

    $this->search = QubitSearch::getInstance();

    $this->log(" - Loading " . get_class($this) . "...");
  }

  public function getCount()
  {
    return $this->count;
  }

  public function setTimer($timer)
  {
    $this->timer = $timer;
  }

  protected static function log($message)
  {
    if (in_array(php_sapi_name(), ['cgi-fcgi', 'cli-server', 'fpm-fcgi'], true)) return;
    if (!empty($this))
    {
      return $this->instanceLog($message);
    }

    if (empty(self::$logTimerStart))
    {
      self::$logTimerStart = microtime(true);
      self::$logTimerLast = self::$logTimerStart;
    }

    $now = microtime(true);
    $diff = $now - self::$logTimerLast;

    self::$logTimerLast = $now;
    echo '[' . number_format($diff, 2) . ' / ' . number_format($now - self::$logTimerStart, 2) . ']' . "\t\t" . get_called_class() . "\t\t\t" . $message . "\n";
  }

  protected function logEntry($title, $count)
  {
    $this->log(sprintf('    [%s] %s inserted (%ss) (%s/%s)',
      str_replace('arElasticSearch', '', get_class($this)),
      $title,
      $this->timer->elapsed(),
      $count,
      $this->getCount()));
  }

  public static function bulkSerializeI18nsSql($ids, array $classes, $options = array())
  {
    if (1 > count($classes))
    {
      throw new sfException('At least one class name must be passed.');
    }

   if (!isset(self::$conn))
   {
     self::$conn = Propel::getConnection();
   }

   // Build an array of i18n languages
   $allowedLanguages = array();
   foreach (QubitSetting::getByScope('i18n_languages') as $setting)
   {
     $allowedLanguages[] = $setting->getValue(array('sourceCulture' => true));
   }

   // Properties
   $i18ns = [];

   $i = 0;
   $j = 0;

   // Tableize class name
   foreach ($classes as &$class)
   {
     $class = str_replace('Qubit', '', $class);
     $class = sfInflector::tableize($class);
     $class .= '_i18n';

     // Build SQL query per table. I tried with joins but for some reason the
     // culture value appears empty although it works in the command line
     $sql  = sprintf('SELECT * FROM %s WHERE id IN (' . implode(',', $ids) . ') ORDER BY culture ASC', $class);
     $stmt = self::$conn->prepare($sql);
     $stmt->execute();

     foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $item)
     {
       // Any i18n record within a culture previously not configured will
       // be ignored since the search engine will only accept known languages
       if (!in_array($item['culture'], $allowedLanguages))
       {
         continue;
       }

       // Collect cultures added
       $i18ns[$item['id']]['languages'][] = $item['culture'];

       foreach ($item as $key => $value)
       {
         // Pass if the column is unneeded or null, or if it's not set in options fields
         if (
           in_array($key, array('id', 'culture')) || is_null($value)
           || (isset($options['fields']) && !in_array($key, $options['fields']))
         )
          {
            continue;
          }

          $camelized = lcfirst(sfInflector::camelize($key));
          $i18ns[$item['id']][$item['culture']][$camelized] = $value;
       }

       if ($j >= 1000)
       {
         self::log($i);
         $j = 0;
       }

       $i++;
       $j++;
      }
    }

   foreach ($ids as $id)
   {
     if (empty($i18ns[$id]))
     {
       $i18ns[$id] = ['languages' => []];
     }
     else
     {
       $i18ns[$id]['languages'] = array_unique($i18ns[$id]['languages']);
     }
   }

   return $i18ns;
  }

  public static function serializeI18ns($id, array $classes, $options = array())
  {
    if (empty($classes))
    {
      throw new sfException('At least one class name must be passed.');
    }

    // Build an array of i18n languages
    $allowedLanguages = array();
    foreach (QubitSetting::getByScope('i18n_languages') as $setting)
    {
      $allowedLanguages[] = $setting->getValue(array('sourceCulture' => true));
    }

    // Properties
    $i18ns = array('languages' => array());

    // Allow merging i18n fields, used for partial foreign types
    // when different object fields are included in the same object
    if (isset($options['merge']))
    {
      $i18ns = $options['merge'];
    }

    foreach ($classes as $class)
    {
      // Build SQL query per table. Tried with joins but for some reason the
      // culture value appears empty. The statement can't be reused as it's
      // not possible to bind and use a variable for the table name.
      $rows = QubitPdo::fetchAll(
        sprintf('SELECT * FROM %s WHERE id = ?', ($class.'I18n')::TABLE_NAME),
        array($id),
        array('fetchMode' => PDO::FETCH_ASSOC)
      );

      foreach ($rows as $row)
      {
        // Any i18n record within a culture previously not configured will
        // be ignored since the search engine will only accept known languages
        if (!in_array($row['culture'], $allowedLanguages))
        {
          continue;
        }

        // Collect cultures added
        $i18ns['languages'][] = $row['culture'];

        foreach ($row as $key => $value)
        {
          // Pass if the column is unneeded or null, or if it's not set in options fields
          if (in_array($key, array('id', 'culture')) || is_null($value)
            || (isset($options['fields']) && !in_array($key, $options['fields'])))
          {
            continue;
          }

          $camelized = lcfirst(sfInflector::camelize($key));
          $i18ns[$row['culture']][$camelized] = $value;
        }
      }
    }

    // Remove duplicated cultures
    $i18ns['languages'] = array_unique($i18ns['languages']);

    return $i18ns;
  }

  public static function update($object)
  {
    return true;
  }

  public static function getRelatedTerms($objectId, $taxonomyIds)
  {
    // We can't reuse this statement as there is no way to bind
    // arrays with unknown length to use them in an IN condition.
    $sql  = 'SELECT term.taxonomy_id, term.id
      FROM object_term_relation otr
      JOIN term ON otr.term_id = term.id
      WHERE otr.object_id = ?
      AND term.taxonomy_id IN ('.implode(',', $taxonomyIds).')';

    // Use FETCH_GROUP and FETCH_COLUMN combined to get
    // an array of term ids grouped by taxonomy.
    return QubitPdo::fetchAll(
      $sql,
      array($objectId),
      array('fetchMode' => PDO::FETCH_GROUP|PDO::FETCH_COLUMN)
    );
  }

  public static function extendRelatedTerms($termIds)
  {
    if (empty($termIds))
    {
      return array();
    }

    // Try to get term parent list from sfConfig, added in
    // the populate process when it includes terms and/or IOs.
    if (!isset(self::$termParentList))
    {
      self::$termParentList = sfConfig::get('term_parent_list', null);
    }

    // If the term parent list is populated, recursively extend the terms
    if (isset(self::$termParentList))
    {
      $relatedTerms = array();

      // Iterate over each directly related term, adding all ancestors of each
      foreach($termIds as $id)
      {
        $relatedTerms = array_merge(
          $relatedTerms,
          self::recursivelyGetParentTerms($id)
        );
      }

      return array_unique($relatedTerms);
    }

    // Otherwise, get the extended terms from the database.
    // We can't reuse this statement as there is no way to bind
    // arrays with unknown length to use them in an IN condition.
    $sql = 'WITH RECURSIVE cte AS
    	(
    	  SELECT term1.id, term1.parent_id
        FROM term term1 WHERE term1.id IN ('.implode(',', $termIds).')
    	  UNION ALL
    	  SELECT term2.id, term2.parent_id
        FROM term term2 JOIN cte ON cte.parent_id=term2.id
        WHERE term2.id != ?
    	)
    	SELECT DISTINCT id FROM cte';

    return QubitPdo::fetchAll(
      $sql,
      array(QubitTerm::ROOT_ID),
      array('fetchMode' => PDO::FETCH_COLUMN)
    );
  }

  /**
   * Recursively find all ancestors (except the root) for a term.
   *
   * @param array $id  The term id to find the ancestors for.
   * @return array  Ids of the ancestors and self.
   */
  private static function recursivelyGetParentTerms($id)
  {
    if (!isset(self::$termParentList) || null === $parent = self::$termParentList[$id])
    {
      return array($id);
    }

    return array_merge(array($id), self::recursivelyGetParentTerms($parent));
  }
}
