## ChattyCat by Calico Design 2.5.1

### What changed

* **Settings → General → OpenAI connection** shows a status light, the last test time and troubleshooting guidance. Save your settings and choose **Test Connection** to verify the selected model.
* **Advanced Settings → Discovery** gives `llms.txt` checks 15 seconds per attempt and retries once if inconclusive. See the failure reason or use **Retry Check** to check just that file. Existing indexes remain protected.
* **Ask a human** keeps Elementor Ally on the main website and prevents a duplicate launcher from obscuring embedded Gravity Forms or Elementor forms.

### Installation and compatibility

Existing installations from 0.8.1 onward can use **Dashboard → Updates → Check again** in WordPress. For a new installation, download **chattycat.zip** below. Requires WordPress 6.2 or later, PHP 8.0 or later with DOM, and HTTPS. Back up your site before upgrading.

Each manual connection test uses one daily request and may incur an OpenAI charge. The prompt contains no chat or Knowledge Base data. Opening Settings does not trigger a test.

### Verification

Local WordPress 7.2 tests cover fresh activation, the upgrade from 2.5.0, saved settings and conversations, connection diagnostics, index checks and form assets. Provider replies and form controls are simulated.

[Setup and changelog](https://github.com/CalicoDesignCo/chattycat/blob/v2.5.1/chattycat/readme.txt)
