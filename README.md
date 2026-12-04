# Marketplace / Classificados for phpBB

A phpBB extension that adds a community marketplace/classifieds area to your forum. Members can publish ads with images, price, location, contact options, simple stock quantity, categories, filters and moderation tools.

> Classifieds/marketplace system with optional monetization: paid promotions (featured/boosted ads, packages, coupons) and payments through PayPal (IPN-verified) or manual PIX with QR code. Direct purchases between members are recorded, but money goes straight to the seller; the extension does not hold funds.

## Features

### Public marketplace

- Marketplace-style public listing with search, filters and responsive ad cards.
- Category, type, condition, price, image and location filters.
- Modern ad detail page with gallery, thumbnails and main image zoom.
- Multiple images per ad with main image selection.
- Simple stock/quantity support for products with more than one unit.
- Support for unique items, services, wanted ads and repeated-stock products.
- Featured ads, sold/expired/hidden/pending statuses and visual badges.

### Posting and user area

- User-friendly ad creation/edit form.
- Image upload with preview.
- Main image highlight and image ordering.
- Price, currency, location, phone, contact method, condition and ad type fields.
- UCP page for users to manage their own ads.
- Quick stock actions for increasing/decreasing available quantity.
- User notifications for relevant marketplace events.

### Administration and moderation

- ACP dashboard with marketplace statistics and moderation shortcuts.
- ACP ad management with status, reports, stock, price and action controls.
- Category management with per-category rules.
- Support for approval workflow, hidden ads, hidden reason, reports and notifications.
- Category counters for total, active, pending, hidden, sold and expired ads.
- Expiration handling through phpBB cron task.

### Categories and internationalization

- Default categories use language keys, so they can be translated per language pack.
- Custom categories remain editable as normal text.
- Included languages:
  - English
  - Portuguese (Brazil)

## Requirements

- phpBB `>= 3.3.0, < 4.0.0`
- PHP `>= 7.2`
- A database supported by phpBB 3.3 (MySQL/MariaDB, PostgreSQL, SQLite, MSSQL)
- For PayPal IPN verification: the cURL extension or `allow_url_fopen` enabled
- Writable `files/` directory for uploaded marketplace images

## Installation

1. Download or clone this repository.
2. Copy the extension to:

   ```text
   ext/mundophpbb/marketplace/
   ```

3. Confirm that this file exists:

   ```text
   ext/mundophpbb/marketplace/composer.json
   ```

4. In the ACP, go to:

   ```text
   Customise > Manage extensions
   ```

5. Enable **Marketplace / Classificados**.
6. Clear the phpBB cache.

## Updating

1. Do **not** delete extension data unless you want to remove all marketplace data.
2. Replace the files in:

   ```text
   ext/mundophpbb/marketplace/
   ```

3. Clear the phpBB cache.
4. Visit the ACP so pending migrations can run.

If you are testing locally and the phpBB migrator becomes stuck because of an interrupted development build, clean the affected extension migration records before testing again. Do this only on test installations and only if you know what you are removing.

## Public routes

Depending on your phpBB URL configuration, routes are available under `app.php`, for example:

```text
/app.php/marketplace
/app.php/marketplace/category/{category_id}
/app.php/marketplace/ad/{ad_id}
/app.php/marketplace/post
/app.php/marketplace/image/{image_id}
```

## Permissions

The extension adds marketplace-specific permissions.

### User permissions

- `u_marketplace_view` — view marketplace
- `u_marketplace_post` — post ads
- `u_marketplace_edit_own` — edit own ads
- `u_marketplace_delete_own` — delete own ads
- `u_marketplace_report` — report ads
- `u_marketplace_bump_own` — bump own ads

### Moderator permissions

- `m_marketplace_approve` — approve ads
- `m_marketplace_edit` — edit marketplace ads
- `m_marketplace_delete` — delete marketplace ads
- `m_marketplace_feature` — feature/unfeature ads
- `m_marketplace_reports` — manage reports

