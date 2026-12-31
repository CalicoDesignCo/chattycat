=== ChattyCat by Calico Design ===
Tags: chatbot, chat, customer support, contact forms, FAQ
Requires at least: 6.2
Tested up to: 6.8
Requires PHP: 8.0
Stable tag: 2.9.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Answer visitor questions from approved website pages, Google Docs, Sheets and FAQs, offer a human contact option and review conversations in WordPress.

== Description ==

ChattyCat runs independently on each site. Choose pages and posts, schedule refreshes, supply FAQ answers and review gaps. Visitors can choose the assistant or a contact form. Customize colors, copy, starters and the launcher. A Gravity Forms or Elementor Pro integration needs the corresponding plugin. A contact link works without either.

== Installation ==

1. Download chattycat.zip from https://github.com/CalicoDesignCo/chattycat/releases/latest/download/chattycat.zip.
2. Choose Plugins > Add Plugin > Upload Plugin. Install and activate on one site at a time. For 0.8.0 or earlier, replace the existing standalone plugin once. The older Hub and Site pilots must be deactivated first.
3. In ChattyCat > Settings, set a daily request limit, save a site-specific OpenAI project key and choose a supported text model. Use administrator preview first.
4. Select public sources in Knowledge Base, add FAQ answers with qualifications on the same line, save and sync. Test the answers and contact route. Configure retention, privacy and reports before enabling public chat.
5. Later stable releases appear under Dashboard > Updates. Click Check again to refresh. Administrators choose whether to use automatic updates.

== Page visibility and credit ==

Go to Settings → General → Page visibility. All pages keeps the existing behavior. Only selected pages shows the widget on the pages you check. All except selected pages hides it on those pages. Search by title or path, filter by type, or review Selected only. Select results and Clear results affect every matching item. An empty selection in Only selected pages hides chat everywhere. Switching to All pages keeps the list for later.

Choices follow WordPress IDs through renames. Select child pages separately. The picker includes published pages, posts, public custom content, the posts index and post type archives. Other views such as search results appear in All pages and All except selected pages. The rules apply to public chat and administrator preview. They control the bubble, greeting and ChattyCat Elementor button. An existing conversation can resume on the next allowed page in the same tab. The Knowledge Base stays independent. Visibility is a display preference and does not restrict direct access to the chat service.

Uncheck Show “Chatbot by ChattyCat” in the chat window to remove the footer link. The credit is on by default. Save ChattyCat settings and clear cached pages if needed. Visibility and credit choices stay local to each site.

== Checking your connection ==

In Settings → General → OpenAI connection, save the key and model, then choose Test Connection. The indicator shows the last test result and time. Gray means no active key, amber means the configuration needs testing, green means the saved model replied and red means the last test failed. Save and retest after changing the key, model or reasoning effort.

Each test sends OpenAI a short, fixed JSON request, using the saved model, project key and applicable reasoning effort. It can incur a charge and counts against the daily AI limit. It includes no visitor messages or Knowledge Base content and creates no conversation or QA entry. Opening Settings never runs this test.

== Knowledge, privacy and visibility ==

Open Knowledge Base → Onboarding defaults to review suggested exclusions for Legal, privacy and terms, accessibility statements, confirmation and error pages, reviews, previous chat pages, past event archives, sitemaps and test pages. Uncheck any suggestions to keep, then choose Apply selected exclusions or Skip without changes. The review opens on new installations with matches. Existing sites can open it when needed. Suggestions alone do not change chat access.

In Pages and posts, use Exclude this page and all descendants below a parent or in Details for a page without children. Save changes. The rule follows the WordPress parent chain, including new children and grandchildren. Moving a page out of the branch restores its normal eligibility on sync. Switch the rule off and save to restore previous individual choices. Type exclusions, visibility checks and event dates still apply. WordPress content and Markdown settings are independent.

Sync Now and scheduled refreshes check published WordPress content plus same-site sitemap candidates. A limited sitemap scan does not limit WordPress discovery. Knowledge Base controls chatbot use and public Markdown separately. Public downloads use only verified site text. The two publishing switches in Settings → Advanced Settings start disabled. An existing limited publication stays limited until you adopt automatic inclusion. Existing llms.txt providers keep control. Public copies are withdrawn on failed verification. Clear external caches after removing a page. Keep private downloads secure.

