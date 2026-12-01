# Mail Center Standalone 2.1.0

- Professional Templates adds 13 editable category layouts to the bilingual catalog, separate mailbox branding, JSON import and export, preview and revision-aware autosave.
- Privacy Center adds Gmail-authorized sender aliases, PDF document properties and XMP review with qpdf, and separate metadata-cleaned copies for supported attachments.
- Confidential Mail adds scheduled link-only notices, verified Google recipient access on the primary domain, DNS-verified custom reader domains, private branding and owner-scoped retention.
- Templates, Privacy and Confidential Mail can be enabled independently. This update adds SQLite schema entries and creates a pre-install snapshot. The prior code is incompatible with the resulting schema.
- The scheduler launcher is qualified separately through the Bootstrap Agent. Google recipient verification and custom domains require host provisioning by Work. PDF inspection requires the qpdf runtime.
