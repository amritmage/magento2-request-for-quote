# Razecode Simple Quote (RFQ)

Magento 2 **Request for Quote** extension.

Let logged-in customers add products to a quote, submit a quote request, and track status. Store admins manage requests under **Sales → Quote Management**.

No custom customer attributes required — install and configure.

## Compatibility

| Requirement | Supported |
|-------------|-----------|
| Magento | 2.4.x |
| PHP | 8.1 – 8.4 |
| Customer login | Required for frontend quote actions |

## Features

- Add to Quote on the product page
- Optional hide of Add to Cart
- Draft quote cart with update / clear / submit
- Quote history and quote requests in the customer account
- Admin Quote List and Quote Requests grids
- Approve / reject quote requests
- Email notifications to admin and customer
- Quote item counter in the header

## Installation

### Composer (recommended)

```bash
composer require razecode/module-simple-quote
bin/magento module:enable Razecode_SimpleQuote
bin/magento setup:upgrade
bin/magento cache:flush
```

### Manual (app/code)

1. Copy the package to `app/code/Razecode/SimpleQuote`
2. Run:

```bash
bin/magento module:enable Razecode_SimpleQuote
bin/magento setup:upgrade
bin/magento cache:flush
```

Production:

```bash
bin/magento setup:di:compile
bin/magento setup:static-content:deploy -f
```

## Configuration

**Stores → Configuration → Razecode → Add To Quote**

1. Enable **Add To Quote Button**
2. Set admin notification email (To / Cc)
3. Choose email templates (defaults are provided)
4. Optionally enable on-the-fly product search and hide Add to Cart

## How it works

1. Customer adds products → draft quote (`Incomplete`)
2. Customer submits → quote request (`Outstanding`)
3. Admin approves → quoted (`Quoted`) or rejects (`Rejected`)
4. Customer sees requests and approved quotes in their account

## Frontend URLs

| Path | Description |
|------|-------------|
| `trade/quote` | Draft quote |
| `trade/quote/history` | Quote history |
| `trade/quote/requests` | Quote requests |

## Admin

**Sales → Quote Management**

- Quote List
- Quote Requests List
- Settings (system config)

## License

Proprietary. See `LICENSE.txt`. Purchased licenses define allowed domains and support terms.

## Marketplace

See `MARKETPLACE.md` for Adobe Commerce Marketplace packaging and submission steps.

## Support

Contact Razecode for installation help, bugs, and license questions. Include Magento version, PHP version, and steps to reproduce.