Knowledge Base lists reasons for exclusions, failed refreshes, protected passages and recommendations. Ambiguous editorial wording stays searchable until an administrator accepts a skip. You can keep or undo individual decisions. Changed wording reopens review. Protected text cannot be approved. Review decisions affect chatbot retrieval only. In the status filter, choose Review recommended, select passages or entire pages and save the selected decisions together. Adding passages automatically syncs the affected pages. Only unchanged passages retain their decisions. Sync Now shows progress and lists failures separately from successful refreshes.

== Conversation mode ==

AI-led checks core security first. The model receives all eligible synced Google Docs and selected sheet tabs in full, all eligible website titles and paths, active event dates, recent safe exchanges, current page, corrections, available actions and business guidance. It can answer directly or choose a batch of page IDs. WordPress validates the choice and sends the complete approved text of each chosen page with the original references for a natural reply. Only WordPress can display approved links and configured buttons. There is no independent factual review in this mode. Check prices, policies and dates during private testing.

Direct replies use one model request. Reading a batch of pages uses two requests in total. Both count toward the daily allowance and both include the full eligible documents and directory. More input can increase cost and latency. The active model must accept the entire request. A failed page read or provider size error never triggers a shortened retry. See Answer diagnostics for the document coverage, directory size, requested pages, timing and usage.

All installs, upgrades, resets, imports, private previews and conversation replays use AI-led. Old conversation settings are ignored. Core security and configured business guidance stay in place. Check critical policies and action buttons in a private test after updating.

ChattyCat protects credentials, site access, private records and internal instructions, checks for sensitive text, and blocks file, image and code generation. These checks are fallible. Keep confidential data out of the knowledge base. No tools or private account access are provided to the model. Inspect visitor replies and the saved conversation mode in Conversations. Normal administrator previews are labeled separately. Private Testing sessions are logged separately under Conversations > Test, with replay, masking and diagnostics. Visitor reports, mail and statistics exclude those tests. Use fictional questions. Filter the full log in Conversations by Information gaps. See totals, rates and recurring questions in Stats. Bulk deletion and Settings > Reset ChattyCat require administrator confirmation and are permanent.

== Conversation and booking ==

Select New chat to start a separate thread in the same tab. This resets the active history and draft, restores starter questions and leaves the previous log subject to normal retention. It does not reset the site's daily allowance. Starter buttons send immediately. Typed questions still wait for Send.

Use Settings > Booking & Actions to supply a public HTTPS booking URL, booking phone, or active human form. A separate public phone handles calls. Enter one verified location per line as Name | Address and use that same name in each relevant hours entry. Keep day, place, service and times together. Automatic discovery can also identify the Reserve button in public navigation. On upgrade with automatic sync and discovery enabled and no booking options, one approved page can refresh to pick up that button. The final fallback for an explicit booking request is the site's human contact route. Ticket inquiries point to an approved event page. ChattyCat never checks provider inventory, sells tickets or places a reservation.

To enable daily limit alerts, enter an Admin alert email directly below the daily AI request limit in General. WordPress tries to mail that address immediately on reaching the limit and hourly via WP-Cron while still capped. Increasing the limit above current usage or reaching midnight UTC clears the alert. Blank disables this feature. Mail delivery and cron timing depend on the host.

== Knowledge Base and client PDFs ==

For an image-based restaurant menu, choose an approved public page under Knowledge Base → Menu image recognition. This is off by default. On sync, WordPress checks up to eight eligible images in local uploads. New or changed images go to the configured OpenAI model, one paid request each. Supported files are JPEG, PNG and WebP up to 5 MB and 24 megapixels. Review uncertain readings against the originals. Menu names are private chat sources. Disabling clears them. A listed item does not establish stock or a live tap selection.

Eligible new pages, posts and public custom post types are selected automatically. Listing Items/Components are excluded. Save exclusions independently for the bot and Markdown. Scheduled sites queue discovery after publication or edits. Manual-only sites pick up changes on Sync Now. A successful fetch is required before a new page is searchable.

Choose Move to quarantine beside a group and Save changes to put its current and future items outside chat. The Quarantine section at the bottom holds those groups. Choose Restore and save to return to their existing selections and rules. Suggestions use known WordPress type identifiers. Only an administrator moves a group.

