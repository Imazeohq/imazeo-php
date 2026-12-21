# Imazeo PHP SDK

This repository contains the independent Composer library [imazeo/sdk](https://packagist.org/packages/imazeo/sdk). Keep changes within project API-key operations on API v1. Portal sessions, administrative routes and customer JWTs are outside this client.

- Review the [contract](openapi/README.md), related backend behavior and [integration guide](GUIDE.md) together. Preserve named PHP arguments and the byte and JSON response shapes.
- Keep credentials, upload contents and passwords out of URLs, examples and diagnostic output. Use an injected HTTP handler in tests.
- Run `python scripts/check-release.py`, `composer validate --strict --no-check-version` and `composer test`. Verify the distribution contains the runtime classes, contract, examples, license and user documentation.
- Record published versions in [CHANGELOG.md](CHANGELOG.md). Follow the [release procedure](RELEASE.md) only with maintainer approval. Never commit tokens or publish automatically from a development checkout.
