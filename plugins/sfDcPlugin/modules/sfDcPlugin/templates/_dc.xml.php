<oai_dc:dc xmlns="http://purl.org/dc/elements/1.1/"
    xmlns:oai_dc="http://www.openarchives.org/OAI/2.0/oai_dc/"
    xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
    xsi:schemaLocation="http://www.openarchives.org/OAI/2.0/oai_dc/ http://www.openarchives.org/OAI/2.0/oai_dc.xsd">

  <title><![CDATA[<?php echo $resource->title ?>]]></title>

  <?php foreach ($ancestor->getCreators() as $itemAncestor): ?>
          <?php if (0 < count($resource->getCreators())): ?>
            <?php foreach ($resource->getCreators() as $item): ?>
              <creator><![CDATA[<?php echo $item ?>]]></creator>
            <?php endforeach; ?>
          <?php else: ?>
              <creator><![CDATA[<?php echo $itemAncestor ?>]]></creator>
          <?php endif; ?>
 <?php endforeach; ?>

  <creator><![CDATA[<?php echo $institutionCreator ?>]]></creator>

  <?php foreach ($dc->subject as $item): ?>
    <subject><![CDATA[<?php echo $item ?>]]></subject>
  <?php endforeach; ?>

  <?php foreach ($dc->subject as $item): ?>
        <?php if (isset($item->otherNames)) : ?>
            <?php foreach ($item->otherNames as $otherName): ?>
                <subject><![CDATA[K#<?php echo __('%1%', array('%1%' => render_title($otherName))) ?>]]></subject>
            <?php endforeach; ?>
        <?php else : ?>
            <subject><![CDATA[<?php echo $item ?>]]></subject>
        <?php endif; ?>
  <?php endforeach; ?>

  <?php foreach ($dc->contributor as $item): ?>
    <contributor><![CDATA[<?php echo $item ?>]]></contributor>
  <?php endforeach; ?>

  <description><![CDATA[<?php echo $resource->scopeAndContent ?>]]></description>

  <?php foreach ($resource->getPublishers() as $item): ?>
    <publisher><![CDATA[<?php echo $item ?>]]></publisher>
  <?php endforeach; ?>

  <?php foreach ($resource->getContributors() as $item): ?>
    <contributor><![CDATA[<?php echo $item ?>]]></contributor>
  <?php endforeach; ?>

  <?php foreach ($dc->date as $item): ?>
    <date><![CDATA[<?php echo $item ?>]]></date>
  <?php endforeach; ?>

  <?php foreach ($dc->type as $item): ?>
    <type><![CDATA[<?php echo $item ?>]]></type>
  <?php endforeach; ?>
  <type><![CDATA[<?php echo render_value($resource->levelOfDescription) ?>]]></type>

  <?php foreach ($dc->format as $item): ?>
    <format><![CDATA[<?php echo $item ?>]]></format>
  <?php endforeach; ?>

  <?php
    //Hack. All digital objects in DEPO are of mimetype image/jpeg
    if ($digitalized) : ?>
    <format>image/jpeg</format>
  <?php endif; ?>

  <identifier><![CDATA[<?php echo $institutionIdentifier ?>]]></identifier>

  <source><![CDATA[<?php echo $resource->locationOfOriginals ?>]]></source>

  <source><![CDATA[<?php echo $levelsChain ?>]]></source>
  <source><![CDATA[<?php echo "RC#".render_value($isad->referenceCode) ?>]]></source>
  <source><![CDATA[<?php echo "LI#".$resource->identifier ?>]]></source>
    <source><![CDATA[<?php echo "DI#" . ($resource->digitalized(true) ? 'Yes' : 'No') ?>]]></source>


  <?php foreach ($resource->language as $code): ?>
    <language xsi:type="dcterms:ISO639-3"><?php echo strtolower($iso639convertor->getID3($code)) ?></language>
  <?php endforeach; ?>
  <?php foreach ($resource->languageOfDescription as $code): ?>
    <language xsi:type="dcterms:ISO639-3">L<?php echo format_language($code) ?></language>
  <?php endforeach; ?>

  <?php if (isset($resource->repository)): ?>
    <relation><![CDATA[<?php echo url_for(array($resource->repository, 'module' => 'repository'), true) ?>]]></relation>
    <relation><![CDATA[<?php echo $resource->repository ?>]]></relation>
  <?php endif; ?>

  <?php if (isset($relations)): ?>
    <?php foreach ($relations as $item): ?>
        <relation><![CDATA[<?php echo $item ?>]]></relation>
    <?php endforeach; ?>
  <?php endif; ?>

  <?php foreach ($dc->coverage as $item): ?>
    <coverage><![CDATA[<?php echo $item ?>]]></coverage>
  <?php endforeach; ?>

  <rights><![CDATA[<?php echo $resource->accessConditions ?>]]></rights>

</oai_dc:dc>
