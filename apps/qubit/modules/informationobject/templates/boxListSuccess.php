<?php decorate_with('layout_print') ?>
<div id="wrapper">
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
<div class="titleBoxList"><?php echo __('List of boxes from') . " " . render_value($resource->referenceCode) . " " . render_title($resource) ?>
<?php foreach ($resource->getDates() as $item): ?>
    <?php echo " (". Qubit::renderDateStartEnd($item->getDate(array('cultureFallback' => true)), $item->startDate, $item->endDate) .")" ?>
<?php endforeach; ?>
    <span class="levelOfDescription"> <?php echo render_value($resource->levelOfDescription) ?> </span>
    <span class="institutionResponsibleIdentifier"> <?php echo render_value($resource->getInstitutionResponsibleIdentifier(array('cultureFallback' => true))) ?></span>
</div>

<div class="total"><?php echo __('Total boxes') . " : ". $totalBoxes . " // ". __('Total expedients') . " : " . $totalItems; ?> </div>

<?php $previo=0; $salto = array(); foreach ($listOfBoxes as $key => $value): ?>
  <?php if ($value['type'] === 'box'): ?>
<div class="box level_1"><?php echo __('Box') . " " . $value['value'] ?>

    <?php if (($value['value'] - $previo) > 1) : ?>
        <?php $salto[] = $value['value']; ?>
    <?php endif; $previo = $value['value']; ?>

</div>

  <?php elseif ($value['type'] === 'exp'): ?>
    <div class="box level_2">Exp: <?php echo $value['value']; ?> </div>
  <?php elseif ($value['type'] === 'item'): ?>
    <div class="exp level_3">
        Exp: <?php echo $value['identifier'] . " - " .
                link_to($value['depo'], array('module' => 'informationobject', 'action' => 'browse', 'topLod' => '0', 'query' => trim($value['depo'],'"')), array('target' => 'blank')) ?>
        <?php echo " | " . $value['title'] ?>
    </div>
  <?php endif; ?>

<?php endforeach; ?>

<?php foreach ($salto as $step): ?>
    <div style="visibility: hidden;"><?php echo $step; ?></div>
<?php endforeach; ?>
</div>
