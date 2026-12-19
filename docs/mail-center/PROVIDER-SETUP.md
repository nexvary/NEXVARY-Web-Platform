# Mail provider setup

The owner authorizes each mailbox from **Mail Center → Mail accounts**. Configure OAuth app credentials in the hosting environment outside the document root. The application uses encrypted account fields and presents only the mailbox address and token expiry status. OAuth callbacks require HTTPS outside local and test environments.

| Provider | App setup | Redirect suffix | Environment variable names |
| --- | --- | --- | --- |
| Gmail and Google Workspace | Create a web OAuth client and enable Gmail API. Configure and verify the consent screen for the intended audience. The restricted Gmail scope may require Google review. | `/secure-control/mail-center/accounts/google/callback` | `NEXVARY_MAIL_GOOGLE_CLIENT_ID`, `NEXVARY_MAIL_GOOGLE_CLIENT_SECRET` |
| Outlook and Microsoft 365 | Use an Entra web application, with supported account types matching the target tenant and personal-account use. Configure delegated permissions for Microsoft Graph. | `/secure-control/mail-center/accounts/microsoft/callback` | `NEXVARY_MAIL_MICROSOFT_CLIENT_ID`, `NEXVARY_MAIL_MICROSOFT_CLIENT_SECRET` |

Prefix the callback with the configured HTTPS application origin and use the exact owner-console prefix when it differs from `secure-control`. The OAuth request uses an authorization code, S256 PKCE, an expiring per-provider state and a recent owner password confirmation. Google requests Gmail modify access and a verified mailbox identity; Microsoft requests delegated mail read/write and send access with offline access, and resolves the mailbox on Graph.

In **Connected accounts**, use **Open Inbox** to select one enabled receiving mailbox. Its sync uses that mailbox's credentials. The unified Inbox remains available from Mail Center. **Make default** sets the preferred sending account for a new draft when the account has an active identity. Disabling the account clears that preference.

The application refreshes expired OAuth access when an encrypted refresh token is available. If the provider requires new consent, select **Reconnect** on the affected Gmail or Microsoft account, confirm the owner password and choose the same provider mailbox. A successful reconnection updates only that linked mailbox and preserves enablement, the account preference and cached messages. The account linking and reconnection actions do not send mail.

Mocked HTTP tests cover account authorization, storage, reconnection, inbox import and token refresh. Live account verification, send, incremental synchronization, disconnect and provider quotas require staging verification.


## Custom SMTP and IMAP

Use the account's email address as the username. Enter the SMTP hostname and either port 465 (TLS) or 587 (required STARTTLS), and the IMAP hostname (TLS port 993). The account requires the provider's supported app password or mailbox credential for each protocol.

The connection check pins a globally routable DNS address and verifies the TLS certificate against the supplied hostname. Both logins must pass before storage. A connected IMAP account can import the five most recent inbox headers and read flags. It opens the mailbox read-only and uses UIDVALIDITY and message UID to deduplicate results. Opening an imported IMAP message reads up to 24 KiB by UID without changing read state. The message page displays available headers and supported text from complete single-part and multipart MIME. When the message only has an HTML body, Mail Center extracts readable text on the server. Attachments and bodies outside the fetch limit are available in the provider’s mailbox. The first sync imports the latest five inbox summaries. Later syncs use the saved UID position, import up to five new messages per batch and report when another batch is available. A host change or new UIDVALIDITY rebuilds the local inbox cache for that mailbox. The sync reads the server inbox without changing message state. Sync refreshes the read and star flags of up to 20 recently cached messages. Changes outside this window remain pending.

To send, open Domain verification and enter the domain of the connected mailbox address. Publish the displayed TXT record, return to Accounts, select Verify sender domain and confirm your owner password. Create a sending identity for the same mailbox. Mail Center rechecks DNS ownership when dispatching and uses authenticated TLS SMTP. An accepted message has been acknowledged by the SMTP server. Check the provider before retrying a delivery whose outcome is uncertain.


## Disconnecting OAuth accounts

For Google, a successful revocation response is shown after the local account is removed. If provider revocation is unconfirmed, the owner can review the application's grant directly in their Google account. [Google account connections](https://myaccount.google.com/connections)

