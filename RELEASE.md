## ChattyCat by Calico Design 2.4.2

This release brings the changes since 1.7.0 to the WordPress updater. Download **chattycat.zip** for a new installation. Sites running 0.8.1 or later can use **Dashboard → Updates → Check again**. Requires WordPress 6.2 or later, PHP 8.0 or later with DOM, and HTTPS.

### What changed

* Visitors see a short, translatable typing animation while the chat window loads. It clears immediately when chat is ready and respects reduced motion.
* All sites now use AI-led replies with core security. The assistant receives the full eligible website directory and all eligible synced Google Docs. It can request the complete approved content of relevant pages before answering.
* Coverage previews use the same page reader as chat. Review individual exclusions and see why public links and descriptions of private spaces were included or withheld.
* Event calendars support date mapping and expiry. Optional menu image reading, tap-to-call buttons and event and booking links help visitors find the next step.
* Private diagnostics show source coverage and server and model timings. Supported models can use a custom reasoning effort.

### Before enabling public chat

Back up WordPress before upgrading. Review your eligible documents and pages, run **Knowledge Base → Sync Now**, and check Coverage. Source selections and conversations are retained. Previous conversation modes no longer apply. There is no separate factual review pass.

Direct answers use one model request and answers that read pages use two. Both requests include all eligible synced documents and the directory. Large sources can raise cost or exceed model limits. Review your daily limit and test prices, dates, booking and contact options in private preview. New installations start with public chat off.

### Verification

The packaged plugin passed a clean install on WordPress 6.8.13 and upgrades from 1.7.0 on WordPress 6.8.13 and 7.2 with PHP 8.3.37. The 7.2 test checked the saved key, FAQ, document, approved page, preview settings and conversation order again after restarting WordPress. Pre-release tests supplied local release metadata and the ZIP to the WordPress updater. Answer and browser regressions used simulated provider responses.

See the [full changelog and setup guide](https://github.com/CalicoDesignCo/chattycat/blob/v2.4.2/chattycat/readme.txt).
