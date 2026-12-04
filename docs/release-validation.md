# Marketplace 2.1.3 release validation

## 2.1.3 checks

1. ACP > Settings: set "Latest ads on the board index" to 0. The block disappears from the board index. Set it to 3: three ads are shown.
2. With the block on, open a topic or the member list and check (debug/SQL report) that the latest-ads queries no longer run there.

# Marketplace 2.1.2 release validation

## 2.1.2 checks

1. Board with English articles: in ACP > Help center choose "Português (Brasil)" and click "Translate default articles". Unedited articles become Portuguese; an article edited beforehand stays as it was; hidden articles stay hidden and keep their position.
2. Run it again: nothing changes. Switch back to English: articles return to English.
3. "Add new articles" and "Restore defaults" use the selected language.

# Marketplace 2.1.0 release validation

## 2.1.0 checks

1. Storefront: the price slider appears under the price fields, its ends match the cheapest and most expensive listing of the current filters (category, search, location), and moving it fills the fields. Typing in the fields moves the thumbs. With both thumbs at the ends the fields are empty (no price filter). Check keyboard arrows, touch on mobile, dark mode, and that the slider stays hidden with JavaScript disabled or when all listings have the same price.
2. ACP > Settings > Payments: set "Close unanswered orders after" to 1 day. Create a pending purchase, backdate its `purchase_created` by two days in the database, and run the cron (or wait for it). The purchase becomes rejected and both buyer and seller are notified. With 0 nothing is closed.
3. Pay a promotion through PayPal sandbox: one notification only. Confirm a payment twice in the ACP payment log: the second click changes nothing.

# Marketplace 2.0.1 release validation

## 2.0.1 checks

1. Listing with stock 1 and two buyers with pending purchases: approve one. The listing is sold, the other purchase becomes rejected and its buyer gets an "Order closed" notification. Repeat from the ACP: the seller also gets a notice.
2. Mark as sold and stock to zero (site and ACP) with an open purchase: same result. Editing the quantity to zero in the form keeps open purchases (temporary out of stock).
3. As the seller, try to delete a listing with an approved purchase or one awaiting payment: blocked. As a moderator: deleted, open purchases closed and notified, approved purchase kept.
4. Send the same verified PayPal IPN twice (in sandbox): the second is logged as ALREADY_APPROVED and only one set of notifications is sent.

# Marketplace 2.0.0 release validation

## Upgrade and help center

1. Back up database and uploaded files. Disable the extension, replace its files, enable it and purge cache. Do not delete extension data.
2. Open ACP > Marketplace > Help center. Existing articles, including disabled and customized articles, must remain unchanged.
3. Use Add new bundled articles. The eight new articles are added in the board default language if their stable slugs are absent. Repeat the action: no additional articles should be added. Renamed or deleted articles may be added again. Restore defaults is destructive and is not required.
4. For a clean install, verify all 32 default articles, search, direct article links, placeholders and both supported languages. Switching the board language does not translate stored articles.
5. Check that unprivileged accounts cannot access ACP and that an invalid form token rejects the import.

## Regression checklist (requires phpBB)

- Follow docs/transaction-testing.md on a transactional database. Test concurrent purchases, offer expiry, approval, cancellation and notification behavior.
- Check listing ownership and visibility, public search with retained filters, seller categories, and all UCP/ACP permissions with separate test accounts.
- Check price history in different currencies, shipment and receipt authorization, negotiation privacy, seller metrics, trust thresholds, and bulk pause/resume (including hidden listings).
- Test reuse of listings: no copied images, stock, contact details or commercial records; normal publication and moderation still apply.
- Check ACP, UCP and public pages at desktop/mobile widths. Test both languages, keyboard navigation and long labels.
- Exercise payment gateways only in a test environment; check callback verification and repeated events.
- Run official EPV and review each finding. Check PHP 7.2 and supported newer PHP versions with actual phpBB environments.

## Scope

The release keeps the existing migration files and transaction implementation. Static PHP lint and bundled help catalog checks do not constitute an end-to-end security audit, gateway verification or official extension approval.
