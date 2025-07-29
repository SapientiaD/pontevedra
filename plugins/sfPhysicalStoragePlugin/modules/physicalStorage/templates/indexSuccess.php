<?php use_helper('I18N', 'Date') ?>
<h1><?php echo __('Physical Storage List') ?></h1>

<!-- Filter form -->
<form action="<?php echo url_for('physicalStorage/index') ?>" method="post">
  <?php echo $filterForm->renderHiddenFields() ?>
  <table>
    <tr>
      <td><?php echo $filterForm['title']->renderLabel() ?></td>
      <td><?php echo $filterForm['title']->render() ?></td>
      <td><?php echo $filterForm['storage_type_id']->renderLabel() ?></td>
      <td><?php echo $filterForm['storage_type_id']->render() ?></td>
    </tr>
    <tr>
      <td><?php echo $filterForm['physical_preservation_status']->renderLabel() ?></td>
      <td><?php echo $filterForm['physical_preservation_status']->render() ?></td>
      <td><?php echo $filterForm['location']->renderLabel() ?></td>
      <td><?php echo $filterForm['location']->render() ?></td>
    </tr>
    <tr>
      <td colspan="4"><input type="submit" value="<?php echo __('Filter') ?>" /></td>
    </tr>
  </table>
</form>

<!-- Link to create new record -->
<p><?php echo link_to(__('New Physical Storage'), 'physicalStorage/new') ?></p>

<!-- List of physical storage entries -->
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
        <?php echo link_to(__('Show'), 'physicalStorage/show?id='.$storage->getId()) ?> |
        <?php echo link_to(__('Edit'), 'physicalStorage/edit?id='.$storage->getId()) ?> |
        <?php echo link_to(__('Delete'), 'physicalStorage/delete?id='.$storage->getId(), array('method' => 'delete', 'confirm' => __('Are you sure?'))) ?>
      </td>
    </tr>
    <?php endforeach; ?>
  </tbody>
</table>