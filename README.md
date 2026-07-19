# Magento 2 Request for Quote (RFQ) — Add to Quote Extension

**Razecode Simple Quote** (`Razecode_SimpleQuote`) is a Magento 2 / Adobe Commerce **Request for Quote (RFQ)** module. Let B2B and wholesale customers **add to quote**, submit quote requests, and track status while store admins manage quotes under **Sales → Quote Management**.

> Search-friendly names: Magento 2 RFQ · Magento 2 request for quote · Magento 2 add to quote · Magento 2 quote extension · B2B quote request · trade quote · hide add to cart quote only

## Why use this Magento 2 quote module?

Default Magento checkout is built for buy-now pricing. Many B2B and wholesale stores need customers to **request a price quote** first.

This extension adds a lightweight **quote cart / RFQ workflow**—no custom customer attributes required. Install, enable **Add to Quote**, and configure email notifications.

Ideal if you need:

- **Add to Quote** button on the product page (Magento 2 RFQ)
- Optional **hide Add to Cart** for quote-only / inquiry products
- Customer **quote history** and **quote requests** in My Account
- Admin **quote management** (approve / reject) with email alerts
- Simple B2B quoting without a heavy negotiation suite

## Features

### Storefront (customer RFQ)
- Add to Quote on the product page
- Optional hide of Add to Cart (template-level)
- Draft quote cart: update qty, remove items, clear, submit
- On-the-fly product search to add items to the quote (configurable)
- Quote item counter in the header
- Quote history and quote requests in the customer account
- Email confirmation to the customer on quote submission

### Admin (quote management)
- **Sales → Quote Management** — Quote List and Quote Requests grids
- Approve or reject quote requests
- Email notification to admin (To / Cc) on new submissions
- Configurable email templates for admin and customer
- Optional display of quote comments to the customer

### Status flow
1. Customer adds products → draft quote (`Incomplete`)
2. Customer submits → quote request (`Outstanding`)
3. Admin approves → quoted (`Quoted`) or rejects (`Rejected`)
4. Customer views requests and approved quotes in their account

## Keywords & GitHub topics

Use these when publishing the repository (GitHub **About → Topics** and repo description):

```
magento2
magento
adobe-commerce
rfq
request-for-quote
add-to-quote
quote-extension
b2b
wholesale
trade-quote
quote-request
quote-management
negotiable-quote-alternative
luma
```

**Suggested GitHub repository description:**

```text
Magento 2 Request for Quote (RFQ) — add to quote, B2B quote requests, admin approve/reject, email notifications
```

## Compatibility

| Requirement | Supported |
|-------------|-----------|
| Magento Open Source / Adobe Commerce | 2.4.x |
| PHP | 8.1 – 8.4 |
| Customer login | Required for frontend quote actions |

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

**Admin:** Stores → Configuration → Razecode → Add To Quote

1. Enable **Add To Quote Button**
2. Optionally enable **Hide Add To Cart Button** (product page template only)
3. Set admin notification email (**Send Email To** / **Cc**)
4. Choose email templates for admin and customer (defaults included)
5. Optionally enable **On-Fly** product search on the quote page
6. Optionally show quote comments to the customer

## Frontend URLs

| Path | Description |
|------|-------------|
| `trade/quote` | Draft quote (quote cart) |
| `trade/quote/history` | Quote history |
| `trade/quote/requests` | Quote requests |

## Admin

**Sales → Quote Management**

- Quote List
- Quote Requests List
- Settings (system config under Razecode → Add To Quote)

## Module info

| | |
|--|--|
| Module name | `Razecode_SimpleQuote` |
| Composer package | `razecode/module-simple-quote` |
| Type | Magento 2 module / RFQ extension |
| License | Proprietary — see `LICENSE.txt` |

## Marketplace

See `MARKETPLACE.md` for Adobe Commerce Marketplace packaging and submission steps.

## Support

Issues, bugs, and license questions: contact Razecode or open an issue on this GitHub repository. Include Magento version, PHP version, theme, and steps to reproduce.

For Magento 2 RFQ, add-to-quote, or B2B quote request help, mention whether the problem is storefront submit, admin approve/reject, or email notifications.
