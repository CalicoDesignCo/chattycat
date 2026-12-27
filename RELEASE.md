## ChattyCat by Calico Design 2.6.1

### What changed

* **Knowledge Base → Onboarding defaults** recommends exclusions for utility pages, policies, confirmation pages, old chat pages and other common matches. Review each page and choose which suggestions to apply. You can also skip the review.
* Under **Pages and posts**, turn on **Exclude this page and all descendants** and save. The rule covers the parent, its current children and any future descendants. For a page without children, open **Details**.
* Parent rules follow WordPress page IDs and parent relationships. Turn a rule off to restore the saved individual choices. WordPress content, public Markdown, post type rules and event filtering stay independent.

### Installation and compatibility

Existing installations from 0.8.1 onward can use **Dashboard → Updates → Check again** in WordPress. For a new installation, download **chattycat.zip** below. Requires WordPress 6.2 or later, PHP 8.0 or later with DOM, and HTTPS. Back up your site before upgrading.

Upgrades keep existing selections. The review opens automatically on new sites with matches. Suggestions only take effect after approval.

### Verification

Disposable WordPress tests covered fresh installation, upgrading from 2.6.0, approving or skipping suggestions, new children and grandchildren, moving pages, manual and scheduled sync, sitemap discovery, individual selections and independent Markdown choices. Editor checks included bulk actions, Undo and rescanning.

[Setup and changelog](https://github.com/CalicoDesignCo/chattycat/blob/v2.6.1/chattycat/readme.txt)
