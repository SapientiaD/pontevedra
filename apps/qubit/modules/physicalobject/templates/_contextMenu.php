<section id="physical-objects">
  <h4><?php echo sfConfig::get('app_ui_label_physicalobject') ?></h4>

  <div class="content">
    <ul>

      <?php foreach ($physicalObjects as $item): ?>
        <?php $id = $item->id; $i = 1; ?>
        <?php if($i>1) : ?>
          <li class="divider"></li>
        <?php endif; ?>
        <li>

          <?php if (isset($item->type)): ?>
            <?php echo render_value($item->type) ?>:
          <?php endif; ?>

          <?php echo link_to_if(QubitAcl::check($resource, 'update'), render_title($item), array($item, 'module' => 'physicalobject')) ?>

          <?php if (isset($item->location) && $sf_user->isAuthenticated()): ?>
            - <?php echo render_value($item->getLocation(array('cultureFallback' => 'true'))) ?>
          <?php endif; ?>
        </li>
        <?php if ($item->parentId != QubitPhysicalObject::ROOT_ID): ?>
          <?php foreach ($physicalObjectsinfo as $parent): ?>
            <li>

            <?php if (isset($parent->type_name)): ?>
              <?php echo render_value($parent->type_name) ?>:
            <?php endif; ?>

            <?php echo link_to_if(QubitAcl::check($resource, 'update'), render_value($parent->name), array('module' => 'physicalobject', 'slug' => $parent->slug)) ?>

            <?php if (isset($parent->location) && $sf_user->isAuthenticated()): ?>
              - <?php echo render_value($parent->location) ?>
            <?php endif; ?>
          </li>
          <?php $i++; ?>
          <?php endforeach; ?>
        <?php endif; ?>
      <?php endforeach; ?>

    </ul>
  </div>
</section>
