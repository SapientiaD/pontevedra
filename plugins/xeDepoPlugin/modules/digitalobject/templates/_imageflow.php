<?php use_helper('Text') ?>

<?php if (isset($objects) && count($objects) > 0) : ?>

  <script type="text/javascript">
    //<![CDATA[
    function alertFunction() {
      var r = confirm("<?php echo __("Downloading the PDF may take a long time.") ?>");
      if (r == true) {
        window.open("<?php echo $pdf ?>", "_blank");
      }
    }
    //]]>
  </script>

  <div class="jcarousel-container">

    <div class="jcarousel-wrapper">
      <p class="jcarousel-pdf"><img src="../images/pdf.png"><a href="#" onclick="alertFunction();return false"><?php echo __("Link to pdf file") ?></a> </p>

      <div class="connected-carousels">
        <div class="main-carousel-wrapper">
          <div class="main-carousel" data-jcarousel="true">
            <ul id="lightgallery">
              <?php foreach ($objects as $item) : ?>
                <li data-src="<?php echo $item['reference'] ?>">
                  <p>
                    <?php echo image_tag(
                      $item['thumbnail'],
                      array(
                        'longdesc' => $item['reference'],
                        'alt'      => $item['ruta']
                      )
                    ); ?>
                    </a>
                  </p>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>
          <a href="#" class="jcarousel-control-prev main-carousel-prev" data-jcarouselcontrol="true">‹</a>
          <a href="#" class="jcarousel-control-next main-carousel-next" data-jcarouselcontrol="true">›</a>
        </div>
        <div class="navigation-carousel-wrapper">
          <div class="navigation-carousel">
            <ul>
              <?php foreach ($objects as $index => $item) : ?>
                <li><a href="#"><?php echo $index + 1; ?></a></li>
              <?php endforeach; ?>
            </ul>
          </div>
          <a href="#" class="jcarousel-control-prev navigation-carousel-prev" data-jcarouselcontrol="true">‹</a>
          <a href="#" class="jcarousel-control-next navigation-carousel-next" data-jcarouselcontrol="true">›</a>
        </div>
        <div class="main-carousel-counter">
          <span data-total="<?php echo count($objects); ?>">1 de <?php echo count($objects); ?></span>
        </div>
      </div>

    </div>

    <?php if (isset($limit) && $limit < $total) : ?>
      <div class="result-count">
        <?php echo __('Results %1% to %2% of %3%', array('%1%' => 1, '%2%' => $limit, '%3%' => $total)) ?>
        <a href="<?php echo url_for(array('module' => 'digitalobject', 'action' => 'browse', 'slug' => $resource->slug)) ?>"><?php echo __('Show all') ?></a>
      </div>
    <?php endif ?>

  </div>
<?php endif ?>

<script type="text/javascript">
  var lightgallery = jQuery.noConflict();
  lightgallery(document).ready(function() {
    lightgallery("#lightgallery").lightGallery();
  });
</script>
