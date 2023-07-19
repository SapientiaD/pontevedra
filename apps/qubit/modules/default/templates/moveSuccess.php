<?php decorate_with('layout_1col') ?>

<?php slot('title') ?>
  <h1><?php echo __('Move %1%', array('%1%' => render_title($resource))) ?></h1>
<?php end_slot() ?>

<?php slot('before-content') ?>

  <div class="alert alert-info">
    <?php echo __('If a clipboard ID is selected. The descriptions and descendants that are on the clipboard will be moved to the selected destination. Otherwise, only the current description will be moved.') ?>
  </div>

  <div class="row">
    <div class="inline-search span6">
      <form action="<?php echo url_for(array($resource, 'module' => 'default', 'action' => 'move')) ?>">
        <div class="input-append">
          <?php if (isset($sf_request->query)): ?>
            <input type="text" name="query" value="<?php echo $sf_request->query ?>" />
            <a class="btn" href="<?php echo url_for(array($resource, 'module' => 'default', 'action' => 'move')) ?>">
              <i class="fa fa-times"></i>
            </a>
          <?php else: ?>
            <input type="text" name="query" placeholder="<?php echo __('Search title or identifier') ?>" />
          <?php endif; ?>
          <div class="btn-group">
            <button class="btn" type="submit">
              <i class="fa fa-search"></i>
            </button>
          </div>
        </div>
      </form>
    </div>
  </div>

  <section class="breadcrumb">
    <ul>
      <?php foreach ($parent->ancestors as $item): ?>
        <?php if (isset($item->parent)): ?>
          <li><?php echo link_to(render_title($item), array($resource, 'module' => 'default', 'action' => 'move', 'parent' => $item->slug)) ?></li>
        <?php endif; ?>
      <?php endforeach; ?>

      <?php if (isset($parent->parent)): ?>
        <li class="active"><span><?php echo render_title($parent) ?></span></li>
      <?php endif; ?>
    </ul>
  </section>

<?php end_slot() ?>

<?php slot('content') ?>

  <?php if (count($results)): ?>
    <table class="table table-bordered sticky-enabled">
      <thead>
        <tr>
          <th><?php echo __('Identifier') ?></th>
          <th><?php echo __('Title') ?></th>
        </tr>
      </thead><tbody>
        <?php foreach ($results as $item): ?>
          <tr>
            <td width="15%">
              <?php echo render_value_inline($item->identifier) ?>
            </td>
            <td width="85%">
              <?php echo link_to_if($resource->lft > $item->lft || $resource->rgt < $item->rgt, render_title($item), array($resource, 'module' => 'default', 'action' => 'move', 'parent' => $item->slug)) ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>

  <?php echo get_partial('default/pager', array('pager' => $pager)) ?>

<?php end_slot() ?>

<?php slot('after-content') ?>

  <?php echo $form->renderFormTag(url_for(array($resource, 'module' => 'default', 'action' => 'move'))) ?>

    <?php echo $form->renderHiddenFields() ?>

    <?php echo $form->password->label(__('Clipboard ID'))->renderRow() ?>

    <section class="actions">
      <ul>
        <li><input class="c-btn c-btn-submit" type="submit" value="<?php echo __('Move here') ?>" onclick="return confirmSubmit()"/></li>
        <li><?php echo link_to(__('Cancel'), array($resource, 'module' => 'informationobject'), array('class' => 'c-btn')) ?></li>
      </ul>
    </section>

  </form>

  <script>
  function confirmSubmit() {
    var clipboard = document.getElementById('password');
    var password = clipboard.value;
    if (password==""){
      var confirmed = window.confirm('Váise realizar un movemento único, desexa seguir?');
    } else {
      var confirmed = window.confirm('Váise realizar un movemento masivo, desexa seguir?');
    }
    if (confirmed) {
      return true;
    } else {
      return false;
    }
  }
  </script>

  <div class="tab-content">
  <table class="table table-borderd sticky-enable">

    <thead>
      <tr>
        <th style="width: 20%"><?php echo __('Executed at') ?></th>
        <th style="width: 20%"><?php echo __('Massive change ID') ?></th>
        <th style="width: 20%"><?php echo __('Clipboard ID') ?></th>
        <th style="width: 20%"><?php echo __('Parent ID') ?></th>
        <th style="width: 20%"><?php echo __('Delete massive changes saved') ?></th>
        <th style="width: 20%"><?php echo __('User') ?></th>
      </tr>
    </thead>

    <?php $massiveChangesSaved = $pagerMove->getResults() ?>

    <?php foreach ($massiveChangesSaved as $massiveChange) : ?>
      <tr>
        <td><?php echo $massiveChange->getExecutedAt() ?></td>

        <td><?php echo $massiveChange->getId() ?></td>

        <td><?php echo $massiveChange->getclipboardSavePassword() ?></td>

        <td><?php echo $massiveChange->getparentId() ?></td>

        <td>
          <a class="<?php echo $class ?>" href=" <?php echo url_for(array('module' => 'massivechanges', 'action' => 'deleteMassiveChangesSave', 'massiveChangesSave' => $massiveChange->getId())) ?>"><?php echo __('Delete') ?></a>
        </td>

        <?php $user = QubitUser::getById($massiveChange->getUserId()) ?>

        <td><?php echo $user->username ?></td>

      </tr>
    <?php endforeach; ?>

  </table>

  <?php echo get_partial('default/pagerMove', array('pagerMove' => $pagerMove)) ?>

</div>
<?php end_slot() ?>
