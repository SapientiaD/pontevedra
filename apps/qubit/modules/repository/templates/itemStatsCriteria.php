<?php decorate_with('layout_1col') ?>

<?php slot('title') ?>
  <h1><?php echo __('Item stats - report criteria') ?></h1>
  <h2><?php echo render_title($resource) ?></h2>
<?php end_slot() ?>

<?php slot('before-content') ?>
  <?php echo $form->renderGlobalErrors() ?>
  <?php echo $form->renderFormTag(url_for(array($resource, 'module' => 'repository', 'action' => 'itemStats')), array('class' => 'form-inline')) ?>
<?php end_slot() ?>

<section id="content">
    
<fieldset class="single">
    <div class="fieldset-wrapper">
        <?php echo $form->levelOfDescription
                ->help(__('Select levels of description to include in report stats'))
                ->renderRow() ?>
    </div>
</fieldset>
</section>
  
<?php slot('after-content') ?>
  <section class="actions">
    <ul class="clearfix links">
      <li><input class="form-submit c-btn c-btn-submit" type="submit" value="<?php echo __('Continue') ?>"/></li>
      <li><?php echo link_to(__('Cancel'), array($resource, 'module' => 'repository'), array('class' => 'c-btn')) ?></li>
    </ul>
  </section>
  </form>
<?php end_slot() ?>