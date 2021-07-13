<?php decorate_with('layout_1col') ?>

<?php slot('title') ?>
  <h1><?php echo __('Loan list - report criteria') ?></h1>
  <h2><?php echo render_title($resource) ?></h2>
<?php end_slot() ?>

<?php slot('before-content') ?>
  <?php echo $form->renderGlobalErrors() ?>
  <?php echo $form->renderFormTag(url_for(array($resource, 'module' => 'borrower', 'action' => 'loanList')), array('class' => 'form-inline')) ?>
<?php end_slot() ?>

<section id="content">
    <fieldset class="collapsible" id="dateRange">
        <legend><?php echo __('Date interval') ?></legend>
        <div class="row">
            <div class="span5">
                <?php echo $form->beginDate
                      ->help(__('Date where the temporal range begins'))
                      ->label(__('Begin date'))
                      ->renderRow(array('class' => 'date-widget', 'icon' => image_path('calendar.png'), 'placeholder'=> 'AAAA-MM-DD')) ?>
            </div>
            <div class="span5">
                <?php echo $form->endDate
                      ->help(__('Date where the temporal range ends'))
                      ->label(__('End date'))
                      ->renderRow(array('class' => 'date-widget', 'icon' => image_path('calendar.png'), 'placeholder'=> 'AAAA-MM-DD' )) ?>
            </div>
        </div>
        <div class="row">
            <div class="span11">
                <?php echo render_field($form->compareWith->label(__('Compare dates with')), $resource) ?>
            </div>
        </div>
    </fieldset>
    <fieldset class="single">
        <div class="fieldset-wrapper">
            <?php echo $form->loanStatus
                    ->help(__('Actual status of the loan'))
                    ->renderRow() ?>
        </div>
    </fieldset>
    <fieldset class="single">
        <div class="fieldset-wrapper">
            <?php echo $form->repository
                    ->help(__('Repository'))
                    ->renderRow() ?>
        </div>
    </fieldset>
    <fieldset class="single">

      <div class="fieldset-wrapper">

        <?php echo render_field($form->sortBy->label(__('Sort by')), $resource) ?>

      </div>

    </fieldset>
</section>
<?php slot('after-content') ?>
  <section class="actions">
    <ul class="clearfix links">
      <li><input class="form-submit c-btn c-btn-submit" type="submit" value="<?php echo __('Continue') ?>"/></li>
      <li><?php echo link_to(__('Cancel'), array($resource, 'module' => 'borrower'), array('class' => 'c-btn')) ?></li>
    </ul>
  </section>
  </form>
<?php end_slot() ?>
