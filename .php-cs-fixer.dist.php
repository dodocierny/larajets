<?php

declare(strict_types=1);

$finder = (new PhpCsFixer\Finder())
    ->in(__DIR__)
    ->exclude(['vendor', 'storage', 'bootstrap/cache'])
    ->notPath('_ide_helper_models.php');

$standardRules = [
    '@Symfony' => true,
];

$customRules = [
    'phpdoc_align' => ['align' => 'left'],
    'single_line_throw' => false,
    'class_definition' => ['single_line' => false, 'inline_constructor_arguments' => false],
];

// PHP CS Fixer 3.95 knows PHP syntax up to 8.5; drop this line once a release supports 8.6.
return (new PhpCsFixer\Config())
    ->setUnsupportedPhpVersionAllowed(true)
    ->setParallelConfig(PhpCsFixer\Runner\Parallel\ParallelConfigFactory::detect())
    ->setRules([...$standardRules, ...$customRules])
    ->setFinder($finder);
