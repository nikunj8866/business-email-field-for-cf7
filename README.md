# Business Email Field for Contact Form 7

[![CI](https://github.com/nikunj8866/business-email-field-for-cf7/actions/workflows/ci.yml/badge.svg)](https://github.com/nikunj8866/business-email-field-for-cf7/actions/workflows/ci.yml)

Adds a `[business_email]` field to [Contact Form 7](https://wordpress.org/plugins/contact-form-7/) that rejects free, personal and disposable email addresses (Gmail, Yahoo, Outlook, Mailinator and about 37,000 more).

![Banner](.wordpress-org/banner-1544x500.png)

User documentation, FAQ and the full list of developer hooks are in [readme.txt](readme.txt). The design specification is in [docs/implementation-spec.md](docs/implementation-spec.md).

## Requirements

- WordPress 6.6+
- PHP 7.4+
- Contact Form 7 6.0+

## Development

```bash
composer install
composer lint        # WordPress Coding Standards (must report no errors or warnings)
composer lint:fix    # fix what can be fixed automatically
composer test        # PHPUnit
composer package     # build build/business-email-field-for-contact-form-7.zip (uses .distignore)
```

## Project layout

| Path | Purpose |
|---|---|
| `business-email-field-for-contact-form-7.php` | Plugin header and bootstrap |
| `includes/` | Plugin classes |
| `includes/data/blocked-domains.php` | Generated blocked-domain list. Do not edit by hand. |
| `bin/build-blocked-domains.php` | Rebuilds the list: `composer build:domains` |
| `bin/project-blocked-domains.txt` | Domains this project adds to the upstream lists |
| `bin/wporg-assets/` | Sources and scripts for the banner, icon and screenshots |
| `.wordpress-org/` | WordPress.org banner, icons and screenshots (SVN `assets/`) |
| `tests/` | PHPUnit tests |

Only the files not listed in `.distignore` ship in the plugin zip.

## Releasing

1. Refresh the domain list: `composer build:domains`, then `composer test`.
2. Bump the version in three places, all to the same value:
   - `Version:` in `business-email-field-for-contact-form-7.php`
   - `BEFCF7_VERSION` in `business-email-field-for-contact-form-7.php`
   - `Stable tag:` in `readme.txt`
3. Add a changelog entry to `readme.txt` and update `Tested up to` if needed.
4. Commit and push to `main`, and wait for CI to pass.
5. On GitHub, publish a release with a tag equal to the version, for example `1.0.1`.

Publishing the release runs `.github/workflows/deploy.yml`, which checks the versions match, deploys to WordPress.org SVN and attaches the zip to the release.

### One-time setup for automatic deploys

After WordPress.org approves the plugin, add these in **Settings > Secrets and variables > Actions**:

- Secret `SVN_USERNAME`: `nikunj8866`
- Secret `SVN_PASSWORD`: your WordPress.org SVN password (set it on your WordPress.org profile, under Account & Security)
- Variable `WPORG_DEPLOY_ENABLED`: `true` (turns on the readme and asset sync in `wporg-assets.yml`)

The first version must be uploaded through the WordPress.org review process. Automatic deploys handle later releases.

## License

GPL-2.0-or-later. The blocked-domain list includes data from [free-email-domains](https://github.com/Kikobeats/free-email-domains) (MIT) and [disposable-email-domains](https://github.com/disposable-email-domains/disposable-email-domains) (CC0 1.0).
