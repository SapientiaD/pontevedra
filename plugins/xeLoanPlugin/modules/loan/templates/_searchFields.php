<section id="advanced-search-fields">

  <p><?php echo __('Narrow down your search results.') ?></p>

  <?php if (isset($criterias)): ?>

    <?php foreach ($criterias as $key => $item): ?>

      <div class="criteria">

        <div class="boolean">
          <select name="so<?php echo $key ?>">
            <option value="and"<?php echo $item['operator'] == 'and' ? ' selected="selected"' : '' ?>><?php echo __('and') ?></option>
            <option value="or"<?php echo $item['operator'] == 'or' ? ' selected="selected"' : '' ?>><?php echo __('or') ?></option>
            <option value="not"<?php echo $item['operator'] == 'not' ? ' selected="selected"' : '' ?>><?php echo __('not') ?></option>
          </select>
        </div>

        <div class="criterion">
          <input type="text" placeholder="<?php echo __('Search') ?>" name="sq<?php echo $key ?>" value="<?php echo esc_entities($item['query']) ?>"/>
          <div class="in">
            <span><?php echo __('in') ?></span>
            <select name="sf<?php echo $key ?>">
              <option value=""<?php echo $item['field'] == '' ? ' selected="selected"' : '' ?>><?php echo __('Any field') ?></option>
              <option value="identifier"<?php echo $item['field'] == 'identifier' ? ' selected="selected"' : '' ?>><?php echo __('Identifier') ?></option>
              <option value="description"<?php echo $item['field'] == 'description' ? ' selected="selected"' : '' ?>><?php echo __('Description') ?></option>
              <option value="institutionResponsibleIdentifier"<?php echo $item['field'] == 'institutionResponsibleIdentifier' ? ' selected="selected"' : '' ?>><?php echo __('Borrower identifier') ?></option>
              <option value="authorizedFormOfName"<?php echo $item['field'] == 'authorizedFormOfName' ? ' selected="selected"' : '' ?>><?php echo __('Borrower name') ?></option>
              <option value="informationObjects"<?php echo $item['field'] == 'archivalDescriptions' ? ' selected="selected"' : '' ?>><?php echo __('Archival descriptions') ?></option>
            </select>
          </div>
        </div>

      </div>

    <?php endforeach; ?>

  <?php endif; ?>

  <div class="criteria">

    <?php $count = isset($key) ? $key++ : 0 ?>

    <div class="boolean">
      <select name="so<?php echo $count ?>">
        <option value="and"><?php echo __('and') ?></option>
        <option value="or"><?php echo __('or') ?></option>
        <option value="not"><?php echo __('not') ?></option>
      </select>
    </div>

    <div class="criterion">
      <input type="text" placeholder="<?php echo __('Search') ?>" name="sq<?php echo $count?>"/>
      <div class="in">
        <span><?php echo __('in') ?></span>
        <select name="sf<?php echo $count ?>">
          <option value=""><?php echo __('Any field') ?></option>
          <option value="identifier"><?php echo __('Identifier') ?></option>
          <option value="description"><?php echo __('Description') ?></option>
          <option value="institutionResponsibleIdentifier"><?php echo __('Borrower identifier') ?></option>
          <option value="authorizedFormOfName"><?php echo __('Borrower name') ?></option>
          <option value="informationObjects"><?php echo __('Archival descriptions') ?></option>
        </select>
      </div>
    </div>

  </div>

  <div id="add-new-criteria">
    <div class="btn-group">
      <a class="btn dropdown-toggle" data-toggle="dropdown" href="#">
        <?php echo __('Add new criteria') ?>
        <span class="caret"></span>
      </a>
      <ul class="dropdown-menu">
        <li><a href="#" id="add-criteria-and"><?php echo __('And') ?></a></li>
        <li><a href="#" id="add-criteria-or"><?php echo __('Or') ?></a></li>
        <li><a href="#" id="add-criteria-not"><?php echo __('Not') ?></a></li>
      </ul>
    </div>
    <?php echo get_partial('default/sortPicker',
      array(
        'options' => array(
          'updatedAt.desc' => __('Most recently updated'),
          'createdAt.desc' => __('Most recently created'),
          'exitDate.desc' => __('Most recently exited'),
          'requestDate.desc' => __('Most recently requested'),
          'returnDate.desc' => __('Most recently returned'),
          'updatedAt.asc' => __('Oldest updated'),
          'createdAt.asc' => __('Oldest created'),
          'exitDate.asc' => __('Oldest exited'),
          'requestDate.asc' => __('Oldest requested'),
          'returnDate.asc' => __('Oldest returned'),
          'identifier.desc' => __('Z to A'),
          'identifier.asc' => __('A to Z')))) ?>

    <?php if ($sf_request->getGetParameters()): ?>
      <?php echo get_partial('default/resultsPerPage',
        array(
          'options' => array(
            '10' => '10',
            '25' => '25',
            '50' => '50',
            '100' => '100',
            '500' => '500'))) ?>
    <?php endif; ?>

  </div>

</section>
