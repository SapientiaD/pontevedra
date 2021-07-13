<?php decorate_with('layout_1col.php') ?>

<?php slot('title') ?>
  <h1><?php echo __('Massive changes') ?></h1>
<?php end_slot() ?>

<?php slot('content') ?>

  <div class="tab-content">
    <table class="table table-borderd sticky-enable">

      <thead>
        <tr>
          <th style="width: 20%"><?php echo __('Created at') ?></th>
          <th style="width: 20%"><?php echo __('Clipboard ID') ?></th>
          <th style="width: 20%"><?php echo __('Number of descriptions') ?></th>
          <th style="width: 20%"><?php echo __('Delete clipboard') ?></th>
          <th style="width: 20%"><?php echo __('User') ?></th>
        </tr>
      </thead>

      <?php $clipboards = $pager->getResults() ?>

      <?php foreach ($clipboards as $clipboard) : ?>
        <tr>
          <td><?php echo $clipboard->getCreatedAt() ?></td>

          <td><?php echo $clipboard->getPassword() ?></td>

          <?php $criteria = new Criteria ?>

          <?php $criteria->add(QubitClipboardSaveItem::SAVE_ID, $clipboard->getId()) ?>

          <td><?php echo BasePeer::doCount($criteria)->fetchColumn() ?></td>

          <td>
            <a class="<?php echo $class ?>" href=" <?php echo url_for(array('module' => 'massivechanges', 'action' => 'deleteClipboardSave', 'clipboardSave' => $clipboard->getId())) ?>"><?php echo __('Delete') ?></a>
          </td>

          <?php $user = QubitUser::getById($clipboard->getUserId()) ?>

          <td><?php echo $user->username ?></td>

        </tr>
      <?php endforeach; ?>

    </table>

  </div>

  <?php echo get_partial('default/pager', array('pager' => $pager)) ?>

  <section class="actions">
    <ul>
      <li><?php echo link_to(__('Make massive change'), array('module' => 'massivechanges', 'action' => 'selectClipboard'), array('class' => 'c-btn c-btn-submit')) ?></li>
    </ul>
    <ul>
      <li><?php echo link_to(__('Make a massive multi field change'), array('module' => 'massivechanges', 'action' => 'selectClipboardAndFields'), array('class' => 'c-btn c-btn-submit')) ?></li>
    </ul>
    <ul>
      <li><?php echo link_to(__('Massive changes saved'), array('module' => 'massivechanges', 'action' => 'browseMassiveChangesSaved'), array('class' => 'c-btn c-btn-submit')) ?></li>
    </ul>
  </section>

<?php end_slot() ?>
