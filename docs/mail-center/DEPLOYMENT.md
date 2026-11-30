# Mail Center deployment

Follow the existing [update channel](UPDATE-CHANNEL.md). On an existing site, the owner installs the verified file update and explicitly activates the Mail Center schema from its own page. Both actions use the existing owner console and authorization.

For the outbox, configure the host's Laravel scheduler to run every minute using its supported PHP CLI. The worker processes only stored, confirmed drafts when they come due. One draft keeps one dispatch record. A queued delivery may be cancelled before it is claimed. An explicit rate-limit response is retried with bounded backoff while honoring Retry-After. Ambiguous outcomes require review in the provider's Sent folder. If a delivery stays in Sending for 30 minutes, the next worker moves it to Deferred without contacting the provider. A late worker result cannot overwrite that state. A provider acceptance status is separate from delivery to an inbox.

Use the [staging runbook](STAGING.md) to configure an isolated database and HTTPS origin, a staging owner, OAuth callbacks, scheduler, delivery allowlist and recovery drills. Test with authorized mailboxes and recipients before enabling the final production configuration. [Provider setup](PROVIDER-SETUP.md)
