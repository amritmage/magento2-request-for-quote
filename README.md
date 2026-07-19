# Razecode_SimpleQuote

Magento 2 Request-for-Quote (RFQ) module for trade / B2B customers.

Logged-in customers can add products to a draft trade quote, submit it as a quote request, and track history. Admins manage quote lists and requests (approve / reject) from **Sales → Quote Management**.

## Features

- **Add to Quote** on the product page (optional hide of Add to Cart)
- Draft quote cart (`trade/quote`) with qty updates and clear
- Submit quote request with shipping/billing address and comment
- Customer account links: My Quotes history and Quote Requests
- Admin grids: Quote List (`quote_type=quote`) and Quote Requests List (`quote_type=request`)
- Admin approve / reject for outstanding requests
- Email notifications to admin and customer on submit
- Minicart counter for open trade-quote items
- Optional link of quotes to a customer by `account_number`

## Requirements

- Magento 2 (Catalog, Checkout, Customer, Sales, Backend, Config)
- Customer logged in to use frontend quote flows
- Optional customer attributes (not created by this module):
  - `account_number`
  - `local_branch`

## Installation

1. Place the module at `app/code/Razecode/SimpleQuote`.
2. Enable and upgrade:

```bash
bin/magento module:enable Razecode_SimpleQuote
bin/magento setup:upgrade
bin/magento cache:flush
```

In production mode, also run:

```bash
bin/magento setup:di:compile
bin/magento setup:static-content:deploy
```

## Configuration

**Stores → Configuration → Razecode → Add To Quote**

| Setting | Path | Description |
|--------|------|-------------|
| Enable Add To Quote Button | `trade_quote/quote/enable` | Show Add to Quote on PDP |
| Hide Add To Cart Button | `trade_quote/quote/hide_addtocart` | Force products not saleable so cart button is hidden |
| Send Email To / Cc | `trade_quote/quote/send_email_to`, `send_email_cc` | Admin notification recipients |
| Admin / User email templates | `trade_quote/quote/*_email_template` | Templates used on submit |
| Enable On-Fly | `trade_quote/quote/display_fly` | On-the-fly product search on quote page |
| Display Quote Comment To User | `trade_quote/quote/quote_comment_user` | Show comment in user email |

## Frontend routes

Front name: `trade`

| URL | Purpose |
|-----|---------|
| `trade/quote` | Draft quote / prepare page |
| `trade/quote/addtoquote` | Add product to draft quote |
| `trade/quote/savequote` | Update qty, clear, or submit request |
| `trade/quote/success` | Submission success |
| `trade/quote/history` | Quote history |
| `trade/quote/requests` | Submitted quote requests |
| `trade/quote/view` | View quote |
| `trade/quote/viewrequest` | View quote request |

## Admin

- Menu: **Sales → Quote Management**
  - Quote List → `trade/quote/index`
  - Quote Requests List → `trade/quote/requests`
  - Settings → system config section `trade_quote`
- ACL resources: `Razecode_SimpleQuote::quotes`, `::trade_quotes`, `::trade_quote_requests`, `::config`
- Customer edit: quote tab / link quotes by account number

## Quote statuses

| Code | Label |
|------|--------|
| 0 | Incomplete (draft) |
| 1 | Outstanding (submitted) |
| 2 | Quoted (approved) |
| 3 | Unpaid |
| 4 | Paid |
| 5 | Archived |
| 6 | Rejected |

Submit sets `quote_type` to `request` and status to Outstanding. Approve sets Quoted; Reject sets Rejected.

## Database

Legacy `InstallSchema` creates:

- `trade_quote`
- `trade_quote_item`
- `trade_quote_address`

## Notes

- Frontend quote actions require a logged-in customer.
- `account_number` / `local_branch` are optional; the module checks whether those attributes exist before relying on them.
- After code changes, flush cache (and recompile DI in production).
