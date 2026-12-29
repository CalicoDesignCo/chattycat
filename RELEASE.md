## ChattyCat by Calico Design 2.8.5

### One place to review replies

* Conversations now handles gap review. Filter the full log by Information gaps or use the existing Needs review queue. Ignore, reopen or add an instruction on the original exchange.
* Stats keeps historical counts, the percentage of replies with gaps and the most repeated questions. Open the corresponding log with the date range and session type intact. Old Information Gaps bookmarks redirect there.
* Previous review decisions and corrections are retained. No data migration is required.

### Activity in QA emails

* After-chat emails and QA reports with transcripts show buttons, links, suggestions and recorded clicks under the matching reply. Unconfirmed displays and older action-only records are labeled separately.
* A click confirms interaction only. Check Conversations for any activity that arrives after an email goes out.
* Delivery schedules, recipients and visitor controls are unchanged.

### Also included since 2.8.0

* Choose a Customer Portal under Knowledge Base → Approved Links. A visitor asking where to sign in gets the approved button directly. Sign-in trouble uses your support route. ChattyCat cannot access accounts, reset credentials or retrieve balances.
* Review flagged replies at the top of Conversations. Choose Ignore or edit a suggested instruction before saving it to Custom Corrections. That page also holds personality, business instructions and approved FAQs.
* See which buttons appeared in each conversation and which received a click. The widget text settings now focus on labels used by the current chat experience.

### Updating

Use WordPress Dashboard → Updates → Check again, or upload the attached `chattycat.zip` under Plugins → Add Plugin. Existing settings and conversations stay in place. The customer portal is optional. To use it, approve the public sign-in URL and select it as the portal.

Requires WordPress 6.2 or newer, PHP 8.0 or newer with DOM, and HTTPS. Tested on disposable WordPress 7.2 sites with PHP 8.3 for clean installation and upgrades from 2.8.0 and 2.8.4. The automated suite used simulated AI replies and intercepted test mail.
