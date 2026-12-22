# Inventaris dependensi dan atribusi

Inventaris ini mencatat deklarasi versi yang dikunci, termasuk dependensi pengembangan dan paket opsional lintas platform. Ini bukan izin baru atau keputusan hukum. Pertahankan ketentuan dan pemberitahuan masing-masing paket saat mendistribusikan hasil build. Vendor, node_modules dan aset terkompilasi tidak disertakan.

- Kode WANARA, ikon antarmuka, logo dan ilustrasi Bromo berasal dari proyek WANARA. Ketentuan komponen pihak ketiga tidak otomatis berlaku untuk karya tim. Tidak ada lisensi terbuka baru yang diberikan untuk kode atau aset milik tim.
- Tim menyetujui publikasi hasil karya bersama di repositori publik, penggunaan dalam kompetisi dan penerapan aplikasi. Persetujuan ini tidak mencakup data penelitian privat, foto laporan atau materi pihak lain. Dua pin laporan dan simbol kamera wisata pada edisi ini digambar ulang dengan bentuk geometris sederhana khusus untuk WANARA. Hak dan syarat komponen pihak ketiga tetap berlaku.
- Font Plus Jakarta Sans melalui Fontsource memakai OFL-1.1. Periksa node_modules/@fontsource-variable/plus-jakarta-sans/LICENSE. Ikon peta Leaflet berada di bawah BSD-2-Clause, lihat node_modules/leaflet/LICENSE.
- Preline masih tercatat pada lockfile. Periksa [syarat Preline](https://preline.co/docs/license.html) termasuk Fair Use bila akan menggunakan ulang komponennya. Tema demonstrasi tidak mengimpor Preline.
- Peta acuan menggunakan [data BPS/HDX dan relief Copernicus](GEOGRAFI.md). Peta latihan menggunakan poligon sintetis dari demo/siapkan.php. Tidak ada ubin daring atau POI asli. Lihat README untuk sumber penelitian yang dikecualikan.
- Lisensi dan pemberitahuan PHP ada pada setiap direktori vendor setelah pemasangan. Tabel ini berasal dari metadata lockfile. Satu nama npm bisa muncul pada beberapa versi atau platform.

[Pemberitahuan lisensi](public/NOTICE.txt) juga tersedia melalui /NOTICE.txt saat aplikasi berjalan. Lihat [Alpine.js](https://github.com/alpinejs/alpine/blob/main/LICENSE.md) untuk atribusi kontributor. Lisensi komponen tetap berlaku ketika aset dibangun kembali.

## Composer

| Paket | Versi | Lisensi deklaratif | Kelompok |
|---|---|---|---|
| brick/math | 1.0.0 | MIT | aplikasi |
| carbonphp/carbon-doctrine-types | 3.2.1 | MIT | aplikasi |
| dflydev/dot-access-data | v3.0.3 | MIT | aplikasi |
| doctrine/inflector | 2.1.1 | MIT | aplikasi |
| doctrine/lexer | 3.0.3 | MIT | aplikasi |
| dragonmantank/cron-expression | v3.6.1 | MIT | aplikasi |
| egulias/email-validator | 4.0.4 | MIT | aplikasi |
| firebase/php-jwt | v7.2.1 | BSD-3-Clause | aplikasi |
| fruitcake/php-cors | v1.4.0 | MIT | aplikasi |
| graham-campbell/result-type | v1.2.0 | MIT | aplikasi |
| guzzlehttp/guzzle | 8.8.1 | MIT | aplikasi |
| guzzlehttp/promises | 3.2.0 | MIT | aplikasi |
| guzzlehttp/psr7 | 3.7.0 | MIT | aplikasi |
| guzzlehttp/uri-template | v2.0.1 | MIT | aplikasi |
| laravel/framework | v13.48.0 | MIT | aplikasi |
| laravel/prompts | v0.3.26 | MIT | aplikasi |
| laravel/serializable-closure | v2.1.0 | MIT | aplikasi |
| laravel/socialite | v5.31.0 | MIT | aplikasi |
| laravel/tinker | v3.0.2 | MIT | aplikasi |
| league/commonmark | 2.11.1 | BSD-3-Clause | aplikasi |
| league/config | v1.2.0 | BSD-3-Clause | aplikasi |
| league/flysystem | 3.36.0 | MIT | aplikasi |
| league/flysystem-local | 3.35.3 | MIT | aplikasi |
| league/mime-type-detection | 1.17.0 | MIT | aplikasi |
| league/oauth1-client | v1.12.0 | MIT | aplikasi |
| league/uri | 7.9.1 | MIT | aplikasi |
| league/uri-interfaces | 7.9.1 | MIT | aplikasi |
| monolog/monolog | 3.12.1 | MIT | aplikasi |
| nesbot/carbon | 3.16.0 | MIT | aplikasi |
| nette/schema | v1.4.0 | BSD-3-Clause, GPL-2.0-only, GPL-3.0-only | aplikasi |
| nette/utils | v4.1.6 | BSD-3-Clause, GPL-2.0-only, GPL-3.0-only | aplikasi |
| nikic/php-parser | v5.9.0 | BSD-3-Clause | aplikasi |
| nunomaduro/termwind | v2.4.0 | MIT | aplikasi |
| paragonie/constant_time_encoding | v3.1.3 | MIT | aplikasi |
| phpoption/phpoption | 1.10.0 | Apache-2.0 | aplikasi |
| phpseclib/phpseclib | 4.0.5 | MIT | aplikasi |
| psr/clock | 1.0.0 | MIT | aplikasi |
| psr/container | 2.0.2 | MIT | aplikasi |
| psr/event-dispatcher | 1.0.0 | MIT | aplikasi |
| psr/http-client | 1.0.3 | MIT | aplikasi |
| psr/http-factory | 1.1.0 | MIT | aplikasi |
| psr/http-message | 2.0 | MIT | aplikasi |
| psr/log | 3.0.2 | MIT | aplikasi |
| psr/simple-cache | 3.0.0 | MIT | aplikasi |
| psy/psysh | v0.12.24 | MIT | aplikasi |
| ramsey/collection | 2.1.1 | MIT | aplikasi |
| ramsey/uuid | 4.9.4 | MIT | aplikasi |
| symfony/clock | v8.1.9 | MIT | aplikasi |
| symfony/console | v8.1.10 | MIT | aplikasi |
| symfony/css-selector | v8.1.10 | MIT | aplikasi |
| symfony/deprecation-contracts | v3.7.1 | MIT | aplikasi |
| symfony/error-handler | v8.2.2 | MIT | aplikasi |
| symfony/event-dispatcher | v8.1.5 | MIT | aplikasi |
| symfony/event-dispatcher-contracts | v3.7.1 | MIT | aplikasi |
| symfony/finder | v8.1.10 | MIT | aplikasi |
| symfony/http-foundation | v8.2.2 | MIT | aplikasi |
| symfony/http-kernel | v8.1.15 | MIT | aplikasi |
| symfony/mailer | v8.1.15 | MIT | aplikasi |
| symfony/mime | v8.2.2 | MIT | aplikasi |
| symfony/polyfill-ctype | v1.37.0 | MIT | aplikasi |
| symfony/polyfill-deepclone | v1.44.1 | MIT | aplikasi |
| symfony/polyfill-intl-grapheme | v1.43.3 | MIT | aplikasi |
| symfony/polyfill-intl-idn | v1.43.0 | MIT | aplikasi |
| symfony/polyfill-intl-normalizer | v1.43.0 | MIT | aplikasi |
| symfony/polyfill-mbstring | v1.43.3 | MIT | aplikasi |
| symfony/polyfill-php80 | v1.43.0 | MIT | aplikasi |
| symfony/polyfill-php82 | v1.43.0 | MIT | aplikasi |
| symfony/polyfill-php84 | v1.43.0 | MIT | aplikasi |
| symfony/polyfill-php85 | v1.43.0 | MIT | aplikasi |
| symfony/polyfill-php86 | v1.43.0 | MIT | aplikasi |
| symfony/polyfill-time | v1.42.0 | MIT | aplikasi |
| symfony/polyfill-uuid | v1.43.0 | MIT | aplikasi |
| symfony/process | v8.1.10 | MIT | aplikasi |
| symfony/routing | v8.1.15 | MIT | aplikasi |
| symfony/service-contracts | v3.7.3 | MIT | aplikasi |
| symfony/string | v8.1.10 | MIT | aplikasi |
| symfony/translation | v8.1.10 | MIT | aplikasi |
| symfony/translation-contracts | v3.7.1 | MIT | aplikasi |
| symfony/uid | v8.1.9 | MIT | aplikasi |
| symfony/var-dumper | v8.1.10 | MIT | aplikasi |
| tijsverkoyen/css-to-inline-styles | v2.4.0 | BSD-3-Clause | aplikasi |
| vlucas/phpdotenv | v5.8.1 | BSD-3-Clause | aplikasi |
| voku/portable-ascii | 2.1.1 | MIT | aplikasi |
| brianium/paratest | v7.27.5 | MIT | dev |
| composer/semver | 3.6.0 | MIT | dev |
| doctrine/deprecations | 1.1.6 | MIT | dev |
| fakerphp/faker | v1.24.1 | MIT | dev |
| fidry/cpu-core-counter | 1.4.1 | MIT | dev |
| filp/whoops | 2.18.7 | MIT | dev |
| hamcrest/hamcrest-php | v3.0.0 | BSD-3-Clause | dev |
| jean85/pretty-package-versions | 2.1.1 | MIT | dev |
| laravel/agent-detector | v2.0.5 | MIT | dev |
| laravel/boost | v2.10.4 | MIT | dev |
| laravel/mcp | v1.4.0 | MIT | dev |
| laravel/pail | v1.2.7 | MIT | dev |
| laravel/pao | v1.1.5 | MIT | dev |
| laravel/pint | v1.33.0 | MIT | dev |
| laravel/roster | v1.0.0 | MIT | dev |
| mockery/mockery | 1.6.15 | BSD-3-Clause | dev |
| myclabs/deep-copy | 1.14.0 | MIT | dev |
| nunomaduro/collision | v8.9.5 | MIT | dev |
| pestphp/pest | v5.3.4 | MIT | dev |
| pestphp/pest-plugin | v5.0.0 | MIT | dev |
| pestphp/pest-plugin-arch | v5.0.0 | MIT | dev |
| pestphp/pest-plugin-laravel | v5.0.1 | MIT | dev |
| pestphp/pest-plugin-mutate | v5.0.2 | MIT | dev |
| pestphp/pest-plugin-profanity | v5.0.1 | MIT | dev |
| phar-io/manifest | 2.0.4 | BSD-3-Clause | dev |
| phar-io/version | 3.2.1 | BSD-3-Clause | dev |
| phpdocumentor/reflection-common | 2.2.1 | MIT | dev |
| phpdocumentor/reflection-docblock | 6.0.3 | MIT | dev |
| phpdocumentor/type-resolver | 2.1.0 | MIT | dev |
| phpstan/phpdoc-parser | 2.4.1 | MIT | dev |
| phpunit/php-code-coverage | 14.5.0 | BSD-3-Clause | dev |
| phpunit/php-file-iterator | 7.0.2 | BSD-3-Clause | dev |
| phpunit/php-invoker | 7.0.0 | BSD-3-Clause | dev |
| phpunit/php-text-template | 6.0.1 | BSD-3-Clause | dev |
| phpunit/php-timer | 9.0.0 | BSD-3-Clause | dev |
| phpunit/phpunit | 13.4.5 | BSD-3-Clause | dev |
| sebastian/cli-parser | 5.0.1 | BSD-3-Clause | dev |
| sebastian/comparator | 8.4.0 | BSD-3-Clause | dev |
| sebastian/complexity | 6.0.0 | BSD-3-Clause | dev |
| sebastian/diff | 9.0.1 | BSD-3-Clause | dev |
| sebastian/environment | 9.3.3 | BSD-3-Clause | dev |
| sebastian/exporter | 8.2.1 | BSD-3-Clause | dev |
| sebastian/file-filter | 1.0.0 | BSD-3-Clause | dev |
| sebastian/git-state | 1.1.0 | BSD-3-Clause | dev |
| sebastian/global-state | 9.0.1 | BSD-3-Clause | dev |
| sebastian/lines-of-code | 5.0.2 | BSD-3-Clause | dev |
| sebastian/object-enumerator | 8.1.0 | BSD-3-Clause | dev |
| sebastian/object-reflector | 6.1.0 | BSD-3-Clause | dev |
| sebastian/recursion-context | 8.0.1 | BSD-3-Clause | dev |
| sebastian/type | 7.0.2 | BSD-3-Clause | dev |
| sebastian/version | 7.0.1 | BSD-3-Clause | dev |
| staabm/side-effects-detector | 1.0.5 | MIT | dev |
| symfony/yaml | v8.1.15 | MIT | dev |
| ta-tikoma/phpunit-architecture-test | 0.8.7 | MIT | dev |
| webmozart/assert | 2.5.0 | MIT | dev |

## npm

| Paket | Versi | Lisensi deklaratif |
|---|---|---|
| @alcalzone/ansi-tokenize | 0.3.1 | MIT |
| ansi-styles | 6.2.3 | MIT |
| @floating-ui/core | 1.8.0 | MIT |
| @floating-ui/dom | 1.8.0 | MIT |
| @floating-ui/utils | 0.2.12 | MIT |
| @fontsource-variable/plus-jakarta-sans | 5.3.1 | OFL-1.1 |
| @jridgewell/gen-mapping | 0.3.13 | MIT |
| @jridgewell/remapping | 2.3.5 | MIT |
| @jridgewell/resolve-uri | 3.1.2 | MIT |
| @jridgewell/sourcemap-codec | 1.6.0 | MIT |
| @jridgewell/trace-mapping | 0.3.31 | MIT |
| @kurkle/color | 0.3.4 | MIT |
| @laravel/multiplex | 0.4.5 | MIT |
| @oxc-project/types | 0.163.0 | MIT |
| @playwright/test | 1.66.0 | Apache-2.0 |
| @rolldown/binding-android-arm-eabi | 1.5.1 | MIT |
| @rolldown/binding-android-arm64 | 1.5.1 | MIT |
| @rolldown/binding-darwin-arm64 | 1.5.1 | MIT |
| @rolldown/binding-darwin-x64 | 1.5.1 | MIT |
| @rolldown/binding-freebsd-x64 | 1.5.1 | MIT |
| @rolldown/binding-linux-arm-gnueabihf | 1.5.1 | MIT |
| @rolldown/binding-linux-arm64-gnu | 1.5.1 | MIT |
| @rolldown/binding-linux-arm64-musl | 1.5.1 | MIT |
| @rolldown/binding-linux-ppc64-gnu | 1.5.1 | MIT |
| @rolldown/binding-linux-s390x-gnu | 1.5.1 | MIT |
| @rolldown/binding-linux-x64-gnu | 1.5.1 | MIT |
| @rolldown/binding-linux-x64-musl | 1.5.1 | MIT |
| @rolldown/binding-openharmony-arm64 | 1.5.1 | MIT |
| @rolldown/binding-wasm32-wasi | 1.5.1 | MIT |
| @rolldown/binding-win32-arm64-msvc | 1.5.1 | MIT |
| @rolldown/binding-win32-x64-msvc | 1.5.1 | MIT |
| @rolldown/pluginutils | 1.1.2 | MIT |
| @svgdotjs/svg.draggable.js | 3.0.7 | MIT |
| @svgdotjs/svg.filter.js | 3.0.10 | MIT |
| @svgdotjs/svg.js | 3.2.8 | MIT |
| @svgdotjs/svg.resize.js | 2.0.7 | MIT |
| @svgdotjs/svg.select.js | 4.0.5 | MIT |
| @tailwindcss/node | 4.3.3 | MIT |
| @tailwindcss/oxide | 4.3.3 | MIT |
| @tailwindcss/oxide-android-arm64 | 4.3.3 | MIT |
| @tailwindcss/oxide-darwin-arm64 | 4.3.3 | MIT |
| @tailwindcss/oxide-darwin-x64 | 4.3.3 | MIT |
| @tailwindcss/oxide-freebsd-x64 | 4.3.3 | MIT |
| @tailwindcss/oxide-linux-arm-gnueabihf | 4.3.3 | MIT |
| @tailwindcss/oxide-linux-arm64-gnu | 4.3.3 | MIT |
| @tailwindcss/oxide-linux-arm64-musl | 4.3.3 | MIT |
| @tailwindcss/oxide-linux-x64-gnu | 4.3.3 | MIT |
| @tailwindcss/oxide-linux-x64-musl | 4.3.3 | MIT |
| @tailwindcss/oxide-wasm32-wasi | 4.3.3 | MIT |
| @emnapi/core | 1.11.1 | MIT |
| @emnapi/runtime | 1.11.1 | MIT |
| @emnapi/wasi-threads | 1.2.2 | MIT |
| @napi-rs/wasm-runtime | 1.1.4 | MIT |
| @tybys/wasm-util | 0.10.2 | MIT |
| tslib | 2.8.1 | 0BSD |
| @tailwindcss/oxide-win32-arm64-msvc | 4.3.3 | MIT |
| @tailwindcss/oxide-win32-x64-msvc | 4.3.3 | MIT |
| @tailwindcss/vite | 4.3.3 | MIT |
| @types/culori | 4.0.1 | MIT |
| @vue/reactivity | 3.5.44 | MIT |
| @vue/shared | 3.5.44 | MIT |
| @yr/monotone-cubic-spline | 1.0.3 | MIT |
| agent-base | 6.0.2 | MIT |
| alpinejs | 3.17.5 | MIT |
| ansi-escapes | 7.3.0 | MIT |
| ansi-regex | 6.5.0 | MIT |
| ansi-styles | 7.0.0 | MIT |
| apexcharts | 4.7.0 | MIT |
| asynckit | 0.4.0 | MIT |
| auto-bind | 5.0.1 | MIT |
| axios | 1.21.0 | MIT |
| call-bind-apply-helpers | 1.0.2 | MIT |
| chalk | 5.6.2 | MIT |
| chart.js | 4.6.1 | MIT |
| cli-boxes | 4.0.1 | MIT |
| cli-cursor | 4.0.0 | MIT |
| cli-truncate | 6.2.0 | MIT |
| slice-ansi | 10.0.0 | MIT |
| cliui | 9.0.1 | ISC |
| ansi-styles | 6.2.3 | MIT |
| string-width | 7.2.0 | MIT |
| wrap-ansi | 9.0.2 | MIT |
| code-excerpt | 4.0.0 | MIT |
| combined-stream | 1.0.8 | MIT |
| commander | 15.0.0 | MIT |
| concurrently | 10.0.6 | MIT |
| convert-to-spaces | 2.0.1 | MIT |
| culori | 4.0.2 | MIT |
| datatables.net | 2.3.8 | MIT |
| datatables.net-dt | 2.3.8 | MIT |
| debug | 4.4.3 | MIT |
| delayed-stream | 1.0.0 | MIT |
| detect-libc | 2.1.2 | Apache-2.0 |
| dropzone | 6.3.5 | MIT |
| dunder-proto | 1.0.1 | MIT |
| emoji-regex | 10.6.0 | MIT |
| enhanced-resolve | 5.26.0 | MIT |
| environment | 1.1.0 | MIT |
| es-define-property | 1.0.1 | MIT |
| es-errors | 1.3.0 | MIT |
| es-object-atoms | 1.1.2 | MIT |
| es-set-tostringtag | 2.1.0 | MIT |
| es-toolkit | 1.53.1 | MIT |
| escalade | 3.2.0 | MIT |
| escape-string-regexp | 2.0.0 | MIT |
| fdir | 6.5.0 | MIT |
| follow-redirects | 1.16.2 | MIT |
| form-data | 4.0.6 | MIT |
| fsevents | 2.3.3 | MIT |
| function-bind | 1.1.2 | MIT |
| get-caller-file | 2.0.5 | ISC |
| get-east-asian-width | 1.7.0 | MIT |
| get-intrinsic | 1.3.0 | MIT |
| get-proto | 1.0.1 | MIT |
| gopd | 1.2.0 | MIT |
| graceful-fs | 4.2.11 | ISC |
| has-symbols | 1.1.0 | MIT |
| has-tostringtag | 1.0.2 | MIT |
| hasown | 2.0.4 | MIT |
| https-proxy-agent | 5.0.1 | MIT |
| indent-string | 5.0.0 | MIT |
| ink | 7.1.1 | MIT |
| ansi-styles | 6.2.3 | MIT |
| is-fullwidth-code-point | 5.1.0 | MIT |
| is-in-ci | 2.0.0 | MIT |
| jiti | 2.7.0 | MIT |
| jquery | 4.0.0 | MIT |
| laravel-vite-plugin | 3.2.0 | MIT |
| leaflet | 1.9.4 | BSD-2-Clause |
| lightningcss | 1.32.0 | MPL-2.0 |
| lightningcss-android-arm64 | 1.32.0 | MPL-2.0 |
| lightningcss-darwin-arm64 | 1.32.0 | MPL-2.0 |
| lightningcss-darwin-x64 | 1.32.0 | MPL-2.0 |
| lightningcss-freebsd-x64 | 1.32.0 | MPL-2.0 |
| lightningcss-linux-arm-gnueabihf | 1.32.0 | MPL-2.0 |
| lightningcss-linux-arm64-gnu | 1.32.0 | MPL-2.0 |
| lightningcss-linux-arm64-musl | 1.32.0 | MPL-2.0 |
| lightningcss-linux-x64-gnu | 1.32.0 | MPL-2.0 |
| lightningcss-linux-x64-musl | 1.32.0 | MPL-2.0 |
| lightningcss-win32-arm64-msvc | 1.32.0 | MPL-2.0 |
| lightningcss-win32-x64-msvc | 1.32.0 | MPL-2.0 |
| magic-string | 0.30.21 | MIT |
| math-intrinsics | 1.1.0 | MIT |
| mime-db | 1.52.0 | MIT |
| mime-types | 2.1.35 | MIT |
| mimic-fn | 2.1.0 | MIT |
| ms | 2.1.3 | MIT |
| nanoid | 3.3.20 | MIT |
| napi-windows-process-start-time | 0.1.0 | MIT |
| nouislider | 15.8.1 | MIT |
| onetime | 5.1.2 | MIT |
| patch-console | 2.0.0 | MIT |
| picocolors | 1.1.1 | ISC |
| picomatch | 4.0.7 | MIT |
| playwright | 1.66.0 | Apache-2.0 |
| playwright-core | 1.66.0 | Apache-2.0 |
| postcss | 8.5.35 | MIT |
| preline | 4.2.0 | Licensed under MIT and Preline UI Fair Use License |
| proxy-from-env | 2.1.0 | MIT |
| react | 19.3.1 | MIT |
| react-reconciler | 0.33.0 | MIT |
| restore-cursor | 4.0.0 | MIT |
| rolldown | 1.5.1 | MIT |
| rxjs | 7.8.2 | Apache-2.0 |
| scheduler | 0.27.0 | MIT |
| shell-quote | 1.12.0 | MIT |
| signal-exit | 3.0.7 | ISC |
| slice-ansi | 9.0.1 | MIT |
| ansi-styles | 6.2.3 | MIT |
| source-map-js | 1.3.0 | BSD-3-Clause |
| stack-utils | 2.0.6 | MIT |
| string-width | 8.3.0 | MIT |
| strip-ansi | 7.2.0 | MIT |
| supports-color | 10.2.2 | MIT |
| sweetalert2 | 11.26.25 | MIT |
| tagged-tag | 1.0.0 | MIT |
| tailwindcss | 4.3.3 | MIT |
| tapable | 2.3.3 | MIT |
| terminal-size | 4.0.1 | MIT |
| tinyglobby | 0.2.17 | MIT |
| tree-kill | 1.2.2 | MIT |
| tslib | 2.9.1 | 0BSD |
| type-fest | 5.10.0 | (MIT OR CC0-1.0) |
| vanilla-calendar-pro | 3.4.0 | MIT |
| vite | 8.4.4 | MIT |
| vite-plugin-full-reload | 1.2.0 | MIT |
| picomatch | 2.3.2 | MIT |
| lightningcss | 1.33.0 | MPL-2.0 |
| lightningcss-android-arm64 | 1.33.0 | MPL-2.0 |
| lightningcss-darwin-arm64 | 1.33.0 | MPL-2.0 |
| lightningcss-darwin-x64 | 1.33.0 | MPL-2.0 |
| lightningcss-freebsd-x64 | 1.33.0 | MPL-2.0 |
| lightningcss-linux-arm-gnueabihf | 1.33.0 | MPL-2.0 |
| lightningcss-linux-arm64-gnu | 1.33.0 | MPL-2.0 |
| lightningcss-linux-arm64-musl | 1.33.0 | MPL-2.0 |
| lightningcss-linux-x64-gnu | 1.33.0 | MPL-2.0 |
| lightningcss-linux-x64-musl | 1.33.0 | MPL-2.0 |
| lightningcss-win32-arm64-msvc | 1.33.0 | MPL-2.0 |
| lightningcss-win32-x64-msvc | 1.33.0 | MPL-2.0 |
| widest-line | 6.0.0 | MIT |
| wrap-ansi | 10.0.2 | MIT |
| ansi-styles | 6.2.3 | MIT |
| ws | 8.23.4 | MIT |
| y18n | 5.0.8 | ISC |
| yargs | 18.0.0 | MIT |
| yargs-parser | 22.0.0 | ISC |
| string-width | 7.2.0 | MIT |
| yoga-layout | 3.2.1 | MIT |
