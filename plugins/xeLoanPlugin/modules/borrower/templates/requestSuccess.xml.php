<?php echo '<?' ?>xml version="1.0" encoding="utf-8" ?>
<xeLoanApi>
    <responseDate><?php echo $date ?></responseDate>
    <response>
        <status><?php echo $statusResponse ?></status>
        <idBorrower><?php echo render_value($idBorrower);?></idBorrower>
    </response>
</xeLoanApi>
