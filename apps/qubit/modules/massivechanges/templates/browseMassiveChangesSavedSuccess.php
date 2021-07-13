<?php decorate_with('layout_1col.php') ?>

<?php slot('title') ?>
<h1><?php echo __('Massive changes saved') ?></h1>
<?php end_slot() ?>

<?php slot('content') ?>

<div class="tab-content">
  <table class="table table-borderd sticky-enable">

    <thead>
      <tr>
        <th style="width: 20%"><?php echo __('Executed at') ?></th>
        <th style="width: 20%"><?php echo __('Massive change ID') ?></th>
        <th style="width: 20%"><?php echo __('Clipboard ID') ?></th>
        <th style="width: 20%"><?php echo __('View') ?></th>
        <th style="width: 20%"><?php echo __('Delete massive changes saved') ?></th>
        <th style="width: 20%"><?php echo __('User') ?></th>
      </tr>
    </thead>

    <?php $massiveChangesSaved = $pager->getResults() ?>

    <?php foreach ($massiveChangesSaved as $massiveChange) : ?>
      <tr>
        <td><?php echo $massiveChange->getExecutedAt() ?></td>

        <td><?php echo $massiveChange->getId() ?></td>

        <td><?php echo $massiveChange->getclipboardSavePassword() ?></td>

        <td>
          <a class="<?php echo $class ?>" href=" <?php echo url_for(array('module' => 'massivechanges', 'action' => 'viewMassiveChangesSave', 'massiveChangesSave' => $massiveChange->getId())) ?>"><?php echo __('View') ?></a>
        </td>

        <td>
          <a class="<?php echo $class ?>" href=" <?php echo url_for(array('module' => 'massivechanges', 'action' => 'deleteMassiveChangesSave', 'massiveChangesSave' => $massiveChange->getId())) ?>"><?php echo __('Delete') ?></a>
        </td>

        <?php $user = QubitUser::getById($massiveChange->getUserId()) ?>

        <td><?php echo $user->username ?></td>

      </tr>
    <?php endforeach; ?>

  </table>

</div>

<?php echo get_partial('default/pager', array('pager' => $pager)) ?>

<section class="actions">
  <ul>
    <li><?php echo link_to(__('Make massive change'), array('module' => 'massivechanges', 'action' => 'selectClipboardAndSaveId'), array('class' => 'c-btn c-btn-submit')) ?></li>
  </ul>
</section>

<?php end_slot() ?>
