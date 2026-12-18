<?php

/*
 * Registers the benchmark namespace on top of the regular Composer autoloader.
 *
 * The compare script copies this folder into a worktree of an older ref whose
 * composer.json does not know about the benchmarks, so the namespace cannot
 * depend on the autoload-dev section.
 */

$loader = require __DIR__.'/../vendor/autoload.php';

$loader->addPsr4('Spatie\\LaravelData\\Benchmarks\\', __DIR__);
