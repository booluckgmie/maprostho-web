# vendor.zip for maprostho-web (Laravel 12.77.0, production)

Built from `web/composer.lock` at commit 90c9f3e with `composer install --no-dev --optimize-autoloader --no-scripts`; tests and docs folders removed.
sha256 of the joined zip: c1f374dbcb5973d39322c1febba1eb63b70fa2131ac2451c082c30ed7da57fe9

GitHub limits files to 100 MB, so the zip is split into `vendor.zip.part00` ... Join them:

    cat vendor.zip.part* > vendor.zip          # Linux / macOS / Git Bash
    copy /b vendor.zip.part* vendor.zip        # Windows cmd

Check: `sha256sum vendor.zip` (Windows: `certutil -hashfile vendor.zip SHA256`).

Install on the server: rename `vendor` to `vendor-old`, extract the zip next to `artisan`, test the site, delete `vendor-old`, then run Deploy HEAD Commit.
