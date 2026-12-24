=== ChattyCat by Calico Design ===
Tags: chatbot, chat, customer support, contact forms, FAQ
Requires at least: 6.2
Tested up to: 6.8
Requires PHP: 8.0
Stable tag: 0.8.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Answer visitor questions from approved pages and FAQs, offer a human contact option and review conversations in WordPress.

== Description ==

ChattyCat runs independently on each site. Choose pages and posts, schedule refreshes, supply FAQ answers and review gaps. Visitors can choose the assistant or a contact form. Customize colors, copy, starters and the launcher. A Gravity Forms or Elementor Pro integration needs the corresponding plugin. A contact link works without either.

== Installation ==

1. Download chattycat.zip from https://github.com/CalicoDesignCo/chattycat/releases/latest/download/chattycat.zip.
2. Choose Plugins > Add Plugin > Upload Plugin. Install and activate on one site at a time. For 0.8.0 or earlier, replace the existing standalone plugin once. The older Hub and Site pilots must be deactivated first.
3. In ChattyCat > Settings, set a daily request limit, save a site-specific OpenAI project key and choose a supported text model. Use administrator preview first.
4. Select public sources in Knowledge Base, add FAQ answers with qualifications on the same line, save and sync. Test the answers and contact route. Configure retention, privacy and reports before enabling public chat.
5. Later stable releases appear under Dashboard > Updates. Click Check again to refresh. Administrators choose whether to use automatic updates.

== Requirements and recovery ==

Use HTTPS, PHP DOM, working WP-Cron for schedules and configured WordPress mail for email reports. OpenAI usage incurs separate charges. The assistant can decline unsupported questions. Pattern-based redaction may miss sensitive content. Keep secrets out of chat, FAQ answers, templates and source pages. Review privacy notices and retention before deployment.

Back up files and database before upgrades. If necessary, reinstall the previous release ZIP and restore the corresponding backup. Rotating WordPress authentication salts can require re-entering the site key. Updates use the existing chattycat folder and site data.

== External services ==

* When a question needs AI, WordPress sends the question, relevant approved text, guidance, selected page context, local time and recent conversation context to OpenAI. Refreshing models also calls OpenAI. The project key authenticates requests. See https://openai.com/policies/terms-of-use/ and https://openai.com/policies/privacy-policy/.
* WordPress contacts api.github.com to check releases and github.com to download the selected update. These requests do not include chat transcripts or the OpenAI key. See https://docs.github.com/en/site-policy/github-terms/github-terms-of-service and https://docs.github.com/en/site-policy/privacy-policies/github-general-privacy-statement.
* Conversations are stored in this site's WordPress database. Reports can include transcripts when configured. Browser session storage keeps the conversation across pages. Contact forms use their own delivery settings.

== Changelog ==

= 0.8.2 =
* Transcript emails highlight visitor messages in bold and separate each message with a blank line. The website is shown as a domain and first-party links opt out of SendGrid click rewriting. Existing recipients and schedules stay intact.

= 0.8.1 =
* Adds GitHub-backed WordPress updates, stable package links and the ChattyCat by Calico Design plugin name. Retains the standalone plugin identity and settings.

= 0.8.0 =
* Added sensitive-message filtering, security events, tighter answer validation and improved handling of public information requests.
