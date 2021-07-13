<div id="sort-header">

  <div class="sort-options">

    <label><?php echo __('Results per page') ?>:</label>

    <div class="dropdown">

      <div class="dropdown-selected">
        <?php $options = $sf_data->getRaw('options') ?>

        <?php if (isset($sf_request->limit) && isset($options[$sf_request->limit])) : ?>
          <span><?php echo $options[$sf_request->limit] ?></span>
          <?php unset($options[$sf_request->limit]) ?>
        <?php else : ?>
          <span><?php echo array_shift($options) ?></span>
        <?php endif; ?>
      </div>

      <ul class="dropdown-options">

        <span class="pointer"></span>

        <?php foreach ($options as $key => $value) : ?>
          <li>
            <?php $urlParams = array(
              'module' => $sf_request->module,
              'action' => $sf_request->action,
              'limit' => $value
            ) + $sf_data->getRaw('sf_request')->getParameterHolder()->getAll() ?>
            <a href="<?php echo url_for($urlParams) ?>" data-order="<?php echo $key ?>">
              <span><?php echo $value ?></span>
            </a>
          </li>
        <?php endforeach; ?>

      </ul>

    </div>

  </div>

</div>
