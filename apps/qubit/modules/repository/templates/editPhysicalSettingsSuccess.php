<?php decorate_with('layout_1col.php') ?>
<?php use_helper('Date') ?>

<?php slot('content') ?>

<section id="content">

  <?php echo $form->renderFormTag(url_for(array($resource, 'module' => 'repository', 'action' => 'editPhysicalSettings'))) ?>

  <fieldset class="collapsible collapsed" id="identityArea">

    <legend>1.1. <?php echo __('Property area') ?></legend>

  </fieldset>

  <fieldset class="collapsible collapsed" id="contactArea">

    <legend>1.2. <?php echo __('Custodial area') ?></legend>

  </fieldset>

  <fieldset class="collapsible collapsed" id="descriptionArea">

    <legend>2.1. <?php echo __('Static storage management area') ?></legend>

    <?php if (!empty($unknownValueDetected)): ?>
      <div class="messages error">
        <?php echo __('Unknown value detected.') ?><br />
      </div>
    <?php endif; ?>

    <?php echo $form->staticPhysicalStorage
      ->label(__('Levels of description'))
      ->help(__('Select the levels of description to be included in the inventory list. If no levels are selected, the inventory list link will not be displayed. You can use the control (Mac ⌘) and/or shift keys to multi-select values from the Levels of description menu.'))
      ->renderRow(array('class' => 'form-autocomplete')) ?>

    <br />
    <?php $term = QubitTerm::getById(QubitTerm::LOCATION_ID) ?>
    <?php echo link_to(__('Review the current terms in the Levels of description taxonomy.'), array($term, 'module' => 'term')) ?>

  </fieldset>

  <fieldset class="collapsible collapsed" id="accessArea">

    <legend>2.2. <?php echo __('Mobile storage management area') ?></legend>

    <?php if (!empty($unknownValueDetected)): ?>
      <div class="messages error">
        <?php echo __('Unknown value detected.') ?><br />
      </div>
    <?php endif; ?>

    <?php echo $form->mobilePhysicalStorage
      ->label(__('Levels of description'))
      ->help(__('Select the levels of description to be included in the inventory list. If no levels are selected, the inventory list link will not be displayed. You can use the control (Mac ⌘) and/or shift keys to multi-select values from the Levels of description menu.'))
      ->renderRow(array('class' => 'form-autocomplete')) ?>

    <br />
    <?php $term = QubitTerm::getById(QubitTerm::CONTAINER_ID) ?>
    <?php echo link_to(__('Review the current terms in the Levels of description taxonomy.'), array($term, 'module' => 'term')) ?>

  </fieldset>

  <fieldset class="collapsible collapsed" id="servicesArea">

    <legend>2.3. <?php echo __('Group management area') ?></legend>

  </fieldset>

  <fieldset class="collapsible collapsed" id="automationManagementArea">

    <legend>3.1. <?php echo __('Automation management area') ?></legend>

    <div class="form-item">
      <?php echo $form->physicalIdentifierMaskEnabled
        ->label(__('Identifier mask enabled'))
        ->renderRow() ?>

      <?php echo $form->physicalIdentifierMask
        ->label(__('Institution identifier mask'))
        ->renderRow() ?>

      <?php echo $form->physicalIdentifierCounter
        ->label(__('Institution identifier counter'))
        ->renderRow() ?>

    </div>

  </fieldset>

</section>

<section class="actions">
  <ul>
    <?php if (isset($sf_request->getAttribute('sf_route')->resource)): ?>
      <li><?php echo link_to(__('Cancel'), array($resource, 'module' => 'repository'), array('class' => 'c-btn', 'title' => __('Cancel'))) ?></li>
      <li><input class="c-btn c-btn-submit" type="submit" value="<?php echo __('Save') ?>" /></li>
    <?php else: ?>
      <li><?php echo link_to(__('Cancel'), array('module' => 'repository', 'action' => 'browse'), array('class' => 'c-btn', 'title' => __('Cancel'))) ?></li>
      <li><input class="c-btn c-btn-submit" type="submit" value="<?php echo __('Create') ?>" /></li>
    <?php endif; ?>
  </ul>
</section>

</form>

<?php end_slot() ?>
