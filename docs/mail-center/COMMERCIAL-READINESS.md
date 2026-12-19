# NEXVARY Mail Center commercial readiness

The internal edition remains an owner-operated module of NEXVARY Web Platform. This document describes a future standalone SaaS or enterprise installation. It leaves the internal acceptance matrix and release channel unchanged.

## Application boundaries

Keep provider protocol adapters in `app/MailCenter/Providers`, `Transport`, and `Mailbox`. Keep composition, outbox dispatch and domain verification independent of the Inertia pages and NEXVARY navigation. Use application services that return provider-neutral results for import, send, preview, export and recovery. The HTTP controllers and console jobs should supply authorization context and translate those results to UI or API responses.

Before extraction, put NEXVARY-specific authentication, installation, account ownership, audit display and brand assets behind host integration boundaries. Keep existing Laravel service injection and Eloquent persistence while measuring the cost of extracting an independent core. Add a versioned API only after the ownership contract and request idempotency are proven. Publish a compatibility policy for API fields, provider capabilities, events and exports.

## Tenant and data isolation

The current owner and mailbox scopes are the starting point. A SaaS edition needs a tenant identifier on every owned record and every queued job. Derive the tenant from the authenticated membership on the server. Use tenant-aware foreign keys and unique indexes for mailbox identity, provider cursors, message cache, suppression lists and delivery deduplication. Before switching production reads, backfill the original owner into one tenant and verify that every mailbox, attachment and delivery maps to it.

Partition object storage, key references, cache locks, audit events, rate limits and exports by tenant. Require worker authorization against the tenant and mailbox before reading or dispatching a job. Test cross-tenant denial for direct IDs, background jobs, search, exports, backups and recovery. Use envelope encryption with tenant-specific keys for credentials and separate revocation, rotation and restore procedures.

## SaaS and self-hosted operations

A SaaS host would run separate HTTP and worker processes, bounded sync jobs per mailbox, fair tenant quotas, resumable provider cursors and separate storage for attachments. Define retention, restore objectives, deletion and incident procedures before accepting external mail data. Measure job age, provider throttling, stale cursors, attachment limits and ambiguous deliveries without including message bodies, credentials or recipient lists in telemetry.

A self-hosted distribution should define supported PHP, database, queue, worker and TLS configurations. Supply migrations, a sample environment file containing only placeholders, a scheduler, health checks, an operator upgrade guide and a tested offline recovery procedure. Document egress constraints for SaaS providers and host-local configuration for permitted SMTP/IMAP endpoints. A portable export should describe the schema version, data inventory and checksums and exclude credentials by default. Test a clean install, an in-place upgrade, rollback and restore to a different installation.

## Product and licensing boundaries

Load branding from configuration and keep connection labels, error messages, navigation and accessible content in translation resources. Retain Arabic RTL and English LTR coverage. Verify redistribution rights, bundled dependency notices and provider mark policy for each edition. Store the evidence by asset and distribution, and obtain any required rights before packaging the marks.

Future subscription billing and license enforcement should be independent adapters that translate entitlement decisions into application policy. Account registration, payment workflows, trial policies and commercial activation are future product work. The internal build continues to use the existing owner account and official release mechanism.
