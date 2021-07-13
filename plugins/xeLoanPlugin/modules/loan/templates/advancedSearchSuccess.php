<?php decorate_with('layout_3col') ?>

<?php slot('sidebar') ?>

  <section id="advanced-search-filters">

    <h4><?php echo __('Search filters') ?></h4>

    <div class="filter">
      <?php if (sfConfig::get('app_multi_repository')): ?>
        <?php echo $form->repository
          ->label(__('Repository'))
          ->renderRow() ?>
      <?php endif; ?>
    </div>

    <div class="filter">
      <?php echo $form->type
        ->label(__('Type of the loan'))
        ->renderRow() ?>
    </div>
    <div class="filter">
      <?php echo $form->status
        ->label(__('Loan status'))
        ->renderRow() ?>
    </div>

    <div class="filter range-filter">
        <p><?php echo __('Exit date') ?></p>
        <div class="filter-row clearfix">
          <div class="range-input">
            <?php echo $form->exitStart
              ->label(__('Start'))
              ->renderRow() ?>
          </div>
          <div class="range-input">
            <?php echo $form->exitEnd
              ->label(__('End'))
              ->renderRow() ?>
          </div>
        </div>
    </div>

    <div class="filter range-filter">
        <p><?php echo __('Return date') ?></p>
        <div class="filter-row clearfix">
          <div class="range-input">
            <?php echo $form->returnStart
              ->label(__('Start'))
              ->renderRow() ?>
          </div>
          <div class="range-input">
            <?php echo $form->returnEnd
              ->label(__('End'))
              ->renderRow() ?>
          </div>
        </div>
    </div>

    <div class="filter range-filter">
        <p><?php echo __('Expiration date') ?></p>
        <div class="filter-row clearfix">
          <div class="range-input">
            <?php echo $form->expirationStart
              ->label(__('Start'))
              ->renderRow() ?>
          </div>
          <div class="range-input">
            <?php echo $form->expirationEnd
              ->label(__('End'))
              ->renderRow() ?>
          </div>
        </div>
    </div>

    <div class="filter range-filter">
        <p><?php echo __('Request date') ?></p>
        <div class="filter-row clearfix">
          <div class="range-input">
            <?php echo $form->requestStart
              ->label(__('Start'))
              ->renderRow() ?>
          </div>
          <div class="range-input">
            <?php echo $form->requestEnd
              ->label(__('End'))
              ->renderRow() ?>
          </div>
        </div>
    </div>

  </section>

<?php end_slot() ?>

<?php slot('title') ?>
  <?php if ('print' == $sf_request->getParameter('media')): ?>
    <div id="preview-message">
      <?php echo __('Print preview') ?>
      <?php echo link_to('Close', array_diff($sf_request->getParameterHolder()->getAll(), array('media' => 'print'))) ?>
    </div>
  <?php endif; ?>
  <h1>
    <span class="search"><?php echo __('Advanced search') ?></span>
    <?php if (isset($pager)): ?>
      <?php $count = $pager->getNbResults(); ?>
      <span class="count"><?php echo __('%1% results', array('%1%' => $count)) ?></span>
      <?php $params = $sf_request->getGetParameters() ?>
      <?php if ($count <= 5000): ?>
        <span class="icon-print">
          <a href="<?php echo url_for(array('module' => 'loan', 'action' => 'advanced') + $params + array('printReport' => true)) ?>" target="_blank">
            <?php echo __('Print'); ?>
          </a>
        </span>
      <?php endif; ?>
    <?php endif; ?>
  </h1>

<?php end_slot() ?>

<?php slot('context-menu') ?>
  <section id="action-icons">
    <ul>
      <li>
        <a href="<?php echo url_for(array_merge($sf_request->getParameterHolder()->getAll(), array('printReport' => true))) ?>">
          <i class="icon-print"></i>
          <?php echo __('Print') ?>
        </a>
      </li>
    </ul>
  </section>
<?php end_slot() ?>

<?php echo get_partial('loan/searchFields', array('criterias' => $criterias)) ?>

<section class="actions">
  <input type="submit" class="c-btn c-btn-submit" value="<?php echo __('Search') ?>"/>
  <input type="reset" class="c-btn c-btn-delete" value="<?php echo __('Reset') ?>"/>
</section>

<?php if (isset($pager)): ?>

  <?php if ($pager->hasResults()): ?>
    <?php foreach ($pager->getResults() as $hit): ?>
      <?php $doc = $hit->getData() ?>
      <?php echo include_partial('loan/searchResult', array('doc' => $doc, 'pager' => $pager, 'culture' => $culture)) ?>
    <?php endforeach; ?>
  <?php else: ?>
    <section id="no-search-results">
      <i class="icon-search"></i>
      <p class="no-results-found"><?php echo __('No results found.') ?></p>
    </section>
  <?php endif; ?>

  <?php slot('after-content') ?>

    <?php echo get_partial('default/resultsPerPage',
      array(
        'options' => array(
          '10' => '10',
          '25' => '25',
          '50' => '50',
          '100' => '100',
          '500' => '500'))) ?>

    <?php echo get_partial('default/pager', array('pager' => $pager)) ?>

  <?php end_slot() ?>

<?php endif; ?>

<?php slot('pre') ?>
  <?php echo $form->renderFormTag(url_for(array('module' => 'loan', 'action' => 'advanced')), array('name' => 'form', 'method' => 'get')) ?>
    <?php echo $form->renderHiddenFields() ?>
<?php end_slot() ?>

<?php slot('post') ?>
  </form>
<?php end_slot() ?>
