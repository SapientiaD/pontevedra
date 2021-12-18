<?php decorate_with('layout_print.php') ?>
<div id="preview-message">
  <?php echo __('Print preview') ?>
  <?php echo link_to('Close', array($resource, 'module' => 'repository', 'action' => 'itemStats')) ?>
</div>
<h1 class="label"><?php echo render_title($resource) . " - " . __('Item stats'); ?></h1>

<table class="item-list">
  <thead>
    <tr>
      <th><?php echo __('Identifier') ?></th>
      <th><?php echo __('Information objects')?></th>      
      <th><?php echo __('Number of files') ?></th>
      <th><?php echo __('Number of items') ?></th>
    </tr>
  </thead><tbody>
  <?php foreach ($stats as $item): ?>
    <tr>
      <td><?php echo $item['identifier'] ?></td>
      <td><?php echo $item['title'] ?></td>
      <td><?php echo $item['file'] ?></td>
      <td><?php echo $item['item'] ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
