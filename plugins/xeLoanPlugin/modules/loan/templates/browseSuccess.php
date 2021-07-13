<?php if (isset($pager) && $pager->getNbResults()) : ?>
  <?php decorate_with('layout_2col') ?>
<?php else : ?>
  <?php decorate_with('layout_1col') ?>
<?php endif; ?>

<?php use_helper('Date') ?>

<?php $params = $sf_request->getGetParameters() ?>

<?php slot('title') ?>
  <h1><?php echo __('Browse loan') ?> </h1>
<?php end_slot() ?>

<?php if (isset($pager) && $pager->getNbResults()) : ?>
  <?php slot('sidebar') ?>
  <section id="facets">

	<div class="visible-phone facets-header">
	  <a class="x-btn btn-wide">
		<i class="icon-filter"></i>
		<?php echo __('Filters') ?>
	  </a>
	</div>

	<div class="content">

	  <h3><?php echo sfConfig::get('app_ui_label_facetstitle') ?></h3>

	  <?php echo get_partial('search/aggregation', array(
		'id' => '#facet-repository',
		'label' => sfConfig::get('app_ui_label_repository'),
		'name' => 'repos',
		'aggs' => $aggs,
		'filters' => $search->filters
	  )) ?>

	  <?php echo get_partial('search/aggregation', array(
		'id' => '#facet-loanType',
		'label' => __('Type of the loan'),
		'name' => 'loantypes',
		'aggs' => $aggs,
		'filters' => $search->filters
	  )) ?>

	  <?php echo get_partial('search/aggregation', array(
		'id' => '#facet-loanStatus',
		'label' => __('Loan status'),
		'name' => 'loanstatus',
		'aggs' => $aggs,
		'filters' => $search->filters
	  )) ?>

	</div>

  </section>

  <?php end_slot() ?>
<?php endif; ?>

<?php slot('before-content') ?>

<section class="header-options">
  <div class="row">
    <div class="span6">
      <?php echo get_component('search', 'inlineSearch', array(
        'class' => 'inline-search-with-link',
        'label' => __('Search %1%', array('%1%' => strtolower(sfConfig::get('app_ui_label_loan'))))
      )) ?>
      <?php echo link_to(__('Advanced search'), array('module' => 'loan', 'action' => 'advanced')); ?>
    </div>
  </div>

</section>

<?php end_slot() ?>


<?php foreach ($pager->getResults() as $item) : ?>
  <?php $doc = $item->getData() ?>
  <?php echo include_partial('loan/searchResult', array('doc' => $doc, 'pager' => $pager, 'culture' => $culture)) ?>
<?php endforeach; ?>

<?php slot('after-content') ?>
<?php echo get_partial('default/pager', array('pager' => $pager)) ?>

<section class="actions">
  <ul>
    <li><?php echo link_to(__('Add new'), array('module' => 'loan', 'action' => 'add'), array('class' => 'c-btn')) ?></li>
  </ul>
</section>

<?php end_slot() ?>
