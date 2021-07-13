<?php use_helper('Text') ?>


 <article class="search-result">
    <div class="search-result-description">
        <p class="title"><?php echo $doc['identifier']; ?> - <?php echo $doc['repository']['i18n'][$culture]['authorizedFormOfName']; ?></p>
        <ul class="result-details">
          <li class="reference-code"><?php echo QubitTerm::getById($doc['statusTypeId'])->getName(array('culture'=>$culture)); ?></li>
          <li class="level-description"><?php echo QubitTerm::getById($doc['loanTypeId'])->getName(array('culture'=>$culture)); ?></li>
          <li class="dates">
               <?php if (isset($doc['requestDate'])) { echo __('Request date') .": ". date('Y-m-d',strtotime($doc['requestDate'])); } ?>
          </li>
          <li class="dates">
               <?php if (isset($doc['exitDate'])) { echo __('Exit date').": ". date('Y-m-d',strtotime($doc['exitDate'])); } ?>
          </li>
          <li class="dates">
               <?php if (isset($doc['returnDate'])) { echo  __('Return date').": ". date('Y-m-d',strtotime($doc['returnDate'])); } ?>
          </li>
        </ul>
        <p class="borrower">
            <p class="institutionResponsibleIdentifier">
                <?php $depo = get_search_i18n( $doc['borrower'], 'institutionResponsibleIdentifier'); ?>
                <?php if (!empty($depo)): ?>
                  <span><?php echo $depo; ?></span>
                <?php endif; ?>

                <?php  echo " " . $doc['borrower']['contactInformations'][0]['contactPerson'] .
                       " " . $doc['borrower']['contactInformations'][0]['firstSurname'] .
                       " " . $doc['borrower']['contactInformations'][0]['secondSurname'];
            ?>
            </p>

        </p>

            <?php foreach($doc['informationObjects'] as $io) :?>
            <p class="reference-code"><?php echo $io; ?></p>
            <?php endforeach; ?>


    </div>
</article>
