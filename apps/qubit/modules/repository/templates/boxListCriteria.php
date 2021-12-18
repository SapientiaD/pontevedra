<?php decorate_with('layout_2col') ?>


<?php slot('title') ?>
  <h1><?php echo __('Reports') ?></h1>
  <h2><?php echo render_title($resource) ?></h2>
<?php end_slot() ?>

<?php slot('before-content') ?>
  <?php echo $form->renderGlobalErrors() ?>
  <?php echo $form->renderFormTag(url_for(array($resource, 'module' => 'repository', 'action' => 'boxList')), array('class' => 'form-inline')) ?>
<?php end_slot() ?>

<fieldset class="single">

  <div class="fieldset-wrapper">

    <?php echo render_field($form->sortBy
      ->label(__('Sort by')), $resource) ?>
    <div id="advanced-search-filters">
    <div class="filter range-filter">
        <p><?php echo __('Date range') ?></p>
        <div class="filter-row clearfix">
          <div class="range-input">
            <?php echo $form->dateStart
              ->label(__('Start'))
              ->renderRow() ?>
          </div>
          <div class="range-input">
            <?php echo $form->dateEnd
              ->label(__('End'))
              ->renderRow() ?>
          </div>
        </div>
    </div>
    </div>

  </div>

</fieldset>

<?php slot('after-content') ?>
  <section class="actions">
    <ul class="clearfix links">
      <li><input class="form-submit c-btn c-btn-submit" type="submit" value="<?php echo __('Continue') ?>"/></li>
      <li><?php echo link_to(__('Cancel'), array($resource, 'module' => 'informationobject'), array('class' => 'c-btn')) ?></li>
    </ul>
  </section>
  </form>
<?php end_slot() ?>
