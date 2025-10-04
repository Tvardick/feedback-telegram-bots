<?php

use PhpCsFixer\Config;
use PhpCsFixer\Finder;

$finder = Finder::create()
    ->in(__DIR__) // adjust the directory as needed
    ->exclude('vendor') // exclude vendor directory
    ->name('*.php') // include PHP files only
    ->notName('*.blade.php'); // exclude Laravel Blade files

return (new Config)
    ->setRules([
        '@PSR12' => true,                // Enforce PSR-12 coding standard
        'array_syntax' => ['syntax' => 'short'], // Use short array syntax
        'no_unused_imports' => true,     // Remove unused imports
        'trailing_comma_in_multiline' => ['elements' => ['arrays']], // Trailing commas in multiline arrays
        'blank_line_before_statement' => ['statements' => ['return']], // Blank line before return statement
        'no_trailing_whitespace' => true, // Remove trailing whitespace
    ])
    ->setFinder($finder)
    ->setRiskyAllowed(true)             // Allow risky rules
    ->setIndent('    ')                 // Use 4 spaces for indentation
    ->setLineEnding("\n");              // Use Unix-style line endings
