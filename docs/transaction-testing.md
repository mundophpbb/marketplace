# Purchase integrity regression checks

Run on a disposable phpBB installation with transactional tables (for MySQL/MariaDB, InnoDB). Back up the database before updating production. Do not use real payment accounts for testing.

- With one unit available, submit purchase requests from two buyers concurrently: at most one pending purchase should remain.
- With multiple units, submit twice from the same buyer: only one pending purchase should remain.
- Approve the same purchase concurrently from ACP and UCP: stock should decrease once, and only the winning operation should issue its notifications.
- With one remaining unit and two pre-existing pending purchases, approve both concurrently: only one approval should succeed.
- Race approval with cancellation or rejection: only one state transition should succeed.
- Complete the same approved purchase from buyer and seller concurrently: one completion should succeed.
- Sell the final unit: stock should be zero, the listing sold, reservation fields cleared.
- Attempt approval for a removed, hidden or sold listing: the purchase must remain unchanged.
- Try paying an accepted offer twice or after expiry: at most one purchase should be linked, and expired offers must not be linked.
- Exercise manual, PIX and PayPal purchase flows using test accounts or simulated payments; verify existing notifications and logs.

The transaction changes do not constitute a payment gateway audit. External payment verification, concurrent offer acceptance and recovery of previously inconsistent data require separate review. Notifications and payment logging occur after commit; delivery is not guaranteed by the stock transaction.
