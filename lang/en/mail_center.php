<?php

return [
    'mailbox_action_succeeded' => 'The provider confirmed the message change.',
    'mailbox_action_failed' => 'The provider did not confirm the message change. Synchronize the mailbox before retrying.',
    'mailbox_action_changed' => 'Another mailbox change is in progress or the connection changed. Synchronize the mailbox before retrying.',
    'compose_source_changed' => 'The original message is unavailable or its recipients cannot be read. Reload it and try again.',
    'forward_attachments_failed' => 'The listed files could not be copied within the draft attachment limits. Forward the text or download and attach the files you need.',
    'forwarded_message' => 'Forwarded message',
    'original_from' => 'From: :sender',
    'original_date' => 'Date: :date',
    'original_subject' => 'Subject: :subject',
    'original_no_subject' => '(No subject)',
    'disconnect_pending' => 'Disable the account and let any in-progress delivery finish before disconnecting.',
    'recipient_groups' => 'Use at most 50 distinct addresses across To, CC and BCC.',
    'invalid_contacts_csv' => 'Use the exported seven-column CSV layout and include at most 500 valid contacts.',
    'duplicate_contact' => 'A contact with this address already exists.',
    'suppressed_recipient' => 'A recipient is on the exclusion list. Review the saved contact preferences.',
    'attachment_type' => 'Choose a supported PDF, image, text or Office document.',
    'attachment_limit' => 'A draft can contain up to 10 attachments totaling 2 MiB.',
    'connection_failed' => 'The TLS connection or mailbox authentication failed. Check both servers and credentials.',
    'preview_changed' => 'The draft, sender or attachments changed. Reload the preview and confirm delivery again.',
    'complete_draft' => 'Save a recipient, subject and message before queuing delivery.',
];
