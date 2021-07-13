<?php echo '<?' ?>xml version="1.0" encoding="utf-8" ?>
<xeLoanApi>
    <responseDate><?php echo $date ?></responseDate>
    <response>
        <status>OK</status>
        <idLoan><?php echo render_value($idLoan);?></idLoan>
        <referenceCode><?php echo htmlentities(render_title($resource)) ?></referenceCode>
    </response>
</xeLoanApi>