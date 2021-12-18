<?php use_helper('Text') ?>

<article class="search-result">
  <div class="search-result-description">

	<?php $authorizedFormOfName = render_title(get_search_i18n($doc, 'authorizedFormOfName')) ?>
	<p class="title"><?php echo $authorizedFormOfName; ?></p>
	<ul class="result-details">
      <li class="reference-code"><?php echo $doc['identifier']; ?></li>
	</ul>

  </div>
</article>
