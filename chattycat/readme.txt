=== ChattyCat by Calico Design ===
Tags: chatbot, chat, customer support, contact forms, FAQ
Requires at least: 6.2
Tested up to: 6.8
Requires PHP: 8.0
Stable tag: 1.7.0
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

Sync Now and scheduled refreshes check published WordPress content plus same-site sitemap candidates. A limited sitemap scan does not limit WordPress discovery. Knowledge Base controls chatbot use and public Markdown separately. Public downloads use only verified site text. The two publishing switches in AI Visibility start disabled. An existing limited publication stays limited until you adopt automatic inclusion. Existing llms.txt providers keep control. Public copies are withdrawn on failed verification. Clear external caches after removing a page. Keep private downloads secure.

Coverage lists reasons for exclusions, failed refreshes, protected passages and recommendations. Ambiguous editorial wording stays searchable until an administrator accepts a skip. You can keep or undo individual decisions. Changed wording reopens review. Protected text cannot be approved. Review decisions affect chatbot retrieval only. Under Page priorities, choose Review recommended, select passages or entire pages and save the selected decisions together. Adding passages automatically syncs the affected pages. Only unchanged passages retain their decisions. Sync Now shows progress and lists failures separately from successful refreshes.

With Standard checks, AI can request a new library search or selected pages from a ranked directory in one additional lookup. Live refresh is optional and limited to one stale WordPress page per site per ten minutes. Settings > Guardrails supports private Markdown restrictions. Model-enforced instructions are fallible. Standard checks use the fixed actions configured under Booking & Actions. Admin diagnostics show checks and token estimates if rates have been entered. Statistics count an answer or route after a clarification, without inferring customer satisfaction.

== Conversation mode ==

New sites and explicit resets use Core security only. Existing sites retain their saved or inherited mode. Use Settings > Guardrails to change it. Core security only leaves optional checks off until you change the setting again. Templates cannot switch modes. Changing mode does not turn on public chat.

Core security only uses one conversational request. Security checks and an exact match to an active, approved correction can resolve a turn locally. Otherwise the model receives the business name, current question, approved current page, recent conversation and relevant website, FAQ and document excerpts. It can respond without matching sources. Private instructions and business restrictions stay saved and are omitted from these requests.

AI handles greetings, booking questions, spelling, follow-ups and clarification. This mode does not automatically replace a reply with a booking, call or contact action. The visitor can still choose the separate human form when configured. WordPress checks requested destinations and adds references only for directly supported website excerpts or approved corrections. The model supplies evidence IDs in the same request. A related page, an FAQ or a Google Doc alone does not qualify for a website reference. These checks are approximate and may omit a useful link or miss a mismatch. The model can make mistakes about prices, availability, policies and health. Check actual conversations and use approved corrections for recurring issues.

Both modes protect credentials, site access, private records and internal instructions, check for sensitive text, and block file, image and code generation. These checks are fallible. Keep confidential data out of the knowledge base. No tools or private account access are provided to the model. Inspect visitor replies and the saved conversation mode in Conversations. Normal administrator previews are labeled separately. Private Testing sessions are logged separately under Conversations > Test, with replay, masking and diagnostics. Visitor reports, mail and statistics exclude those tests. Use fictional questions. Manage gaps in Information Gaps. Bulk deletion and Settings > Reset ChattyCat require administrator confirmation and are permanent.

== Natural answers and usage ==

Standard checks answer ordinary questions conversationally in one model request when local checks pass. The plugin checks cited source IDs, numbers, contact details, privacy and signs of an unrelated answer. Only WordPress attaches approved links and actions. Local checks cannot establish the truth of every sentence. Pricing, availability, capacity, policies, health and safety claims, ambiguous evidence, explicit site restrictions and corrections get a separate review. Required reviews fail closed. Test important answers in private preview.

In Standard checks, configured actions can run without a model call. An explicit request for more evidence may add a lookup and review. A sensitive reply rejected for insufficient support can use a second search and a reviewed revision, up to four calls total within the existing time and daily limits. Ordinary answers are never automatically rewritten. The admin-only comparison uses its own extra calls.

== Conversation and booking ==

Select New chat to start a separate thread in the same tab. This resets the active history and draft, restores starter questions and leaves the previous log subject to normal retention. It does not reset the site's daily allowance. Starter buttons send immediately. Typed questions still wait for Send.

For automatic actions in Standard checks, use Settings > Booking & Actions to supply a public HTTPS booking URL, booking phone, or active human form. A separate public phone handles calls. Enter one verified location per line as Name | Address and use that same name in each relevant hours entry. Keep day, place, service and times together. Without booking options, the assistant uses the site's human contact route when available. These actions do not check live availability or place a reservation.

To enable daily limit alerts, enter an Admin alert email directly below the daily AI request limit in General. WordPress tries to mail that address immediately on reaching the limit and hourly via WP-Cron while still capped. Increasing the limit above current usage or reaching midnight UTC clears the alert. Blank disables this feature. Mail delivery and cron timing depend on the host.

== Knowledge Base and client PDFs ==

Eligible new pages, posts and public custom post types are selected automatically. Listing Items/Components are excluded. Save exclusions independently for the bot and Markdown. Scheduled sites queue discovery after publication or edits. Manual-only sites pick up changes on Sync Now. A successful fetch is required before a new page is searchable.

Use Add Google Doc to add up to 20 single-tab documents that allow anonymous text export or are published to the web. Only use content suitable for visitors. Keep each answer and all conditions together in a short paragraph of up to 1,000 UTF-8 bytes. Large files (over 2 MB downloaded or 256 KB extracted text) and private documents are unsupported. FAQs have first priority. Choose whether the model should prefer document text or website text if they disagree. Save, then use Sync Now or the daily, weekly or monthly refresh. A failed document sync excludes its content until a successful refresh. Disable or remove a document and save to clear its copy immediately.

