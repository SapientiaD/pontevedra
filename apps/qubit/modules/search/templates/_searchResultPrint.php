<?php use_helper('Text') ?>

<article class="search-result">

  <div class="search-result-description">

    <p class="title"><?php echo get_search_i18n($doc, 'title') ?></p>

    <ul class="result-details">

      <?php if (
        '1' == sfConfig::get('app_inherit_code_informationobject', 1)
        && isset($doc['referenceCode']) && !empty($doc['referenceCode'])
      ) : ?>
        <li class="reference-code"><?php echo $doc['referenceCode'] ?></li>
      <?php elseif (isset($doc['identifier']) && !empty($doc['identifier'])) : ?>
        <li class="reference-code"><?php echo $doc['identifier'] ?></li>
      <?php endif; ?>

      <?php if (isset($doc['levelOfDescriptionId']) && !empty($doc['levelOfDescriptionId'])) : ?>
        <li class="level-description"><?php echo QubitCache::getLabel($doc['levelOfDescriptionId'], 'QubitTerm') ?></li>
      <?php endif; ?>

      <?php if (isset($doc['dates'])) : ?>
        <?php foreach ($doc['dates'] as $date) : ?>
          <?php if (
            isset($date['startDateString'])
            || isset($date['endDateString'])
            || null != get_search_i18n($date, 'date')
          ) : ?>

            <li class="dates"><?php echo Qubit::renderDateStartEnd(
                                get_search_i18n($date, 'date'),
                                isset($date['startDateString']) ? $date['startDateString'] : null,
                                isset($date['endDateString']) ? $date['endDateString'] : null
                              ) ?></li>

            <?php break; ?>

          <?php endif; ?>
        <?php endforeach; ?>
      <?php endif; ?>

      <?php if (isset($doc['publicationStatusId']) && (QubitTerm::PUBLICATION_STATUS_PRIVATE_ID == $doc['publicationStatusId'] || QubitTerm::PUBLICATION_STATUS_DRAFT_ID == $doc['publicationStatusId'])) : ?>
        <li class="publication-status"><?php echo QubitCache::getLabel($doc['publicationStatusId'], 'QubitTerm') ?></li>
      <?php endif; ?>

    </ul>

    <?php if (null !== $scopeAndContent = get_search_i18n($doc, 'scopeAndContent')) : ?>
      <p><?php echo truncate_text($scopeAndContent, 250) ?></p>
    <?php endif; ?>

    <?php if (null !== $creationDetails = get_search_creation_details($doc)) : ?>
      <p class="creation-details"><?php echo $creationDetails ?></p>
    <?php endif; ?>

    <p class="institutionResponsibleIdentifier"><span><?php echo get_search_i18n($doc, 'institutionResponsibleIdentifier') ?></span></p>

  </div>

</article>
