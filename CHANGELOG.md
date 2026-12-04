# Changelog

## 2.1.3 - 2026-12-04

### Added
- ACP > Settings: "Latest ads on the board index" sets how many recent ads the board index block shows (default 5, 0 hides the block). Migration v_1_4_44 adds `marketplace_index_latest_ads`.

### Fixed
- The queries for the board index block (latest ads, their photos and the category list) ran on every page of the forum. They now run only on the board index, and not at all when the block is off.

## 2.1.2 - 2026-12-04

### Fixed
- Help center articles could only be written in the board default language at the moment they were first created, so boards whose default language was English (or was English at install time) showed every article in English with no way to switch.

### Added
- ACP > Marketplace > Help center: "Default articles language" selector, used by "Add new articles", "Restore defaults" and the new "Translate default articles" action. Defaults to the administrator's language.
- "Translate default articles" switches bundled articles to the chosen language in place. Only articles still exactly as shipped are changed; articles written or edited in the ACP are kept. Position and visibility are preserved; the direct link of translated articles changes.
- On the first ACP visit, default articles are created in the administrator's language.
- No schema changes.

## 2.1.1 - 2026-12-04

### Changed
- ACP settings: PayPal settings (enable, sandbox, business emails, currency, IPN URL) moved from the general payments block to their own "PayPal" block among the payment methods, followed by "PIX" and a "Coming later" block for Stripe and Mercado Pago.
- A single PayPal switch. The former separate "gateway" PayPal switch is removed from the form and now mirrors the main switch on save.
- Clarified texts: what PayPal is used for, and that Stripe and Mercado Pago only store keys and do not charge yet. Fixed the English notice that still said PIX was not operational.
- No schema changes.

## 2.1.0 - 2026-12-04

### Added
- Price range slider in the public listing filters. It works on top of the minimum and maximum fields (which stay editable and are what the form submits), uses the lowest and highest prices among the listings matching the other filters, and switches to a logarithmic scale for wide ranges. Hidden when JavaScript is off or there is no range to choose from.
- Cron closes purchases left pending or awaiting payment for longer than a configurable number of days (ACP > Settings > Payments, default 14, 0 = never) and notifies buyer and seller. At most 200 per run.
- Migration v_1_4_43 adds the `marketplace_purchase_stale_days` setting.

### Changed
- A confirmed promotion payment sends a single notification ("payment confirmed, promotion active") instead of two.
- Manual payment confirmation in the ACP claims the promotion with a conditional update, so a double click cannot apply it twice.

## 2.0.1 - 2026-12-04

### Fixed
- Close the other open purchases (pending or awaiting payment) of a listing when it sells out on approval, is marked as sold, has its stock set to zero, or is deleted. Buyers are notified and told to arrange a refund with the seller if they already paid; the seller is notified when another user made the change.
- Prevent sellers from deleting a listing with an approved or awaiting-payment purchase. Moderators can still delete it; open purchases are then closed.
- Activate PayPal-paid promotions with a conditional update in a transaction, so repeated IPNs cannot apply the promotion or notify the member twice.
- Use the configured 1440-minute PIX deadline as the help center fallback.

### Changed
- Include the help center, offers and saved searches modules in the purge pre-cleanup list.
- No schema changes.

## 2.0.0 - 2026-12-04

### Changed
- Expanded the bilingual default help center with eight articles covering price history, deliveries, seller storefront, negotiation activity, performance, trust and seller productivity.
- Added an ACP action to import missing new articles without overwriting existing articles.
- Moved bundled localized help content into language files.
- Added release validation and migration inventory documentation. No schema changes; existing migration chain retained.

## 1.24.0 - 2026-12-04

### Added
- Reuse an owned listing as a new, unsaved publication form; normal publication validation applies. No images, contact details, stock or transaction history copied.
- Select up to ten owned listings to pause or resume using existing status guards and CSRF validation.
- No schema changes. Bulk price and stock editing deferred.

