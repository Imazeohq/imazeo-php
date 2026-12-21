# Project API contract

[backend.json](backend.json) describes the project API-key operations used by this PHP client, including API-key context discovery. It contains the referenced schemas and the `X-API-Key` security scheme. The client uses API v1.

[contract-meta.json](contract-meta.json) records the SDK version, API compatibility, review date and SHA-256 of the snapshot in UTF-8 with LF line endings. Use [the API reference](https://imazeo.com/docs/api-reference/) for endpoint documentation.

## Refreshing the snapshot

In a source checkout, run `node scripts/sync-contract.mjs` with the path to the reviewed OpenAPI document and the review date in `YYYY-MM-DD` format. Review the resulting diff for project scope, route changes, media types, headers and examples. Update the client, kind constants, tests and integration guide together.

Run `python scripts/check-release.py` to verify the digest and versions. Run `composer test` to compare SDK requests with the operations, required parameters, body fields and kind values in the snapshot.
