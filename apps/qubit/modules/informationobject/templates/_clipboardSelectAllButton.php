<?php $urlParams = array('module' => 'informationobject', 'action' => 'browse','select' => $select, 'previousPage' => $previousPage) + $sf_data->getRaw('sf_request')->getGetParameters() ?>

<div class="search-result">
  <a class="<?php echo $class ?>" href=" <?php echo url_for($urlParams) ?>">
    <?php echo $title ?>
  </a>
</div>