Open Additional URLs and sitemap to exclude that group from chat. This covers current and future manually added and discovered URLs outside the WordPress groups. Category and tag archives, including custom event taxonomies, have a separate exclusion that starts on. Turn off that exclusion to allow the archives you select. Save changes to apply. The switches preserve individual choices, Markdown rules and the site's own sitemap.

In Knowledge Base → Google Docs & Sheets, use Add Doc or Sheet for up to 50 tabs across all spreadsheets and up to 20 single-tab Google Docs per site. Disabled sources count until removed. The Google file must allow anonymous viewing and export or be published to the web. Only use information suitable for visitors. Keep related conditions with each answer. Use Q: and A: to identify FAQ pairs in longer documents. Sync supports up to 2 MiB downloaded and 256 KiB of extracted text per document. Save, then use Sync Now or the daily, weekly or monthly refresh. A failed sync excludes that document until a successful refresh. Disable or remove a document and save to clear its copy.

For Google Sheets, paste a sharing or published web link and click Choose tabs. Check each tab you want, or paste a link containing the tab ID (gid) to use that tab directly. After saving, each selected tab has its own sync, status and Preview controls. ChattyCat checks the tab ID at every refresh, so tab renames work and new tabs require selection. If a tab is missing, recheck sharing and choose an available tab. A changed Google viewer format can interrupt tab discovery.

Use headings in the first nonempty row. Give each subsequent row all its conditions. ChattyCat reads the displayed values in the CSV export and pairs them with column headings. It omits blank cells and restricted rows. Do not rely on hidden rows, columns or filters to protect private information. Use a visitor-safe file or publish only a visitor-safe tab. An export exceeding 2 MiB or 256 KiB after column labels are included is rejected in full. Split large tabs into smaller ones. The plugin reports failures and keeps failed tabs out of chat until the next successful sync.

Every eligible synced document and sheet tab is included in full. Private preview shows coverage per turn. Choose which source to prefer when website pages and Google sources disagree. Approved corrections and FAQs have priority.

In Stats, download a client PDF for the chosen dates. Reports cover recorded public chats, replies, clicks, keyword-based topics and suggested updates. Private previews, raw messages, addresses and QA logs are excluded. Set recipients independently and enable delivery to send a separate PDF to each address. The default is the second of the month at 8 AM in the configured time zone for the previous calendar month. Daily reports cover yesterday and weekly reports cover the previous Monday through Sunday. Delivery requires public chat, WordPress cron and temporary disk space. It starts disabled.

== Requirements and recovery ==

Use HTTPS, PHP DOM, working WP-Cron for schedules and configured WordPress mail for email reports. OpenAI usage incurs separate charges. The assistant can decline unsupported questions. Pattern-based redaction may miss sensitive content. Keep secrets out of chat, FAQ answers, templates and source pages. Review privacy notices and retention before deployment.

Back up files and database before upgrades. If necessary, reinstall the previous release ZIP and restore the corresponding backup. Rotating WordPress authentication salts can require re-entering the site key. Updates use the existing chattycat folder and site data.

== External services ==

* Choosing tabs contacts docs.google.com for the spreadsheet's visible tab names and IDs. Enabling a sheet tab lets the server read its CSV from docs.google.com and Google Sheets export servers on googleusercontent.com at sync. No Google sign-in or write access is requested. WordPress stores the approved data locally. Eligible tab names and rows may be sent to OpenAI on every question. The admin preview and private download are for internal use. Google Docs and Sheets are excluded from public Markdown and llms.txt.
* Adding an enabled Google Doc authorizes the server to retrieve the public document from docs.google.com and Google text export servers. ChattyCat stores its copy locally and may send the entire eligible text to OpenAI with each question. Google receives the request for the selected document at sync. See https://policies.google.com/terms and https://policies.google.com/privacy.
* When a question needs AI, WordPress sends the question, business name, relevant approved text, selected page context and up to ten recent exchanges (12,000 bytes) to OpenAI. AI-led includes the full eligible directory, complete approved documents and any requested approved page bodies. ChattyCat also supplies local time, guidance and private business restrictions. The administrator correction editor can send drafts and cited passages for approval checks. Refreshing models also calls OpenAI. The project key authenticates requests. See https://openai.com/policies/terms-of-use/ and https://openai.com/policies/privacy-policy/.
* WordPress contacts api.github.com to check releases and github.com to download the selected update. These requests do not include chat transcripts or the OpenAI key. See https://docs.github.com/en/site-policy/github-terms/github-terms-of-service and https://docs.github.com/en/site-policy/privacy-policies/github-general-privacy-statement.
* Conversations are stored in this site's WordPress database. Reports can include transcripts when configured. Browser session storage keeps the conversation across pages. Contact forms use their own delivery settings.

