<?php decorate_with('layout_1col.php') ?>

<?php slot('title') ?>

<div class="alert alert-info">
  <?php echo __('Change level of description.') ?>
  <?php echo __('The change affects all clipboard descriptions') ?>
  <?php echo __($params['password']) . "." ?>
</div>

<h1><?php echo __('Massive changes') ?></h1>
<h2><?php echo __('Change level of description') ?></h2>
<?php end_slot() ?>

<?php slot('content') ?>

<?php echo $form->renderFormTag(url_for(array('module' => 'massivechanges', 'action' => 'editLevelOfDescription'))) ?>

<?php echo $form->renderHiddenFields() ?>

<div id="content">

  <fieldset class="collapsible">

    <div class="fieldset-wrapper">
      <?php echo $form->levelOfDescription
        ->help(__('Record the level of this unit of description. (ISAD 3.1.4)'))
        ->label(__('Level of description') . ' <span class="form-required" title="' . __('This is a mandatory element.') . '">*</span>')
        ->renderRow() ?>
    </div>

  </fieldset>

</div>

<section class="actions">
  <ul>
    <li><input class="c-btn c-btn-submit" type="submit" value="<?php echo __('Process') ?>" /></li>
  </ul>
</section>

</form>

<?php end_slot() ?>