Review group permissions after installation to match your community rules.

## Category rules

Categories can define rules such as:

- price required
- location required
- phone required
- images allowed or blocked
- accepted ad types
- expiration period
- approval requirements

These rules are shown in the ACP and can also be surfaced in the posting form to guide users.

## Images

Uploaded images are stored under:

```text
files/marketplace/
```

Images are served through the extension route instead of being linked directly. This keeps image delivery inside phpBB's routing layer.

## Simple stock support

Each ad can have an available quantity.

Examples:

- `1` for a unique used product
- `10` for multiple units of the same product
- `0` for sold out / unavailable

When quantity reaches zero, the ad can be treated as sold or out of stock. This feature is intentionally simple and does not implement cart, checkout, payments or orders.

## Development notes

Relevant directories:

```text
acp/                         ACP module entry files
adm/style/                   ACP templates
config/                      service and route definitions
controller/                  public, UCP and ACP controllers
cron/task/                   expiration cron task
event/                       phpBB event listener
language/en/                 English language files
language/pt_br/              Brazilian Portuguese language files
migrations/                  database schema/data migrations
service/                     marketplace service layer
styles/all/template/         public and UCP templates
styles/all/template/event/   phpBB template events
styles/all/theme/            marketplace CSS
ucp/                         UCP module entry files
```

## Testing checklist

Before publishing a release, test at least:

- fresh installation
- update from the previous version
- disabling the extension
- deleting extension data
- creating an ad without images
- creating an ad with multiple images
- changing the main image
- reordering images
- creating an ad with quantity greater than 1
- reducing quantity to zero
- editing an ad from UCP
- reporting an ad
- moderating reports in ACP
- approving/hiding ads
- category rules in the posting form
- mobile layout
- English and Portuguese language packs

## Version

Current extension version: `2.1.3`

The help center now includes 32 bundled articles. Existing installations can add the eight new articles via **ACP > Marketplace > Help center > Add new bundled articles**, without replacing existing records. See [release validation](docs/release-validation.md) and [migration inventory](docs/migration-inventory.md).

## Changelog

### 1.16.2

Marketplace counter in the header. No database changes.

- The red counter added unread marketplace notifications and unread messages but always opened UCP › Conversations, so a counter made only of notifications led to an empty page. It now opens Conversations when there are unread messages and Notifications otherwise.
- Opening UCP › Notifications marks the notifications as read (they keep the "new" look on that visit). Before, they stayed unread until "Mark all as read" was clicked, so the counter never went away.
- Opening UCP › Conversations marks the messages shown on the page as read, the same way.
- Unread messages whose conversation no longer exists (data left by old versions) no longer count in the header or in the UCP overview.

### 1.16.1

- Fixed the PHP warning "Undefined variable $has_query" on the listing (status filter). A change in 1.9.9 for the sort menu had also landed in the status filter by mistake; the filter now builds its options as before. No database changes.

### 1.16.0

Help center, with articles managed in the ACP. Database: new table `marketplace_help` and migration `v_1_4_40`.

- Public page `/marketplace/help`: topic cards, articles that open and close, instant search (ignores accents), direct links to each article (`/marketplace/help#slug`) and a "still need help" box with the board's contact page.
- ACP › Marketplace › Help center: switch the help center and the safety tips on or off; add, edit, hide, delete and reorder articles by topic; BBCode toolbar; "Restore defaults".
- 24 default articles (buying, selling, offers, payments, ratings, safety, rules), written on first use in the board's language (pt_br or English).
- Automatic values in articles: `{SITENAME}`, `{AD_DAYS}`, `{SOLD_VISIBLE_DAYS}`, `{BUMP_DAYS}`, `{OFFER_DAYS}`, `{OFFER_MIN_PERCENT}`, `{PIX_MINUTES}`, `{NEW_ACCOUNT_DAYS}` are replaced with the current settings, so the text follows the ACP.
- Help links where questions come up: storefront search bar, offer form, posting form and each UCP page. Safety tips box in the ad buy box (not shown to the owner).

