# ChattyCat by Calico Design

[Download the WordPress plugin](https://github.com/CalicoDesignCo/chattycat/releases/latest/download/chattycat.zip) · [Release history](https://github.com/CalicoDesignCo/chattycat/releases) · [Setup and data flows](chattycat/readme.txt)

ChattyCat gives website visitors a choice between asking a question and contacting a person. The assistant uses approved pages, Google Docs, Google Sheets and FAQs. Site administrators manage source refreshes, conversation history, reporting, appearance and privacy in WordPress. Each installation has its own data and API key.

## Install

Use WordPress 6.2 or newer with PHP 8.0 or newer, PHP DOM and HTTPS. Download **chattycat.zip** from the release assets. In **Plugins → Add Plugin → Upload Plugin**, install and activate the ZIP on a single site. The GitHub source archive includes development files and uses a different folder layout.

In **ChattyCat → Settings**, enable private preview, save your OpenAI project key, select a text model and set a daily limit. Select public pages in **Knowledge Base**, save FAQ answers and sync. Check your contact link or select an active Gravity Forms or Elementor Pro form. Review responses, retention and email settings before switching to public chat.

OpenAI charges for applicable usage. ChattyCat stores conversations locally and sends relevant context to OpenAI for AI questions. Optional reports can include transcripts. Review [external services and privacy considerations](chattycat/readme.txt) before use. Redaction is pattern-based. Put every restriction for a price, capacity or policy in the same approved answer. Test local phrasing and review information gaps. Schedules depend on WP-Cron and email depends on site mail delivery.

## Customer Portal

In **Knowledge Base → Approved Links**, add your public HTTPS login address if needed. Choose the active destination under **Customer Portal**, enter a button label and save. Leave it unset to use your contact option. Revoking or losing approval stops the button. Restoring approval restores the saved selection.

Simple login directions and sign-in trouble are handled locally. ChattyCat cannot access customer accounts, retrieve balances, reset credentials or provide staff access.

## Approved Links

Choose **Link Type** when adding or editing a link. General works for any purpose. Reviews, Social Media, Reservations, Gift Cards and Online Ordering help ChattyCat match approved destinations to visitor requests. Choose **Reviews** for each review site and include the platform and location in the label, such as “Leave a Google review · Downtown” or “Find us on Yelp · Downtown”. Use the filter above Destinations to find every link of one type.

Customer Portal uses the existing sign-in button. Assign the first portal in the dropdown or the Customer Portal panel. Use that panel to switch the saved URL or customize its button label. Changing the portal link to another type removes the sign-in button. Booking and Contact settings stay separate.

Sync an approved, public website page. Under **Knowledge Base → Approved Links**, review the exact destinations, labels and referring pages. Automatic approval starts on for clickable HTTPS links to subdomains of the WordPress home hostname (excluding a leading www). A changed URL needs its own approval. A link disappears when its last eligible referring page is gone. Revocations persist. An edited label alone never creates a manual approval.

Use **Add link** for trusted external HTTPS destinations that appear only in a Google Doc, spreadsheet or FAQ. A manual entry stays approved until removed or revoked. These links are public navigation options, never sources for answers. Do not add sensitive or personalized URLs. Manage ordinary website pages in Sources and the Booking and Contact buttons in Settings.

## Embedded contact forms

When a visitor opens **Message a human**, ChattyCat loads the selected Gravity Forms or Elementor form in a separate frame. The form uses the provider's scripts, styles and dependencies. Site-wide promotions, tracking snippets and other widgets stay on the main page. External contact links are unchanged.

If your form depends on a site-wide integration, check it in the frame after updating. Test validation, spam protection and any custom fields. Load required scripts through the form provider's hooks and keep a fallback contact link available.

## Connection and publication checks

ChattyCat saves project keys with the standard Sodium functions provided by PHP or WordPress. Existing encrypted keys keep their format. An upgrade on the same site requires no key migration. If saving fails, check the message in Settings, resolve the server or database issue and retry. Avoid sharing your key in support messages.

In **Settings → General**, save your project key, model and reasoning effort, then choose **Test Connection**. A green indicator means the model answered the last test. The timestamp helps distinguish a saved result from current availability. Each test may incur a charge and uses one daily request. The test uses a fixed prompt and excludes all chat history and Knowledge Base content.

For an inconclusive `llms.txt` check, go to **Settings → Advanced Settings → Discovery → Retry Check**. ChattyCat retries once automatically with a 15-second timeout per attempt. It protects existing providers and keeps publishing off until the check succeeds and an administrator enables it. Website chat runs independently.

## Event calendars

Filter Website content by event status. If dates need review, open Event settings, preview the fields and save the corrected mapping first. Previously indexed copies with unreadable dates stay on hold, unavailable to chat or public Markdown. To clear those copies, review the saved mapping, check the confirmation box and save. A privacy change or a verified expiration still removes unavailable content automatically.

Include exceptions and closures alongside your regular schedule. Check how the assistant handles the current week, overlapping events and follow-up questions about dates. Ordinary website refreshes keep the last good copy on timeout. Check the progress bar in Knowledge Base.

In Knowledge Base → Event settings, review the detected event post types and preview dates. Choose custom date and time fields, formats or a timezone when needed. The default uses the WordPress timezone. Auto recognizes common event fields, JetEngine companion fields, repeated start/end values and bounded weekly rules with explicit weekdays. A WordPress publish date never substitutes for an event date. Missing or invalid dates require review. Use separate occurrences for complex exceptions.

Enable both the public calendar page and the relevant event posts. Sync Now refreshes the selected sources. For a supported JetEngine month grid, ChattyCat checks each visible listing against saved dates and page selections. “This week” covers the rest of the current week through Sunday. An ended occurrence is never an upcoming recommendation. For date-only events the 48 hours start at local midnight on the final day. The hourly WP-Cron task clears old snapshots and pending syncs even on manual refresh. It leaves the original posts, conversation history and visibility choices in place.

## Knowledge and visibility

Open **Knowledge Base → Onboarding defaults** to review possible exclusions. New installations with matches open this panel automatically. Check the proposed pages and reasons, uncheck anything to keep and choose **Apply selected exclusions** or **Skip without changes**. Suggestions alone never change the saved chat selection. Legal can cover the entire branch, while individual policy, confirmation, error, review, archive, old chat and utility pages can be chosen separately.

Under **Pages and posts**, turn on **Exclude this page and all descendants** below a parent, then save. Use **Details** to set the rule before the first child is published. New descendants inherit the exclusion through the WordPress parent chain. Turn it off and save to restore the previous individual choices. Moving a page to another parent updates its eligibility on sync. Event, visibility and post type rules still apply.

To keep a whole post type out of chatbot search, expand its group in **Knowledge Base → Pages and posts**, turn on **Exclude this post type from chat** and save. The rule covers existing and future posts, including those discovered through a sitemap. It works even when the group is empty. Turn the switch off and save to resume normal sync with the saved individual choices and event date filters.

**Select all** and **Clear all** change individual choices in enabled groups. These controls skip excluded groups. Excluding a type leaves WordPress content and public Markdown settings alone.

Run **Knowledge Base → Sync Now** after upgrading. Discovery checks eligible published content and same-site sitemap URLs. The progress bar shows processed sources, the successful sync count and failures. Scheduled sites also queue discovery on publication or edits. Manual-only sites discover additions during Sync Now. Previously excluded pages stay excluded.

Use **Knowledge Base → Needs attention** to find pages with missing or stale content and passages that need a decision. Preview the available text, retry a sync or open **Review** for the reason behind each flag. Filter by **Review recommended** to select passages in bulk. Adding passages refreshes affected pages. Protected text stays blocked. Look under **Advanced** for priorities.

The first checkbox controls chatbot access. **Markdown** controls public eligibility separately. To read menu images on multiple pages, check **Menu images** beside each approved menu and save. New and changed images can use up to eight paid requests per page per sync. Review the recognized item names before relying on them.

Find both downloads in **Knowledge Base → Downloads**. Keep the private knowledge export internal. **Settings → Advanced Settings** contains publication controls, crawler checks, request counts and previews. Publishing starts disabled. Existing exclusions and index providers are respected.

For an optional business summary in `llms.txt`, write a draft or select verified website pages and click **Generate draft**. Each generation uses one paid request and accepts up to 64 KiB of complete public pages. Google Docs, Sheets, instructions, FAQs and chats are excluded. Review the suggestion, edit the wording, and preview the index. **Save draft** keeps the text private. **Approve summary** updates the public index if ChattyCat already publishes it. Approval never switches on publishing. Routine syncs refresh the page directory and preserve approved wording. Review the summary when the business changes.

## How answers work

**All sites now use AI-led answers**, including sites that previously selected Standard checks. Core security runs first. The assistant receives the complete eligible website directory, all eligible synced Google Docs and selected spreadsheet tabs, recent conversation context and site guidance. It can reply directly or request a group of pages. WordPress checks those selections and sends the complete approved text of the chosen pages. Review synced sources for sensitive information before enabling chat. There is no separate factual review step.

A direct AI answer uses one model request. The local account-help routes below use none. Reading website pages uses two, and both include the directory and eligible documents. Large libraries can increase latency and cost or exceed the model's input limit. Review **Performance & Limits** and private answer diagnostics. Test dates, prices, policies and booking links before launch. Optional menu image reading uses additional requests.

Private widget and model trials are recorded separately under **Conversations → Test**. Review diagnostics and test site-specific **Custom Corrections** before approval. Use the **Information gaps** filter in **Conversations** to find missing answers and **Stats** to track recurring questions. Review the scope of any bulk deletion first. **Reset ChattyCat** permanently clears all local plugin data for that site, including the saved project key.

## Conversation setup

In **Settings → Booking & Actions**, optionally add a booking URL, phone or existing human form. Add the public contact phone and verified locations as needed. Include each location name, day, service and time in the same Knowledge Base passage. Booking buttons direct visitors to the business for confirmation. They work independently of Request a Quote.

**New chat** starts a separate thread without deleting earlier logs. Common question buttons submit immediately. General settings includes an optional **Admin alert email** for the daily AI request limit. Reminders use WP-Cron and stop once the site can take requests again.

## Reviewing conversations

Open **Conversations** to review flagged replies above the searchable log. Ignore a flag to clear it from the queue, or choose **Suggest instruction** on an eligible reply. Edit the draft and approve it to guide future replies. The original conversation stays in the log. Manage personality, instructions, FAQs and saved corrections under **Custom Corrections**.

### Help with account access

For questions about where to sign in, select an approved Customer Portal in **Knowledge Base → Approved Links**. Verify the support route in Settings. A visitor asking how to find a balance or get sign-in help can see both the portal and team contact buttons. The existing direct login question still opens the portal route. ChattyCat never retrieves a balance, signs someone in, or looks up credentials. A missing or revoked portal falls back to available team support.

On a protected flag, choose **Edit safe response**. The editor shows the response category, a required limit and an editable next step. Select approved buttons and save to **Custom Corrections**. This clears the selected flag and changes future replies in that category across this site. The protected question stays out of saved instructions. Use **Custom Corrections → Protected responses** to review or restore defaults. A custom response takes precedence over the shared Widget text for its category.

The **Information gaps** filter includes reviewed replies. **Stats** shows the gap rate and repeated questions. Its link back to Conversations preserves the date range and session type. A flagged reply can also indicate a withheld answer or a manual review request.

**Settings → QA email** controls delivery after a chat, scheduled summaries and manual reports. When transcripts are included, each reply can show its original button labels, links, suggested replies and clicks recorded by send time. A click confirms interaction only. Later activity remains available in Conversations. Older records can lack display confirmation.

### Correct a reply from a QA transcript

Choose **Correct this reply** below an eligible answer in a new after-chat, scheduled or manual QA transcript. Sign in as an administrator on the site that sent the email. The link opens the original conversation at that reply, even when it was never flagged or is several pages back.

Check the suggested topic and instruction, optionally choose an approved source, and remove any personal details. Choose **Add to Custom Corrections** to guide future answers. Opening the link alone leaves the review status unchanged. Saving preserves the original conversation and sends nothing to the visitor.

A previously saved correction leads to **Manage Custom Corrections**. Deleted conversations show an unavailable notice. A flagged protected reply links to its safe response editor. Unflagged protected questions, private tests, client PDF summaries and reports without transcripts have no correction links. Emails sent before this update cannot gain links retroactively.

## Sources and reports

Review the preselected public content on first setup. Saving an empty or partial selection preserves it. The picker skips Listing Items/Components. Use **Knowledge Base → Google Docs & Sheets → Add Doc or Sheet** for single-tab documents and spreadsheets with anonymous export or published access. Only add visitor-safe material. Sync updates manually or on the existing refresh schedule. Failed document refreshes suspend that source. See [requirements and data flows](chattycat/readme.txt).

### Google Sheets

Paste a Google Sheets sharing or published link and use **Choose tabs**, or paste the URL of one specific tab. Save the Knowledge Base, then choose **Sync now** and **Preview**. Each tab is saved separately by ID. New tabs stay out until selected. A missing tab, export failure or size error suspends that tab until a successful refresh. Check access or split a large tab before retrying.

The first nonempty row supplies column headings. Only exported values are read. Blank cells and restricted rows are omitted. Use visitor-safe sheets, since hidden content can be exported. Up to 50 tabs across spreadsheets and 20 separate Google Docs per site, with a 2 MiB download and 256 KiB of prepared text per source. Eligible text can go to OpenAI in full with each question. Sheets stay out of public Markdown. ChattyCat requests no Google account credentials or write access.

**Stats → Client PDF reports** supports downloads for the selected dates and separate email delivery to individually addressed recipients. The default schedule covers the previous month on the 2nd at 8 AM local time. Enable it explicitly. Client reports summarize retained public traffic without transcripts. The WordPress host generates PDFs locally and needs writable temporary storage.

## Launchers and contact options

**Settings → General → Page visibility** offers **All pages** (default), **Only selected pages**, and **All except selected pages**. Search published content by title or path. Each choice follows its WordPress ID through renames. Select children separately. Only selected pages with an empty list hides chat everywhere. When a page is hidden, the launcher, timed greeting and ChattyCat Elementor button are absent. Chat can resume on the next allowed page in the same tab. Knowledge Base selections and service access are independent.

The **Show “Chatbot by ChattyCat” in the chat window** setting starts on. Turn it off to remove the footer link. Save settings and clear page caches as needed. These display settings stay on this site.

When a visitor opens the assistant, short messages rotate while the chat loads. Customize the four phrases in **Settings → Widget text**. The animation stops when the chat is ready and respects reduced motion.

Use Settings → Design to choose the top or bottom edge and left, center or right alignment. Centered positions ignore the side margin. Set the dot size and active and inactive colors, then preview the contact button typography, colors, border, padding and radius. The waiting text remains available to screen readers. A missing answer can offer the existing human contact route without opening a form automatically.

Under **Settings → Design → Launcher**, choose Small, Default or Large or enter a size from 44 to 96 px. Set desktop and mobile separately. Mobile applies up to 767 px wide. The icon defaults to 58 px. The text button starts at 50 px high and expands for long labels. The two modes retain separate sizes. The default icon stays round as it scales. Other corner radius values remain in pixels.

**Closed button animation** defaults to Bounce. Choose Off for a still button. Choose Bounce, Wiggle, 360° spin, Say “Hi!”, Pulse ring or Passing shine and preview the effect on both samples. The default interval is 5 seconds. Saved animation and interval settings survive upgrades. The first effect waits for the chosen interval, from 5 to 300 seconds. Opening the chat cancels motion. After closing the chat the interval starts again. The hidden launcher, a hidden tab and reduced motion suppress animation. The floating button settings leave Elementor controls unchanged.

In Elementor, drop **ChattyCat Button** into a page or shared template. Set the text, icon, responsive sizing, spacing, typography, border, shadow and interaction colors. All buttons open the same chat. After testing, you can hide the default bubble and timed greeting under Settings. Place a button on each page where visitors should be able to start a chat. The standard bubble stays available when Elementor is inactive.

## Updates and recovery

The first updater-enabled version is **0.8.1**. If upgrading from an earlier standalone version, upload this ZIP once and select **Replace current with uploaded**. The installed path remains `chattycat/chattycat.php`. Later releases appear in **Dashboard → Updates**. Use **Check again** for a fresh lookup. Automatic installation is a per-site WordPress choice. No GitHub token is required on client websites.

Back up the database and plugin before updating. Use a previous release asset and the corresponding database backup for rollback. If the site’s WordPress authentication salts change, re-enter the project key. Disable the widget during troubleshooting.

## Release process

A regular branch push updates source only. To release a version, update the plugin header and version constant in `chattycat/chattycat.php`, the stable tag and changelog in `chattycat/readme.txt`, and `RELEASE.md`. Run `php tests/updater.php` and `python3 tools/package.py vX.Y.Z`. Install the resulting ZIP on a disposable WordPress site and test upgrades before tagging. Push the reviewed commit to main and push a matching `vX.Y.Z` tag. The Actions workflow validates the version, checks the code, builds the production ZIP, verifies the draft asset and publishes a stable release. Never move an existing release tag.

## Changelog

- **2.9.0** adds private account guidance and editable protected responses with approved buttons.
- **2.8.9** sets the initial closed-button animation to Bounce with a five-second delay and repeat interval.
- **2.8.8** adds desktop and mobile launcher sizes, live previews and six optional animations for the closed button.
- **2.8.7** adds seven link types, a destination filter and type-aware link selection in replies.
- **2.8.6** adds administrator-only links from QA transcripts to the exact reply and its editable instruction.
- **2.8.5** consolidates gap review in Conversations, preserves trends in Stats and adds recorded control activity to QA transcripts.
- **2.8.4** adds an independent Needs review queue and per-reply button and click history.
- **2.8.3** separates public account directions from private requests, pairs approved actions and records safe reasons for withheld drafts.
- **2.8.2** shows approved contact pages in private preview while keeping form submissions disabled.
- **2.8.1** adds the optional Customer Portal button and local sign-in support.
- **2.8.0** adds automatic and manual approved links, exact URL controls and persistent revocations.
- **2.7.2** makes default replies more helpful across businesses and offers an optional contact button when a question remains unanswered and the site has a contact route.
- **2.7.1** raises the site limit to 50 sheet tabs with a separate allowance of 20 Google Docs. The picker shows both counts, including disabled sources.
- **2.7.0** adds Google Sheets, tab selection, manual and scheduled refresh, and eligible text previews for Docs and Sheets.
- **2.6.3** adds page-specific widget visibility and an optional credit link. All pages and the visible credit remain the defaults.
- **2.6.2** adds per-site group quarantine, a persistent switch for additional addresses, and a separate control for taxonomy archives. Archive chat access starts off. Moving a group to quarantine requires an administrator's choice.
- **2.6.1** adds optional onboarding recommendations and persistent exclusions for parent pages and their current and future descendants.

- **2.6.0** adds persistent post type exclusions for chat. Every type starts with its switch off on upgrade.

- **2.5.3** fixes project key storage on servers with native Sodium, keeps compatibility with WordPress's fallback and reports save failures in Settings.
- **2.5.2** keeps site-wide scripts and popups out of embedded human contact forms while preserving the selected form provider's dependencies.
- **2.5.1** adds an OpenAI connection indicator and manual test, improves `llms.txt` checks and prevents duplicate Elementor Ally launchers in embedded forms.
- **2.5.0** unifies Knowledge Base and Coverage, moves public publishing to Advanced Settings, and adds optional AI-assisted, editable business summaries for `llms.txt`.
- **2.4.2** displays translatable typing messages while chat loads. The chat opens as soon as it is ready. Visitors who prefer reduced motion see static text.
- **2.4.1** improves recognition of public links and venue descriptions. Coverage shows what the assistant can read and explains individual passage decisions.
- **2.4.0** uses AI-led answers on every site, including upgrades. Core security, site guidance, conversations and source selections remain in place.
- **2.3.0** gives the model the full eligible page directory and the complete approved text of requested pages.
- **2.2.0** expands document coverage and adds document diagnostics. The current workflow includes all eligible synced Google Docs in full.
- **2.1.1** improves phone buttons and adds server and model timings plus a reasoning effort setting for supported models.

- **2.1.0** adds an optional AI-led mode. One model request handles the visitor’s message with recent context, approved sources and a list of available destinations. WordPress retains core security, expiry checks, logging and request limits.

- **2.0.0** adds AI-assisted intent and follow-up handling after security checks, verified navigation for missing details, independent review of supported facts, phone buttons, and optional private menu image reading under Knowledge Base.

- **1.9.1** explains missing details, records partial answers as gaps and points visitors to the appropriate event page or booking instructions. Repeated page reads are skipped and approved content refreshes in the background.
- **1.9.0** supplies complete approved Markdown and event times within each search budget. It keeps relevant pages across follow-ups, recognizes equivalent clock formats and avoids secondary review for straightforward verified event times.
- **1.8.3** returns a single approved page or event link directly when the visitor names it. Matching pages can be clarified before a link is sent.
- **1.8.2** removes the archived event title filter. Current listings can reuse words from older events. Date, visibility and link checks remain in place.
- **1.8.1** adds closure handling, week-aware follow-ups, event link fallback, status filters, mapping confirmation and automatic timeout retries.
- **1.8.0** adds event date settings, time-aware calendar answers, 48-hour cleanup and a shorter default reply for unanswered questions.
- **1.7.0** adds animated opening and closing, the Elementor button and optional bubble, six positions with margins, thinking dots and a configurable contact button for unknown answers.
- **1.6.1** adds bulk review decisions, automatic page sync after approval and visible progress and failure counts during refresh.
- **1.2.0 through 1.6.0** bring full-library ranking, separate public Markdown controls, automatic source discovery, private testing history, replay, corrections, conversation modes, improved source links and progressively displayed replies. See [the detailed changelog](chattycat/readme.txt).
- **1.1.0** adds conversation context, suggested replies, source diagnostics, business restrictions and separate private and public Markdown.
- **1.0.2** keeps cancellation help available after an incorrect topic classification and checks evidence for appointment rules.
- **1.0.1** adds natural responses with source review and improves branch clarification, appointment-only schedules and cancellation handoffs.
- **1.0.0** adds contextual follow-ups, booking and call actions, stronger evidence checks, New chat, one-click questions and optional limit emails.
- **0.9.0** adds Google Docs, first-setup Select All, a streamlined content picker and scheduled client PDFs.
- **0.8.2** adds readable HTML transcripts with bold highlighted visitor messages, space between entries and clean website references. Recipients and scheduling are unchanged.
- **0.8.1** adds native WordPress updates from GitHub Releases and the Calico Design plugin name.
- **0.8.0** adds sensitive-message filtering, security alerts and checks for complete pricing, policy and capacity answers.

Licensed under [GPL-2.0-or-later](LICENSE).
