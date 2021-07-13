<?php decorate_with('layout_1col.php') ?>

<?php slot('title') ?>

  <div class="alert alert-info">
    <?php echo __('Update the selected field.') ?>
    <?php echo __("The change affects the clipboard descriptions depending on the option selected.") ?>
    <?php echo __("Clipboard") ?>
    <?php echo __($params['password']) . "." ?>
  </div>

  <h1><?php echo __('Massive changes') ?></h1>
  <h2><?php echo __('Search and replace') . " - " . __($params['field'])  ?></h2>

<?php end_slot() ?>

<?php slot('content') ?>

  <?php echo $form->renderFormTag(url_for(array('module' => 'massivechanges', 'action' => 'editSearchAndReplace'))) ?>
    <?php echo $form->renderHiddenFields() ?>

    <div id="content">

      <fieldset class="collapsible">

        <div class="fieldset-wrapper">
          <?php echo $form->option->label(__('Options'))->renderRow() ?>
          <?php echo $form->caseSensitive->label(__('Case sensitive'))->renderRow() ?>
        </div>

        <div class="fieldset-wrapper">
          <?php echo $form->search->label(__('Search'))->renderRow() ?>
        </div>

        <div class="fieldset-wrapper">
          <?php echo $form->replace->label(__('Replace'))->renderRow() ?>
          <?php if ($params['field'] == 'title') : ?>
            <?php echo $form->concatenateTitle->label(__('Concatenate date to title'))->renderRow() ?>
          <?php endif; ?>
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