### 1.15.0

New layout for the Classifieds tab of the User Control Panel, in the same style as the storefront. No database changes.

- Overview: a "Needs your attention" list at the top (offers waiting for an answer, counter offers, accepted offers to pay, unanswered questions, sales to approve, unread messages and notifications), each linking to the right page, plus a grid of shortcuts.
- My ads: status tabs with counts (All, Active, Paused, Under review, Drafts, Ended), compact rows with photo, status chips, price, views/contacts/favorites and the main action; secondary actions (sold, reserve, bump, renew, pause, stock, delete) moved into a "More actions" menu.
- Purchases and sales: status tabs, order cards with photo, status chip, counterpart and price; payment, confirmation and rating actions kept.
- Favorites: card grid and a compact list of followed sellers.
- Offers: lighter cards, smaller message and counter-offer field.
- Smaller type tuned for Verdana; mobile layout for all pages.

### 1.14.1

- Smaller type on the listing and the ad page, tuned for prosilver's Verdana (a wide font): card titles 12px in regular weight (an old rule made them bold), card prices 16px, ad title 17px, ad price 24px, filters, buy box, specifications, description and questions one or two steps down. Mobile sizes follow. Only CSS changed.

### 1.14.0

New storefront layout (listing and ad page), following the patterns of the big online marketplaces with the extension's own look.

Listing
- One search bar (text + category + button) and a scrollable row of category chips replace the hero, the extra category selector and the duplicated search form.
- Sidebar of clickable filters: categories with the number of active ads, condition, ad type, price range, location, "with photos" and status. Active filters show as removable chips with "Clear all".
- Results bar with the total, the sort order (applies on change) and a grid / list view switch (remembered per browser).
- New ad cards: square photo, title on two lines, one price (no more duplicate price over the photo), "Shipping available" / "Local pickup", "Negotiable" and "Accepts offers" tags, condition · location, seller. Favorite / compare buttons appear on hover. Featured, boosted and reserved ads get a small label.
- Filters fold into a "Filters (n)" panel on phones; cards go two per row.

Ad page
- Three columns: photo gallery with vertical thumbnails (switch on hover), product info (condition | type | date, title, seller rating, price, shipping/pickup/location/offers, "What you need to know" with the main specifications), and a sticky buy box (availability, buy buttons, WhatsApp, phone, make an offer and message the seller as expandable sections, favorite/compare/share).
- Seller card with a colour reputation bar, completed sales, rating, member since, verification badges, follow and "see all ads".
- Below: Specifications table, Description, Questions, Reviews, Similar ads and More from the seller as horizontal rails; "Report this ad" folded at the bottom.
- Owners and moderators get a "Manage ad" bar at the top (status, views, contacts, expiry, pending offers and every management action) instead of a long list inside the buy box.
- Guests see "Log in to buy" instead of an empty buy box.

Fixes
- The "Delete ad" button on the ad page and in UCP › My ads showed `MARKETPLACE_DELETE_AD`; the payment page and the purchases/sales/promotions pages had other strings only defined in the ACP language file (now also in `common.php`). Two keys that did not exist anywhere (`RETURN_TO_PAGE`, `FILTER`) were replaced.
- The seller page never received `S_SHOW_PRICE`, so its ad cards showed no price.
- Dark colour scheme: old rules painted the card titles and the description almost white on a white background; fixed.

No database changes in this version.

### 1.13.0

Deleting a member
- Fixed: deleting a user (ACP › Users, or any extension calling `user_delete()`) left all their marketplace data behind — their ads stayed public without an author and their personal data stayed in the database.
- The extension now listens to `core.delete_user_after` and:
  - deletes the member's ads with their photo files, thumbnails and everything attached (favorites, comparisons, field values, views, alert hits, offers, questions, notifications, reports of those ads);
  - deletes their personal data: favorites, comparisons, follows (both ways), saved searches, notifications, blocks (both ways), offers, questions asked, reviews written or received, conversations and messages, security flags and individual limits;
  - keeps the records other members and the board still need — purchases, promotions, reports, moderation logs, edit history — pointing to the guest account instead of the member.
