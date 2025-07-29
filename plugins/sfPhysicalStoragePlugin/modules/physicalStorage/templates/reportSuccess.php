<?php use_helper('I18N', 'Date') ?>
<h1><?php echo __('Physical Storage Report') ?></h1>

<p><?php echo __('This report summarises basic statistics about the physical storage catalogue.  In a full implementation this view will present detailed counts and aggregated information as required by the tender specifications【989512024530743†L655-L663】.') ?></p>

<table>
  <thead>
    <tr>
      <th><?php echo __('Title') ?></th>
      <th><?php echo __('Count') ?></th>
    </tr>
  </thead>
  <tbody>
    <?php foreach ($report as $row): ?>
    <tr>
      <td><?php echo $row['title'] ?></td>
      <td><?php echo $row['count'] ?></td>
    </tr>
    <?php endforeach; ?>
  </tbody>
</table>