<?php use_helper('Text') ?>

<article class="search-result">
  <div class="search-result-description">
    <article class="search-result">
      <ul class="result-details">
        <li class="title-loan-result-details"><?php echo link_to(get_search_i18n($doc, 'name', array('allowEmpty' => false, 'culture' => $culture)), array('module' => 'physicalobject', 'slug' => $doc['slug'])) ?></li>
        <li class="type"><?php echo QubitTerm::getById($doc['type_id'])->getName(array('culture' => $culture)); ?></li>
        <li class="type"><?php echo QubitTerm::getById($doc['type_storage'])->getName(array('culture' => $culture)); ?></li>
        <li class="type"><?php echo $doc['physical_identifier']; ?></li>
        <li><?php echo get_search_i18n($doc, 'location', array('alloEmpty' => false, 'culture' => $culture)); ?></li>
      </ul>
    </article>
  </div>
</article>