- Missing tables (boards that did not run every migration) are skipped.

Performance
- Ad lists (marketplace index, categories, seller page, similar ads, more ads from the seller, comparison, UCP › My ads, UCP favorites) load the cards' main photos and the member's favorite flags in one query each, instead of two queries per card (a 20-ad page went from 41 queries to 3).

No database changes in this version.

### 1.12.0

Paying an accepted offer
- When the seller accepts an offer (or the buyer accepts a counter-offer), the ad is reserved for that buyer and the ad page shows them "Pay R$ X with PIX", "Pay R$ X with PayPal" (when those gateways are on) and "Request purchase for R$ X". The purchase is created at the agreed price, not the asking price, and follows the usual purchase flow (seller notified, UCP › Sales / My purchases).
- The reservation does not block this buyer; other members still cannot buy a reserved ad. The regular buy buttons are hidden for the buyer while the agreed price is available.
- An accepted offer pays a single purchase (linked atomically, so a double click or a second tab cannot create two).
- Payment window: the same number of days as the offer validity (default 3), counted from the acceptance. If it passes without a purchase, the deal lapses (status Expired) and the reservation made by the acceptance is lifted by the cron; a reservation the seller set by hand is left alone.
- UCP › Offers shows "Pay now" and the deadline on accepted offers, and "purchase started" once paid.

Requires running the new migration (`v_1_4_39`: one column on the offers table; offers accepted under 1.11.0 get a full payment window from the update): visit the ACP after updating.

### 1.11.0

Price offers
- "Make an offer" on active ads with a fixed or negotiable price: the buyer proposes an amount (and an optional message) below the asking price and above a minimum (default 50% of the price, configurable; 0 = any amount).
- The seller accepts, declines or sends a counter-offer in the new UCP page **Marketplace › Offers**; the buyer accepts or declines a counter-offer, or withdraws an open offer. Every step notifies the other member (Trades category of the board notifications).
- One open offer per buyer and ad, at most 10 offers per buyer in 24 hours. Open offers expire after 3 days (configurable). An offer can only be accepted while the ad is active.
- Accepting an offer (or a counter-offer) marks the ad as Reserved; the agreed price is shown to both members.
- The ad page shows the member's own offer and its status, and tells the seller how many offers are waiting.

Public questions
- New "Questions to the seller" section on the ad page. Members ask; the seller (or a moderator) answers, and the question with its answer becomes visible to everyone. Unanswered questions are only visible to the asker, the seller and moderators.
- The seller and moderators can delete questions; the asker can delete an unanswered one. Forbidden terms and the seller's block list apply; 5 questions per member per hour (configurable). The seller is notified of new questions and the asker of the answer.

Languages
- The German translation was removed; the extension ships English and Brazilian Portuguese. Boards updating by copying files should delete `language/de` from the extension folder.

Requires running the new migration (`v_1_4_38`: tables `marketplace_offers` and `marketplace_questions`, five settings and the UCP page "Offers"): visit the ACP after updating. Offers and questions are removed together with their ad.

### 1.10.0

Phone privacy
- The seller's phone number is no longer printed in the ad page. Members see "WhatsApp" and "Show phone"; the number is fetched on click (counted as a contact) or shown on a small page without JavaScript.
- Fixed: `/marketplace/contact/{id}/whatsapp` redirected guests (and crawlers) straight to the seller's number. Phone and WhatsApp now require a signed-in member, a per-session link, and respect the seller's block list; bots are refused.

