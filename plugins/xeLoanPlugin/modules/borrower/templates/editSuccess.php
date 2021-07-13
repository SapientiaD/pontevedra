<?php decorate_with('layout_1col.php') ?>

<?php slot('title') ?>
  <h1 class="multiline">
    <?php echo __('Edit borrower') ?>
    <span class="sub"><?php echo render_title($resource) ?></span>
  </h1>
<?php end_slot() ?>

<?php slot('content') ?>

  <?php echo $form->renderGlobalErrors() ?>

  <?php if (isset($sf_request->getAttribute('sf_route')->resource)): ?>
    <?php echo $form->renderFormTag(url_for(array($resource, 'module' => 'borrower', 'action' => 'edit')), array('id' => 'editForm')) ?>
  <?php else: ?>
    <?php echo $form->renderFormTag(url_for(array('module' => 'borrower', 'action' => 'add')), array('id' => 'editForm')) ?>
  <?php endif; ?>

    <?php echo $form->renderHiddenFields() ?>

    <section id="content">

      <fieldset class="collapsible" id="identityArea">

        <legend><?php echo __('Identity area') ?></legend>

        <?php echo render_field($form->authorizedFormOfName
          ->label(__('Authorized form of name').' <span class="form-required" title="'.__('This is a mandatory element.').'">*</span>'), $resource) ?>

      </fieldset>

      <fieldset class="collapsible" id="identityArea">

        <legend><?php echo __('Identity area') ?></legend>

        <?php echo $form->contactPerson->label(__('Name'))->renderRow() ?>

        <?php echo $form->firstSurname->label(__('First surname'))->renderRow() ?>

        <?php echo $form->secondSurname->label(__('Second surname'))->renderRow() ?>

        <?php echo $form->institutionResponsibleIdentifier->label(__('Borrower identification'))->renderRow() ?>

     </fieldset>

     <fieldset class="collapsible" id="contactArea">

        <legend><?php echo __('Contact area') ?></legend>

        <?php echo $form->institution->label(__('Institution'))->renderRow() ?>

        <?php echo $form->department->label(__('Department'))->renderRow() ?>

        <?php echo $form->email->label(__('Email'))->renderRow() ?>

        <?php echo $form->telephone->label(__('Telephone'))->renderRow() ?>

        <?php echo $form->fax->label(__('Extension'))->renderRow() ?>

        <?php echo $form->website->label(__('Website'))->renderRow() ?>

     </fieldset>

      <fieldset class="collapsible" id="addressArea">

        <legend><?php echo __('Address area') ?></legend>

        <?php echo $form->region->label(__('Region'))->renderRow() ?>

        <?php echo $form->postalCode->label(__('Postal code'))->renderRow() ?>

        <?php echo $form->streetAddress->label(__('Street address'))->renderRow() ?>

        <?php echo $form->note->label(__('Note'))->renderRow() ?>


      </fieldset>

    </section>

    <section class="actions">
      <ul class="clearfix links">
        <?php if (isset($sf_request->getAttribute('sf_route')->resource)): ?>
          <li><?php echo link_to(__('Cancel'), array($resource, 'module' => 'borrower'), array('title' => __('Cancel'), 'class' => 'c-btn')) ?></li>
          <li><input class="c-btn c-btn-submit" type="submit" value="<?php echo __('Save') ?>"/></li>
        <?php else: ?>
          <li><?php echo link_to(__('Cancel'), array('module' => 'borrower', 'action' => 'list'), array('title' => __('Cancel'), 'class' => 'c-btn')) ?></li>
          <li><input class="c-btn c-btn-submit" type="submit" value="<?php echo __('Create') ?>"/></li>
        <?php endif; ?>
      </ul>
    </section>

  </form>

<?php end_slot() ?>
