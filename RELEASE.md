# Publishing imazeo/sdk

The [PHP repository](https://github.com/Imazeohq/imazeo-php) publishes through Git tags indexed by [Packagist](https://packagist.org/packages/imazeo/sdk). Release tooling uses Node.js. The PHP library has no Node.js runtime dependency.

## Verify the package

1. Review the public API changes, examples, [contract snapshot](openapi/README.md) and [release history](CHANGELOG.md). Confirm the documented endpoints are available to project API keys.
2. Start from a clean, current `main` checkout with its upstream configured. Use the repository's release dependencies, Composer, PHP and Python. Run the checks below with the PHP development dependencies available.
3. Confirm the GitHub release credentials and the Actions secrets `PACKAGIST_USERNAME` and `PACKAGIST_TOKEN` are configured outside the repository.

```sh
python scripts/check-release.py
composer validate --strict --no-check-version
composer audit
composer test
```

## Create an approved release

The following command starts an interactive release. Review the selected SemVer before confirming. It can create and push a commit and tag and publish a GitHub release.

```powershell
$env:RELEASE_MODE = "true"
npm run release
```

The version hook synchronizes `package.json`, `composer.json`, `src/Version.php` and `openapi/contract-meta.json`. A `v`-prefixed tag runs the [publication workflow](.github/workflows/publish.yml), which verifies metadata, runs Composer checks and tests, then requests a Packagist refresh.

## Confirm availability

Match the Packagist version and source commit to the Git tag. Check the package contents and install instructions for that version. If notification failed after the tag was pushed, inspect the workflow logs and rerun the failed job after correcting the cause. Preserve published tags.
