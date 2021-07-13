
 <article class="search-result">
    <ul class="result-details">
        <li class="title"><?php echo link_to($doc['identifier'], array('module' => 'loan', 'action' => 'index', 'slug' => $doc['slug'])) ?></li>
        <li class="level-description"><?php echo QubitTerm::getById($doc['loanTypeId'])->getName(array('culture'=>$culture)); ?></li>
        <li class="reference-code"><?php echo QubitTerm::getById($doc['statusTypeId'])->getName(array('culture'=>$culture)); ?></li>
        <p class="borrower">
            <?php echo link_to(get_search_i18n($doc['borrower'], 'institutionResponsibleIdentifier'),
                                               array('module' => 'borrower', 'slug' => $doc['borrower']['slug']));
                  echo " " . $doc['borrower']['contactInformations'][0]['contactPerson'] .
                       " " . $doc['borrower']['contactInformations'][0]['firstSurname'] .
                       " " . $doc['borrower']['contactInformations'][0]['secondSurname'];
            ?>
        </p>
        <ul>
            <?php foreach($doc['informationObjects'] as $io) :?>
            <li class="reference-code"><?php echo $io; ?></li>
            <?php endforeach; ?>
        </ul>
        <li class="dates">
                <?php if (isset($doc['requestDate'])) { echo __('Request date') .":". date('Y-m-d',strtotime($doc['requestDate'])); } ?>
                <?php if (isset($doc['exitDate'])) { echo __('Exit date').":". date('Y-m-d',strtotime($doc['exitDate'])); } ?>
                <?php if (isset($doc['returnDate'])) { echo  __('Return date').":". date('Y-m-d',strtotime($doc['returnDate'])); } ?>
        </li>
    </ul>
</article>
