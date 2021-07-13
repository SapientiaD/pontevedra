<?php
$sf_response->setHttpHeader('Content-Disposition', "attachment; filename=report.csv");
echo render_inventory_publication_status_csv($inventory);