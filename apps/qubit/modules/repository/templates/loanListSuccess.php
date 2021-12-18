<?php decorate_with('layout_print.php') ?>

<h1 class="label"><?php echo render_title($resource) . " - " . __('Loan list'); $row = $startrow = 1; ?></h1>
<?php if (count($filterString)>0): ?>
<h2><?php echo __('Filters applied') ?></h2>
<ul>
    <?php foreach($filterString as $filter => $value): ?>
    <li><?php echo __($filter) ." : " . $value; ?></li>
    <?php endforeach; ?>
</ul>
<?php endif; ?>
<table>
  <thead>
    <tr>
      <th><?php echo __('#') ?></th>
      <th><?php echo __('Identifier') ?></th>
      <th><?php echo __('Information objects')?></th>
      <th><?php echo __('Borrower') ?></th>
      <th><?php echo __('Request date') ?></th>      
      <th><?php echo __('Exit date') ?></th>
      <th><?php echo __('Return date') ?></th>  
      <th><?php echo __('Status')?></th>
      <th><?php echo __('Type')?></th>
    </tr>
  </thead><tbody>
  <?php foreach ($loans as $item): ?>
    <?php $doc = $item->getData() ?>
    <tr>
      <td class="row-number"><?php echo $row++ ?></td>
      <td><?php echo $doc['identifier'] ?></td>
      <td>
          <ul>
            <?php foreach($doc['informationObjects'] as $io) :?>
              <li><?php echo $io; ?></li>
            <?php endforeach; ?>
          </ul>
      </td>
      <td><?php echo get_search_i18n($doc['borrower'], 'authorizedFormOfName') ?></td>
      <td><?php if (isset($doc['requestDate'])) { echo date('Y-m-d',strtotime($doc['requestDate'])); } ?></td>
      <td><?php if (isset($doc['exitDate'])) { echo date('Y-m-d',strtotime($doc['exitDate'])); } ?></td>
      <td><?php if (isset($doc['returnDate'])) { echo  date('Y-m-d',strtotime($doc['returnDate'])); } ?></td>      
      <td><?php echo QubitTerm::getById($doc['statusTypeId'])->getName(array('culture'=>$culture)); ?></td>
      <td><?php echo QubitTerm::getById($doc['loanTypeId'])->getName(array('culture'=>$culture)); ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>