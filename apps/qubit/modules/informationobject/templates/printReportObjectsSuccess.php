<?php decorate_with('layout_print') ?>

<h1>
  <span class="search"><?php echo esc_entities($sf_request->query) ?></span>
  <span class="count"><?php echo __('Results %1% to %2% of %3%', array('%1%' => $pager->getFirstIndice(), '%2%' => $pager->getLastIndice(), '%3%' => $pager->getNbResults())) ?></span>

  <?php $params = $sf_data->getRaw('sf_request')->getGetParameters() ?>
  <?php unset($params['page']) ?>
</h1>

<?php if (!isset($sf_request->onlyMedia) && isset($pager->facets['digitalobjects']) && 0 < $pager->facets['digitalobjects']['count']) : ?>
  <div class="search-result media-summary">
    <p>
      <?php echo __('%1% results with digital objects', array(
        '%1%' => $pager->facets['digitalobjects']['count']
      )) ?>
      <?php $params = $sf_request->getGetParameters() ?>
      <?php unset($params['page']) ?>
    </p>
  </div>
<?php endif; ?>

<?php foreach ($pager->getResults() as $hit) : ?>
  <?php $doc = $hit->getData() ?>
  <?php echo include_partial('search/searchResultPrint', array('doc' => $doc, 'pager' => $pager)) ?>
<?php endforeach; ?>
