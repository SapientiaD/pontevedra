<?php echo '<?' ?>xml version="1.0" encoding="utf-8" ?>
<xeLoanApi>
    <responseDate><?php echo $date ?></responseDate>
    <response>
        <?php if (!isset($sf_request->errorMsg)): ?>
            <error code="<?php echo $sf_request->errorCode ?>"/>
        <?php else: ?>
            <error code="<?php echo $sf_request->errorCode ?>"><?php echo $sf_request->errorMsg ?></error>
        <?php endif ?>
    </response>
</xeLoanApi>
