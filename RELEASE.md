## ChattyCat by Calico Design 1.6.1

- In **Coverage → Review recommended**, select passages, a page or all matching recommendations. Use **Save and skip selected** or **Save and add selected for bot**. Adding passages refreshes each affected page once. Changed text and failures are flagged for review.
- **Knowledge Base → Sync Now** shows discovery activity, a progress bar, a live count of successful syncs and a separate failure list. The summary stays visible after completion.

### Upgrading from 1.1.0

This release also includes the intervening updates to source discovery, full-library search, approved reference links, private testing logs, replay, custom corrections, information gaps, conversation management and the chat widget.

Back up the site and database. Install **chattycat.zip**, review Knowledge Base selections, then run **Sync Now**. Eligible new public content can join scheduled refreshes automatically. Exclude pages for chatbot and public Markdown use independently. Publishing stays under AI Visibility.

Existing conversation modes are preserved. New installations default to Core security only. Choose Standard checks under Settings → Guardrails to use private instructions, business restrictions and additional review. Test privately before turning on public chat.

Requires WordPress 6.2+, PHP 8.0+, DOM and HTTPS. Local validation covers the packaged plugin on WordPress 6.8.13 with PHP 8.3, upgrade from 1.1.0, bulk review, sync failures and browser interaction. Model responses in automated tests are simulated.
