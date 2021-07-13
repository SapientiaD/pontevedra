<?php decorate_with('layout_1col.php') ?>

<?php slot('title') ?>
    <h1 class="multiline">
        <?php echo __('Edit loan record') ?>

        <span class="sub">
            <?php echo render_title($resource) ?>
            <?php if (isset($resource->repositoryId)) : ?>
                    <?php echo __('Repository').":" . render_title(QubitRepository::getById($resource->repositoryId)) . "<br/>";  ?>
            <?php endif; ?>
            <?php if (isset($physicalObject)) : ?>
                <?php echo __('Physical object') . " " . render_title($physicalObject) ." :" ?>
                <?php foreach ($ios as $io) : ?>
                    <?php echo "<br/>  + [ " .  render_value($io->identifier); ?>
                    <?php echo " - " . render_title($io) . " ] "; ?>
                <?php endforeach; ?>
            <?php elseif (isset($informationObject)) : ?>
                <?php echo "<br/> + [ ". render_value($informationObject->identifier); ?>
                <?php echo " - " . render_title($informationObject) . " ] "; ?>
            <?php elseif (isset($actualIOs)) : ?>
                <?php foreach ($actualIOs as $io) : ?>
                    <?php echo "<br/> # [ " .  render_value($io->identifier); ?>
                    <?php echo " - " . render_title($io) . " ] "; ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </span>
    </h1>
<?php end_slot() ?>

<?php slot('content') ?>

<?php echo $form->renderGlobalErrors() ?>

<?php if (isset($sf_request->getAttribute('sf_route')->resource)): ?>
  <?php echo $form->renderFormTag(url_for(array($resource, 'module' => 'loan', 'action' => 'edit')), array('id' => 'editForm')) ?>
<?php else: ?>
  <?php echo $form->renderFormTag(url_for(array('module' => 'loan', 'action' => 'add')), array('id' => 'editForm')) ?>
<?php endif; ?>

<?php echo $form->renderHiddenFields() ?>

<section id="content">

    <fieldset class="collapsible" id="basicInfo">
        <legend><?php echo __('Basic info') ?></legend>

        <?php echo $form->identifier
          ->help(__('Loan number should be a combination of values recorded in the field and should be a unique loan number for the repository'))
          ->label(__('Loan number'))
          ->renderRow() ?>
        <div class="row">
            <div class="span11">
            <?php echo $form->requestDate
                    ->help(__('Date of the loan request'))
                    ->label(__('Request date'))
                    ->renderRow(array('class' => 'date-widget', 'icon' => image_path('calendar.png'))) ?>
            </div>
        </div>
        <div class="row">
            <div class="span11">
            <?php echo $form->exitDate
                ->help(__('Exit date represents the date who begins the loan.'))
                ->label(__('Exit date'))
                ->renderRow(array('class' => 'date-widget', 'icon' => image_path('calendar.png'))) ?>
            </div>
        </div>
        <div class="row">
            <div class="span11">
            <?php echo $form->returnDate
                ->help(__('Return date represents the date who ends the loan.'))
                ->label(__('Return date'))
                ->renderRow(array('class' => 'date-widget', 'icon' => image_path('calendar.png'))) ?>
            </div>
        </div>
    </fieldset>
    <fieldset class="collapsible collapsed" id="administrativeArea">
    <legend><?php echo __('Administrative area') ?></legend>
     <?php echo $form->loanTypeId
          ->help(__('Select the type of loan.'))
          ->label(__('Type of the loan'))
          ->renderRow() ?>
    </fieldset>


    <fieldset class="collapsible collapsed" id="borrowerArea">
        <legend><?php echo __('Borrower body area') ?></legend>

        <?php echo get_partial('relatedBorrower', $relatedBorrowerComponent->getVarHolder()->getAll()) ?>
    </fieldset>
    <fieldset class="collapsible collapsed" id="notesArea">

        <legend><?php echo __('Notes area') ?></legend>

        <?php echo get_partial('informationobject/notes', $notesComponent->getVarHolder()->getAll()) ?>

        <?php echo get_partial('informationobject/notes', $privateNotesComponent->getVarHolder()->getAll()) ?>

    </fieldset> <!-- /#notesArea -->

    <?php $iosError = $form->informationObjects->renderError(); ?>
    <fieldset class="collapsible <?php echo (empty($iosError)) ? 'collapsed' : ''; ?>" id="informationObjectArea">

      <?php if (isset($resource->repositoryId)) : ?>
          <div>
              <?php echo __('Repository').":"; ?>
              <?php echo render_title(QubitRepository::getById($resource->repositoryId)); ?>
          </div>
      <?php endif; ?>


      <legend><?php echo __('%1% area', array('%1%' => sfConfig::get('app_ui_label_informationobject'))) ?></legend>

      <div class="form-item">
        <?php echo $iosError; ?>
        <?php echo $form->informationObjects
          ->label(sfConfig::get('app_ui_label_informationobject'))
          ->renderLabel() ?>
        <?php echo $form->informationObjects->render(array('class' => 'form-autocomplete')) ?>
        <input class="list" type="hidden" value="<?php echo url_for(array('module' => 'informationobject', 'action' => 'autocomplete', 'repository' => $resource->repositoryId)) ?>"/>
      </div>

    </fieldset>
</section>

<section class="actions">
    <ul>
        <?php if (isset($resource->id)): ?>
            <li><?php echo link_to(__('Cancel'), array($resource, 'module' => 'loan'), array('class' => 'c-btn')) ?></li>
            <li><input class="c-btn c-btn-submit" type="submit" value="<?php echo __('Save') ?>"/></li>
        <?php else: ?>
          <li><?php echo link_to(__('Cancel'), array('module' => 'loan', 'action' => 'list'), array('class' => 'c-btn')) ?></li>
          <li><input class="c-btn c-btn-submit" type="submit" value="<?php echo __('Create') ?>"/></li>
        <?php endif; ?>
    </ul>
</section>

</form>

<?php end_slot() ?>
