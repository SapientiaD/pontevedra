<article class="search-result">
  <ul class="result-details">
    <li class="title-loan-result-details">
      <?php echo link_to(get_search_i18n($doc, 'name', array('allowEmpty' => false, 'culture' => $culture)), array('module' => 'physicalobject', 'slug' => $doc['slug'])) ?>
    </li>
    <li class="type"><?php if (QubitTerm::getById($doc['type_id'])) {echo QubitTerm::getById($doc['type_id'])->getName(array('culture' => $culture)); } else echo $doc['type_id'];?></li>
    <li class="type"><?php if (QubitTerm::getById($doc['type_storage'])) {echo QubitTerm::getById($doc['type_storage'])->getName(array('culture' => $culture));} else echo $doc['type_storage'];?></li>
    <li class="type"><?php echo $doc['physical_identifier']; ?></li>
    <li><?php echo get_search_i18n($doc, 'location', array('alloEmpty' => false, 'culture' => $culture)); ?></li>
  </ul>
</article>