Vacation mode and paused ads
- New status "Paused" (6). Pausing hides the ad everywhere (listings, search, alerts, feeds, sitemap) and freezes its validity: resuming gives back exactly the days it had left (at least one).
- UCP › My ads: "Pause all active ads" / "Resume all paused ads" (vacation mode). The public seller page shows a vacation notice while all their ads are paused.
- Pause / resume buttons on each ad (UCP card and ad page). Paused ads still count towards the ad limit and duplicate check.
- Fixed: the seller's "Renew" button also worked on ads hidden by a moderator (status 4), bringing them back without review. Only moderators can now restore hidden ads. Ads that sellers had paused with the old button (status 4 hidden by the seller) are converted to "Paused" by the migration, keeping their remaining days.

RSS feeds
- `/marketplace/feed.xml` (30 newest ads) and `/marketplace/category/{id}/feed.xml`, with price, location, summary and thumbnail; announced in the page head so browsers and feed readers find them. Cached 15 minutes; only served when the visitor can view the marketplace. ACP switch in Advanced features.

Ad statistics
- Each ad in UCP › My ads shows views, contacts (WhatsApp/phone/PM clicks) and how many members favorited it.

Requires running the new migration (`v_1_4_37`: two columns on the ads table, one setting, conversion of seller-paused ads): visit the ACP after updating.

### 1.9.9

Search
- The search box now matches every word in any order, in the title or the description ("caloi bicicleta" finds "Bicicleta Caloi aro 29" and "Caloi Elite – bicicleta aro 29"). Before, the whole text had to appear exactly as typed.
- `"quoted text"` searches an exact phrase and `-word` excludes ads containing it. Words of one letter are ignored, numbers are kept ("aro 29", "iphone 8").
- New order "Most relevant", used by default when there is a search text: whole text in the title first, then ads with more words in the title. Featured/boosted ads still come first. Saved-search alerts use the same matching.

Anti-abuse
- New accounts (registered less than 7 days ago, configurable) can publish at most 2 ads per hour (configurable). The message tells how many minutes to wait; drafts do not count. Moderators are never limited.
- Duplicate ads: publishing an ad whose title is the same or nearly the same as another of the member's own active or pending ads is detected (case, accents and punctuation ignored; typos tolerated, but different numbers like "aro 26"/"aro 29" are different products). Choose in the ACP: send it to moderation (default, the ad appears in the suspicious list), refuse it with a link to the existing ad, or don't check. Sold/expired ads can be relisted freely.
- ACP › Settings › Advanced features: new-account period, ads per hour, duplicate action.

Requires running the new migration (`v_1_4_36`, settings only): visit the ACP after updating.

### 1.9.8

Board notifications
- Marketplace notifications are now also sent through phpBB's notification system: they show in the board's notification bell, and each member chooses in UCP › Board preferences › Edit notification options, per category, whether to get them on the board and/or by e-mail. Categories: Alerts (saved searches, price drops, new ads from followed sellers), Trades (purchases, messages, payments, promotions) and My ads (approval, expiry, featuring...).
- phpBB enables only the board notification by default. Saved-search and price-drop e-mails keep their own opt-in and are never duplicated by phpBB.
- The marketplace's own notification list (UCP › Marketplace › Notifications) is unchanged.
- Types are registered when the extension is enabled, hidden when it is disabled and removed on purge. Boards that only replace the files get them registered automatically on first use.
- ACP › Settings › Advanced features: "Use board notifications".

Drafts
- New "Save draft" button on the ad form: only the title is required; photos are kept. Drafts (status 5) are visible only to their author: not in listings, search, alerts, sitemap, ACP moderation or ad limits.
- "Publish ad" on a draft runs the full validation, the approval rules and the ad limit, dates the ad from the moment it is published and notifies followers or moderators as for a new ad.
- My ads shows drafts with a "Continue editing" button. Limit per member configurable (default 5).

Requires running the new migration (`v_1_4_35`, settings only): visit the ACP after updating. To register the notification types right away, disable and re-enable the extension once, or simply purge the cache.

### 1.9.7

