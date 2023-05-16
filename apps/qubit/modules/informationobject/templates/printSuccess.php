<?php decorate_with('layout_print') ?>

<section id="identityArea">


  <?php echo '<h2>'.__('1. Identity area').'</h2>' ?>


  <?php echo render_print(__('Reference code'), render_value($isad->referenceCode)) ?>

  <?php if (check_field_visibility('app_element_visibility_isad_control_institution_identifier')): ?>
    <?php echo render_print(__('Digital Identifier'), render_value($resource->digitalIdentifier)) ?>
  <?php endif; ?>

  <?php echo render_print(__('Title'), render_value($resource->getTitle(array('cultureFallback' => true)))) ?>

  <div class="field_print">
    <h3><?php echo __('Date(s)') ?></h3>
    <div>
      <ul>
        <?php foreach ($resource->getDates() as $item): ?>
          <li>
            <?php echo Qubit::renderDateStartEnd($item->getDate(array('cultureFallback' => true)), $item->startDate, $item->endDate) ?> (<?php echo $item->getType(array('cultureFallback' => true)) ?>)
            <?php if (isset($item->actor)): ?>
              <?php echo link_to(render_title($item->actor), array($item->actor, 'module' => 'actor')) ?>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>

  <?php echo render_print(__('Level of description'), render_value($resource->levelOfDescription)) ?>

  <?php echo render_print(__('Extent and medium'), render_value($resource->getExtentAndMedium(array('cultureFallback' => true)))) ?>

</section> <!-- /section#identityArea -->

<section id="contextArea">

  <?php echo '<h2>'.__('2. Context area').'</h2>' ?>

  <div class="field_print">
    <?php echo get_component('informationobject', 'creatorDetail', array('resource' => $resource)) ?>
  </div>

  <?php foreach ($functionRelations as $item): ?>
    <div class="field_print">
      <h3><?php echo __('Related function')?></h3>
      <div>
        <?php echo render_title($item->subject->getLabel()) ?>
      </div>
    </div>
  <?php endforeach; ?>

  <div class="field_print">
    <?php echo render_show_repository(__('Repository'), $resource) ?>
  </div>
  <?php echo render_print(__('Archival history'), render_value($resource->getArchivalHistory(array('cultureFallback' => true)))) ?>

  <?php echo render_print(__('Immediate source of acquisition or transfer'), render_value($resource->getAcquisition(array('cultureFallback' => true)))) ?>

</section> <!-- /section#contextArea -->

<section id="contentAndStructureArea">

  <?php echo '<h2>'.__('Content and structure area').'</h2>' ?>

  <?php echo render_print(__('Scope and content'), render_value($resource->getScopeAndContent(array('cultureFallback' => true)))) ?>

  <?php echo render_print(__('Appraisal, destruction and scheduling'), render_value($resource->getAppraisal(array('cultureFallback' => true)))) ?>

  <?php echo render_print(__('Accruals'), render_value($resource->getAccruals(array('cultureFallback' => true)))) ?>

  <?php echo render_print(__('System of arrangement'), render_value($resource->getArrangement(array('cultureFallback' => true)))) ?>

</section> <!-- /section#contentAndStructureArea -->

<section id="conditionsOfAccessAndUseArea">

  <?php echo '<h2>'.__('Conditions of access and use area').'</h2>' ?>

  <?php echo render_print(__('Conditions governing access'), render_value($resource->getAccessConditions(array('cultureFallback' => true)))) ?>

  <?php echo render_print(__('Conditions governing reproduction'), render_value($resource->getReproductionConditions(array('cultureFallback' => true)))) ?>

  <?php if (0 < count($resource->language)) : ?>
  <div class="field_print">
    <h3><?php echo __('Language of material') ?></h3>
    <div>
      <ul>
        <?php foreach ($resource->language as $code): ?>
          <li><?php echo format_language($code) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
  <?php endif; ?>

  <?php if (0 < count($resource->script)) : ?>
  <div class="field_print">
    <h3><?php echo __('Script of material') ?></h3>
    <div>
      <ul>
        <?php foreach ($resource->script as $code): ?>
          <li><?php echo format_script($code) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
  <?php endif; ?>

  <?php echo render_print(__('Language and script notes'), render_value($isad->languageNotes)) ?>

  <?php if (check_field_visibility('app_element_visibility_isad_physical_condition')): ?>
    <?php echo render_print(__('Physical characteristics and technical requirements'), render_value($resource->getPhysicalCharacteristics(array('cultureFallback' => true)))) ?>
  <?php endif; ?>

  <?php echo render_print(__('Finding aids'), render_value($resource->getFindingAids(array('cultureFallback' => true)))) ?>

