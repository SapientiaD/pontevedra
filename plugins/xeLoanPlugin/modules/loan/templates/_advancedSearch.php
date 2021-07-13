<section class="advanced-search-section">

  <a href="#" class="advanced-search-toggle <?php echo $show ? 'open' : '' ?>" aria-expanded="<?php echo $show ? 'true' : 'false' ?>"><?php echo __('Advanced search options') ?></a>

  <div class="advanced-search animateNicely" <?php echo !$show ? 'style="display: none;"' : '' ?>>

    <?php echo $form->renderFormTag(url_for(array('module' => 'loan', 'action' => 'browse')), array('name' => 'advanced-search-form', 'method' => 'get')) ?>

    <?php foreach ($hiddenFields as $name => $value): ?>
      <input type="hidden" name="<?php echo $name ?>" value="<?php echo $value ?>" />
    <?php endforeach; ?>

    </form>

  </div>
</section>
