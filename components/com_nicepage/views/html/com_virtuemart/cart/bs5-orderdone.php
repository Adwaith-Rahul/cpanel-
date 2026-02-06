<?php

use NP\Factory as NpFactory;

$page = NpFactory::getTemplate('ThankYou', true);
$page->setTemplateData(array());
$page->buildPageElements();
echo $page->getHtml();
