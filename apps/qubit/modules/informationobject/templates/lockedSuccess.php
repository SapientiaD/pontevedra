<?php decorate_with('layout_1col.php') ?>

<?php slot('title') ?>
  <h1><?php echo __('This action is forbidden. This archival description or some descendant is locked') ?></h1>
<?php end_slot() ?>

<?php slot('content') ?>


<div id="content">
    <div class="field">
      <h3><?php echo sfConfig::get('app_ui_label_informationobject') ?></h3>
      <div><?php
        echo link_to( render_value($resource->levelOfDescription) . " - ".
                        render_value($resource->identifier) ." ".
                        render_title($resource),
                      array($resource, 'module' => 'informationobject'))
        ?>
      </div>
    </div>
    <section id="loanArea">

      <h2><?php echo __('Active loans') ?></h2>

      <?php echo get_component('informationobject', 'loans', array('resource' => $resource)) ?>

    </section> <!-- /section#loanArea -->

</div>

    <section class="actions">
      <ul>
        <li><?php echo link_to(__('Return'), array($resource, 'module' => 'informationobject'), array('class' => 'c-btn')) ?></li>
      </ul>
    </section>

<?php end_slot() ?>