== Event dates and calendars ==

The model reads selected pages in full. Performance & Limits controls the shared time budget and booking page discovery. Follow-ups recheck prior destinations against current approvals. Public Markdown can remain off.

In Knowledge Base → Event settings, review the detected event post types and preview dates. Choose custom date and time fields, formats or a timezone when needed. The default uses the WordPress timezone. Auto recognizes common event fields, JetEngine companion fields, repeated start/end values and bounded weekly rules with explicit weekdays. A WordPress publish date never substitutes for an event date. Missing or invalid dates require review. Use separate occurrences for complex exceptions.

Enable both the public calendar page and the relevant event posts. Sync Now refreshes the selected sources. For a supported JetEngine month grid, ChattyCat checks each visible listing against saved dates and page selections. “This week” covers the rest of the current week through Sunday. An ended occurrence is never an upcoming recommendation. For date-only events the 48 hours start at local midnight on the final day. The hourly WP-Cron task clears old snapshots and pending syncs even on manual refresh. It leaves the original posts, conversation history and visibility choices in place.

== Changelog ==

= 2.9.0 =
* Account help can offer approved portal and team buttons without looking up private records or credentials.
* Edit protected responses from flagged conversations or Custom Corrections. Protected messages never become AI instructions.

= 2.8.9 =
* The closed floating button now defaults to Bounce after five seconds, repeating every five seconds. Choose an interval, another effect or Off under Settings → Design → Launcher. Saved choices and reduced motion are respected.

= 2.8.8 =
* Size the floating launcher separately for desktop and mobile under Settings → Design. Preview the chat icon and text button using presets or a custom size of 44–96 px.
* Optionally animate the closed launcher with a bounce, wiggle, 360° spin, “Hi!” greeting, pulse ring or passing shine. Set a repeat interval from 5 to 300 seconds. Animation respects reduced motion.

= 2.8.7 =
* Choose a Link Type when adding or editing a destination under Knowledge Base → Approved Links. Filter the list by type.
* ChattyCat uses the type and display label to match requests to approved destinations. Existing links start as General and the saved Customer Portal keeps its sign-in button.

= 2.8.6 =
* Use Correct this reply in a new QA transcript to open the selected exchange in WordPress, even for an unflagged answer. Edit the suggested instruction and choose Add to Custom Corrections to guide future replies.
* Opening a link requires administrator access and leaves the conversation and review state unchanged. Private tests and protected messages stay out of the correction workflow. Previously delivered emails stay unchanged.

= 2.8.5 =
* Review gaps in Conversations and use the Information gaps filter in the full log. Stats retains totals, the share of replies with gaps and repeated questions. Earlier gap bookmarks lead to Conversations.
* QA transcripts show original control labels and recorded clicks under the corresponding reply. Display receipts and clicks remain distinct. A click does not confirm completion. Activity arriving after delivery remains in Conversations.

= 2.8.4 =
* Conversations opens with a separate Needs review list for flagged turns, information gaps and withheld replies. The full log keeps its own search, dates, status and pagination.
* New widget replies record approved button and link labels. The log distinguishes rendered controls, recorded clicks and actions without display confirmation. Older visitor chats show saved action types when available.

= 2.8.3 =
* Public account and billing help can show two site-approved actions together, including Customer Portal and Call.
* Private requests remain blocked. When an unsafe draft is withheld, visitors get the configured support route and administrators see a reason category without the draft.

= 2.8.2 =
* Private website preview now shows the configured support page for missing portals and sign-in trouble. Links open in a new tab. Embedded contact forms stay disabled in preview.

= 2.8.1 =
* Under Knowledge Base → Approved Links, choose a Customer Portal and its button label. Public sign-in questions use the current approved link without an AI request. Sign-in trouble or a missing approval uses the contact option.
* Private account information, credentials and staff access remain protected in both preview and public chat.

= 2.8.0 =
* Knowledge Base → Approved Links collects exact HTTPS destinations on official subdomains from approved public pages. Review labels and referring pages, pause automatic approval, or add, revoke and restore individual links.
* Sync existing website sources to discover links. Revocations survive refreshes. Automatic approvals expire with the last eligible referring page. Additional destinations do not become knowledge sources. Booking and Contact settings remain separate.

