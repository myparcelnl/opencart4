# Contributing

## Rules

- **Every pull request has a GitHub issue.** Search the existing issues first. When no
  issue exists, open one, and then link it in the pull request with `Fixes #123`. The issue
  is where we agree on the problem before somebody reviews a solution.
- **Create your branch from `main`.**
- **Keep your pull request small and about one subject.** That makes it easier to review.
- **The title of the pull request is a [conventional commit]**, such as
  `fix: handle missing weight`. We squash a pull request into one commit.
  The release tooling reads the title to make the release and the changelog.
- **Add a test for each behavior that you change.**
- **Run the tests before you open the pull request.** A pull request with a failed test is
  not reviewed.
- **Report a security vulnerability in private**, as [SECURITY.md](SECURITY.md) says.
- **Please write in English**, so that everyone can understand it. An issue in Dutch is fine
  too.

## Set up the project

You need:

- PHP 8.2 or later, and Composer. `composer install` stops and names each PHP extension that
  is missing.
- Node.js 24, version 24.21 or later, for the JavaScript syntax check and the release tooling
- pnpm 12, version 12.11 or later, for the release tooling

Install the development dependencies:

```shell
composer install --working-dir=plugin/extension/myparcel
```

## Run the tests

```shell
composer validate --working-dir=plugin/extension/myparcel --strict
plugin/extension/myparcel/vendor/bin/phpunit \
  --configuration plugin/extension/myparcel/phpunit.xml.dist
find plugin/extension/myparcel -name '*.php' \
  -not -path '*/vendor/*' -print0 | xargs -0 -n1 php -l
find plugin/extension/myparcel -name '*.js' \
  -not -path '*/vendor/*' -print0 | xargs -0 -n1 node --check
```

The pull request workflow also verifies compatibility with OpenCart 4.1.0.3
and builds the installable package.

## Build the package

```shell
bin/build-release-zip
```

The script needs `rsync`, `curl`, `zip` and `unzip` on your machine.

The package is written to `dist/myparcel.ocmod.zip`. Do not make the zip by hand: the script
installs only the production dependencies, and it gives the third-party libraries a private
namespace, so that they do not conflict with OpenCart or with other extensions.

## Using Claude

`.claude/settings.json` turns on the Claude Code plugin `external-integrations-basekit` for
MyParcel developers. Only they can read the repository that holds it. For everyone else,
Claude Code cannot load the plugin and works without it.

[conventional commit]: https://www.conventionalcommits.org/en/v1.0.0/#summary
