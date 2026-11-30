# Mail Center deployment

Follow the existing [update channel](UPDATE-CHANNEL.md). On an existing site, the owner installs the verified file update and explicitly activates the Mail Center schema from its own page. Both actions use the existing owner console and authorization.

For the outbox, configure the host's Laravel scheduler to run every minute using its supported PHP CLI. The worker processes only stored, confirmed drafts when they come due. One draft keeps one dispatch record. A queued delivery may be cancelled before it is claimed. An explicit rate-limit response is retried with bounded backoff while honoring Retry-After. Ambiguous outcomes require review in the provider's Sent folder. If a delivery stays in Sending for 30 minutes, the next worker moves it to Deferred without contacting the provider. A late worker result cannot overwrite that state. A provider acceptance status is separate from delivery to an inbox.

Use the [staging runbook](STAGING.md) to configure an isolated database and HTTPS origin, a staging owner, OAuth callbacks, scheduler, delivery allowlist and recovery drills. Test with authorized mailboxes and recipients before enabling the final production configuration. [Provider setup](PROVIDER-SETUP.md)

## Shared-hosting scheduler compatibility

The worker treats the requested delivery time as the earliest eligible send time. Each invocation selects up to ten queued, due records with enabled mailboxes. A missed tick leaves unclaimed deliveries queued for the next healthy run. Laravel applies a 15-minute overlap lock, and the worker also atomically claims each record before making a provider request. Cancellation succeeds while the record is queued. A stale Sending claim is moved to Deferred at the first run at least 30 minutes after the claim. Deferred outcomes require provider review. The mailbox inbox sync is initiated on demand, and OAuth refresh is performed as needed by the requesting operation.

| Simulated dispatcher timing | Observed start after requested time |
| --- | ---: |
| One-minute scheduler | 59 seconds |
| Five-minute scheduler | 239 seconds |
| Missed first five-minute tick | 539 seconds |
| Resumed after a longer outage | 1,439 seconds |

The isolated Laravel tests use the same due time 61 seconds after a minute boundary and controlled clock changes around each CLI dispatch. They also check overdue cancellation before claim, one send across consecutive runs, an interleaved worker, and a six-minute Retry-After respected at five-minute ticks. An ambiguous response went to Deferred with no automatic replay. A separate test with fresh CLI processes and a persistent SQLite database verified recovery of a stale claim and preservation of cancellation after the worker process exited. [Delivery tests](../../tests/Feature/MailCenterDeliveryTest.php)

Five-minute cron preserves the worker's eligibility and recovery rules but changes delivery precision, throughput per unit time and retry latency. Even with healthy ticks and an empty backlog, polling can add nearly five minutes and respects Retry-After by waiting for the next eligible tick. Downtime, lock contention and a queue larger than one batch can add more. Namecheap shared hosting permits cron intervals of five minutes or more. An official five-minute mode would require an approved delivery window and corresponding UI and acceptance changes. Deployment with the current V1 timing requires an isolated runtime that supports a one-minute scheduler. [Host cron policy](https://www.namecheap.com/support/knowledgebase/article.aspx/9453/29/how-to-run-scripts-via-cron-jobs/) · [V1 acceptance](V1-ACCEPTANCE-MATRIX.md)
