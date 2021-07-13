<?php decorate_with('layout_print') ?>

<h1>
    <span class="count"><?php echo __('%1% results', array('%1%' => $pager->getNbResults())) ?></span>
</h1>
<div class="search-params">
<h4>Parámetros de búsqueda:</h4>
    <ul>

          <?php if (!empty($params['repository'])): ?>
            <li>
              <?php echo __('Repository'); ?>: <?php echo render_title(QubitRepository::getById($params['repository'])); ?>
            </li>
          <?php endif; ?>


          <?php if (!empty($params['loanStatus'])): ?>
            <li>
              <?php echo __('Loan status'); ?>: <?php echo render_title(QubitTerm::getById($params['loanStatus'])); ?>
            </li>
          <?php endif; ?>

          <?php if (!empty($params['beginDate']) || !empty($params['endDate'])): ?>
            <li>
              <?php
                switch ($params['sortBy']) {
                  case 'exitDate':
                    echo __('Exit date');
                    break;
                  case 'expirationDate':
                    echo __('Expiration date');
                    break;
                  case 'returnDate':
                    echo __('Return date');
                    break;
                  case 'requestDate':
                    echo __('Request date');
                    break;
                }
              ?>: <?php echo implode(' - ', array_filter([$params['beginDate'], $params['endDate']])); ?>
            </li>
          <?php endif; ?>



          <?php if (!empty($params['returnStart']) || !empty($params['returnEnd'])): ?>
            <li>
              <?php echo __('Return date'); ?>: <?php echo implode(' - ', array_filter([$params['returnStart'], $params['returnEnd']])); ?>
            </li>
          <?php endif; ?>

          <?php if (!empty($params['expirationStart']) || !empty($params['expirationEnd'])): ?>
            <li>
              <?php echo __('Expiration date'); ?>: <?php echo implode(' - ', array_filter([$params['expirationStart'], $params['expirationEnd']])); ?>
            </li>
          <?php endif; ?>

          <?php if (!empty($params['requestStart']) || !empty($params['requestEnd'])): ?>
            <li>
              <?php echo __('Request date'); ?>: <?php echo implode(' - ', array_filter([$params['requestStart'], $params['requestEnd']])); ?>
            </li>
          <?php endif; ?>

        </li>
    </ul>
</div>



<?php foreach ($resultados->getResults() as $hit): ?>
  <?php $doc = $hit->getData() ?>
  <?php echo include_partial('loan/searchResultPrint', array('doc' => $doc, 'culture' => $culture)) ?>
<?php endforeach; ?>

