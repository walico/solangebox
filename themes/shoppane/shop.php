<?php
$crumb = $crumb ?? ($on_sale ? 'Sale' : 'Products');
$shelf_card = true;
$action = url('shop');
require theme_path('partials/catalog');