</section> <!-- /section#conditionsOfAccessAndUseArea -->

<section id="alliedMaterialsArea">

  <?php if (check_field_visibility('app_element_visibility_isad_allied_materials_area')): ?>
    <?php echo '<h2>'.__('Allied materials area').'</h2>' ?>
  <?php endif; ?>

  <?php echo render_print(__('Existence and location of originals'), render_value($resource->getLocationOfOriginals(array('cultureFallback' => true)))) ?>

  <?php echo render_print(__('Existence and location of copies'), render_value($resource->getLocationOfCopies(array('cultureFallback' => true)))) ?>

  <?php echo render_print(__('Related units of description'), render_value($resource->getRelatedUnitsOfDescription(array('cultureFallback' => true)))) ?>

  <?php echo get_partial('informationobject/relatedMaterialDescriptions', array('resource' => $resource, 'template' => 'isad')) ?>

  <?php foreach ($resource->getNotesByType(array('noteTypeId' => QubitTerm::PUBLICATION_NOTE_ID)) as $item): ?>
    <?php echo render_print(__('Publication note'), render_value($item->getContent(array('cultureFallback' => true)))) ?>
  <?php endforeach; ?>

</section> <!-- /section#alliedMaterialsArea -->

<section id="notesArea">

  <?php if (check_field_visibility('app_element_visibility_isad_notes_area')): ?>
    <?php echo '<h2>'.__('6. Notes area').'</h2>' ?>
  <?php endif; ?>

  <?php if (check_field_visibility('app_element_visibility_isad_notes')): ?>
    <?php foreach ($resource->getNotesByType(array('noteTypeId' => QubitTerm::GENERAL_NOTE_ID)) as $item): ?>
      <?php echo render_print(__('Note'), render_value($item->getContent(array('cultureFallback' => true)))) ?>
    <?php endforeach; ?>
  <?php endif; ?>

  <div class="field_print">
    <?php echo get_partial('informationobject/alternativeIdentifiersIndex', array('resource' => $resource)) ?>
  </div>

</section> <!-- /section#notesArea -->

<section id="accessPointsArea">

  <?php if (check_field_visibility('app_element_visibility_isad_access_points_area')): ?>
    <?php echo '<h2>'.__('Access points').'</h2>' ?>
  <?php endif; ?>

  <?php if (0 < count($resource->getSubjectAccessPoints())) : ?>
    <div class="field_print">
    <?php echo get_partial('informationobject/subjectAccessPoints', array('resource' => $resource)) ?>
    </div>
  <?php endif; ?>

  <?php if (0 < count($resource->getPlaceAccessPoints())) : ?>
    <div class="field_print">
    <?php echo get_partial('informationobject/placeAccessPoints', array('resource' => $resource)) ?>
    </div>
  <?php endif; ?>

  <?php if (0 < count($resource->getNameAccessPoints())) : ?>
    <div class="field_print">
    <?php echo get_partial('informationobject/nameAccessPoints', array('resource' => $resource)) ?>
    </div>
  <?php endif; ?>

</section> <!-- /section#accessPointsArea -->

