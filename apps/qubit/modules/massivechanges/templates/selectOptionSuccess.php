<?php decorate_with('layout_1col.php') ?>

<?php slot('title') ?>

<div class="alert alert-info">
	<?php echo __('Select action.') ?>
	<?php echo __('"Upgrade the field" updates the field and "Find and replace" searches the field for a string and replaces with the provided value.') ?>
</div>

<h1><?php echo __('Massive changes') ?></h1>

<?php end_slot() ?>

<?php slot('content') ?>

<?php echo $form->renderFormTag(url_for(array('module' => 'massivechanges', 'action' => 'selectOption'))) ?>


<div id="content">


	<fieldset class="collapsible">
		<?php echo $form->password ?>
		<?php echo $form->field ?>
		<?php echo $form->fieldType ?>

		<div class="fieldset-wrapper">
			<?php echo $form->action->label(__('Select action'))->renderRow() ?>
		</div>

	</fieldset>

</div>
<section class="actions">
	<ul>
		<li><input class="c-btn c-btn-submit" type="submit" value="<?php echo __('Next') ?>" /></li>
	</ul>
</section>

</form>

<?php end_slot() ?>
