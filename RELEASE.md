## ChattyCat by Calico Design 2.6.2

### What changed

* In **Knowledge Base → Pages and posts**, choose **Move to quarantine** beside any group and save. This keeps current and future items out of chat. **Restore** returns the group to its prior choices. Known design tools get suggestions. You choose which groups to move.
* **Additional URLs and sitemap** has an exclusion switch for the whole group, including future addresses. Rows distinguish sitemap discoveries from added addresses.
* **Category and tag archives** start excluded from chat. This includes custom event categories. You can enable them separately. Individual events, other posts and public Markdown keep their own controls.

### Installation and compatibility

Existing installations from 0.8.1 onward can use **Dashboard → Updates → Check again** in WordPress. For a new installation, download **chattycat.zip** below. Requires WordPress 6.2 or later, PHP 8.0 or later with DOM, and HTTPS. Back up your site before upgrading.

Upgrading removes recognized taxonomy archives from chat by default, including previously indexed ones. Existing rules and individual choices are retained. No groups move to quarantine automatically.

### Verification

Disposable WordPress tests covered a 2.6.1 upgrade, flat and nested sitemaps, category and tag archives, identical group names, quarantine and restore, new posts, manual and scheduled sync and independent Markdown choices. Editor checks included bulk actions, Undo and rescanning.

[Setup and changelog](https://github.com/CalicoDesignCo/chattycat/blob/v2.6.1/chattycat/readme.txt)
