<?php echo '<?' ?>xml version="1.0" encoding="utf-8" ?>
<xeLoanApi>
    <responseDate><?php echo $date ?></responseDate>
    <response>
    <?php foreach (QubitRelation::getRelationsByObjectId($idBorrower, array('typeId' => QubitTerm::BORROWER_ID)) as $relationSubjectLoan): ?>
        <?php if (in_array($relationSubjectLoan->subject->statusTypeId,array(QubitTerm::LOAN_STATUS_LOANED, QubitTerm::LOAN_STATUS_REQUESTED, QubitTerm::LOAN_STATUS_RETURNED))) :?>
        <loan>
            <idLoan><?php echo render_value($relationSubjectLoan->subject->id) ?></idLoan>
            <identifier><?php echo htmlentities(render_title($relationSubjectLoan->subject)) ?></identifier>
            <status><?php echo render_value($relationSubjectLoan->subject->getLoanStatus()) ?></status>
            <requestDate><?php echo render_value($relationSubjectLoan->subject->requestDate) ?></requestDate>

                    <?php foreach (QubitRelation::getRelationsByObjectId($relationSubjectLoan->subject->id, array('typeId' => QubitTerm::LOAN_ID)) as $relationSubjectIo): ?>
                        <informationObject>
                            <institutionIdentifier>
                                <?php echo render_value($relationSubjectIo->subject->digitalIdentifier) ?>
                            </institutionIdentifier>
                            <levelOfDescription>
                                <?php echo render_value($relationSubjectIo->subject->levelOfDescription) ?>
                            </levelOfDescription>
                            <identifier>
                                <?php echo $relationSubjectIo->subject->identifier ?>
                            </identifier>
                            <title>
                                <?php echo $relationSubjectIo->subject ?>
                            </title>
                        </informationObject>
                    <?php endforeach; ?>

            <notes>
                <?php foreach ($relationSubjectLoan->subject->getNotesByType(array('noteTypeId' => QubitTerm::GENERAL_NOTE_ID)) as $item): ?>
                <publicNote><?php echo htmlentities($item->getContent(array('cultureFallback' => true))) ?></publicNote>
                <?php endforeach; ?>

                <?php foreach ($relationSubjectLoan->subject->getNotesByType(array('noteTypeId' => QubitTerm::LOAN_PRIVATE_NOTE_ID)) as $item): ?>
                <privateNote><?php echo htmlentities($item->getContent(array('cultureFallback' => true))) ?></privateNote>
                <?php endforeach; ?>
            </notes>

        </loan>
        <?php endif; ?>
    <?php endforeach; ?>
    </response>
</xeLoanApi>
