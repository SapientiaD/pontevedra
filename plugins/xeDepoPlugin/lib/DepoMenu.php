<?php

class DepoMenu extends QubitMenu
{
  /**
   * Display a menu hierarchy as a nested XHTML list.
   *
   * NOTE: This function is a hack that violates the rules of MVC code/template
   * separation; unfortunately, this was by far the cleanest method I could devise
   * for accurately representing a menu heirarchy as a nested XHTML list.
   *
   * @param QubitMenu $parent  parent menu object for hierarchy branch
   * @param int       $depth   current (relative) depth from top of tree (for styling)
   * @param array     $options optional parameters
   *
   * @return string an indented, nested XHTML list
   */
  public static function displayDepoHierarchyAsList($parent, $depth = 0, $options = array())
  {
    // Set current depth if not defined yet
    // We're using it to track the depth of the recursion
    if (!isset($options['current-depth']))
    {
      $options['current-depth'] = 0;
    }

    // An array of <li/> elements for the list
    $li = array();

    foreach ($parent->getChildren() as $child)
    {
      // Skip this menu and children if marked "hidden"
      if (
        isset($options['overrideVisibility'][$child->getName()])
        && !$options['overrideVisibility'][$child->getName()]
      )
      {
        continue;
      }

      // Determine if we need to keep going down the hierarchy
      $continueHierarchy = $options['current-depth'] < $depth && $child->hasChildren();

      // Declare some options for the link for this node
      $anchorPath = $child->getPath(array('getUrl' => true, 'resolveAlias' => true));
      $anchorLabel = ' '; //$child->getLabel(array('cultureFallback' => true));
      $anchorOptions = array();

      if ($continueHierarchy)
      {
        $anchorLabel .= ' <b class="caret"></b>';
        // $anchorOptions['class'] = 'dropdown-toggle';
        // $anchorOptions['data-toggle'] = 'dropdown';
      }

      // Construct the link
      $a = link_to($anchorLabel, $anchorPath, $anchorOptions);

      // An array of CSS classes for the li element
      $class = array();

      if ($child->isSelected() || $child->isDescendantSelected())
      {
        $class[] = 'active';
      }

      if ($continueHierarchy)
      {
        // Nested nodes
        $a .= self::displayDepoHierarchyAsList($child, $depth, array_merge($options, array('ulWrap' => true, 'ulClass' => 'dropdown-menu', 'current-depth' => ($depth + 1))));

        // We need this class for the <li> element
        $class[] = 'dropdown';
      }
      else
      {
        // Add .leaf to the <li> element of orphan nodes
        $class[] = 'leaf';
      }

      // Build string of classes for the class property of the <li> element
      $class = implode(' ', $class);

      if (0 < strlen($class))
      {
        $class = ' class="'.$class.'"';
      }

      // Add an #id to make style customizatino easier
      $id = isset($child->name) ? ' id="node_'.$child->name.'"' : '';
      $data_title = $child->getLabel(array('cultureFallback' => true));
      $li[] = '<li data-toggle="tooltip" data-original-title data-placement="bottom" title '.$class.$id.' data-title="'.$data_title.'">'.$a.'</li>';
    }

    if (isset($options['ulWrap']))
    {
      if (!empty($options['ulClass']))
      {
        return '<ul class="'.$options['ulClass'].'">'.implode($li).'</ul>';
      }

      return '<ul class="clearfix links">'.implode($li).'</ul>';
    }

    return implode($li);
  }
}
