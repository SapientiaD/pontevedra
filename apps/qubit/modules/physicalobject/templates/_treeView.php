<?php if (isset($resource)): ?>

  <?php if (isset($tabs) && $tabs): ?>
    <ul id="treeview-menu" class="nav nav-tabs">
      <li class="active">
        <a href="#treeview" data-toggle="#treeview">
          <?php echo __('Location') ?>
        </a>
      </li>
    </ul>
  <?php endif; ?>

  <div id="treeview" data-current-id="<?php echo $resource->id ?>" data-sortable="true">

    <div id="treeview-header">
      <p><?php echo render_title($resource->name) ?></p>
    </div>

    <?php if ($treeviewType == 'sidebar'): ?>

      <ul class="unstyled">

        <?php foreach ($ancestors as $ancestor): ?>
          <?php if (QubitPhysicalObject::ROOT_ID == $ancestor->id) continue; ?>
          <?php echo render_treeview_node(
            $ancestor,
            array('ancestor' => true, 'root' => QubitPhysicalObject::ROOT_ID == $ancestor->parentId),
            array('xhr-location' => url_for(array($ancestor, 'module' => 'physicalobject', 'action' => 'treeView')))
          ); ?>
        <?php endforeach; ?>

        <?php // Prev siblings (if there's no children)
        ?>
        <?php if (!isset($children)): ?>

          <?php // More button
          ?>
          <?php if ($hasPrevSiblings): ?>
            <?php echo render_treeview_node(
              null,
              array('more' => true),
              array(
                'xhr-location' => url_for(array($prevSiblings[0], 'module' => 'physicalobject', 'action' => 'treeView')),
                'numSiblingsLeft' => $siblingCountPrev
              )
            ); ?>
          <?php endif; ?>

          <?php // N prev items
          ?>
          <?php if (isset($prevSiblings)): ?>
            <?php foreach ($prevSiblings as $prev): ?>
              <?php echo render_treeview_node(
                $prev,
                array('expand' => 1 < $prev->rgt - $prev->lft),
                array('xhr-location' => url_for(array($prev, 'module' => 'physicalobject', 'action' => 'treeView')))
              ); ?>
            <?php endforeach; ?>
          <?php endif; ?>

        <?php endif; ?>

        <?php // Current
        ?>
        <?php echo render_treeview_node(
          $resource,
          array('ancestor' => $resource->hasChildren(), 'active' => true, 'root' => QubitPhysicalObject::ROOT_ID == $resource->parentId),
          array('xhr-location' => url_for(array($resource, 'module' => 'physicalobject', 'action' => 'treeView')))
        ); ?>

        <?php // Children
        ?>
        <?php if (isset($children)): ?>
          <?php foreach ($children as $child): ?>
            <?php echo render_treeview_node(
              $child,
              array('expand' => $child->hasChildren()),
              array('xhr-location' => url_for(array($child, 'module' => 'physicalobject', 'action' => 'treeView')))
            ); ?>
          <?php endforeach; ?>

          <?php // More button
          ?>
          <?php $last = isset($child) ? $child : $resource ?>
          <?php if ($hasNextSiblings) : ?>
            <?php echo render_treeview_node(
              null,
              array('more' => true),
              array(
                'xhr-location' => url_for(array($child, 'module' => 'physicalobject', 'action' => 'treeView')),
                'numSiblingsLeft' => $siblingCountNext
              )
            ); ?>
          <?php endif; ?>

          <?php // Or siblings
          ?>
        <?php elseif (isset($nextSiblings)): ?>

          <?php // N next items
          ?>
          <?php foreach ($nextSiblings as $next): ?>
            <?php echo render_treeview_node(
              $next,
              array('expand' => 1 < $next->rgt - $next->lft),
              array('xhr-location' => url_for(array($next, 'module' => 'physicalobject', 'action' => 'treeView')))
            ); ?>
          <?php endforeach; ?>

          <?php // More button
          ?>
          <?php $last = isset($next) ? $next : $resource ?>
          <?php if ($hasNextSiblings): ?>
            <?php echo render_treeview_node(
              null,
              array('more' => true),
              array(
                'xhr-location' => url_for(array($last, 'module' => 'physicalobject', 'action' => 'treeView')),
                'numSiblingsLeft' => $siblingCountNext
              )
            ); ?>
          <?php endif; ?>

        <?php endif; ?>

      </ul>

    <?php else: ?>

      <input type="button" id="fullwidth-treeview-reset-button" class="c-btn c-btn-submit" value="<?php echo __('Reset') ?>" />
      <input type="button" id="fullwidth-treeview-more-button" class="c-btn c-btn-submit" data-label="<?php echo __('%1% more') ?>" value="" />
      <span id="fullwidth-treeview-configuration" data-collection-url="<?php echo url_for(array($resource->getCollectionRoot(), 'module' => 'physicalobject')) ?>" data-collapse-enabled="<?php echo $collapsible ?>" data-opened-text="<?php echo sfConfig::get('app_ui_label_fullTreeviewCollapseOpenedButtonText') ?>" data-closed-text="<?php echo sfConfig::get('app_ui_label_fullTreeviewCollapseClosedButtonText') ?>" data-items-per-page="<?php echo $itemsPerPage ?>"></span>

    <?php endif; ?>
  </div>
<?php endif; ?>
