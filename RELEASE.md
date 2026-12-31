## ChattyCat by Calico Design 2.9.0

- Review every flagged reply in Conversations. Use Suggest instruction for ordinary replies and Edit safe response for protected ones.
- Customize the public guidance and approved buttons in Custom Corrections → Protected responses. The required privacy or task limit stays in place. A custom response can be restored to its default.
- Offer the approved portal and contact buttons when visitors ask how to check a balance or get help signing in. No AI request, account lookup or credential retrieval is involved. Existing public sign-in and trouble signing in routes continue to work.
- Existing site choices, conversations, widget labels and saved instructions are preserved. No database migration is required.

### Compatibility and verification

Requires WordPress 6.2 or newer and PHP 8.0 or newer. Existing installations can update in WordPress. For a manual installation, use the attached chattycat.zip.

Tested on WordPress 7.2 with PHP 8.3.33, including a clean install and upgrade from 2.8.9. Five account questions passed in both private preview and the public widget. Tests also covered revoked links, missing routes, sensitive requests, saving and restoring protected responses, and retaining the original conversation.
