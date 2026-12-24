=== ChattyCat by Calico Design ===
Tags: chatbot, chat, customer support, contact forms, FAQ
Requires at least: 6.2
Tested up to: 6.8
Requires PHP: 8.0
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Answer visitor questions from approved website pages, Google Docs and FAQs, offer a human contact option and review conversations in WordPress.

== Description ==

ChattyCat runs independently on each site. Choose pages and posts, schedule refreshes, supply FAQ answers and review gaps. Visitors can choose the assistant or a contact form. Customize colors, copy, starters and the launcher. A Gravity Forms or Elementor Pro integration needs the corresponding plugin. A contact link works without either.

== Installation ==

1. Download chattycat.zip from https://github.com/CalicoDesignCo/chattycat/releases/latest/download/chattycat.zip.
2. Choose Plugins > Add Plugin > Upload Plugin. Install and activate on one site at a time. For 0.8.0 or earlier, replace the existing standalone plugin once. The older Hub and Site pilots must be deactivated first.
3. In ChattyCat > Settings, set a daily request limit, save a site-specific OpenAI project key and choose a supported text model. Use administrator preview first.
4. Select public sources in Knowledge Base, add FAQ answers with qualifications on the same line, save and sync. Test the answers and contact route. Configure retention, privacy and reports before enabling public chat.
5. Later stable releases appear under Dashboard > Updates. Click Check again to refresh. Administrators choose whether to use automatic updates.

== Knowledge, privacy and visibility ==

Sync Now builds structured Markdown from approved WordPress pages. Previous snapshots can still answer questions. AI Visibility lists sitemap candidates for review. Scans check a bounded number of same-site files and report robots rules. Crawlers and citations are never guaranteed. Keep an existing llms.txt provider if detected. Both public outputs start disabled. A published page must be individually selected. Updated pages require a successful sync. Remove approval or turn off publishing to withdraw copies and clear any external caches. Download private knowledge only to a secure location.

AI can request up to three pages from a short index of approved sources in one additional lookup. Live refresh is optional and limited to one stale WordPress page per site per ten minutes. Settings > Guardrails supports private Markdown restrictions. Model-enforced instructions are fallible. Fixed actions are controlled separately by Booking & Actions. Admin diagnostics show checks and token estimates if rates have been entered. Statistics count an answer or route after a clarification, without inferring customer satisfaction.

== Natural answers and usage ==

ChattyCat can summarize several approved passages in its own words. The server matches the cited passages to the current site and checks numbers and destinations. A separate OpenAI request checks the proposed answer against the cited evidence for relevance, support and safety. Unverified drafts are withheld. Review can still make mistakes. Test your FAQs and critical policies in administrator preview.

A generated factual reply can use up to three paid requests with optional page retrieval, all counted against the daily limit. An insufficient remaining budget can prevent review. Configured booking, contact and location actions run locally without OpenAI.

== Conversation and booking ==

Select New chat to start a separate thread in the same tab. This resets the active history and draft, restores starter questions and leaves the previous log subject to normal retention. It does not reset the site's daily allowance. Starter buttons send immediately. Typed questions still wait for Send.

Use Settings > Booking & Actions to supply a public HTTPS booking URL, booking phone, or active human form. A separate public phone handles calls. Enter one verified location per line as Name | Address and use that same name in each relevant hours entry. Keep day, place, service and times together. Without booking options, the assistant uses the site's human contact route when available. These actions do not check live availability or place a reservation.

To enable daily limit alerts, enter an Admin alert email directly below the daily AI request limit in General. WordPress tries to mail that address immediately on reaching the limit and hourly via WP-Cron while still capped. Increasing the limit above current usage or reaching midnight UTC clears the alert. Blank disables this feature. Mail delivery and cron timing depend on the host.

== Knowledge Base and client PDFs ==

The first Knowledge Base setup checks every eligible public page and post. Review and save to approve them. Later visits preserve your choices, including an empty selection. The picker omits Listing Items/Components. Approve new posts individually or use Select all.

