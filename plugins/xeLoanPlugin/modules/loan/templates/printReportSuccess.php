<?php decorate_with('layout_print') ?>

<h1>
    <span class="count"><?php echo __('%1% results', array('%1%' => $pager->getNbResults())) ?></span>
</h1>

<?php foreach ($pager->getResults() as $hit): ?>
  <?php $doc = $hit->getData() ?>
  <?php echo include_partial('loan/searchResultPrint', array('doc' => $doc, 'pager' => $pager, 'culture' => $culture)) ?>
<?php endforeach; ?>

