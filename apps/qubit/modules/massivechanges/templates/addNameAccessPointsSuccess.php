<?php decorate_with('layout_1col.php') ?>

<?php slot('title') ?>

  <div class="alert alert-info">
    <?php echo __('Add name access point.') ?>
    <?php echo __('The change affects all clipboard descriptions') ?>
    <?php echo __($params['password']) . "." ?>
  </div>

  <h1><?php echo __('Massive changes') ?></h1>
  <h2><?php echo __('Add access point') ?></h2>
<?php end_slot() ?>

<?php slot('content') ?>

  <?php echo $form->renderFormTag(url_for(array('module' => 'massivechanges', 'action' => 'addNameAccessPoints'))) ?>

    <?php echo $form->renderHiddenFields() ?>

    <div id="content">

      <fieldset class="collapsible">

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
      </fieldset>

     </div>

    <section class="actions">
      <ul>
        <li><input class="c-btn c-btn-submit" type="submit" value="<?php echo __('Process') ?>" /></li>
      </ul>
    </section>

  </form>

<?php end_slot() ?>
