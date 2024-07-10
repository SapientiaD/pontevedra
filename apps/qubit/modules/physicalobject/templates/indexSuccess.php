<?php decorate_with('layout_3col.php') ?>

<?php slot('sidebar') ?>
  <div class="sidebar-lowering-sort">
    <?php echo get_component('physicalobject', 'treeView') ?>
  </div>
<?php end_slot() ?>

<?php slot('title') ?>
  <div class="multiline-header">
    <?php echo link_to(image_tag('printer-icon.png', array('alt' => __('Print'))), array($resource, 'module' => 'physicalobject', 'action' => 'boxList'), array('id' => 'print-button', 'title' => __('Print'))) ?>
    <h1><?php echo render_title($resource) ?></h1>
    <span class="sub"><?php echo __('View %1%', array('%1%' => sfConfig::get('app_ui_label_physicalobject'))) ?></span>
  </div>
<?php end_slot() ?>

<?php slot('before-content') ?>
  <?php echo get_component('default', 'translationLinks', array('resource' => $resource)) ?>
<?php end_slot() ?>

<?php echo render_show(__('Type'), render_value($resource->type)) ?>

<?php echo render_show(__('Reference code'), render_value($resource->referenceCode)) ?>

<?php echo render_show(__('Identifier'), render_value($resource->physicalIdentifier)) ?>

<?php echo render_show(__('Location'), render_value($resource->getLocation(array('cultureFallback' => true)))) ?>

<?php echo render_show(__('Physical Size'), render_value($resource->getPhysicalSize(array('cultureFallback' => true)))) ?>

<?php echo render_show(__('Description'), render_value($resource->getDescription(array('cultureFallback' => true)))) ?>

<?php echo render_show(__('Physical preservation status'), render_value($resource->getPhysicalPreservationStatus(array('cultureFallback' => true)))) ?>

<?php echo render_show(__('Digital preservation status'), render_value($resource->getDigitalPreservationStatus(array('cultureFallback' => true)))) ?>

<?php echo render_show(__('Digital status'), render_value($resource->getDigitalStatus(array('cultureFallback' => true)))) ?>

<?php slot('after-content') ?>
<section class="actions">
  <ul>
   <li><?php echo link_to(__('Add child'), array('module' => 'physicalobject', 'action' => 'add', 'parent' => $resource->id), array('class' => 'c-btn')) ?></li>
    <li><?php echo link_to(__('Edit'), array($resource, 'module' => 'physicalobject', 'action' => 'edit'), array('class' => 'c-btn')) ?></li>
    <li><?php echo link_to(__('Loan'), array('module' => 'loan', 'action' => 'add', 'po' => url_for(array($resource, 'module' => 'physicalobject'))), array('class' => 'c-btn')) ?></li>
    <li><?php echo link_to(__('Delete'), array($resource, 'module' => 'physicalobject', 'action' => 'delete', 'next' => $sf_request->getReferer()), array('class' => 'c-btn c-btn-delete')) ?></li>
    <li><?php echo link_to(__('Duplicate'), array('module' => 'physicalobject', 'action' => 'copy', 'source' => $resource->id), array('class' => 'c-btn')) ?></li>
  </ul>
</section>

<div class="field">
  <h3><?php echo __('Related resources') ?></h3>
  <div>
    <ul>
      <?php foreach ($itemRelations as $item): ?>
        <?php $hit = QubitSearch::getInstance()->index->getType('QubitInformationObject')->getDocument($item->id); ?>
        <?php echo get_partial('search/searchResult', array('hit' => $hit, 'culture' => $selectedCulture)) ?>
      <?php endforeach; ?>
    </ul>
  </div>
</div>

<div class="field">
  <h3><?php echo __('Related accessions') ?></h3>
  <div>
    <ul>
      <?php foreach (QubitRelation::getRelatedObjectsBySubjectId('QubitAccession', $resource->id, array('typeId' => QubitTerm::HAS_PHYSICAL_OBJECT_ID)) as $item) : ?>
        <li><?php echo link_to(render_title($item), array($item, 'module' => 'accession')) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
</div>

<?php end_slot() ?>
