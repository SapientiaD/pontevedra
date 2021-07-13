<?php decorate_with('layout_1col.php') ?>

<?php slot('title') ?>

  <div class="alert alert-info">
    <?php echo __('Select clipboard ID and desired fields.') ?>
  </div>

<h1><?php echo __('Massive changes') ?></h1>

<?php end_slot() ?>

<?php slot('content') ?>

  <?php echo $form->renderFormTag(url_for(array('module' => 'massivechanges', 'action' => 'selectClipboardAndFields'))) ?>

    <div id="content">
      <style>
        label {display: inline;}
      </style>

      <fieldset class="collapsible">
        <div class="fieldset-wrapper">
          <?php echo $form->password->label(__('Clipboard ID'))->renderRow() ?>
          <?php echo $form->field ?>
        </div>
      </div>

    <section class="actions">
      <ul>
        <li><input class="c-btn c-btn-submit" type="submit" value="<?php echo __('Next') ?>" /></li>
      </ul>
    </section>

  </form>

<?php end_slot() ?>
