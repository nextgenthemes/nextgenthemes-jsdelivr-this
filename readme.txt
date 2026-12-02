=== NextGenThemes jsDelivr CDN ===
Contributors: nico23
Tags: cdnjs, CDN, caching, performance, jsdelivr
Donate link: https://nextgenthemes.com/donate
Requires at least: 6.5
Requires PHP: 8.0
Tested up to: 7.0
Stable tag: 1.3.9
License: GPL 3.0
License URI: http://www.gnu.org/licenses/gpl-3.0.html

Free CDN for for all assets from wordpress.org Github and NPM.

## Changelog

### 2026-12-02 1.3.9

* Fix: Stop rewriting WordPress core assets to hardcoded `gh/WordPress/WordPress` CDN URLs. Core files now go through the jsDelivr hash lookup again, so only files that actually exist on the CDN are rewritten.
* Improved: Skip the CDN detection tests on GitHub Actions and on WordPress pre-release builds (RC, beta, alpha), jsDelivr's hash lookup is not dependable there.

### 2026-08-20 1.3.8

* Improved: Refactor dialog JS — wrap init logic in init() function, simplify null guards.
* Improved: Dialog CSS — adjust width, center text, style backdrop.
* Improved: Update donation links and dialog content, extract arve_links() with short/long variants.
* Improved: Readme — fix tags, date, changelog wording, add security section.

### 2026-08-11 1.3.7

* New: Document the jsDelivr external service usage in the readme.
* Fix: Declare minimum WordPress version (script modules require 6.5).
* Fix: Use the correct text domain for translations.

### 2025-06-12 1.3.6

* New: Add `<link href='https://cdn.jsdelivr.net' crossorigin='anonymous' rel='preconnect' />` to the header to improve performance.

### 2025-10-22 1.3.5

* Fix: Script Modules not working correctly.
* Improved: Unified URLs for WordPress assets, skip api calls for them.
* Improved: Code Quality.
* Improved: Tests.

### 2025-10-12 1.3.3

* Improved: Updated logo.

### 2025-10-11 1.3.0

* New: Full support for script modules, including import map and `<link rel="modulepreload" `

### 2025-09-16 1.2.6

* Fix: Prevent 404 for some files by checking if files detected by hash are available on the CDN.

### 2025-03-22 1.2.4

* Fix: Wrong type returned.
* Fix: Not included dialog.js file.
* Improved: Minor code improvements.

### 2024-12-21 1.2.3

* Fix: Plugin style detection not working.

### 2024-12-06 1.2.1

* Fix: Code mistake caused `integrity` attribute to be wrong, plugin files would get blocked.

### 2024-12-04 1.2.0

* New: A info dialog was added that is only loaded when the admin bar is visible.
* New/Fix: Support for script modules.
* Improved: Shorten potentially too long transient names.
* Improved: Replaced `get_headers` with `wp_safe_remote_head`. WP coding standards and more efficient.
* Improved: Simplified and improved the code.

### 2024-05-14 1.1.0

* Improved: Modernized the code.

### 2019-09-07 1.0.0

* Improved: Run only once per page-load.
* Improved: Better function names and some useful comments.
* Improved: Send this plugins url as user-agent to jsDelivr knows how it's used. (They asked for this). This also means more privacy as the `wp_remote_get` referrer by default would send your site URL (I really do not like that)

### 2019-08-31 0.9.4

* Improved: Coding standards, some minor things.

### 2018-09-23 0.9.2

* Fix: Force the recheck of file hashes when WP gets updated to not end up with core assets.

### 2018-09-01 0.9.1

* First release

## Description

It replaces all assets with versions available on jsDelivr. No options, nothing to configure, just works.

The code needs to be openly hosted on NPM, Github or wordpress.org.

This plugin adds a little a invisible button in the admin bar on the top right, left of "Howdy, {Name}". It turns dark red on hover. You can click that and see the assets loaded from jsDelivr. I hope you appreciate how I made it so its not annoying or distracting.

### Security

The plugin serves your assets securely. It takes two hashes of your assets (and caches them). One sha256 hash for the jsDelivr API to check if the file is hosted there, another sha384 hash that is put on the `integrity` attribute of every asset to make 100% sure that the exact same file you have on your server is the served by the CDN! In case this would ever not be the case the files gets rejected client side.

## External services

This plugin serves JavaScript and CSS assets from the jsDelivr CDN (cdn.jsdelivr.net, no affiliation) instead of your own server. It also uses the jsDelivr hash lookup API (data.jsdelivr.com) to find whether a file is available on the CDN.

To detect CDN files, the plugin sends a SHA-256 hash of each local asset's content to the jsDelivr lookup API. Asset requests to the CDN and the hash lookup are made from your server when a page is loaded; your visitors' browsers then load the assets directly from cdn.jsdelivr.net. jsDelivr may log standard request metadata such as IP addresses and requested URLs (see their policies below).

The CDN and API are provided by Volentio JSD Limited (jsDelivr). See their [Terms of Use](https://www.jsdelivr.com/terms/terms-of-use) and [Privacy Policy](https://www.jsdelivr.com/terms/privacy-policy).

## Your donation would be appreciated

It took me a lot of time to come up with this plugin and I had many iterations over various different approaches how to do this until I came up with this working solution that also does not need much code. I know the official plugin was abandoned years ago and I looked at complicated bloated code and did not even feel like learning what its doing and never looked at it again and started from scratch.

Please check out my commercial plugin and level up your video embeds with [ARVE Pro](https://nextgenthemes.com/plugins/arve-pro/) or [Donate here](https://nextgenthemes.com/donate/)
