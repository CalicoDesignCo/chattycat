## ChattyCat by Calico Design 2.5.2

### What changed

* **Message a human** now loads the selected form provider and its dependencies in a separate frame without running the site's usual header and footer scripts. This keeps duplicate promotions and floating widgets from covering form controls.
* The main page keeps its own scripts and widgets. The AI chat, contact links and saved settings are unchanged.

### Installation and compatibility

Existing installations from 0.8.1 onward can use **Dashboard → Updates → Check again** in WordPress. For a new installation, download **chattycat.zip** below. Requires WordPress 6.2 or later, PHP 8.0 or later with DOM, and HTTPS. Back up your site before upgrading.

Check any custom fields, CAPTCHA and tracking or consent integrations that depend on a site-wide script. Scripts needed inside the frame should load through the form provider.

### Verification

Local WordPress 7.2 tests covered fresh activation, upgrade from 2.5.1, saved settings, conversations and form isolation. Tests used simulated Gravity Forms and Elementor controls and checked rendered dependencies. No live forms were submitted.

[Setup and changelog](https://github.com/CalicoDesignCo/chattycat/blob/v2.5.2/chattycat/readme.txt)