For Outlook and Microsoft 365, disconnect removes only the application data and credentials. Use the Microsoft consent portal or the organization’s application administrator for the provider-side grant. [Microsoft work or school applications](https://myapplications.microsoft.com/) · [Microsoft personal account consent](https://account.live.com/consent/Manage)

For Gmail and Microsoft Graph, Mail Center lists eligible message file attachments and offers owner-only downloads up to 2 MiB. The download uses the detected file type and excludes inline or reference attachments and unsupported types. Mail Center fetches content on demand. For IMAP messages below the 24 KiB fetch limit, supported MIME attachments can also be downloaded. Use the provider’s mailbox for larger IMAP messages and other unsupported files. Live provider verification is pending.

From Mail accounts, check the last successful sync time and whether the most recent attempt failed. Failure text is generic and excludes credentials and provider diagnostics.

Microsoft Graph inbox synchronization uses its message delta feed. Mail Center applies one page per request and stores the continuation or delta link encrypted with the mailbox. Changes include new messages, deletions and read state. An expired link restarts the mailbox inbox import after a fresh page is successfully received. Use the folder browser to read provider folders beyond Inbox on demand. [Microsoft Graph delta documentation](https://learn.microsoft.com/en-us/graph/delta-query-messages)

Gmail sync imports the five most recent Inbox messages on first use, then stores a mailbox History API cursor. Each request applies up to five changed messages, retaining remaining changes encrypted. If Gmail marks the history reference expired, the local Inbox is rebuilt from a fresh recent snapshot. This operation is read-only at the provider. [Gmail synchronization documentation](https://developers.google.com/workspace/gmail/api/guides/sync)

Incoming Gmail and Microsoft messages group locally synchronized messages from the same mailbox using provider conversation identifiers. New IMAP summaries use the oldest usable References identifier, then In-Reply-To or Message-ID. Older summaries keep their original data. The view searches the local mailbox cache only, and incomplete IMAP reference chains may appear in separate groups.

Select an active mailbox in Inbox and use **Browse folders** to open Gmail labels, Microsoft Graph folders or IMAP folders. Graph and IMAP can open nested folders. Gmail loads up to five messages per page and Microsoft Graph loads up to twenty. Use **More messages** and **First message page** to navigate. Graph also pages root and child directories when the provider supplies a continuation. The Gmail directory shows up to 50 returned entries plus Inbox, Sent, Spam, Trash and the Archive view when available. IMAP folder browsing shows up to five recent messages per folder and indicates when there are more. The browser reads current provider data and supports message text and eligible attachment downloads. Folder links expire after 30 minutes. Use the directory to reopen an expired link.

## Inbox state and moves

Open a synchronized Inbox message to mark it read or unread or to change its star. Gmail uses the UNREAD and STARRED labels. Microsoft uses isRead and follow-up flags. IMAP uses Seen and Flagged on the current Inbox UIDVALIDITY and confirms the flags over verified TLS. The Inbox star filter includes synchronized Inbox summaries across the selected accounts.

Gmail and Microsoft Graph offer read and star actions from the provider folder message as well as from synchronized Inbox. Use the available archive, spam and trash actions to move messages. Gmail offers Archive from its Inbox label and retains other labels as appropriate. The folder view reloads from the provider, and Mail Center updates or removes any matching cached Inbox entry after the provider confirms the action. Browse the destination to review a moved message. The Gmail Archive view lists mail outside Inbox, drafts, spam and trash. Create a root label or folder from the directory, or create a subfolder within a Graph folder. IMAP folder message views are read-only. Use the synchronized Inbox for IMAP read and star actions. The Inbox supplies reply, reply-all and forwarding. Sync the mailbox after an unconfirmed operation to recover its provider state.

## Postmark transactional sending

1. Use a staging or approved transactional server in Postmark and verify the sender signature or domain there. Publish the Mail Center domain ownership record shown in **Domains**.
2. In **Mail accounts**, open **Postmark · Send only**. Enter the authorized sender address and the **Server API Token** after confirming the owner password. Mail Center validates the server and stores the credential encrypted. Store or rotate the token through the owner console and Postmark's own settings.
3. Create or select the authorized sender identity, then approve a message to an authorized test recipient. The adapter uses the transactional outbound stream, disables open and click tracking, and checks the owner-bound DNS record again before dispatch.
4. Confirm the message in the provider dashboard for staging. Tests use HTTP fakes. If you disconnect, rotate or revoke the credential in Postmark as well.

[Postmark Server API](https://postmarkapp.com/developer/api/server-api) · [Postmark Email API](https://postmarkapp.com/developer/api/email-api) · [Postmark Terms](https://postmarkapp.com/terms-of-service)

## Owner handoff for staging and release

1. Register separate Google OAuth and Microsoft Entra applications for the staging origin. Enable the Gmail API and the delegated Microsoft Graph permissions described above. Add the exact HTTPS callback URLs, authorize the staging test identities, and enter client IDs and secrets through the hosting environment's secret configuration. Complete Google consent review and any Entra tenant consent required by the target organizations.
2. Provide a designated test mailbox on each provider and a separate receiving address whose owner has approved the test. For custom SMTP and IMAP, also arrange a staging domain you can update with the generated TXT record. Link mailboxes from the staging owner console, test inbound sync and outbound delivery, verify Bcc in the delivered message, check Reply All recipients and thread placement, and verify read and star changes and the archive, spam and trash destinations. Record sanitized results and tested commit. Use disposable messages and rotate or revoke test credentials at the end.
3. Obtain approval for each official provider logo in the contexts where it will appear. Record the approved asset source and usage terms before including assets in a release. [Asset licenses](ASSET-LICENSES.md)
4. For Postmark staging, provide the authorized Server API Token through the owner console, confirm the sender signature and Mail Center TXT record, and approve the test recipient. Confirm applicable provider terms and usage rights before enabling live delivery.
5. Use a GitHub account authorized to dispatch **Release Gate** on the development branch. Capture the Actions run URL and tested commit. Follow normal branch review and protection when the release criteria pass. [Update channel](UPDATE-CHANNEL.md#release-gate-on-a-development-branch)

Keep credentials, test message contents, and authorization tokens in their intended hosting or provider systems. Record only sanitized test results in the PR or acceptance matrix.
