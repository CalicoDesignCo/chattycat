## ChattyCat by Calico Design 2.5.3

### What changed

* ChattyCat uses the standard Sodium functions to save and read OpenAI project keys on servers with native PHP Sodium or WordPress's compatibility layer.
* Existing encrypted keys keep the same format. No conversion or re-entry is required on an unchanged site.
* Settings shows a readable error if key encryption or the settings write fails. Error messages exclude the key and internal exception details.

### Installation and compatibility

Existing installations from 0.8.1 onward can use **Dashboard → Updates → Check again** in WordPress. For a new installation, download **chattycat.zip** below. Requires WordPress 6.2 or later, PHP 8.0 or later with DOM, and HTTPS. Back up your site before upgrading.

To check a saved key, use **ChattyCat → Settings → General → Test Connection**. Each manual check uses one request from the daily limit and may incur an OpenAI charge.

### Verification

Local tests cover native PHP Sodium, the WordPress compatibility layer, storage failures and upgrading from 2.5.2. The connection test uses a synthetic key and a simulated OpenAI response.

[Setup and changelog](https://github.com/CalicoDesignCo/chattycat/blob/v2.5.3/chattycat/readme.txt)
