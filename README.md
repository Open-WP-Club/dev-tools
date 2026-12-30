# Open WP Club dev tools

Shared quality checks for [Open WP Club](https://openwpclub.com/) WordPress plugins. One Composer package gives every plugin the same coding standard, static analysis, security checks and git hooks, locally and on CI.

## What it checks

`vendor/bin/owc-check` runs these checks; `owc-check --list` lists them.

| Check | What it does |
| --- | --- |
| `files` | No `.env`, `wp-config.php`, SQL dumps, logs, private keys or `auth.json` in the repository. |
| `secrets` | No AWS, GitHub, Slack, Stripe, Google, OpenAI or Anthropic keys, private keys or passwords in URLs. Runs [gitleaks](https://github.com/gitleaks/gitleaks) too when it is installed. |
| `lint` | `php -l` on every PHP file. |
| `header` | The plugin header has its fields, `Version` is semver and equals the `<PREFIX>_VERSION` constant (and `readme.txt` Stable tag), `Requires PHP` is at least 8.2, `Requires at least` is at least 6.8. |
| `license` | The header declares a GPL license and the `LICENSE` file is the GPL. |
| `guard` | Every shipped PHP file stops when it is opened directly (`defined( 'ABSPATH' ) \|\| exit;`), and `uninstall.php` checks `WP_UNINSTALL_PLUGIN`. |
| `phpcs` | The `OpenWPClub` standard: WordPress-Extra, with every security sniff an error (escaping, sanitizing, nonces, prepared SQL, safe redirects). Warnings are shown but do not fail. |
| `phpstan` | PHPStan level 5 for PHP 8.2 with the WordPress extension. |
| `phpunit` | The plugin's PHPUnit tests. |
| `js` | `node --check` on the plugin's JavaScript, then `npm test` or `node --test tests/js/*.test.*`. |
| `audit` | `composer audit` and `npm audit` for known vulnerabilities. |

## Git hooks

`composer install` installs two hooks (not on CI, and not with `--no-dev`, which the release package uses):

- **pre-commit** runs `owc-check --staged`: `files`, `secrets`, `lint`, `header`, `guard`, `phpcs` and `js`, on the staged files only. It takes about a second.
- **pre-push** runs every check.

When a check fails, the commit or push stops and the output says why. `vendor/bin/owc-check --fix` fixes the formatting PHPCS can fix. In an emergency `git commit --no-verify` or `git push --no-verify` skips a hook; CI runs the same checks anyway. `vendor/bin/owc-hooks uninstall` removes the hooks. A hook you wrote yourself is never replaced.

## Add it to a plugin

In the plugin's `composer.json`:

```json
{
	"repositories": [
		{ "type": "vcs", "url": "https://github.com/Open-WP-Club/dev-tools", "no-api": true }
	],
	"require-dev": {
		"openwpclub/dev-tools": "^1.0"
	},
	"config": {
		"allow-plugins": {
			"dealerdirect/phpcodesniffer-composer-installer": true,
			"digitalrevolution/php-codesniffer-baseline": true
		}
	},
	"scripts": {
		"check": "owc-check",
		"post-install-cmd": "test ! -f vendor/bin/owc-hooks || vendor/bin/owc-hooks install",
		"post-update-cmd": "test ! -f vendor/bin/owc-hooks || vendor/bin/owc-hooks install"
	}
}
```

Then:

```sh
composer update
vendor/bin/owc-check --init       # writes phpcs.xml.dist and phpstan.neon.dist
vendor/bin/owc-check --fix        # fixes formatting: review the diff, run the tests
vendor/bin/owc-check --baseline   # records what is left in phpcs.baseline.xml and phpstan-baseline.neon
vendor/bin/owc-check              # everything passes
```

Check that `--init` found the plugin's text domain and prefixes in `phpcs.xml.dist`. A WooCommerce plugin also needs `composer require --dev php-stubs/woocommerce-stubs` (`--init` adds the stubs to `phpstan.neon.dist`).

Add the CI job to the plugin's `.github/workflows/tests.yml`, so it runs on every push, every pull request and before every release package:

```yaml
jobs:
  quality:
    uses: Open-WP-Club/.github/.github/workflows/quality.yml@main
```

## Baselines

The baselines hold the findings that were there when the plugin adopted the checks, so a plugin can adopt them without fixing everything first. Only new findings fail. Fix baseline entries over time, security first, then run `owc-check --baseline` again to shrink the files. Never add to a baseline to get a new finding through: fix it, or explain a safe exception on a `// phpcs:ignore Sniff.Name -- reason` comment.

## Turning a check off

A plugin can skip a check that does not apply to it, in `composer.json`:

```json
"extra": { "owc-check": { "skip": ["license"] } }
```

Or once, on the command line: `owc-check --skip=audit`, `owc-check --only=phpcs,phpstan`.

## Changing the rules

The rules live here: `OpenWPClub/ruleset.xml` for PHPCS and `phpstan/openwpclub.neon` for PHPStan. Change them in a pull request with `composer test` passing, then tag a release. Plugins pick it up with `composer update` (Dependabot opens the pull requests).

## License

GPL-2.0-or-later.
