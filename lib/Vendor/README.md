# Bundled libraries

These libraries are bundled with their namespaces prefixed with
`OCA\QRDecoder\Vendor\` so they cannot clash with copies bundled by other
Nextcloud apps. The code is otherwise unchanged.

| Folder | Library | Version | License |
|---|---|---|---|
| `chillerlan/QRCode` | [chillerlan/php-qrcode](https://github.com/chillerlan/php-qrcode) | 6.0.1 | MIT and Apache-2.0 (ZXing port) |
| `chillerlan/Settings` | [chillerlan/php-settings-container](https://github.com/chillerlan/php-settings-container) | 3.3.0 | MIT |

To update, copy each library's `src/` folder here and prefix the namespaces again:

```
perl -pi -e 's/(?<![\@\/\w])chillerlan\\(QRCode|Settings)\b/OCA\\QRDecoder\\Vendor\\chillerlan\\$1/g' $(find lib/Vendor -name '*.php')
```
