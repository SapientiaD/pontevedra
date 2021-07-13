
<?php decorate_with('layout_1col.php') ?>

<?php slot('title') ?>

  <div class="alert alert-info">
    <?php echo __('Add subject access point.') ?>
    <?php echo __('The change affects all clipboard descriptions') ?>
    <?php echo __($params['password']) . "." ?>

  </div>

  <h1><?php echo __('Massive changes') ?></h1>
  <h2><?php echo __('Add access point') ?></h2>
<?php end_slot() ?>

<?php slot('content') ?>

  <?php echo $form->renderFormTag(url_for(array('module' => 'massivechanges', 'action' => 'addSubjectAccessPoints'))) ?>

    <?php echo $form->renderHiddenFields() ?>

    <div id="content">

      <fieldset class="collapsible">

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
      </fieldset>

    </div>

    <section class="actions">
      <ul>
        <li><input class="c-btn c-btn-submit" type="submit" value="<?php echo __('Process') ?>" /></li>
      </ul>
    </section>

  </form>

<?php end_slot() ?>
