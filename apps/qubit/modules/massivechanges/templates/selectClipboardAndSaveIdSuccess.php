<?php decorate_with('layout_1col.php') ?>

<?php slot('title') ?>

<div class="alert alert-info">
  <?php echo __('Select clipboard ID and massive change ID.') ?>
</div>

<h1><?php echo __('Massive changes') ?></h1>

<?php end_slot() ?>

<?php slot('content') ?>

<?php echo $form->renderFormTag(url_for(array('module' => 'massivechanges', 'action' => 'selectClipboardAndSaveId'))) ?>

<div id="content">

  <fieldset class="collapsible">
    <div class="fieldset-wrapper">
      <?php echo $form->password->label(__('Clipboard ID'))->renderRow() ?>
      <?php echo $form->massiveChangeId->label(__('Massive change ID'))->renderRow() ?>
    </div>
</div>

<section class="actions">
  <ul>
    <li><input class="c-btn c-btn-submit" type="submit" value="<?php echo __('Next') ?>" /></li>
  </ul>
</section>

</form>

<?php end_slot() ?>
