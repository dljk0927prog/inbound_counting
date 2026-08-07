<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
ensure_inbound_requests_table();
echo "Inbound requests migration done.\n";
