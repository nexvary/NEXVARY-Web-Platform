# Standalone add-on integration

| Add-on | Development scope and switch |
| --- | --- |
| Rich templates | The library uses the composer editor and the formatted-body sanitizer. Templates prefill drafts without creating a delivery. `NEXVARY_MAIL_RICH_TEMPLATES=false` disables new rich-template authoring. Existing rich templates remain editable and usable. |
| Privacy inspector | The optional checks run inside the existing review page. `NEXVARY_MAIL_PRIVACY_INSPECTOR=false` disables those checks. The existing identity preview and delivery confirmation remain available. |
| Confidential access | `NEXVARY_MAIL_CONFIDENTIAL` defaults to false. The storage service provides no HTTP or provider delivery entry point. |

Integration acceptance still requires browser evidence for combined use, confirmation that confidential notifications carry only access instructions, and regressions for SMTP, IMAP, scheduling and attachments with each switch disabled. The proposed 2.1.0 update requires qualification through the Standalone signed channel, including a data-preservation upgrade and rollback drill.