PayPal
- Refunds (`Refunded`) and chargebacks (`Reversed`) of a paid promotion now end the featured/boosted period, mark the promotion as "Refunded" (status 4) and tell the member why; chargebacks also alert the administrators. Partial refunds and refunds that match no promotion only alert the administrators. `Canceled_Reversal` alerts the administrators (no automatic reactivation). Previously these arrived as a misleading "payment rejected" and the promotion stayed active.
- Fixed: the IPN `notify_url`, the PayPal return/cancel addresses and the IPN address shown in the ACP were relative URLs, which PayPal ignores. They are now absolute.

SEO
- Readable ad URLs: `/marketplace/ad/42/bicicleta-caloi-aro-29` (new route `mundophpbb_marketplace_view_slug`). The id-only address keeps working; canonical, Open Graph, share links and the sitemap use the readable form.
- `/marketplace/sitemap.xml`: marketplace index, categories and up to 5000 active ads (cached for one hour, only served when guests can view the marketplace). The address is shown in ACP › Settings.

Translation
- Added the missing accents in the Brazilian Portuguese strings (location settings, purchase/pending notifications, pending-ad e-mail).

No database changes in this version.

### 1.9.6

Buyers
- Price-drop alerts: when a seller lowers the price of an active ad by 1% or more, members who favorited it get a marketplace notification and, optionally, an e-mail (at most one per ad every 24 hours; seller and inactive members excluded).
- Similar ads at the end of the ad page: up to 4 active ads from other sellers in the same category, closest in price first.
- Share buttons on public ads: WhatsApp and "Copy link" (canonical URL, no session id).
- Safety tips box on the ad page (no advance payment, meet in public, check the item, beware of prices far below normal).
- All four can be switched off in ACP › Settings › Advanced features.

Reliability
- Two buyers can no longer claim the last unit at the same moment: a purchase is verified against the stock right after it is recorded and withdrawn, before anyone is notified, when it does not fit.
- Confirming a sale decrements the stock atomically in the database, so simultaneous confirmations cannot overwrite each other; the ad is marked as sold once stock reaches zero.
- Deleting an ad (front end or ACP) now also removes its favorites, comparison entries, custom field values, edit history, view log, saved-search hits, notifications and reports. Purchases, promotions, payments, reviews, moderation logs and conversations are kept.

Requires running the new migration (`v_1_4_34`, settings only): visit the ACP after updating.

### 1.9.5

- Fixed: enabling/updating stopped with `Undefined array key 1` / `get_callable_from_step(): Argument #1 ($step) must be of type array, null given` in migration `v_1_4_33`. `update_schema()` in `v_1_4_32` and `v_1_4_33` now returns a fixed list (phpBB re-reads it after each step and resumes by index; its db tools already skip existing tables/columns).
- Repair: `v_1_4_32` from 1.9.3/1.9.4 could finish without creating `ad_reserved`; `v_1_4_33` now (re)creates it when missing.
- Boards where the error happened can simply replace the files and enable the extension again: the migration resumes where it stopped.

### 1.9.4

Saved searches & alerts
- Members can save the current listing filters ("Save search and create alert") and are notified when a new matching ad is published, or approved on moderated boards.
- Alerts arrive as a marketplace notification and, optionally, by e-mail, either as soon as possible (checked every 15 minutes) or as a daily digest.
- New UCP page "Saved searches": rename, change frequency, toggle e-mail, pause/resume, view results, delete.
- Each ad is announced only once per search (hits table); a member's own ads, inactive members and members without `u_marketplace_view` are skipped. Re-activating a paused alert does not replay the backlog.
- ACP › Settings › Advanced features: enable/disable, limit per member (default 10), e-mail on/off.
- The listing filter logic now lives in `service/search_filter.php`, shared by the listing and the alerts so both always match the same ads.

Fixes
- The "ad awaiting approval" e-mail now contains an absolute link (it was a relative URL with `&amp;`).

Requires running the new migration (`v_1_4_33`): visit the ACP after updating.

### 1.9.3

