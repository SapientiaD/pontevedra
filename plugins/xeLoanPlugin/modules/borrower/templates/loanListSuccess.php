<div id="preview-message">
  <?php echo __('Print preview') ?>
  <?php echo link_to('Close', array($resource, 'module' => 'borrower', 'action' => 'loanList')) ?>
</div>

<h1 class="label"><?php echo __('Loan list'); $row = $startrow = 1;  ?></h1>

<table>
  <thead>
    <tr>
      <th><?php echo __('#') ?></th>
      <th><?php echo __('Identifier') ?></th>
      <th><?php echo __('Request date') ?></th>
      <th><?php echo __('Exit date') ?></th>
      <th><?php echo __('Return date') ?></th>
      <th><?php echo __('Expiration date') ?></th>
    </tr>
  </thead><tbody>
  <?php foreach ($results as $item): ?>
    <tr>
      <td class="row-number"><?php echo $row++ ?></td>
      <td><?php echo $item['identifier'] ?></td>
      <td><?php echo render_show_date($item['requestDate']) ?></td>
      <td><?php echo render_show_date($item['exitDate']) ?></td>
      <td><?php echo render_show_date($item['returnDate']) ?></td>
      <td><?php echo render_show_date($item['expirationDate']) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>

  <div class="result-count">
    <?php echo __('Showing %1% to %2% of %3% results', array(
      '%1%' => $startrow,
      '%2%' => ($startrow += count($results)) - 1,
      '%3%' => $resultCount)) ?>
  </div>