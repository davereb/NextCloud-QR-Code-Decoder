# Changelog

## 0.2.1

- App icon
- Screenshot for the app store

## 0.2.0

- Built-in PHP decoder (bundled chillerlan/php-qrcode, a ZXing port): the app now works without installing anything on the server
- ZBar is used automatically when `zbarimg` is installed, with fallback to the PHP decoder if it fails
- New setting `decoder` (`auto`, `php`, `zbar`)
- Requires PHP 8.2 or newer and the GD extension

## 0.1.0

- First release: "QR code" tab in the Files sidebar, decoding on the server with zbarimg
