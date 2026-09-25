<?php

declare(strict_types=1);

use PhpCsFixer\Config;
use PhpCsFixer\Finder;

$finder = Finder::create()
    ->in([
        __DIR__.'/src',
        __DIR__.'/tests',
    ])
    ->exclude([
        'var',
        'vendor',
    ]);

return (new Config())
    ->setRiskyAllowed(false)
    ->setRules([
        '@Symfony' => true,

        'array_syntax' => [
            'syntax' => 'short',
        ],

        'declare_strict_types' => false,
        'fully_qualified_strict_types' => false,

        'ordered_imports' => [
            'sort_algorithm' => 'length',
            'imports_order' => [
                'class',
                'function',
                'const',
            ],
        ],

        'global_namespace_import' => [
            'import_classes' => true,
        ],

        'no_unused_imports' => true,

        'modernize_strpos' => false,
        'strict_comparison' => false,

        'nullable_type_declaration_for_default_null_value' => true,

        'trailing_comma_in_multiline' => [
            'elements' => [
                'arrays',
                'arguments',
                'parameters',
            ],
        ],

        'phpdoc_trim' => true,
        'phpdoc_types' => true,
        'phpdoc_var_without_name' => false,
        'phpdoc_no_useless_inheritdoc' => true,

        'ordered_class_elements' => true,

        'class_attributes_separation' => [
            'elements' => [
                'const' => 'one',
                'property' => 'one',
                'method' => 'one',
            ],
        ],

        'single_quote' => true,
    ])
    ->setFinder($finder);
