<?php use_helper('I18N', 'Date') ?>
<h1><?php echo __('Search Physical Storage') ?></h1>

<!-- Search form -->
<form action="<?php echo url_for('physicalStorage/search') ?>" method="post">
  <?php echo $searchForm->renderHiddenFields() ?>
  <?php echo $searchForm['query']->renderLabel() ?>
  <?php echo $searchForm['query']->render() ?>
  <input type="submit" value="<?php echo __('Search') ?>" />
</form>

<?php if (isset($results) && count($results)): ?>
  <h2><?php echo __('Results') ?></h2>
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
      <?php foreach ($results as $storage): ?>
      <tr>
        <td><?php echo $storage->getId() ?></td>
        <td><?php echo $storage->getTitle() ?></td>
        <td><?php echo $storage->getLocation() ?></td>
        <td><?php echo link_to(__('Show'), 'physicalStorage/show?id='.$storage->getId()) ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>