In Stats, download a client PDF for the chosen dates. Reports cover recorded public chats, replies, clicks, keyword-based topics and suggested updates. Private previews, raw messages, addresses and QA logs are excluded. Set recipients independently and enable delivery to send a separate PDF to each address. The default is the second of the month at 8 AM in the configured time zone for the previous calendar month. Daily reports cover yesterday and weekly reports cover the previous Monday through Sunday. Delivery requires public chat, WordPress cron and temporary disk space. It starts disabled.

== Requirements and recovery ==

Use HTTPS, PHP DOM, working WP-Cron for schedules and configured WordPress mail for email reports. OpenAI usage incurs separate charges. The assistant can decline unsupported questions. Pattern-based redaction may miss sensitive content. Keep secrets out of chat, FAQ answers, templates and source pages. Review privacy notices and retention before deployment.

Back up files and database before upgrades. If necessary, reinstall the previous release ZIP and restore the corresponding backup. Rotating WordPress authentication salts can require re-entering the site key. Updates use the existing chattycat folder and site data.

== External services ==

* Adding an enabled Google Doc authorizes the server to retrieve the public document from docs.google.com and Google text export servers. ChattyCat stores its copy locally and may send relevant text to OpenAI. Google receives the request for the selected document. See https://policies.google.com/terms and https://policies.google.com/privacy.
* When a question needs AI, WordPress sends the question, business name, relevant approved text, selected page context and up to ten recent exchanges (12,000 bytes) to OpenAI. Standard checks can also send local time, guidance, a bounded page directory and private business restrictions. For review, WordPress sends the resolved question, local time, proposed answer, intent, prior topic, business restrictions and cited passages to the same provider. Refreshing models also calls OpenAI. The project key authenticates requests. See https://openai.com/policies/terms-of-use/ and https://openai.com/policies/privacy-policy/.
* WordPress contacts api.github.com to check releases and github.com to download the selected update. These requests do not include chat transcripts or the OpenAI key. See https://docs.github.com/en/site-policy/github-terms/github-terms-of-service and https://docs.github.com/en/site-policy/privacy-policies/github-general-privacy-statement.
* Conversations are stored in this site's WordPress database. Reports can include transcripts when configured. Browser session storage keeps the conversation across pages. Contact forms use their own delivery settings.

== Changelog ==

= 1.7.0 =
* Open and close the chat panel smoothly from any of six positions. Set side and vertical margins in Design. The panel and thinking dots respect reduced motion.
* Place a ChattyCat Button in Elementor and style it for desktop, tablet and mobile. Multiple buttons share one conversation. Settings can hide the bubble and timed greeting while Elementor is active.
* Customize the waiting dots and the Message a human button in Design. When an answer is unavailable, the visitor can open the configured contact form or contact link.

= 1.6.1 =
* Review recommendations in bulk. Select individual passages, all recommendations on a page or all matching the current filters. Keeping passages refreshes each affected page once.
* Follow discovery and sync progress in Knowledge Base. See successful syncs, failures and a persistent summary of the completed run.

= 1.6.0 =
* Select new eligible pages automatically, preserve exclusions and separate public Markdown from chatbot access.
* Review recommended passage skips and keep protected data blocked.
* Record private tests separately. Add numbered conversations, Information Gaps and confirmed deletion and reset controls.
* Default new sites to Core security only. Preserve existing mode and design settings.
* Limit reference links to requested destinations and supported sources. Reveal new replies progressively with reduced-motion support and preserve reading position.
* Use 13 px for new chat, menu, human form and starter text. Remove the chat footer warning while retaining sensitive-data checks.

= 1.5.0 =
* Adds a site-wide Core security only mode with explicit administrator confirmation, a persistent warning and a return to Standard checks.
* Uses the 1.4.0 private test request in Core security only. Skips local conversation routing and keeps core security, approved page links, saved corrections and conversation logging.
* Attaches relevant approved page links to answers, including private widget comparisons and replies without explicit page IDs.

= 1.4.0 =
* Ordinary answers can use a single model request with local checks and approved links.
* Keep independent verification for sensitive answers, uncertainty, private site restrictions and corrections. Avoid automatic rewrites for everyday questions.
* Testing and conversation replay show how each answer was checked and the duration of each model request. Existing settings and transcripts are preserved.

= 1.3.1 =
* After an unsupported answer about hair loss, keep the approved service link when the page and its text agree. Withhold the draft and flag the exchange for review.

= 1.3.0 =
* View actual source availability, bulk select a branch and undo changes. Excluded content stays excluded.
* Test a signed-in front-end conversation with optional answer checks on or off. The private session expires after ten minutes. Model calls count against the site's limit.
* Replay masked visitor conversations and review site-specific corrections before approval. Test output is separate from live transcripts.
* Rank evidence by intent and review a shorter supported answer when evidence is incomplete. Up to four model requests per normal answer, within the existing daily cap.

= 1.2.1 =
* Prefer general educational articles for personal questions. Keep appointment follow-ups tied to a recently opened source. Clarify ambiguous appointments and branch requests when evidence is insufficient.
* Keep confirmed topics concise and offer a verified article when a draft lacks support. All independent review checks remain enabled.

= 1.2.0 =
* Rank every eligible site page. Search a second time across the library with alternate terms. Choose evidence budgets and related terms in Performance & Limits.
* Inspect source coverage, priorities and gap reasons. Run private, administrator-only comparisons with fictional data. These may incur API charges. No public changes to answer checks.
* Suggest spelling confirmations and booking destinations, keep sources in the current tab and show page titles. Support separately approved static Markdown for compatible Calico cache hits. Run Sync Now after upgrading.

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