= 2.7.2 =
* Use business-neutral replies that ask a helpful follow-up or suggest a next step. The Internal reply no longer names sensitive credentials.
* Offer Message a human on unresolved questions when a contact form or link is available. Visitors choose whether to open it. Custom labels and privacy checks stay in place.

= 2.7.1 =
* Allow up to 50 Google Sheets tabs per site, with 20 separate Google Doc slots. Show both counts as the selection changes.

= 2.7.0 =
* Add read-only Google Sheets support, tab selection, labeled rows and per-tab refresh with the existing sync schedule.
* Preview the eligible saved content of each Doc or tab. Exclude unavailable or oversized tabs with a visible reason.

= 2.6.3 =
* Choose All pages, Only selected pages or All except selected pages in Settings → General. New and existing sites start on All pages. The widget stays unloaded on hidden pages.
* Optionally remove the Chatbot by ChattyCat footer. It remains visible by default.

= 2.6.2 =
* Move groups into Quarantine per site and restore their previous choices. Suggestions for design and utility types are optional.
* Skip taxonomy archives by default. Add persistent chat controls for archives and the entire Additional URLs and sitemap group. Show where each address came from.

= 2.6.1 =
* Review suggested chat exclusions during onboarding. Select pages individually and choose whether Legal should cover its entire branch.
* Exclude a parent and all current and future descendants from chat. Preserve page choices, Markdown and existing post type rules on upgrade.

= 2.6.0 =
* Expand a post type in Knowledge Base → Pages and posts and turn on “Exclude this post type from chat” to keep its current and future posts out of chat. Save changes to apply it, even for an empty group.
* Type exclusions start off and preserve individual selections and Markdown. Turn the switch off and save to resume normal sync with existing post choices and event date rules. Clear all still changes individual selections.

= 2.5.3 =
* Save and read OpenAI project keys through the standard Sodium functions provided by PHP or WordPress. Existing encrypted keys keep their original format and require no migration.
* Show a readable error if secure storage or the WordPress settings write fails. Use Settings → General → Test Connection to verify your saved key.

= 2.5.2 =
* Isolate the embedded human contact form from site-wide scripts, popups and theme snippets. Keep the selected form provider and its dependencies inside the frame. The surrounding site is unchanged.

= 2.5.1 =
* Verify the saved OpenAI connection on demand in General. See the latest result, check time and troubleshooting guidance.
* In Advanced Settings → Discovery, use Retry Check to check only llms.txt. Each attempt allows 15 seconds. An inconclusive response gets one automatic retry. Existing indexes and unresolved checks block publication. After a successful check, enable publishing separately if desired.
* Prevent Elementor Ally from adding a second accessibility button over embedded Gravity Forms and Elementor forms. The site retains its main accessibility button.

= 2.5.0 =
* Manage selection, sync, previews, passage review and per-page menu recognition together in Knowledge Base. Filter by status or Needs attention. Find priorities under Advanced.
* Find both Markdown downloads in Knowledge Base. Settings → Advanced Settings now holds public publishing, previews, crawler diagnostics and request counts. Existing publications and exclusions carry forward.
* Write a business summary for llms.txt or request a suggestion using selected verified public website pages. Each generation uses one paid request from your site's daily OpenAI budget. The 64 KiB limit applies only to this optional summary tool. Private sources are excluded.
* Save drafts privately and approve or remove the public summary separately. Sync never generates or rewrites the summary. Review the text when business details change. Approving text does not switch on publishing.

= 2.4.2 =
* Show rotating, translatable typing text while the chat opens. Load immediately and clear the message as soon as the chat is ready. Respect reduced motion.

= 2.4.1 =
* Recognize public link identifiers and descriptions of private spaces in website passages. Keep visitor screening, credentials, payment data and instructions protected.
* Show the reason and decision for each reviewed passage in Coverage. Administrators can approve ambiguous wording on one page. A change to the passage requires a fresh decision.
* Use the full AI page reader for Coverage previews and recheck older indexes automatically.

= 2.4.0 =
* Make AI-led the only conversation workflow for new and existing sites. Keep core security, private guidance, saved settings and prior conversations.
* Remove obsolete mode choices, temporary comparisons and search window controls. Show the correct mode in both preview headers.
* Show the booking action once if its destination also appears in the approved page links.

