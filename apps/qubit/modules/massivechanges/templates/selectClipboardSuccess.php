<?php decorate_with('layout_1col.php') ?>

<?php slot('title') ?>

  <div class="alert alert-info">
    <?php echo __('Select the ID of the saved clipboard.') ?>
    <?php echo __('In the "Field" selector, enter the name of the field.') ?>
  </div>

  <h1><?php echo __('Massive changes') ?></h1>

	<?php end_slot() ?>

	<?php slot('content') ?>

  <?php echo $form->renderFormTag(url_for(array('module' => 'massivechanges', 'action' => 'selectClipboard'))) ?>

    <?php echo $form->renderHiddenFields() ?>

    <div id="content">

      <fieldset class="collapsible">

        <div class="fieldset-wrapper">
          <?php echo $form->password->label(__('Clipboard ID'))->renderRow() ?>
        </div>

        <div class="fieldset-wrapper">
          <?php echo $form->field->label(__('Field'))->renderRow() ?>
        </div>

      </fieldset>

    </div>

    <section class="actions">
      <ul>
        <li><input class="c-btn c-btn-submit" type="submit" value="<?php echo __('Next') ?>"/></li>
      </ul>
    </section>

  </form>

<?php end_slot() ?>
