## ChattyCat by Calico Design 2.8.0

### Approved Links

* Review destinations, referring pages and display labels in **Knowledge Base → Approved Links**.
* Public website sync automatically approves clickable HTTPS destinations on official subdomains. A link loses automatic approval when its last eligible reference disappears.
* Add a trusted external address manually, edit its label, pause automatic approval, revoke or restore. A revocation persists across syncs.

### Installation and compatibility

Sync existing pages after upgrading to discover their links. ChattyCat does not fetch or index these destinations. Sheets, Docs, FAQs and model replies cannot grant approval. Booking and Contact settings stay independent.

Requires WordPress 6.2 or later, PHP 8.0 or later with DOM and HTTPS. Use the chattycat.zip installer and back up before upgrading.

### Verification

Clean installation and upgrades from 2.7.1 and 2.7.2 passed on WordPress 7.2 with PHP 8.3.33. A private frontend test with real AI replies confirmed the direct link, its removal after revocation and resync, and its return after restoration. Local tests also covered lookalike hosts, multiple referring pages, manual approvals, document-only links and Booking and Contact controls.

[Setup and changelog](https://github.com/CalicoDesignCo/chattycat/blob/v2.8.0/chattycat/readme.txt)
