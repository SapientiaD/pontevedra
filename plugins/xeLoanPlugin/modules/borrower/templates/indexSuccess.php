<?php decorate_with('layout_1col.php') ?>

<?php slot('title') ?>
  <h1 class="multiline">
    <?php echo __('View borrower') ?>
    <span class="sub"><?php echo render_title($resource) ?></span>
  </h1>
<?php end_slot() ?>

<?php slot('before-content') ?>
  <?php if (isset($errorSchema)): ?>
    <div class="messages error">
      <ul>
        <?php foreach ($errorSchema as $error): ?>
          <li><?php echo $error ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>
<?php end_slot() ?>

<?php echo render_show(__('Authorized form of name'), render_value($resource->getAuthorizedFormOfName(array('cultureFallback' => true)))) ?>
<?php echo render_show(__('Borrower identification'), render_value($resource->institutionResponsibleIdentifier)) ?>
<div class="section" id="contactArea">

  <h2><?php echo __('Contact area') ?></h2>

  <?php foreach ($resource->contactInformations as $contactItem): ?>
    <?php echo get_partial('contactinformation/borrower', array('contactInformation' => $contactItem)) ?>
  <?php endforeach; ?>

</div> <!-- /.section#contactArea -->

<div class="section" id="loanArea">

  <h2><?php echo __('Loan area') ?></h2>

  <div class="field">

    <h3><?php echo __('Related Loan(s)') ?></h3>

    <div>
      <ul>
        <?php foreach (QubitRelation::getRelationsByObjectId($resource->id, array('typeId' => QubitTerm::BORROWER_ID)) as $item): ?>
          <li>
            <?php echo link_to_if(
                QubitAcl::check($item->subject, 'read'),
                render_title($item->subject), array($item->subject, 'module' => 'loan')) . " (" . $item->subject->getRepository() .") : " . $item->subject->getLoanStatus() ?>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>

  </div>

</div> <!-- /.section#loanArea -->

<?php slot('after-content') ?>
  <section class="actions">
    <ul>
      <?php if (QubitAcl::check($resource, 'update')): ?>
        <li><?php echo link_to(__('Edit'), array($resource, 'module' => 'borrower', 'action' => 'edit'), array('title' => __('Edit'), 'class' => 'c-btn')) ?></li>
      <?php endif; ?>
      <?php if (QubitAcl::check($resource, 'delete')): ?>
        <li><?php echo link_to(__('Delete'), array($resource, 'module' => 'borrower', 'action' => 'delete'), array('title' => __('Delete'), 'class' => 'c-btn c-btn-delete')) ?></li>
      <?php endif; ?>
      <?php if (QubitAcl::check($resource, 'create')): ?>
        <li><?php echo link_to(__('Add new'), array('module' => 'borrower', 'action' => 'add'), array('title' => __('Add new'), 'class' => 'c-btn')) ?></li>
      <?php endif; ?>
      <?php if (QubitAcl::check($resource, 'reports')): ?>
        <li><?php echo link_to(__('Report'), array($resource, 'module' => 'borrower', 'action' => 'loanList'), array('title' => __('Report'), 'class' => 'c-btn')) ?></li>
      <?php endif; ?>
    </ul>
  </section>
<?php end_slot() ?>
