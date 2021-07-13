<?php decorate_with('layout_1col') ?>

<?php slot('title') ?>
  <h1><?php echo __('Browse highlights') ?></h1>
<?php end_slot() ?>

<?php slot('content') ?>
  <table class="table table-bordered sticky-enabled">
    <thead>
      <tr>
        <th>
          <?php echo __('Identifier') ?>
        </th>
        <th>
          <?php echo __('Title') ?>
        </th>
        <th>
          <?php echo __('Institution identifier') ?>
        </th>
      </tr>
    </thead><tbody>
      <?php foreach ($pager->getResults() as $item):
            $doc = $item->getData();
          ?>
        <tr>
          <td>
            <?php echo link_to($doc['referenceCode'], array('module' => 'informationobject', 'slug' => $doc['slug'])) ?>
          </td>
          <td>
            <?php echo render_title($doc['i18n'][$culture]['title']); ?>
          </td>
          <td>
            <?php echo render_title($doc['i18n'][$culture]['institutionResponsibleIdentifier']) ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php end_slot() ?>

<?php slot('after-content') ?>

  <?php echo get_partial('default/pager', array('pager' => $pager)) ?>

<?php end_slot() ?>
