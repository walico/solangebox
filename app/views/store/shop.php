<?php
$crumb = $crumb ?? ($on_sale ? 'Sale' : 'Products');
$shelf_card = true;
$action = url('shop');
require ROOT_PATH . '/app/views/partials/catalog.php';
