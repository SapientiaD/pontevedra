<!DOCTYPE html>
<?php $path = sfConfig::get('sf_relative_url_root', preg_replace('#/[^/]+\.php5?$#', '', isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : (isset($_SERVER['ORIG_SCRIPT_NAME']) ? $_SERVER['ORIG_SCRIPT_NAME'] : ''))) ?>
<html>

  <head>
    <title>Error</title>
    <link rel="stylesheet" type="text/css" href="<?php echo $path ?>/plugins/arDominionPlugin/css/main.css"/>
  </head>

  <body class="yui-skin-sam admin error">

    <div id="wrapper" class="container">

      <section class="admin-message" id="error-404">

        <h2>
          <img alt="" src="<?php echo $path ?>/images/logo.png"/>
          Vaia! Produciuse un erro
        </h2>

        <p>
          Sentímolo, algo foi mal.<br/>
          O servidor devolveu un <code><?php echo $code ?> <?php echo $text ?></code>.
        </p>

        <div class="tips">
          <p>Por favor, volva a intentalo mais tarde.</p>
          <p>Mais info ou calquer consulta no Teléfono 986 804 100.</p>
          <p>Desculpe polas molestias</p>
        </div>

      </section>

    </div>

  </body>

</html>
