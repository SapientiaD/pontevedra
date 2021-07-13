<?php decorate_with('layout_1col.php') ?>

<?php slot('title') ?>

<div class="alert alert-info">
  <?php echo __('Update the selected fields.') ?>
  <?php echo __('The change affects all clipboard descriptions') ?>
  <?php echo __($params['password']) . "." ?>
</div>

<h1><?php echo __('Massive changes') ?></h1>
<h2><?php echo __('Update multiple fields') ?></h2>

<?php end_slot() ?>

<?php slot('content') ?>

<?php echo $form->renderFormTag(url_for(array('module' => 'massivechanges', 'action' => 'updateMultipleFields'))) ?>

<?php echo $form->renderHiddenFields() ?>

<div id="content">

  <fieldset class="collapsible collapsed" id="identityArea">

    <legend><?php echo __('1. Identity area') ?></legend>

    <?php if ($params['actions']['actionTitle'] === 'update') : ?>
      <div class="fieldset-wrapper">
        <?php echo $form->updateTitle->label(__('Title'))->renderRow() ?>

        <?php echo $form->concatenateTitle->label(__('Concatenate date to title'))->renderRow() ?>
      </div>
    <?php endif; ?>

    <?php if ($params['actions']['actionTitle'] === 'replace') : ?>
      <div class="fieldset-wrapper">
        <?php echo __('Title') ?>
        <?php echo $form->optionTitle->label(__('Options'))->renderRow() ?>
        <?php echo $form->caseSensitiveTitle->label(__('Case sensitive'))->renderRow() ?>
        <?php echo $form->searchTitle->label(__('Search'))->renderRow() ?>
        <?php echo $form->replaceTitle->label(__('Replace'))->renderRow() ?>
        <?php echo $form->concatenateTitle->label(__('Concatenate date to title'))->renderRow() ?>
      </div>
    <?php endif; ?>

    <?php if ($params['actions']['actionTitle'] === 'concatenateDate') : ?>
      <div class="fieldset-wrapper">
        <?php echo __('Title') ?>
        <?php echo "</br>" ?>
        <?php echo __('The date field will be concatenated') ?>
      </div>
    <?php endif; ?>

