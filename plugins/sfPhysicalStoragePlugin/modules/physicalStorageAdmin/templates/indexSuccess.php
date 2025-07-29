<?php use_helper('I18N', 'Date') ?>
<h1><?php echo __('Admin Physical Storage List') ?></h1>

<p><?php echo link_to(__('New Physical Storage'), 'physicalStorageAdmin/new') ?></p>

<table>
  <thead>
    <tr>
      <th><?php echo __('ID') ?></th>
      <th><?php echo __('Title') ?></th>
      <th><?php echo __('Location') ?></th>
      <th><?php echo __('Actions') ?></th>
    </tr>
  </thead>
  <tbody>
    <?php foreach ($physical_storages as $storage): ?>
    <tr>
      <td><?php echo $storage->getId() ?></td>
      <td><?php echo $storage->getTitle() ?></td>
      <td><?php echo $storage->getLocation() ?></td>
      <td>
        <?php echo link_to(__('Show'), 'physicalStorageAdmin/show?id='.$storage->getId()) ?> |
        <?php echo link_to(__('Edit'), 'physicalStorageAdmin/edit?id='.$storage->getId()) ?> |
        <?php echo link_to(__('Delete'), 'physicalStorageAdmin/delete?id='.$storage->getId(), array('method' => 'delete', 'confirm' => __('Are you sure?'))) ?>
      </td>
    </tr>
    <?php endforeach; ?>
  </tbody>
</table>