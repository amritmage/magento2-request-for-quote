# Changelog

All notable changes to Razecode_SimpleQuote are documented in this file.

## [1.0.0] - 2026-07-19

### Added
- Request for Quote (RFQ) flow for logged-in customers
- Product page Add to Quote (optional hide Add to Cart via template)
- Draft quote management, submit request, history and requests pages
- Admin Quote List and Quote Requests grids with approve/reject
- Admin and customer email notifications on submit
- Minicart-style quote item counter
- Store configuration under Razecode → Add To Quote
- Declarative schema (`db_schema.xml`) for Marketplace-friendly installs

### Changed
- Removed store-specific customer attribute dependencies for plug-and-play use
- Hardened ownership checks, login/POST guards, and quote lifecycle (`quote` / `request`)
- Removed `isSaleable` plugin (hide cart no longer alters catalog saleable logic)

### Notes
- Compatible with Magento 2.4.x (PHP 8.1+)
- See `MARKETPLACE.md` for Adobe Commerce Marketplace submission steps