= 2.3.0 =
* Let AI-led chat select pages from the complete eligible directory. Send the approved text of each selected page in full, with no page checkbox or ranking cutoff.
* Include all eligible Google Docs on each AI-led request. Keep core security, document sharing protection, site approvals, current event dates and usage limits.
* Show the selected pages and document coverage in private diagnostics. Preserve existing site modes and use AI-led on new installations.

= 2.2.0 =
* Full document is now the Google Docs default, including existing enabled documents. The bot can use all eligible synced text within a shared 48 KiB per-question budget. Automatic uses 16 KiB. Larger libraries fall back to complete matching sections. Relevant sections only uses 8 KiB. The budget counts UTF-8 text before JSON formatting.
* Knowledge Base and private preview show document coverage and exclusions. AI-led and Core security only use the saved source preference. Approved corrections and FAQs retain priority.
* Enabled document text may be sent to the model even without a keyword match. Use only visitor-safe information. Sync again to recover eligible paragraphs previously omitted for length. The single-tab 256 KiB sync limit per document remains in place. Public Markdown excludes Google Docs.

= 2.1.1 =

* Keep sentences readable when converting business phone numbers into call buttons. Stored transcripts retain the original wording.
* Add optional reasoning effort to Settings for supported answer models. Model default preserves existing behavior. Short routing, review and menu image requests keep their defaults.
* Private previews show browser wait, first visible reply, reveal completion, server timings, query counts and model time. Performance & Limits and Conversations show saved server measurements. Browser timings stay in the tab.

= 2.1.0 =

* Add the optional AI-led conversation mode. One model request handles conversation and chooses pages or buttons after security screening. Keep event expiry, approved destinations, privacy, logging and budget controls.
* Show the selected mode and request timing in administrator previews, Testing and Conversations. Existing sites keep their saved mode.

= 2.0.0 =

* Ask the model to resolve unclear requests before the main search. Keep greetings separate from factual claims. Use verified section links and carry event dates across clarification.
* Display phone numbers as call buttons. Verify the core of a partial reply independently when a secondary number fails validation.
* Enable image reading per approved menu page in Knowledge Base. Changed images can use paid OpenAI requests during sync. Uncertain items are held for review.

= 1.9.1 =

Missing details and partial answers stay visible in Information Gaps without automatically interrupting the conversation. Empty date searches can show the calendar. Ticket requests lead to the approved event page. Reservations use the site's booking instructions. Background refresh keeps chat independent of page downloads. Fully supplied pages do not require another AI lookup.

= 1.9.0 =
* Give the AI complete approved pages and event schedules when they fit the website evidence budget. Continue a subject across follow-ups and recheck earlier links after an unanswered question.
* Verify equivalent clock formats and avoid a second model request for simple supported event times. Keep sensitive claims and uncertain answers subject to review. Show the reason when a local check fails.

= 1.8.3 =
* Return a verified website link directly when a visitor names a single matching page or event. Ask which page they mean when several match.
* Keep factual questions, custom corrections and business restrictions on their existing answer paths.

= 1.8.2 =
* Allow current events, links and replies to share words with earlier events. Check event dates, selected sources and link paths without filtering by archived titles.
* Keep the requested week when a weekday has no confirmed listing and the visitor asks about another day.

= 1.8.1 =
* Honor verified holiday closures when recurring specials overlap, even without a calendar grid.
* Keep weekday follow-ups in the requested week and show verified event links on busy schedules.
* Filter the Knowledge Base by event status. Check date mappings and explicitly confirm before clearing held copies. Unverified dates stay out of answers and public Markdown.
* Retry timed-out website pages up to twice with WP-Cron and retain the last usable copy during ordinary refreshes.

= 1.8.0 =
* Ask what’s happening this week, this weekend or tonight. ChattyCat checks the site’s local calendar, prioritizes matching events and links to the approved calendar when it confirms the dates.
* Manage date fields per event post type in Knowledge Base. Preview local times and recurring dates, see missing dates and review cleanup totals.
* Keep each recent occurrence for specific follow-ups for 48 hours after its end, or its start if no end is recorded. Expired entries drop out of search and public Markdown even if the scheduled cleanup runs late.
* Shorten the default unanswered message. Custom wording stays in place.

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
