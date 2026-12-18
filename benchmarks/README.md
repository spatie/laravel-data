# Benchmarks

The suite measures the paths that cost real applications time: creating data objects,
transforming them back, validating them, resolving partials, building responses and
analysing classes on a cold boot.

It is built on [PHPBench](https://phpbench.readthedocs.io). Every iteration runs in its own
PHP process, so booting Laravel never lands inside a measurement.

## Running

```bash
composer benchmark
```

That runs every subject in the `suite` group (about three minutes) and prints a table with
the mode, the relative standard deviation and peak memory.

Narrow it down while working on one area:

```bash
vendor/bin/phpbench run --group=creation --report=overview
vendor/bin/phpbench run --filter=CollectionBench --report=overview
vendor/bin/phpbench run --filter='TransformationBench::complicatedToArray' --report=overview
```

Groups: `creation`, `transformation`, `collection`, `validation`, `partials`, `response`,
`normalizers`, `structure`, `cold`, `profile`.

## Comparing two versions

Absolute timings mean nothing across machines, and a baseline recorded an hour ago on a
laptop is already suspect. Compare against another ref in one go instead:

```bash
composer benchmark-compare main
composer benchmark-compare -- main --rounds=5 --group=creation
```

Options after the ref need the `--` separator so Composer passes them on. You can also call
the script directly with `php benchmarks/compare.php main --rounds=5`.

The script checks the ref out in `.phpbench/worktrees/base`, copies this checkout's
`vendor`, `phpbench.json` and `benchmarks` folder into it, and runs both sides in
alternating order for several rounds. Both sides run the same benchmark code against the
same dependencies, so only the package source differs. When the ref has its own
`benchmarks/Support/PackageInternals.php`, that file is kept (see below).

The report shows the median time per revolution on each side, the difference, a
Mann-Whitney U p-value and the direction per round. A subject is only marked `faster` or
`slower` when the p-value is below 0.01, every round moved in the same direction and the
difference is at least 3%, or 8% for the `cold` group. Change those with `--threshold=5`
and `--cold-threshold=10`.

Two folders with identical code still differ by a few percent on some subjects, and that
difference is the same in every round, so more rounds do not remove it. On the machine
this suite was written on, warm subjects stayed within 3% and single class cold subjects
within 6%. Run an A/A comparison once to see that floor on your machine:

```bash
composer benchmark-compare HEAD
```

The first run copies `vendor` into the worktree. When the ref needs other dependencies,
run `composer install` inside `.phpbench/worktrees/base` yourself. Raw results for every
round are kept in `.phpbench/compare/`.

For a quick check you can still use PHPBench's own baseline storage:

```bash
vendor/bin/phpbench run --group=suite --tag=before --store --progress=none
vendor/bin/phpbench run --group=suite --ref=before --report=aggregate
```

## Profiling

```bash
composer profile
```

This runs the five subjects in `ProfileBench` under Xdebug and writes cachegrind files you
can open in qcachegrind or PhpStorm. Profiling is roughly a hundred times slower than a
normal run, so keep that class small.

## Layout

| File | What it covers |
| --- | --- |
| `CreationBench` | `from()` on one object, per shape: scalar, wide, complicated, mapped, enum, nested depth |
| `TransformationBench` | `all()`, `toArray()` and `toJson()` on one object, per shape |
| `CollectionBench` | `collect()` from arrays and Eloquent models, and `toArray()`, on 10, 100 and 1000 items |
| `ValidationBench` | rule resolution, `validate()`, `validateAndCreate()`, a PATCH payload, a validation scenario, and the same over a collection |
| `NormalizerBench` | the same target object built from an array, JSON, a plain object, an Eloquent model and a request |
| `PartialsBench` | lazy properties, `include`, `only`, `except` and wrapping |
| `ResponseBench` | show and index endpoints through `toResponse()`, with `?include=` from the query string |
| `StructureBench` | cold class analysis, pipeline resolution, the first `from()` call and the structure cache |
| `ProfileBench` | Xdebug profiling targets only, excluded from `composer benchmark` |
| `compare.php` | the A/B comparison behind `composer benchmark-compare` |
| `bootstrap.php` | registers the benchmark namespace, also inside the compare worktree |
| `Fixtures/` | data classes and models used by the benchmarks |
| `Support/BenchmarkCase.php` | boots Laravel once per process, plus `warm()` and `cold()` |
| `Support/Payloads.php` | every payload and object the benchmarks use |
| `Support/PackageInternals.php` | every package internal the benchmarks touch |

## Migrating the suite to a new major version

Benchmark classes never call package internals directly. Everything goes through
`Support/PackageInternals.php`, so a major version that reshapes the internals edits one
file instead of eight. The compare script keeps the ref's own copy of that file, so a v5
branch can be compared against v4 while each side uses its own internals.

The v5 creation redesign removes the data pipeline, removes `prepareForCache()` along with
`LazyDataStructureProperty`, and replaces the serialize based structure cache with
generated PHP classes. Each method in `PackageInternals` documents what it becomes. Three
things need attention on that branch:

- `StructureBench::creationPlan` measures resolving the per class `DataPipeline`. v5 has a
  fixed sequence of actions with nothing to resolve, so delete the subject instead of
  leaving it reporting an empty measurement.
- `StructureBench::readCachedStructure` calls `unserialize`. In v5 it calls `::get()` on a
  generated class. Add a second subject for the same call under `opcache.preload`, since
  removing the compile and autoload cost is the point of that design.
- `PackageInternals::forgetStructures()` clears a few static memos by name. Check they
  still exist, or the cold subjects stop being cold.

Everything in `TransformationBench`, `PartialsBench` and the transformation half of
`ResponseBench` is on the transformation side, which v5 does not touch. If those numbers
move between versions, something leaked out of the creation rewrite.

## Reading the results

The shapes are layered so a regression can be located instead of just noticed.

- `scalar` is the floor: four builtin properties, no casts, no nesting. It is the fixed
  overhead the package adds over a plain PHP object.
- `wide` has thirty plain properties. Compare it against `scalar` to split per property
  cost from per object cost.
- `complicated` adds an explicit cast, a global cast, a nested object, a nested collection
  and a nested array. Creation and transformation use the same data.
- `depth` runs a chain of 1, 5 and 25 objects to show how cost grows with depth rather
  than width.
- The collection sizes 10, 100 and 1000 do the same for width. A change that only moves
  the 1000 item numbers is a per item cost. A change that moves all three equally is a
  constant.
- `all()` skips value transformers, which includes turning nested data objects into
  arrays: they stay objects. Partials, lazy properties and name mapping still run. The gap
  between `complicatedAll` and `complicatedToArray` is the price of the transformers plus
  transforming every nested object.
- `lazyResolved` holds the same values as `LazyData` without lazy wrappers. The gap
  between it and `lazyIncludeAll` is the cost of resolving lazies and matching partials.
  `only`, `except` and `wrapped` compare against `TransformationBench::complicatedToArray`.
- `fromRequest` turns validation off so it compares with the other normalizers.
  `fromRequestValidated` is what an application pays by default.

## Notes on accuracy

Every iteration is a fresh process, so the first call in a measurement would normally pay
for autoloading and compiling the package code. Warm subjects absorb that with one warmup
revolution. Cold subjects cannot, so `cold()` creates a throwaway fixture (`PrimerData`)
first and then forgets every structure. What remains is the analysis itself, which is what
a production worker with opcache pays. Without the primer about 2ms of class loading
landed in every cold subject and hid the differences between fixtures.

The subjects in the `cold` group use one revolution per iteration. PHPBench runs before
methods once per iteration, not once per revolution, so a higher revolution count would
measure a warm `DataConfig` instead of a cold one. Single shot measurements are noisy, so
these run 30 iterations. Their `rstdev` is often above 20%, because one slow iteration
weighs heavily on a 100µs measurement. The mode, and the median in the compare script, are
robust against that. Treat `analyseEveryFixture` and `firstFromCall` as the headline cold
numbers, since they do the most work per revolution.

Everything else runs enough revolutions to stay under a few percent. If `rstdev` climbs
above five percent for a warm subject, close other applications and run again before
trusting the number. You can also force PHPBench to redo iterations that drift:

```bash
vendor/bin/phpbench run --group=creation --retry-threshold=5 --report=overview
```

Do not use `--retry-threshold` together with the `cold` group. Retries are not capped, and
single revolution subjects will rarely settle inside a tight threshold.

`mem_peak` is the peak of the whole process, and booting Laravel alone takes about 19MB.
Compare memory as a difference in bytes between subjects or versions, not as a
percentage. PHPBench also disables garbage collection inside the measured process, so the
cost of collecting cycles never shows up in these numbers.

There are deliberately no `Assert` attributes with absolute thresholds. They break on every
machine that is not the one they were written on. Use the compare script instead.

CI runs every subject once (`.github/workflows/benchmarks.yml`). That only proves the
suite still executes, since timings on shared runners mean nothing.