<section id="descriptionControlArea">

  <?php if (check_field_visibility('app_element_visibility_isad_description_control_area')): ?>
    <?php echo '<h2>'.__('7. Description control area').'</h2>' ?>
  <?php endif; ?>

  <?php if (check_field_visibility('app_element_visibility_isad_control_description_identifier')): ?>
    <?php echo render_print(__('Description identifier'), render_value($resource->getDescriptionIdentifier(array('cultureFallback' => true)))) ?>
  <?php endif; ?>

  <?php if (check_field_visibility('app_element_visibility_isad_control_institution_identifier')): ?>
    <?php echo render_print(__('Institution identifier'), render_value($resource->getInstitutionResponsibleIdentifier(array('cultureFallback' => true)))) ?>
  <?php endif; ?>

  <?php if (check_field_visibility('app_element_visibility_isad_control_status')): ?>
    <?php echo render_print(__('Status'), render_value($resource->descriptionStatus)) ?>
  <?php endif; ?>

  <?php if (check_field_visibility('app_element_visibility_isad_control_level_of_detail')): ?>
    <?php echo render_print(__('Level of detail'), render_value($resource->descriptionDetail)) ?>
  <?php endif; ?>

  <!-- ISAD-G 3.7.1 -->
  <?php if (check_field_visibility('app_element_visibility_isad_control_archivists_notes')): ?>
    <?php foreach ($resource->getNotesByType(array('noteTypeId' => QubitTerm::ARCHIVIST_NOTE_ID)) as $item): ?>
      <?php echo render_print(__('Archivist\'s note'), render_value($item->getContent(array('cultureFallback' => true)))) ?>
    <?php endforeach; ?>
  <?php endif; ?>

  <!-- ISAD-G 3.7.2 -->
  <?php if (check_field_visibility('app_element_visibility_isad_control_rules_conventions')): ?>
    <?php echo render_print(__('Rules and/or conventions used'), render_value($resource->getRules(array('cultureFallback' => true)))) ?>
  <?php endif; ?>

  <!-- ISAD-G 3.7.3. -->
  <?php if (check_field_visibility('app_element_visibility_isad_control_dates')): ?>
    <?php echo render_print(__('Dates of creation revision deletion'), render_value($resource->getRevisionHistory(array('cultureFallback' => true)))) ?>
  <?php endif; ?>

  <?php if ((check_field_visibility('app_element_visibility_isad_control_languages')) && (0 < count($resource->languageOfDescription))): ?>
    <div class="field_print">
      <h3><?php echo __('Language(s)') ?></h3>
      <div>
        <ul>
          <?php foreach ($resource->languageOfDescription as $code): ?>
            <li><?php echo format_language($code) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
  <?php endif; ?>

  <?php if ((check_field_visibility('app_element_visibility_isad_control_scripts')) && (0 < count($resource->scriptOfDescription))): ?>
    <div class="field_print">
      <h3><?php echo __('Script(s)') ?></h3>
      <div>
        <ul>
          <?php foreach ($resource->scriptOfDescription as $code): ?>
            <li><?php echo format_script($code) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
  <?php endif; ?>

  <?php if (check_field_visibility('app_element_visibility_isad_control_sources')): ?>
    <?php echo render_print(__('Sources'), render_value($resource->getSources(array('cultureFallback' => true)))) ?>
  <?php endif; ?>



</section> <!-- /section#descriptionControlArea -->

<?php if ($sf_user->isAuthenticated()): ?>

  <div class="section" id="rightsArea">

    <?php echo '<h2>'.__('Rights area').'</h2>' ?>
    <div class="field_print">
    <?php echo get_component('right', 'relatedRights', array('resource' => $resource)) ?>
    </div>
  </div> <!-- /section#rightsArea -->

<?php endif; ?>

<section id="accessionArea">

  <h2><?php echo __('Accession area') ?></h2>
  <div class="field_print">
  <?php echo get_component('informationobject', 'accessions', array('resource' => $resource)) ?>
  </div>
</section> <!-- /section#accessionArea -->

<section id="loanArea">

  <h2><?php echo __('Loan area') ?></h2>
  <div class="field_print">
  <?php echo get_component('informationobject', 'loans', array('resource' => $resource)) ?>
  </div>
</section> <!-- /section#loanArea -->
