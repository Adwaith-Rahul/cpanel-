<?php

use NP\Factory as NpFactory;

$page = NpFactory::getTemplate('ThankYou');
$page->setTemplateData(array());
$page->buildPageElements();
echo $page->getHtml();
