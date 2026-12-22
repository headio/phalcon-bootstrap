# CLAUDE.md

Guidance for Claude Code when working in this repository. [README.md](README.md)
explains the library to its users; this file holds the rules for changing it.

## What this is

`headio/phalcon-bootstrap` (Packagist), a small PHP library that sets up a
Phalcon application from one config array:

- `Di\Factory` builds the DI container (Phalcon's default Mvc or Cli
  container, or one passed in), stores the config as `config`, and registers
  each service provider listed under `services`.
- `Application\Factory` builds the Mvc, Micro or Cli application: it registers
  `modules`, loads the Micro handlers from `handlerPath`, and attaches the
  `middleware` classes to the events manager.
- `Bootstrap` and `Cli\Bootstrap` are the one-line entry points that build the
  application, handle the request or the console arguments, and send the
  response.
- `Cli\Console\ConsoleTester` helps test console tasks.

It requires PHP 8.2+ and Phalcon ^5.23. The Docker image builds the newest
Phalcon (5.24.1); CI tests PHP 8.2 and 8.5, where the 8.5 runner only has a
prebuilt 5.23, which is why the floor is 5.23 and not 5.24.

## Running the checks

Everything runs in Docker: the `php` service in `docker-compose.yml`, wrapped by
the `makefile` (`make help` lists the targets). Nothing needs PHP or Phalcon on
the host.

- `make build` builds the image for `PHP_VERSION` (default 8.5); do it once,
  and again when the Dockerfile changes.
- `make check` runs what CI runs: `lint` (php-cs-fixer, dry run), `psalm` and
  `test` (Codeception, unit and integration suites).
- `make coverage`, `make fix`, `make shell`, `make install`, `make update`.
- Test on another PHP with `PHP_VERSION=8.2 make build check`. Each version
  has its own image and its own lock, `composer.lock.php<version>` (not
  committed): `make install` copies it to `composer.lock` and syncs `vendor/`
  to it, so switching versions needs no manual step. `make update` refreshes
  only the current version's lock.
- `vendor/` stays on the host (the bind mount) so the editor sees it,
  `phalcon/ide-stubs` above all.

A change is done when `make check` passes on 8.2 (the oldest PHP supported)
and on the default.

## CI

`.github/workflows/ci.yml` is one job, `checks`, built to spend as few Actions
minutes as possible (the account's minutes are scarce). Keep it that way:

- It runs on pull requests only (and by hand), never on push to `main`: a
  rebase merge puts the tested tree on `main`.
- One runner tests PHP 8.2 (style, Psalm, tests) and then 8.5 (tests), one
  after the other. Don't turn it into a matrix: each job is billed rounded up
  to a minute.
- Phalcon comes prebuilt from `setup-php` (`phalcon5`), never compiled in CI.
- Docs-only and release-please PRs skip the PHP steps but still report
  `checks`, which branch protection requires. Skip work in steps, never with
  a job-level `if:` or a `paths` filter, or the required check never reports.

## Code rules

- `declare(strict_types=1);` and the MIT header in every PHP file; PSR-12 as
  configured in `.php-cs-fixer.php`.
- The factories and bootstraps each have an interface beside them
  (`FactoryInterface`, `BootstrapInterface`), and other classes depend on the
  interface, not the class.
- Throw the library's own exceptions (`src/Exception/`, all implementing
  `ExceptionInterface`), not bare `\Exception` or `\RuntimeException`.
- A bug fix comes with a test that fails without it. Test fixtures (stub
  modules, providers, tasks, middleware) live in `tests/_data/_stub/`.
- Tests are plain PHPUnit methods (Codeception 5 `Unit` tests and Cests), with
  Verify 3's `expect($x)->toBeInstanceOf(…)` / `->toEqual(…)` or PHPUnit's
  asserts. No Specify: it's unmaintained and breaks on PHP 8.4+.
- Phalcon's CLI dispatcher passes a command's options (`--label=foo`) to the
  task action as named arguments, so a task action that may receive options
  takes `mixed ...$options` (see `tests/_data/_stub/Task/Foo.php`).
- Keep the README's examples in step with the code: they are the library's
  documentation.

## Git and releases

- Branch off `main` with a typed name (`feat/…`, `fix/…`, `chore/…`, …) and
  commit with Conventional Commits. release-please computes versions from
  them.
- Changes reach `main` only by PR, merged with rebase (not squash). Never
  push to `main`, and never run `git tag`.
- The repository variable `RELEASE_AUTOMERGE=false` pauses that auto-merge (the release PR stays open, as a draft, and collects merges), for landing several breaking changes as one major release. Check it before saying a merge will release: `gh variable get RELEASE_AUTOMERGE`.
- release-please owns `CHANGELOG.md` and the version in
  `.release-please-manifest.json`. Don't edit them by hand.
- The old version branches (3.x, 4.x, 5.x) are gone; their tags remain.
  Releases from v5.0.0 on are tagged from `main`.
