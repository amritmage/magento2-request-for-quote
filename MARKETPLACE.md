# Magento Marketplace submission notes

Checklist for submitting **Razecode_SimpleQuote** to Adobe Commerce Marketplace.

## Package requirements

- [x] Valid `composer.json` (`type`: `magento2-module`)
- [x] `registration.php` + `etc/module.xml` (no `setup_version`; declarative schema)
- [x] `etc/db_schema.xml` + `etc/db_schema_whitelist.json`
- [x] Proprietary `LICENSE.txt`
- [x] Buyer `README.md` + `CHANGELOG.md`
- [ ] User Guide PDF (install + config + storefront/admin usage) — **required for marketing review**
- [ ] Product images / screenshots for listing

## Technical review focus

Run Magento Coding Standard locally before upload:

```bash
composer global require magento/magento-coding-standard
# or use project vendor:
./vendor/bin/phpcs --standard=Magento2 \
  --extensions=php,phtml \
  --error-severity=10 \
  app/code/Razecode/SimpleQuote
```

Only severity **Error (>= 10)** blocks publication. Fix those first.

Also verify:

```bash
bin/magento module:enable Razecode_SimpleQuote
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento cache:flush
```

Smoke test on a clean Magento 2.4.x instance:

1. Enable module + config
2. Login → Add to Quote → update/clear → submit
3. Admin approve / reject
4. Emails send (or warn if mail fails)

## Architecture notes (EQP-friendly)

- No core file rewrites via preferences for quote entities
- Hide Add to Cart is template-based (does not force `isSaleable = false`)
- Frontend mutating actions require login + POST
- Quote ownership checks on save/delete/submit
- No store-specific customer attributes required

## Packaging zip for Marketplace

From the module root (files at archive root, not nested in an extra folder incorrectly):

```bash
cd app/code/Razecode/SimpleQuote
zip -r ../../../razecode-module-simple-quote-1.0.0.zip . \
  -x "*.git*" -x "*.DS_Store" -x "MARKETPLACE.md"
```

Upload the zip in Marketplace Developer Portal. Keep package under 30 MB.

## Marketing review extras

- Clear feature list matching actual code
- Installation instructions for Composer and `app/code`
- Support contact / SLA
- Compatible Magento versions listed accurately in listing + `composer.json`