Use Add Google Doc to add up to 20 single-tab documents that allow anonymous text export or are published to the web. Only use content suitable for visitors. Keep each answer and all conditions together in a short paragraph of up to 1,000 UTF-8 bytes. Large files (over 2 MB downloaded or 256 KB extracted text) and private documents are unsupported. FAQs have first priority. Choose whether the model should prefer document text or website text if they disagree. Save, then use Sync Now or the daily, weekly or monthly refresh. A failed document sync excludes its content until a successful refresh. Disable or remove a document and save to clear its copy immediately.

In Stats, download a client PDF for the chosen dates. Reports cover recorded public chats, replies, clicks, keyword-based topics and suggested updates. Private previews, raw messages, addresses and QA logs are excluded. Set recipients independently and enable delivery to send a separate PDF to each address. The default is the second of the month at 8 AM in the configured time zone for the previous calendar month. Daily reports cover yesterday and weekly reports cover the previous Monday through Sunday. Delivery requires public chat, WordPress cron and temporary disk space. It starts disabled.

== Requirements and recovery ==

Use HTTPS, PHP DOM, working WP-Cron for schedules and configured WordPress mail for email reports. OpenAI usage incurs separate charges. The assistant can decline unsupported questions. Pattern-based redaction may miss sensitive content. Keep secrets out of chat, FAQ answers, templates and source pages. Review privacy notices and retention before deployment.

Back up files and database before upgrades. If necessary, reinstall the previous release ZIP and restore the corresponding backup. Rotating WordPress authentication salts can require re-entering the site key. Updates use the existing chattycat folder and site data.

== External services ==

* Adding an enabled Google Doc authorizes the server to retrieve the public document from docs.google.com and Google text export servers. ChattyCat stores its copy locally and may send relevant text to OpenAI. Google receives the request for the selected document. See https://policies.google.com/terms and https://policies.google.com/privacy.
* When a question needs AI, WordPress sends the question, relevant approved text, guidance, selected page context, local time and up to ten recent exchanges (12,000 bytes), a bounded page directory and any private business restrictions to OpenAI. For review, WordPress sends the resolved question, local time, proposed answer, intent, prior topic, business restrictions and cited passages to the same provider. Refreshing models also calls OpenAI. The project key authenticates requests. See https://openai.com/policies/terms-of-use/ and https://openai.com/policies/privacy-policy/.
* WordPress contacts api.github.com to check releases and github.com to download the selected update. These requests do not include chat transcripts or the OpenAI key. See https://docs.github.com/en/site-policy/github-terms/github-terms-of-service and https://docs.github.com/en/site-policy/privacy-policies/github-general-privacy-statement.
* Conversations are stored in this site's WordPress database. Reports can include transcripts when configured. Browser session storage keeps the conversation across pages. Contact forms use their own delivery settings.

== Changelog ==

= 1.1.0 =
* Adds ten-turn context, verified choices, clarification tracking, preview diagnostics and private business restrictions.
* Adds a Markdown library with an opt-in public channel, sitemap discovery and crawler checks.

= 1.0.2 =
* Offer team help when the model mistakes a booking cancellation for an unrelated request.
* Require evidence for appointment and walk-in rules, even when a service can be arranged in advance.

= 1.0.1 =
* Writes natural responses from multiple approved sources and checks generated answers against the evidence. Each AI call counts toward the daily limit.
* Improves branch clarification, appointment-only hours and cancellation handoffs.

= 1.0.0 =
* Resolves short requests and follow-ups before searching, checks answer relevance and separates booking, calls and human contact from quote requests.
* Adds New chat, single-click common questions and optional daily limit notifications. Existing settings and transcripts stay in place.

= 0.9.0 =
* Adds Google Docs sync, default page selection, a cleaner content picker, and scheduled client PDF reports with separate recipient settings.

= 0.8.2 =
* Transcript emails highlight visitor messages in bold and separate each message with a blank line. The website is shown as a domain and first-party links opt out of SendGrid click rewriting. Existing recipients and schedules stay intact.

= 0.8.1 =
* Adds GitHub-backed WordPress updates, stable package links and the ChattyCat by Calico Design plugin name. Retains the standalone plugin identity and settings.

= 0.8.0 =
* Added sensitive-message filtering, security events, tighter answer validation and improved handling of public information requests.