<?php if (in_array('levelOfDescription', array_values($selectedFields->getRaw('fields')))) : ?>
      <div class="fieldset-wrapper">
        <?php echo $form->levelOfDescription
        ->label(__('Level of description') . ' <span class="form-required" title="' . __('This is a mandatory element.') . '">*</span>')
        ->renderRow() ?>
      </div>
    <?php endif; ?>

    <?php if ($params['actions']['actionExtentAndMedium'] === 'update') : ?>
      <div class="fieldset-wrapper">
        <?php echo $form->updateExtentAndMedium->label(__('Extent and medium'))->renderRow() ?>
      </div>
    <?php endif; ?>

    <?php if ($params['actions']['actionExtentAndMedium'] === 'replace') : ?>
      <div class="fieldset-wrapper">
        <?php echo __('Extent and medium') ?>
        <?php echo $form->optionExtentAndMedium->label(__('Options'))->renderRow() ?>
        <?php echo $form->caseSensitiveExtentAndMedium->label(__('Case sensitive'))->renderRow() ?>
        <?php echo $form->searchExtentAndMedium->label(__('Search'))->renderRow() ?>
        <?php echo $form->replaceExtentAndMedium->label(__('Replace'))->renderRow() ?>
      </div>
    <?php endif; ?>


  </fieldset>

  <fieldset class="collapsible collapsed" id="contentAndStructureArea">

    <legend><?php echo __('Content and structure area') ?></legend>

    <?php if ($params['actions']['actionScopeAndContent'] === 'update') : ?>
      <div class="fieldset-wrapper">
        <?php echo $form->updateScopeAndContent->label(__('Scope and content'))->renderRow() ?>
      </div>
    <?php endif; ?>

    <?php if ($params['actions']['actionScopeAndContent'] === 'replace') : ?>
      <div class="fieldset-wrapper">
        <?php echo __('Scope and content') ?>
        <?php echo $form->optionScopeAndContent->label(__('Options'))->renderRow() ?>
        <?php echo $form->caseSensitiveScopeAndContent->label(__('Case sensitive'))->renderRow() ?>
        <?php echo $form->searchScopeAndContent->label(__('Search'))->renderRow() ?>
        <?php echo $form->replaceScopeAndContent->label(__('Replace'))->renderRow() ?>
      </div>
    <?php endif; ?>

  </fieldset>

  <fieldset class="collapsible collapsed" id="notesArea">

    <legend><?php echo __('6. Notes area') ?></legend>

    <?php if (in_array('note', array_values($selectedFields->getRaw('fields')))) : ?>
      <div class="fieldset-wrapper">
        <?php echo $form->noteType ?>
        <?php echo $form->noteContent->label(__('Nota'))->renderRow() ?>
      </div>
    <?php endif; ?>
  </fieldset>

  <fieldset class="collapsible collapsed" id="accessPointsArea">

    <legend><?php echo __('Access points') ?></legend>

    <?php if (in_array('subjectAccessPoints', array_values($selectedFields->getRaw('fields')))) : ?>
      <div class="fieldset-wrapper">
        <?php echo $form->subjectAccessPoints
        ->label(__('Subject access points'))
        ->renderLabel() ?>

        <?php echo $form->subjectAccessPoints->render(array('class' => 'form-autocomplete')) ?>
        <?php if (QubitAcl::check(QubitTaxonomy::getById(QubitTaxonomy::SUBJECT_ID), 'createTerm')) : ?>
          <input class="add" type="hidden" value="<?php echo url_for(array('module' => 'term', 'action' => 'add', 'taxonomy' => url_for(array(QubitTaxonomy::getById(QubitTaxonomy::SUBJECT_ID), 'module' => 'taxonomy')))) ?> #name" />
        <?php endif; ?>
        <input class="list" type="hidden" value="<?php echo url_for(array('module' => 'term', 'action' => 'autocomplete', 'taxonomy' => url_for(array(QubitTaxonomy::getById(QubitTaxonomy::SUBJECT_ID), 'module' => 'taxonomy')))) ?>" />
      </div>

    <?php endif; ?>

    <?php if (in_array('placeAccessPoints', array_values($selectedFields->getRaw('fields')))) : ?>
      <div class="fieldset-wrapper">
        <?php echo $form->placeAccessPoints
        ->label(__('Place access points'))
        ->renderLabel() ?>
        <?php echo $form->placeAccessPoints->render(array('class' => 'form-autocomplete')) ?>
        <?php if (QubitAcl::check(QubitTaxonomy::getById(QubitTaxonomy::PLACE_ID), 'createTerm')) : ?>
          <input class="add" type="hidden" value="<?php echo url_for(array('module' => 'term', 'action' => 'add', 'taxonomy' => url_for(array(QubitTaxonomy::getById(QubitTaxonomy::PLACE_ID), 'module' => 'taxonomy')))) ?> #name" />
        <?php endif; ?>
        <input class="list" type="hidden" value="<?php echo url_for(array('module' => 'term', 'action' => 'autocomplete', 'taxonomy' => url_for(array(QubitTaxonomy::getById(QubitTaxonomy::PLACE_ID), 'module' => 'taxonomy')))) ?>" />

      </div>
    <?php endif; ?>

    <?php if (in_array('nameAccessPoints', array_values($selectedFields->getRaw('fields')))) : ?>

      <div class="fieldset-wrapper">
        <?php echo $form->nameAccessPoints
        ->label(__('Name access points (subjects)'))
        ->renderLabel() ?>
        <?php echo $form->nameAccessPoints->render(array('class' => 'form-autocomplete')) ?>
        <?php if (QubitAcl::check(QubitActor::getRoot(), 'create')) : ?>
          <input class="add" type="hidden" value="<?php echo url_for(array('module' => 'actor', 'action' => 'add')) ?> #authorizedFormOfName" />
        <?php endif; ?>
        <input class="list" type="hidden" value="<?php echo url_for(array('module' => 'actor', 'action' => 'autocomplete', 'showOnlyActors' => 'true')) ?>" />
      </div>

    <?php endif; ?>

  </fieldset>

  <fieldset class="collapsible collapsed" id="adminInfoArea">

    <legend><?php echo __('Administration area') ?></legend>

    <?php if (in_array('publicationStatus', array_values($selectedFields->getRaw('fields')))) : ?>
      <div class="fieldset-wrapper">
        <?php echo $form->publicationStatus->label(__('Publication status'))->renderRow() ?>
      </div>
    <?php endif; ?>

  </fieldset>

</div>

<section class="actions">
  <ul>
    <li><input class="c-btn c-btn-submit" type="submit" value="<?php echo __('Process') ?>" /></li>
  </ul>
</section>

</form>

<?php end_slot() ?>
