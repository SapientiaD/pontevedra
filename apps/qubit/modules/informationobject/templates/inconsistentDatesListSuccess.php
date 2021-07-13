<?php decorate_with('layout_1col') ?>
<?php use_helper('Date') ?>

<?php slot('title') ?>
  <h1 class="multiline">
    <?php echo image_tag('/images/icons-large/icon-archival.png') ?>
    <?php echo __('Showing %1% results', array('%1%' => count($inconsistencies))) ?>
    <span class="sub"><?php echo sfConfig::get('app_ui_label_informationobject') ?></span>
  </h1>
<?php end_slot() ?>

<p style="margin: 15px 0px; padding: 0px 15px;">Es posible que el listado sea incompleto, ya que no se comprueban los hijos de padres inconsistentes, debido a que serán inconsistentes también.</p>

<?php foreach ($inconsistencies as $inconsistency): ?>
  <div class="inconsistency-reason">
      <?php if ($inconsistency['type'] === InformationObjectInconsistentDatesListAction::PARENT_DATES_INCONSISTENCY): ?>
        <strong>Inconsistencia:</strong> <?php echo __($inconsistency['thisField']); ?> con el valor <?php echo __($inconsistency['thisValue']); ?>, teniendo un ancestro con una <?php echo __($inconsistency['parentField']); ?> con el valor <?php echo __($inconsistency['parentValue']); ?>
      <?php else: ?>
        <strong>Inconsistencia:</strong> <?php echo __($inconsistency['fieldName']); ?> con una representación textual de fecha con el valor <?php echo __($inconsistency['textValue']); ?>, diferente a la fecha para búsquedas <?php echo __($inconsistency['dateValue']); ?>
      <?php endif; ?>

  </div>
  <?php echo include_partial('search/searchResult', array('doc' => $inconsistency['doc'])); ?>
<?php endforeach; ?>

