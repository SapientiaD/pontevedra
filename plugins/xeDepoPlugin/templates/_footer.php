<footer>

  <?php if (QubitAcl::check('userInterface', 'translate')) : ?>
    <?php echo get_component('sfTranslatePlugin', 'translate') ?>
  <?php endif; ?>

  <?php echo get_component_slot('footer') ?>

  <div class="copi">
      <div class="info-footer" id="footer-img">
        <?php
          $logo_footer = '/images/logo-footer.png';
          echo image_tag($logo_footer, array('width' => 195));
        ?>
      </div>
      <div class="info-footer">
        <p>Copyright © 2023. Deputación de Pontevedra. 
            <a href="https://www.depo.gal/web/edepo/mapa-web" title="Mapa web"> Mapa Web</a> | 
            <a href="https://www.depo.gal/web/edepo/aviso-legal" title="Aviso legal">Aviso legal</a> | 
            <a href="https://www.depo.gal/web/edepo/declaracion-de-accesibilidade" title="Accesibilidade"> Accesiblidade</a> | 
            <a href="https://www.depo.gal/web/edepo/aviso-proteccion-de-datos" title="Protección de datos">Protección de datos</a> | 
            <a href="https://www.depo.gal/web/edepo/politica-de-cookies" title="Política de cookies">Política de cookies</a> | 
            <a href="https://www.depo.gal/web/edepo/formulario-de-contacto" title="Contacto">Contacto</a>  |
            <a href="https://www.depo.gal/web/edepo/outras-webs" class="enlace_webs"> Outras webs da Deputación</a></p>
        <p>
            Pazo provincial. Avda. Montero Ríos, s/n, 36071 Pontevedra ES 
            <span class="fa fa-id-card" aria-hidden="true" aria-label="NIF"></span> 
            P3600000H 
            <span class="fa fa-phone" aria-hidden="true" aria-label="Telefono"></span> 
            +34 986 804 100 
            <span class="fa fa-laptop" aria-hidden="true" aria-label="DIR3"></span> 
            DIR3 LA0006111  
        </p>
      </div>
  </div>

  <div id="print-date">
    <?php echo __('Printed: %d%', array('%d%' => date('Y-m-d'))) ?>
  </div>

</footer>

<?php $gaKey = sfConfig::get('app_google_analytics_api_key', '') ?>
<?php if (!empty($gaKey)) : ?>
  <script>
    window.ga = window.ga || function() {
      (ga.q = ga.q || []).push(arguments)
    };
    ga.l = +new Date;
    ga('create', '<?php echo $gaKey ?>', 'auto');
    <?php include_slot('google_analytics') ?>
    ga('send', 'pageview');
  </script>
  <script async src='https://www.google-analytics.com/analytics.js'></script>
<?php endif; ?>
