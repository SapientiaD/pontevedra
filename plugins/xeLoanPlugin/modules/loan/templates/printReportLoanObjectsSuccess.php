<?php decorate_with('layout_print') ?>

<h1>
  <span class="search"><?php echo esc_entities($sf_request->query) ?></span>
  <span class="count"><?php echo __('Results %1% to %2% of %3%', array('%1%' => $pager->getFirstIndice(), '%2%' => $pager->getLastIndice(), '%3%' => $pager->getNbResults())) ?></span>

  <?php $params = $sf_data->getRaw('sf_request')->getGetParameters() ?>
  <?php unset($params['page']) ?>
</h1>

<?php foreach ($pager->getResults() as $item): ?>
  <?php $doc = $item->getData() ?>
  <?php echo include_partial('loan/searchResultPrint', array('doc' => $doc, 'pager' => $pager, 'culture' => $culture)) ?>
<?php endforeach; ?>
