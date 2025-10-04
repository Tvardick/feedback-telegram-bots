<?php

$finder = PhpCsFixer\Finder::create()
    ->exclude('somedir')
    ->notPath('src/Symfony/Component/Translation/Tests/fixtures/resources.php')
    ->in(__DIR__)
;

$config = new PhpCsFixer\Config();
return $config->setRules([
        '@PSR12' => true,
    ])
    ->setFinder($finder)
;
// to do for php-cs-fixer
// mkdir -p tools/php-cs-fixer
// composer require --working-dir=tools/php-cs-fixer friendsofphp/php-cs-fixer
