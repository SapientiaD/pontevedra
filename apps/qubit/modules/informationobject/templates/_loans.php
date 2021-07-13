<?php foreach ($loans as $item): ?>
  <div class="field">
    <h3>&nbsp;</h3>
    <div>
      <?php echo link_to(render_title($item), array($item, 'module' => 'loan')) . " : " . $item->getLoanStatus(); ?>
    </div>
  </div>
<?php endforeach; ?>
