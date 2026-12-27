## ChattyCat by Calico Design 2.6.0

### What changed

* Expand a group under **Knowledge Base → Pages and posts**, enable **Exclude this post type from chat** and save. Existing posts leave chat search immediately. Future posts stay out through publication, sitemap discovery, Sync Now and scheduled sync.
* The preference follows the WordPress post type slug, even in an empty group. **Select all** and **Clear all** skip excluded groups.
* WordPress content, public Markdown settings and individual choices are preserved. Turn the switch off and save to resume sync with existing per-post exclusions and event date filters.

### Installation and compatibility

Existing installations from 0.8.1 onward can use **Dashboard → Updates → Check again** in WordPress. For a new installation, download **chattycat.zip** below. Requires WordPress 6.2 or later, PHP 8.0 or later with DOM, and HTTPS. Back up your site before upgrading.

All type switches start off on upgrade. No changes to existing selections are required.

### Verification

Disposable WordPress tests covered upgrading from 2.5.3, removing and restoring indexed posts, publishing new posts, manual and scheduled sync, sitemap discovery, independent Markdown choices and event filtering. Editor tests covered bulk actions, empty groups, Undo and rescanning with unsaved changes.

[Setup and changelog](https://github.com/CalicoDesignCo/chattycat/blob/v2.6.0/chattycat/readme.txt)
