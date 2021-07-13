<?php decorate_with('layout_1col.php') ?>

<?php slot('title'); ?>
<h1 class="multiline">
    <?php if ($resource->isPrintable()) : ?>
       <?php echo link_to(image_tag('printer-icon.png', array('alt' => __('Print'))), array($resource, 'module' => 'loan', 'action' => 'print'), array('id' => 'print-button', 'title' => __('Print'), 'target' => '_blank')) ?>
    <?php endif; ?>
    <?php echo render_title($resource) ?>
    <span class="sub"><?php echo __('View Loan record') ?></span>
</h1>
<?php end_slot(); ?>

<?php slot('before-content') ?>
    <?php if (isset($errorSchema)): ?>
    <div class="messages error">
        <ul>
            <?php foreach ($errorSchema as $error): ?>
            <li><?php echo $error; ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>
<?php end_slot() ?>

<?php if ($resource->requestDate) { echo render_show(__('Request date'), render_show_date($resource->requestDate)); } ?>
<?php if ($resource->exitDate) { echo render_show(__('Exit date'), render_show_date($resource->exitDate)); } ?>
<?php if ($resource->returnDate) { echo render_show(__('Return date'), render_show_date($resource->returnDate)); } ?>

<?php echo render_show(__('Status of the loan'), render_value($resource->getLoanStatus())) ?>

<?php echo render_show(__('Type of the loan'), render_value($resource->getLoanType())) ?>

<div class="section" id="borrowerArea">
    <?php echo link_to_if(QubitAcl::check($resource, 'update'), '<h2>'.__('Borrower body area').'</h2>', array($resource, 'module' => 'loan', 'action' => 'edit'), array('anchor' => 'borrowerArea', 'title' => __('Edit borrower body area'))) ?>

    <?php foreach (QubitRelation::getRelationsBySubjectId($resource->id, array('typeId' => QubitTerm::BORROWER_ID)) as $item): ?>

        <?php

        echo render_show(__('Related borrower'), link_to(render_borrower($item->object), array($item->object, 'module' => 'borrower'))) ?>

    <?php endforeach; ?>
</div> <!-- /.section#borrowerArea -->


<section id="notesArea">
    <?php foreach ($resource->getNotesByType(array('noteTypeId' => QubitTerm::GENERAL_NOTE_ID)) as $item): ?>
      <?php echo render_show(__('Public notes'), render_value($item->getContent(array('cultureFallback' => true)))) ?>
    <?php endforeach; ?>

    <?php foreach ($resource->getNotesByType(array('noteTypeId' => QubitTerm::LOAN_PRIVATE_NOTE_ID)) as $item): ?>
      <?php echo render_show(__('Private notes'), render_value($item->getContent(array('cultureFallback' => true)))) ?>
    <?php endforeach; ?>

    <?php foreach ($resource->getNotesByType(array('noteTypeId' => QubitTerm::LOAN_ADMIN_NOTE_ID)) as $item): ?>
      <?php echo render_show(__('Admin notes'), render_value($item->getContent(array('cultureFallback' => true)))) ?>
    <?php endforeach; ?>
</section> <!-- /section#notesArea -->



<div class="section" id="informationObjectArea">

  <h2><?php echo __('%1% area', array('%1%' => sfConfig::get('app_ui_label_informationobject'))) ?></h2>

  <?php if (isset($resource->repositoryId)) : ?>
  <div class="field">
      <?php
      $repository = QubitRepository::getById($resource->repositoryId);
      echo render_show(__('Repository'), link_to(render_title($repository), array($repository, 'module' => 'repository')));
      ?>
  </div>
  <?php endif; ?>
  <?php foreach (QubitRelation::getRelationsByObjectId($resource->id, array('typeId' => QubitTerm::LOAN_ID)) as $item): ?>

    <div class="field">
      <h3><?php echo sfConfig::get('app_ui_label_informationobject') ?></h3>
      <div>
        <?php
        echo link_to( render_value($item->subject->levelOfDescription) . " - ".
                        render_value($item->subject->identifier) ." ".
                        render_title($item->subject),
                      array($item->subject, 'module' => 'informationobject'))
        ?>
      </div>
    </div>

  <?php endforeach; ?>

</div>

<?php slot('after-content') ?>
<?php if (!(in_array($resource->statusTypeId, array(QubitTerm::LOAN_STATUS_ANNULLED, QubitTerm::LOAN_STATUS_CANCELLED, QubitTerm::LOAN_STATUS_REJECTED)))): ?>
  <section class="actions">
    <ul>

      <?php if (QubitAcl::check($resource, 'update') || (QubitAcl::check($resource, 'translate'))): ?>
        <li><?php echo link_to(__('Edit'), array($resource, 'module' => 'loan', 'action' => 'edit'), array('class' => 'c-btn')) ?></li>
      <?php endif; ?>

      <?php if ($resource->isPrintable()) : ?>
        <li><?php echo link_to(__('Print'), array($resource, 'module' => 'loan', 'action' => 'print'), array('id' => 'print-button', 'class' => 'c-btn', 'title' => __('Print'), 'target' => '_blank')) ?></li>
      <?php endif; ?>
      <?php if (QubitAcl::check($resource, 'cancel')): ?>
        <li><?php echo link_to(__('Cancel'), array($resource, 'module' => 'loan', 'action' => 'cancel'), array('class' => 'c-btn c-btn-delete')) ?></li>
      <?php endif; ?>

      <?php if (QubitAcl::check($resource, 'annul')): ?>
        <li><?php echo link_to(__('Annul'), array($resource, 'module' => 'loan', 'action' => 'annul'), array('class' => 'c-btn c-btn-delete')) ?></li>
      <?php endif; ?>

      <?php if (QubitAcl::check($resource, 'reject')): ?>
        <li><?php echo link_to(__('Reject'), array($resource, 'module' => 'loan', 'action' => 'reject'), array('class' => 'c-btn c-btn-delete')) ?></li>
      <?php endif; ?>

    </ul>
  </section>

  <section id="action-icons">
    <ul>
      <li>
        <a href="<?php echo url_for(array($resource, 'module' => 'loan', 'action' => 'print')) ?>" target="_blank">
          <i class="icon-print"></i>
          <?php echo __('Print') ?>
        </a>
      </li>
    </ul>
  </section>

<?php endif; ?>
<?php end_slot(); ?>
