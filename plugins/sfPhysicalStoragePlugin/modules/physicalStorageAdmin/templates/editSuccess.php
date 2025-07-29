<?php use_helper('I18N', 'Date') ?>
<h1><?php echo __('Edit Physical Storage (Admin)') ?></h1>

<?php include_partial('form', array('form' => $form)) ?>

<p><?php echo link_to(__('Back to list'), 'physicalStorageAdmin/index') ?></p>