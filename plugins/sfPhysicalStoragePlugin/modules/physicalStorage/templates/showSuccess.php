<?php use_helper('I18N', 'Date') ?>
<h1><?php echo __('Physical Storage Details') ?></h1>

<table>
  <tbody>
    <tr>
      <th><?php echo __('ID') ?></th>
      <td><?php echo $physical_storage->getId() ?></td>
    </tr>
    <tr>
      <th><?php echo __('Title') ?></th>
      <td><?php echo $physical_storage->getTitle() ?></td>
    </tr>
    <tr>
      <th><?php echo __('Location') ?></th>
      <td><?php echo $physical_storage->getLocation() ?></td>
    </tr>
    <tr>
      <th><?php echo __('Physical Preservation Status') ?></th>
      <td><?php echo $physical_storage->getPhysicalPreservationStatus() ?></td>
    </tr>
    <!-- Additional fields can be added here -->
  </tbody>
</table>

<p>
  <?php echo link_to(__('Edit'), 'physicalStorage/edit?id='.$physical_storage->getId()) ?> |
  <?php echo link_to(__('Back to list'), 'physicalStorage/index') ?>
</p>