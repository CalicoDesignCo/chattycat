## ChattyCat by Calico Design 2.7.1

### What changed

* Save up to **50 Google Sheets tabs** per WordPress site. Tabs can belong to one spreadsheet or several.
* Keep up to **20 Google Docs** separately. Knowledge Base → Google Docs & Sheets shows both counts as you choose sources. Disabled sources count until removed.

### Installation and compatibility

Existing installations from 0.8.1 onward can use **Dashboard → Updates → Check again** in WordPress. For a new installation, download **chattycat.zip** below. Requires WordPress 6.2 or later, PHP 8.0 or later with DOM, and HTTPS. Back up your site before upgrading.

Existing Google Docs and website sources keep their settings. Use visitor-safe files only. Hidden rows and columns can be exported. Full eligible text may be sent to OpenAI with each question. Each source still allows 2 MiB downloaded and 256 KiB of prepared text. Larger libraries may cost more or exceed model capacity. A missing, oversized or unreadable tab stays out of chat until a successful sync.

### Verification

Disposable WordPress tests covered clean installation, an upgrade from the public Sheets version 2.7.0, tab selection, refresh, preview, unavailable tabs and preservation of existing settings. Local browser simulations covered the tab picker. Controlled responses covered 50-tab syncing, the separate Docs allowance and over-limit selections.

[Setup and changelog](https://github.com/CalicoDesignCo/chattycat/blob/v2.7.1/chattycat/readme.txt)