## 1.23.0 - 2026-12-04

### Changed
- Shared public trust and safety panel with transparent reputation criteria, recorded sales and membership history.
- Explicit administrative seller mark only; normal account status is not verification. Use raw review averages for thresholds and reputation meter.
- Clarify limits of reputation, add payment verification guidance and a shortcut to the existing report form. No private moderation data, new risk scoring or schema changes.

## 1.22.0 - 2026-12-04

### Added
- Private seller performance overview with cumulative listing views and contact actions, current favorites, approved and completed order counts, and contact actions per 100 views.
- Top five viewed listings with relative bars and status. No invented period data or sales conversion rate.
- No schema changes.

## 1.21.0 - 2026-12-04

### Added
- Private read-only negotiation activity in the UCP overview, combining current offer and order states, shipment and receipt milestones, and latest conversation activity.
- Bounded queries and links to existing workflows; no message contents or invented historical transitions.
- No database changes.

## 1.20.0 - 2026-12-04

### Changed
- Reorganize seller storefront with category counts, filtering and pagination; show a neutral label when no reviews exist.
- Separate promotional controls from regular listing actions and prevent control overlap on narrow screens.
- Preserve active filters when submitting the public search and expose search syntax tips.
- No database changes.

## 1.19.0 - 2026-12-04

### Added
- Seller-reported shipment method and optional tracking code, recorded once for approved purchases. Buyer-only receipt confirmation after shipment, including completed orders.
- Private delivery milestones in UCP purchase and sales cards, with notifications to the other participant. No carrier verification or automatic payment or purchase status changes.
- Migration v_1_4_42 adds four delivery columns to existing purchases with empty defaults.

## 1.18.0 - 2026-12-04

### Added
- Record comparable price changes on directly published ads in a dedicated table. Show the latest 30 changes in the current currency, current and lowest recorded price in that view, proportional bars and percentage changes. No historical backfill.
- Remove price history when an ad is deleted.

### Changed
- Align ACP form labels and controls in compact responsive rows; arrange financial filters in a responsive grid.
- Add migration v_1_4_41. Existing tables and transaction logic are unchanged.

## 1.17.0 - 2026-12-04

### Fixed
- Serialize purchase creation and approval on the advertisement row using database transactions.
- Use conditional purchase transitions to prevent duplicate approvals, rejections, cancellations and completions.
- Roll back approvals when stock is unavailable and clear reservation metadata when the last unit is sold.
- Recheck current stock, pending purchases, price and offer validity before creating a purchase.
- Prevent attaching an expired offer to a new purchase.

### Changed
- Share purchase approval logic between ACP and UCP. No schema changes. Transactional database tables are required for atomicity.

## 1.16.6 - 2026-12-04

### Changed
- Unified the compact visual presentation of product details, seller storefront, comparison, help and payment pages.
- Refined user and administration panel headers, cards, spacing and keyboard focus.
- Preserved templates, scripts, transaction logic, permissions and database schema.

## 1.16.5 - 2026-12-04

### Changed
- Reduced public storefront and posting/editing typography while retaining mobile input zoom protection.
- Preserved existing layout, functionality and database schema.

## 1.16.4 - 2026-12-04

### Changed
- Refreshed the public posting and editing form with a storefront-matched header, full-width layout, clearer section cards, accessible field focus and responsive controls.
- Improved the image upload area, listing preview and publishing actions.
- Corrected duplicate step numbering when custom fields and images are both available.
- Preserved existing form fields, validation, scripts, permissions and database schema.

## 1.16.3 - 2026-12-04

### Changed
- Refreshed the public storefront with a compact header, clearer search and posting actions, full-width layout, and improved category navigation.
- Redesigned listing cards, filter panel and results toolbar; product images retain their original proportions without cropping.
- Improved mobile search, keyboard focus and reduced-motion support.
- Kept the existing listing actions, permissions, routes and database schema unchanged.
