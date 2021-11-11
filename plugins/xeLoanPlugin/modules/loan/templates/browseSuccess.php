<?php if (isset($pager) && $pager->getNbResults()) : ?>
  <?php decorate_with('layout_2col') ?>
<?php else : ?>
  <?php decorate_with('layout_1col') ?>
<?php endif; ?>

<?php use_helper('Date') ?>

<?php slot('title') ?>
<?php echo get_partial('default/printPreviewBar') ?>

<div class="multiline-header">
  <?php echo image_tag('/images/icons-large/icon-archival.png', array('alt' => '')) ?>
  <h1 aria-describedby="results-label"><?php echo __('Browse loan') ?>
    <?php if (isset($pager) && $pager->getNbResults()) : ?>
      <?php echo __('Showing %1% results', array('%1%' => $pager->getNbResults())) ?>
      <?php $params = $sf_data->getRaw('sf_request')->getGetParameters() ?>
      <span class="fa fa-print"><a href="<?php echo url_for(array('module' => 'loan', 'action' => 'browse') + $params + array('printReport' => true,)) ?>" target="_blank">
          <?php echo __('Print'); ?>
        </a>
      </span>
    <?php else : ?>
      <?php echo __('No results found') ?>
    <?php endif; ?>
  </h1>
  <span class="sub" id="results-label"><?php echo sfConfig::get('app_ui_label_loan') ?></span>
</div>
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

      <h2><?php echo sfConfig::get('app_ui_label_facetstitle') ?></h2>

      <?php echo get_partial('search/aggregation', array(
        'id' => '#facet-repository',
        'label' => sfConfig::get('app_ui_label_repository'),
        'name' => 'repository',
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

  <?php echo get_partial('search/filterTags', array('filterTags' => $filterTags)) ?>

  <div class="row">
    <div class="span5">
      <?php echo get_component('search', 'inlineSearch', array(
        'label' => __('Search %1%', array('%1%' => strtolower(sfConfig::get('app_ui_label_loan'))))
      )) ?>
    </div>
  </div>

</section>

<?php end_slot() ?>

<?php slot('content') ?>

<?php echo get_partial('loan/advancedSearch', array(
  'criteria'     => $search->criteria,
  'form'         => $form,
  'fieldOptions' => $fieldOptions,
  'hiddenFields' => $hiddenFields,
  'show'         => $showAdvanced
)) ?>

<?php if (isset($pager) && $pager->getNbResults()) : ?>

  <section class="browse-options">
    <div class="pickers">
      <?php echo get_partial('default/sortPickers', array(
        'options' => array(
          'lastUpdated'   => __('Date modified'),
          'lastCreated'   => __('Created at'),
          'alphabetic'    => __('Title'),
          'relevance'     => __('Relevance'),
          'identifier'    => __('Identifier'),
          'referenceCode' => __('Reference code'),
          'exitDate'      => __('Exit date'),
          'returnDate'    => __('Return date'),
          'requestDate'   => __('Request date')
        )
      )) ?>

      <?php echo get_partial('default/resultsPerPage', array(
        'options' => array(
          '10' => '10',
          '25' => '25',
          '50' => '50',
          '100' => '100',
          '500' => '500'
        )
      )) ?>
    </div>

  </section>



  <?php foreach ($pager->getResults() as $item) : ?>
    <?php $doc = $item->getData() ?>
    <?php echo include_partial('loan/searchResult', array('doc' => $doc, 'pager' => $pager, 'culture' => $culture)) ?>
  <?php endforeach; ?>

<?php endif; ?>
<?php end_slot() ?>

<?php slot('after-content') ?>

<section class="actions">
  <ul>
    <li><?php echo link_to(__('Add new'), array('module' => 'loan', 'action' => 'add'), array('class' => 'c-btn')) ?></li>
  </ul>
</section>



<section class="browse-options">

  <div class="pickers">
    <?php echo get_partial('default/sortPickers', array(
      'options' => array(
        'lastUpdated'   => __('Date modified'),
        'lastCreated'   => __('Created at'),
        'alphabetic'    => __('Title'),
        'relevance'     => __('Relevance'),
        'identifier'    => __('Identifier'),
        'referenceCode' => __('Reference code'),
        'exitDate'      => __('Exit date'),
        'returnDate'    => __('Return date'),
        'requestDate'   => __('Request date')
      )
    )) ?>

    <?php echo get_partial('default/resultsPerPage', array(
      'options' => array(
        '10' => '10',
        '25' => '25',
        '50' => '50',
        '100' => '100',
        '500' => '500'
      )
    )) ?>
  </div>


</section>
<?php echo get_partial('default/pager', array('pager' => $pager)) ?>
<?php $params = $sf_data->getRaw('sf_request')->getGetParameters() ?>

<section id="action-icons">
  <ul>
    <li>
      <a href="<?php echo url_for(array('module' => 'loan', 'action' => 'browse') + $params + array('printReport' => true,)) ?>" target="_blank">
        <i class="fa fa-print"></i>
        <?php echo __('Print') ?>
      </a>
    </li>
  </ul>
</section>

<?php end_slot() ?>
