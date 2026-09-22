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

        /*
         * PHP
         */
        'declare_strict_types' => false,
        'fully_qualified_strict_types' => false,
        'array_syntax' => [
            'syntax' => 'short',
        ],

        /*
         * Imports
         */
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

        /*
         * Modern PHP
         */
        'modernize_strpos' => false,
        'nullable_type_declaration_for_default_null_value' => true,

        /*
         * Arrays / Syntax
         */
        'trailing_comma_in_multiline' => [
            'elements' => [
                'arrays',
                'arguments',
                'parameters',
            ],
        ],

        /*
         * PHPDoc
         */
        'phpdoc_trim' => true,
        'phpdoc_types' => true,
        'phpdoc_var_without_name' => false,
        'phpdoc_no_useless_inheritdoc' => true,

        /*
         * Classes
         */
        'ordered_class_elements' => true,
        'class_attributes_separation' => [
            'elements' => [
                'const' => 'one',
                'property' => 'one',
                'method' => 'one',
            ],
        ],

        /*
         * Strings
         */
        'single_quote' => true,

        /*
         * Comparisons
         */
        'strict_comparison' => false,
    ])
    ->setFinder($finder);
