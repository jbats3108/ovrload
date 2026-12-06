<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;

return RectorConfig::configure()
    ->withPaths([
        __DIR__.'/app',
        __DIR__.'/bootstrap',
        __DIR__.'/config',
        __DIR__.'/public',
        __DIR__.'/resources',
        __DIR__.'/routes',
        __DIR__.'/tests',
    ])
    ->withSkip([
        __DIR__.'/bootstrap/cache',
    ])
    // Style is owned by Pint — keep Rector off coding-style rules so the two do not fight.
    // withPhpSets() picks PHP ^8.5 from composer.json (includes AddTypeToConstRector via php83).
    // The PHP 8.5 pipe-operator rules (NestedFuncCallsToPipeOperatorRector,
    // SequentialAssignmentsToPipeOperatorRector) are gone: they were never part of a set, so
    // we listed them explicitly, and Rector deprecated then removed both from core. Do not
    // re-add them — the class references crash `rector process` on Rector >= 2.6 (see PR #149).
    // Existing `|>` code is still valid PHP 8.5; it is just no longer auto-generated.
    ->withPhpSets()
    ->withTypeCoverageLevel(53)
    ->withDeadCodeLevel(53)
    ->withCodeQualityLevel(53)
    ->withImportNames()
    ->withComposerBased(phpunit: true, laravel: true);