Images
- Uploaded photos are re-encoded: EXIF/GPS metadata removed, phone orientation applied, longest side capped at 1600 px. Animated GIFs are left untouched.
- Listings, cards, favorites, the gallery strip and the editor use 480 px WebP thumbnails (JPEG when WebP is unavailable), stored in `files/marketplace/thumbs/`. Thumbnails for older photos are generated on first request.
- Image URLs use a stable cache token, so the 7-day browser cache now works (it was defeated by a per-request timestamp).
- Uploads above 40 megapixels are refused before decoding.

Views
- A view is counted once per visitor (member id, or IP + browser for guests) every 24 hours. Owners, phpBB bots and crawler / link-preview user agents are ignored. Old rows are pruned by the cron task.

Reserved ads
- Sellers (and moderators) can mark an active ad as "Reserved". The ad stays visible with a badge and a notice, messages are still allowed, purchases are paused. Marking as sold clears the flag.

SEO
- Ad pages set the canonical URL and output Open Graph / Twitter tags and schema.org `Product` JSON-LD (price, currency, availability, condition, images, seller). Ads that are not publicly visible get `noindex`.

Requires running the new migration (`v_1_4_32`): visit the ACP after updating.

### 1.9.2

Security
- PayPal IPN: unverified notifications are no longer stored with raw payloads, logged fields are sanitised and escaped in the ACP (fixes a stored XSS reachable by unauthenticated requests), and logging of unverified hits is rate-limited.
- Contact route (`/marketplace/contact/{id}/{method}`) now checks marketplace permissions and respects the seller's preferred contact method.
- Favorite / compare links are protected against CSRF with link hashes.
- CSV exports neutralise spreadsheet formulas and decode stored HTML entities.

Compatibility & performance
- Replaced MySQL-only `SHOW TABLES` / `SHOW COLUMNS` with a portable, cached schema service (`mundophpbb.marketplace.schema`).
- PayPal IPN verification uses cURL when available; pending payments no longer notify the user as rejected.

ACP
- New interface shared with the Mundo phpBB extensions (Advanced Login / Visibility Center): hero header, grouped side navigation with pending counters, cards, stat tiles, Yes/No switches, responsive tables.
- Fixed GET filter forms (ads, reports, payments, promotions, notifications, logs, financial reports) that lost the module parameters on submit.
- Added missing language key `MARKETPLACE_ID`.

## License

GPL-2.0-only

## Credits

Developed by **Mundo phpBB** for the phpBB community.

Website: <https://www.mundophpbb.com.br>


## Release Candidate 1.5.0-rc1

This package is a release candidate for Marketplace / Classificados. It consolidates the current feature set and the online migration repair without adding new database changes beyond the existing 1.4.12 migration chain.

### Highlights

- More ads from the same seller.
- Expired ad renewal/republication flow.
- Featured ads and boosted ads.
- Configurable promotion packages.
- PayPal flow for paid promotion packages.
- Direct PayPal purchase flow paid to the seller, not to the forum administrator.
- Seller-side sale confirmation in UCP.
- Follow seller feature with notifications.
- Public, posting and UCP visual refresh.
- Migration chain reviewed for cleaner installation and online repair scenarios.

### Recommended test checklist

- Clean installation.
- Incremental update from the previous package.
- Extension disable/enable cycle.
- Data purge test on a non-production copy.
- Public listing, ad view and ad posting form.
- UCP ad management and seller confirmation.
- ACP category, settings, packages and pending requests.
- PayPal sandbox for promotion payments and seller direct payments.


### PayPal IPN for promotion packages

Paid promotion packages now send a `notify_url` to PayPal and expose an IPN endpoint at:

```text
/marketplace/paypal/ipn
```

When PayPal posts a verified `Completed` payment notification, the extension checks the payment reference, receiver account, amount and currency. If all values match a promotion with status `awaiting payment`, the promotion is approved automatically and the ad is marked as featured or boosted for the package duration.

For extra reliability, copy the IPN URL shown in ACP > Marketplace > Settings > Payments into the PayPal account IPN settings. Sandbox mode validates against PayPal Sandbox; live mode validates against PayPal production.
