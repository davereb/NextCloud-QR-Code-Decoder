# QR Code Decoder for Nextcloud

Adds a **QR code** tab to the Files sidebar. Open the details of an image and the tab shows the decoded contents of its QR code, with a copy button (and an "Open link" button for URLs).

Decoding runs on your Nextcloud server. Images and decoded data never leave your server.

## Decoders

| | Built-in PHP decoder | ZBar (optional) |
|---|---|---|
| Install needed | No (uses PHP's GD extension) | `zbarimg` on the server |
| Formats | PNG, JPEG, GIF, WebP, BMP (AVIF if GD supports it) | Everything ImageMagick reads, e.g. HEIC, TIFF |
| Codes per image | One | All |
| Hard photos (blurry, angled) | OK | Better |
| Image size | Up to 30 megapixels | Up to 50 MB |

By default (`auto`) the app uses ZBar when it's installed and the PHP decoder otherwise. If ZBar fails on a file, the PHP decoder is tried.

```
occ config:app:set qrdecoder decoder --value=auto   # default
occ config:app:set qrdecoder decoder --value=php    # always use the PHP decoder
occ config:app:set qrdecoder decoder --value=zbar   # always use ZBar
```

Installing ZBar:

- AlmaLinux / RHEL: `dnf install epel-release && dnf install zbar`
- Debian / Ubuntu: `apt install zbar-tools`

If `zbarimg` isn't on the web server user's `PATH`:

```
occ config:app:set qrdecoder zbarimg_path --value=/usr/bin/zbarimg
```

## Requirements

- Nextcloud 33 or newer
- PHP 8.2 or newer with the `gd` and `mbstring` extensions

## Limits and safety

- SVG images are never decoded: rendering untrusted SVG can expose the server to file-disclosure and request-forgery attacks
- The PHP decoder only uses GD, which can't open SVG, PDF or PostScript at all
- Files over 50 MB are refused; zbarimg is stopped after 20 seconds

## Building

```
npm ci
npm run build      # writes js/qrdecoder-main.js
npm run package    # writes build/qrdecoder.tar.gz for the app store
```

## Installing by hand

Unpack `qrdecoder.tar.gz` into your Nextcloud `apps/` (or `custom_apps/`) folder, then:

```
occ app:enable qrdecoder
```

## Third-party code

`lib/Vendor/` bundles [chillerlan/php-qrcode](https://github.com/chillerlan/php-qrcode) (MIT, with an Apache-2.0 ZXing port) and [chillerlan/php-settings-container](https://github.com/chillerlan/php-settings-container) (MIT), with prefixed namespaces. See `lib/Vendor/README.md`.

## License

AGPL-3.0-or-later
