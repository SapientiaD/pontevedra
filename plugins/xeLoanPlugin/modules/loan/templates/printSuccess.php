<?php decorate_with('layout_print.php') ?>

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
            <?php echo render_title($repository) ?><br/>
            <?php echo render_value($repoAddress->street_address) . " - " 
                     . render_value($repoAddress->postal_code) . " "
                     . render_value($repoAddress->city)?><br/>
            <?php echo "Tfno: ".render_value($repoAddress->telephone) ?><br/>
            <?php echo render_value($repoAddress->email) ?><br/>
            <?php echo render_value($repoAddress->website) ?>
        </div>
    </div>
    <div class="clear air"></div>
    <div class="box">
            <img src="../../../images/blue.png" class="backgroundTitle">
            <?php if (isset($resource->returnDate)): ?>
                <div class="supertitle">DEVOLUCIÓN DE PRÉSTAMO</div>
            <?php else: ?>
                <div class="supertitle">ENTREGA DE PRÉSTAMO</div>
            <?php endif; ?>
    </div>
    <div class="clear air"></div>
    <div class="box">           
        <img src="../../../images/blue.png" class="background">
        <div class="title">1. DATOS DO SOLICITANTE</div>
        
        <div class="field left">
            <span class='label'>D/Dna.:</span>
            <span class='content'>
                <?php echo render_value($borrower->contactPerson) . " " . render_value($borrower->firstSurname) . " " . render_value($borrower->secondSurname) ?>
            </span>
        </div>
        <div class="field right">
            <span class='label'><?php echo __('Identification') ?>:</span>
            <span class='content'>
                <?php echo render_value($borrowerDNI); ?>
            </span>
        </div>
        <div class="field left">
            <span class='label'>Enderezo:</span>
            <span class="content"><?php echo render_value($borrower->streetAddress) ?></span>                
        </div>
        <div class="field right">
            <span class='label'>C.P.:</span>
            <span class="content"><?php echo render_value($borrower->postalCode) ?></span>                
        </div>
        <div class="field left">
            <span class='label'>Localidade:</span>
            <span class="content"><?php echo render_value($borrower->getCity(array('cultureFallback' => true))) ?></span>                
        </div>
        <div class="field right">
            <span class='label'>Tlfno:</span>
            <span class="content"><?php echo render_value($borrower->telephone) ?></span>                
        </div>
        
        <div class="field left">
            <span class='label'>e-mail</span>
            <span class="content"><?php echo render_value($borrower->email) ?></span>                
        </div>
        
        <div class="field right">
            <span class='label'>Extension:</span>
            <span class="content"><?php echo render_value($borrower->fax) ?></span>                
        </div>
    </div>
    <div class="box clear">
        <div class="field">
            <span class='label'><?php echo __('Institution') ?></span>
            <span class="content"><?php echo render_value($borrower->institution) ?></span>                
        </div>
        <div class="field">
            <span class='label'><?php echo __('Department') ?></span>
            <span class="content"><?php echo render_value($borrower->department) ?></span>                
        </div>        
    </div>
    <div class="clear air"></div>
    <div class="box">
        <img src="../../../images/blue.png" class="background">
        <div class="title">2. DETALLES DA SOLICITUDE</div>
        <div class="field">
            <span class='label'><?php echo __('Request date') ?></span>
            <span class="content">
                <?php if ($resource->requestDate) { echo render_show_date($resource->requestDate); } ?>
            </span>
        </div>
        <div class="field">
            <span class='label'><?php echo __('Exit date') ?></span>
            <span class="content">
                <?php if ($resource->exitDate) { echo render_show_date($resource->exitDate); } ?>
            </span>        
        </div>
        <div class="field">
            <span class='label'><?php echo __('Return date') ?></span>
            <span class="content">
                <?php if ($resource->returnDate) { echo render_show_date($resource->returnDate); } ?>
            </span>        
        </div>
        <div class="field">
            <span class='label'><?php echo __('Status of the loan') ?></span>
            <span class="content">
                <?php echo render_value($resource->getLoanStatus()) ?>
            </span>        
        </div>
        <div class="field">
            <span class='label'><?php echo __('Type of the loan') ?></span>
            <span class="content">
                <?php echo render_value($resource->getLoanType()); ?>
            </span>        
        </div>
    </div>
    <div class="clear air"></div>
    <div class="box">
        <img src="../../../images/blue.png" class="background">
        <div class="title">3. DETALLES DO PR&Eacute;STAMO</div>
        <div class="field-dinamic">
            <ul>
            <?php foreach ($informationObjects as $informationObject) : ?>
              <li><?php echo $informationObject->levelOfDescription . " - ".
                             $informationObject->identifier ." ".
                             render_title($informationObject)?>
              </li>
            <?php endforeach; ?>
            </ul>
        </div>
    </div>
    <div class="clear air"></div>
    <div class="box">
        <img src="../../../images/blue.png" class="background">
        <div class="title">4. NOTAS</div>
        
        <?php foreach ($notes as $note): ?>
        <div class="field-dinamic"><span class="label">Nota: </span><span class="content">            
            <?php echo render_value($note->getContent(array('cultureFallback' => true))) ?>
            </span>
        </div>
        <?php endforeach; ?>
    </div>    
    <div class="clear air"></div>
    <div class="box">
            <img src="../../../images/blue.png" class="background">            
            <div class="signleft"><span class='label'>Solicitante</span>
                <div class="date"><?php echo $date ?></div>
            </div>
            <div class="signright"><span class='label'>Persoal da institución:</span><span class="content"><?php echo render_value($personal) ?></span></div>
    </div>
    <div class="legal_notes"> 
        Conforme o disposto na Lei Orgánica 15/1999, do 13 de decembro, de protección de datos de carácter persoal, os seus datos serán tratados de xeito confidencial.
        Poderán ser incorporados aos ficheiros dos departamentos da Deputación Provincial de Pontevedra e a outros relacionados con este trámite. En calquera momento poderá exercitar os dereitos de acceso, cancelación, rectificación e oposición comunicándoo mediante escrito que deberá presentar no Rexistro da Deputación.
    </div>
</div>
