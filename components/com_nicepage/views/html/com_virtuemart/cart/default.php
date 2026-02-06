<?php

use NP\Factory as NpFactory;

$data = array(
    'cartComponent' => $this,
);

$page = NpFactory::getTemplate('cart');
$page->setTemplateData($data);
$page->buildPageElements();
echo $page->getHtml();
