<?php

use NP\Factory as NpFactory;

$data = array(
    'checkoutComponent' => $this,
);

$page = NpFactory::getTemplate('checkout');
$page->setTemplateData($data);
$page->buildPageElements();
echo $page->getHtml();
