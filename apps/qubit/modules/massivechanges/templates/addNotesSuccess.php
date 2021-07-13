<?php decorate_with('layout_1col.php') ?>

<?php slot('title') ?>

  <div class="alert alert-info">
    <?php echo __('Add Note. ') ?>
    <?php echo __('Record specialized or other important information not accommodated by any of the defined elements of description. (ISAD 3.6.1)') ?>
  </div>

  <h1><?php echo __('Massive changes') ?></h1>
  <h2><?php echo __('Add note') ?></h2>

<?php end_slot() ?>

<?php slot('content') ?>

  <?php echo $form->renderFormTag(url_for(array('module' => 'massivechanges', 'action' => 'addNotes'))) ?>

    <?php echo $form->renderHiddenFields() ?>

    <div id="content">

      <fieldset class="collapsible">

        <div class="fieldset-wrapper">
          <?php echo $form->noteContent->label(__('Nota'))->renderRow() ?>
        </div>

      </fieldset>

    </div>

    <section class="actions">
      <ul>
        <li><input class="c-btn c-btn-submit" type="submit" value="<?php echo __('Ok') ?>" /></li>
      </ul>
    </section>

  </form>

<?php end_slot() ?>
