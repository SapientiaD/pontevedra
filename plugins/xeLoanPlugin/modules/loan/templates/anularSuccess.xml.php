<?php echo '<?' ?>xml version="1.0" encoding="utf-8" ?>
<xeLoanApi>
    <responseDate><?php echo $date ?></responseDate>
    <response>
        <status>OK</status>
        <idLoan><?php echo render_value($idLoan);?></idLoan>
        <status><?php echo render_title($status) ?></status>
    </response>
</xeLoanApi>