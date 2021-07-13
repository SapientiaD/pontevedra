<?php echo '<?' ?>xml version="1.0" encoding="utf-8" ?>
<xeLoanApi>
    <responseDate><?php echo $date ?></responseDate>
    <response>
        <borrower>
            <cardnumber><?php echo render_value($cardnumber) ?></cardnumber>
            <idBorrower><?php echo render_value($borrower->id) ?></idBorrower>
        </borrower>
    </response>
</xeLoanApi>
