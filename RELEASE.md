## ChattyCat by Calico Design 2.5.0

### What changed

* **Knowledge Base** now includes Coverage. Filter by **Needs attention**, preview what the assistant can read, review passages in bulk, retry a sync, and manage menu image recognition for each page.
* **Settings → Advanced Settings** contains AI Visibility, crawler checks, request counts, and public Markdown controls. Both downloads are in **Knowledge Base**. Existing bookmarks redirect to the new screens.
* Add an optional business summary above the page directory in `llms.txt`. Write your own or generate a suggestion from verified public website pages. Edit, preview, save privately and approve when ready. Sync leaves the wording intact.

### Installation and compatibility

Existing installations from 0.8.1 onward can use **Dashboard → Updates → Check again** in WordPress. For a new installation, download **chattycat.zip** below. Requires WordPress 6.2 or later, PHP 8.0 or later with DOM, and HTTPS. Back up your site before upgrading.

Publishing settings and source selections carry forward. Approving a summary does not enable public publishing. Each optional generation uses one paid model request from the site's daily budget and accepts up to 64 KiB of complete public pages. Review the text when business details change.

### Verification

Local WordPress 7.2 tests covered fresh activation and upgrading from 2.4.2, including saved settings, page choices, existing published content, and admin controls. Provider responses were simulated.

[Setup and changelog](https://github.com/CalicoDesignCo/chattycat/blob/v2.5.0/chattycat/readme.txt)
