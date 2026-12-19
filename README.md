# QR Code Decoder for Nextcloud

Adds a **QR code** tab to the Files sidebar. Open the details of an image and the tab shows the decoded contents of every QR code in it, with a copy button (and an "Open link" button for URLs).

Decoding runs on your Nextcloud server with [ZBar](https://github.com/mchehab/zbar)'s `zbarimg`. Images and decoded data never leave your server.

## Requirements

- Nextcloud 33 or newer
- `zbarimg` on the server
  - AlmaLinux / RHEL: `dnf install epel-release && dnf install zbar`
  - Debian / Ubuntu: `apt install zbar-tools`

If `zbarimg` isn't on the web server user's `PATH`, tell the app where it is:

```
occ config:app:set qrdecoder zbarimg_path --value=/usr/bin/zbarimg
```

## Limits

- Images only (SVG is skipped for safety); up to 50 MB
- zbarimg is stopped after 20 seconds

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

## License

AGPL-3.0-or-later
