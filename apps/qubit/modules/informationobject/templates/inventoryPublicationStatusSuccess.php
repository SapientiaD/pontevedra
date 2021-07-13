<?php decorate_with('layout_print') ?>
<div id="header">
<div id="logo">
    <?php if ($repository->existsLogo()): ?>
        <?php echo image_tag($repository->getLogoPath()) ?>
    <?php else: ?>
        <h2><?php echo render_title($repository) ?></h2>
    <?php endif; ?>
</div>

<div id="rte">
    <span class="titleRepo">    <?php echo render_title($repository) ?><br/></span>
    <?php echo render_value($repoAddress->street_address) . " - "
             . render_value($repoAddress->postal_code) . " "
             . render_value($repoAddress->city)?><br/>
    <?php echo "Tfno: ".render_value($repoAddress->telephone) ?><br/>
    <?php echo render_value($repoAddress->email) ?><br/>
    <?php echo render_value($repoAddress->website) ?>
</div>
</div>
<div class="titleBoxList"></div>
<?php echo render_inventory_publication_status($inventory); ?>
