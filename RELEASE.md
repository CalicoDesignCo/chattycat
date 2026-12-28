## ChattyCat by Calico Design 2.7.0

### What changed

* Add Google Sheets in **Knowledge Base → Google Docs & Sheets**. Paste a published or viewer-accessible Google link, choose the tabs to include and save. Only chosen tabs are synced.
* Use **Sync now** or the automatic schedule. **Preview** shows the eligible saved text for each tab or Google Doc. Rows keep their column headings.
* ChattyCat reads exported values without requesting Google credentials or write access. Google sources stay out of public Markdown.

### Installation and compatibility

Existing installations from 0.8.1 onward can use **Dashboard → Updates → Check again** in WordPress. For a new installation, download **chattycat.zip** below. Requires WordPress 6.2 or later, PHP 8.0 or later with DOM, and HTTPS. Back up your site before upgrading.

Existing Google Docs and website sources keep their settings. Use visitor-safe files only. Hidden rows and columns can be exported. Full eligible text may be sent to OpenAI with each question. The limit is 20 Docs and tabs combined, with up to 2 MiB downloaded and 256 KiB of prepared text per source. A missing, oversized or unreadable tab stays out of chat until a successful sync.

### Verification

Disposable WordPress tests covered clean installation, an upgrade from 2.6.3, tab selection, refresh, preview, unavailable tabs and preservation of existing settings. Local browser simulations covered the tab picker. WordPress read live shared and published Google sample tabs. Controlled responses covered error handling.

[Setup and changelog](https://github.com/CalicoDesignCo/chattycat/blob/v2.7.0/chattycat/readme.txt)
