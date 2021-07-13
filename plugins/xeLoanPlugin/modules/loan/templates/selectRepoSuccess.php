<?php decorate_with('layout_1col.php') ?>
<?php slot('title') ?>

<h1><?php echo __("Select repository"); ?></h1>
<?php end_slot() ?>
<?php slot('content') ?>
<section id="content">
<fieldset class="collapsible" id="selecRepos">
    <?php foreach ($repositories as $repoId => $repoTitle) : ?>
        <div class="row">
        <span class="span1"></span>
        <span class="span10">- <?php echo link_to($repoTitle, array('module' => 'loan', 'action' => 'add', 'repos' => $repoId)) ?></span>
        </div>
    <?php endforeach; ?>
</fieldset>
</section>
<?php end_slot('content'); ?>
