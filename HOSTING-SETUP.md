# Truehost cPanel deployment

The public pages work as a static site, but captain sign-in, shared club data and result uploads need PHP and MySQL enabled on the Truehost cPanel account. They will not work when the pages are opened directly from disk or on a static-only hosting plan.

## Check the Truehost package

Before uploading, confirm that your specific plan provides:

- PHP 7.4 or newer, with `PDO MySQL`, `Fileinfo` and PHP sessions enabled.
- MySQL database creation and phpMyAdmin access.
- HTTPS/SSL for the Buuri domain.
- PHP upload limits that allow a 10 MB file (`upload_max_filesize` at least `10M`; `post_max_size` greater than `10M`).
- PHP access to private folders in the cPanel account home directory.
- cPanel Terminal/SSH access for running the captain provisioning script, or ask Truehost whether they can run it for you.

The dashboard requires private result storage outside the website document root. Do not deploy uploads to a public folder if the plan does not permit private storage.

## cPanel file layout

Use your actual cPanel account username in place of `CPANEL_USERNAME`. A typical primary-domain layout is:

```text
/home/CPANEL_USERNAME/
├── buuri-config.php                 # private database settings
├── buuri-private-uploads/           # private tournament files
├── provision-captain.php            # CLI-only account provisioning
└── public_html/                     # website document root
    ├── index.html
    ├── clubs.html
    ├── captain-dashboard.html
    ├── api/
    └── ...
```

The application looks for `buuri-config.php` in the cPanel home directory and verifies that the file is outside the public document root. If your domain uses a nested document root, set `BUURI_CONFIG_PATH` to the full path of the private config file using a method supported by your cPanel PHP setup.

## Setup steps

1. In cPanel **Domains**, confirm the domain's document root (commonly `public_html`). Upload the website files and the `api` folder there. Keep `schema.sql` on your computer for the phpMyAdmin import. Upload `provision-captain.php` to your cPanel home directory, outside `public_html`.
2. In **MySQL Database Wizard**, create a database and a separate database user, then grant that user privileges on the database. cPanel usually prefixes both names with your account username; use the full prefixed names in the config.
3. Open **phpMyAdmin**, select the new database, and import `schema.sql`.
4. Copy `config.example.php` to `/home/CPANEL_USERNAME/buuri-config.php` using cPanel File Manager. Replace the database name, user and password with the exact cPanel values. Set `upload_dir` to `/home/CPANEL_USERNAME/buuri-private-uploads`. Restrict the config file permissions (for example, `0600`) and never place real credentials in `public_html`.
5. In File Manager, create `/home/CPANEL_USERNAME/buuri-private-uploads` as a sibling of `public_html`, not inside it. The PHP account must be able to read and write there. Start with owner-only permissions; do not use `0777`. Ask Truehost for the correct ownership/permissions if PHP cannot access it.
6. In **MultiPHP Manager** (or the PHP selector available in your cPanel), choose a supported PHP version and confirm the required extensions. Enable SSL/AutoSSL and verify the site loads at its HTTPS address before captain sign-in.
7. Set upload limits using **MultiPHP INI Editor** or Truehost support: `upload_max_filesize = 10M` and `post_max_size = 12M` or higher.
8. From cPanel **Terminal** or SSH, run `php /home/CPANEL_USERNAME/provision-captain.php` once for each club. Each run creates the club and its captain account. If your website is not in `public_html`, set `BUURI_SITE_ROOT` to its document-root path before running the script. If Terminal/SSH is unavailable, ask Truehost whether they can run this CLI-only script; do not expose it as a public web setup page.
9. Visit `clubs.html` and `captain-dashboard.html` on the HTTPS domain. Test a real captain login, upload a test result, and verify that the file is downloadable only after signing in and is not reachable by a public URL.

The directory displays editable placeholders until clubs are created with `provision-captain.php`. No sample login is created or published.
