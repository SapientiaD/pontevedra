<?php decorate_with('layout_1col.php') ?>

<?php slot('title') ?>
  <h1><?php echo __('This action is forbidden for this loan') ?></h1>
<?php end_slot() ?>

<?php slot('content') ?>


<div id="content">
    <h1><?php echo render_title($resource) ?></h1>
    <?php if ($resource->requestDate) { echo render_show(__('Request date'), render_value($resource->requestDate)); } ?>
    <?php if ($resource->exitDate) { echo render_show(__('Exit date'), render_value($resource->exitDate)); } ?>
    <?php if ($resource->returnDate) { echo render_show(__('Return date'), render_value($resource->returnDate)); } ?>

    <?php echo render_show(__('Status of the loan'), render_value($resource->getLoanStatus())) ?>

    <?php echo render_show(__('Type of the loan'), render_value($resource->getLoanType())) ?>

</div>

    <section class="actions">
      <ul>
        <li><?php echo link_to(__('Return'), array($resource, 'module' => 'loan'), array('class' => 'c-btn')) ?></li>
      </ul>
    </section>

<?php end_slot() ?>
