<?php decorate_with('layout_1col.php') ?>

<?php slot('title') ?>

<div class="alert alert-info">
  <?php echo __('Select action.') ?>
  <?php echo __('"Upgrade the field" updates the field and "Find and replace" searches the field for a string and replaces with the provided value.') ?>
</div>

<h1><?php echo __('Massive changes') ?></h1>

<?php end_slot() ?>

<?php slot('content') ?>

<?php echo $form->renderFormTag(url_for(array('module' => 'massivechanges', 'action' => 'selectOptionsMultipleFields'))) ?>

<?php echo $form->renderHiddenFields() ?>

<div id="content">


  <fieldset class="collapsible">

    <div class="fieldset-wrapper">

      <?php if (in_array('title', array_values($params->getRaw('selectedFields')))) : ?>
        <h2><?php echo __('Title') ?></h2>
        <?php echo $form->actionTitle ?>
      <?php endif; ?>

      <?php if (in_array('extentAndMedium', array_values($params->getRaw('selectedFields')))) : ?>
        <h2><?php echo __('Extent and medium') ?></h2>
        <?php echo $form->actionExtentAndMedium ?>
      <?php endif; ?>

      <?php if (in_array('scopeAndContent', array_values($params->getRaw('selectedFields')))) : ?>
        <h2><?php echo __('Scope and content') ?></h2>
        <?php echo $form->actionScopeAndContent ?>
      <?php endif; ?>
    </div>

  </fieldset>

</div>
<section class="actions">
  <ul>
    <li><input class="c-btn c-btn-submit" type="submit" value="<?php echo __('Next') ?>" /></li>
  </ul>
</section>

</form>

<?php end_slot() ?>
