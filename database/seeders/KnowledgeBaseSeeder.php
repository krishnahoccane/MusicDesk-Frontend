<?php

namespace Database\Seeders;

use App\Models\KbArticle;
use App\Models\KbCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Seeds the support-site knowledge base from the LabelDesk documentation. Articles are admin-editable
 * afterwards (Admin → Knowledge base); re-running only adds what is missing.
 */
class KnowledgeBaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->categories() as $sort => [$slug, $name, $icon, $description, $articles]) {
            $category = KbCategory::firstOrCreate(['slug' => $slug], compact('name', 'icon', 'description') + ['sort' => $sort, 'published' => true]);
            foreach (array_values($articles) as $i => [$title, $excerpt, $body]) {
                KbArticle::firstOrCreate(['slug' => Str::slug($title)], [
                    'kb_category_id' => $category->id, 'title' => $title, 'excerpt' => $excerpt,
                    'body' => trim($body), 'sort' => $i, 'published' => true,
                ]);
            }
        }
    }

    /** @return array<int, array{0:string,1:string,2:string,3:string,4:array<int,array{0:string,1:string,2:string}>}> */
    private function categories(): array
    {
        return [
            ['getting-started', 'Getting started', 'rocket', 'What LabelDesk is and how to get up and running.', $this->gettingStarted()],
            ['installation', 'Installation', 'download', 'Install LabelDesk on cPanel, a VPS or move it to a new server.', $this->installation()],
            ['updates', 'Updates & changes', 'refresh', 'Keep LabelDesk and your add-ons up to date, and see what changed.', $this->updates()],
            ['licensing', 'Licensing & billing', 'key', 'Activate your license, manage domains and renewals, and add-on keys.', $this->licensing()],
            ['backups', 'Backups & data', 'shield', 'Protect your catalogue with backups and off-server storage.', $this->backups()],
            ['add-ons', 'Add-ons', 'layers', 'Install, activate and use the optional LabelDesk modules.', $this->addons()],
            ['troubleshooting', 'Troubleshooting', 'help', 'Fix common errors during install, updates and licensing.', $this->troubleshooting()],
        ];
    }

    private function gettingStarted(): array
    {
        return [
            ['What is LabelDesk?',
                'An overview of LabelDesk — white-label music distribution and royalty software you run on your own domain.',
                <<<'MD'
                LabelDesk is **white-label music distribution and royalty software** that record labels and distributors run on their own server and domain, under their own brand. You own the business and the data; MusicDesk builds and licenses the software.

                ## What you can do
                - Manage **artists, releases and tracks** with a full catalogue and metadata.
                - Run **royalty accounting** with multi-currency statements.
                - Give your artists a branded **artist portal**.
                - Deliver to stores, and extend LabelDesk with optional **add-ons** (DDEX, bulk upload, SSO, REST API and more).

                ## How licensing works
                You buy a license on **MusicDesk.tech**, download the release package, install it on your server, and activate it with your license key. The license covers a set of branded domains and includes 12 months of updates and support.

                New here? Start with [Server requirements](/support/installation/server-requirements) and [Installing LabelDesk](/support/installation/installing-labeldesk).
                MD],
            ['Your first setup',
                'The quickest path from buying a license to a working LabelDesk install.',
                <<<'MD'
                Here is the short version — each step links to a full guide.

                1. **Check your server** meets the [requirements](/support/installation/server-requirements) (PHP 8.2+, MySQL 8 / MariaDB 10.6+, the listed extensions).
                2. **Register your domain** in your MusicDesk account (Licenses → your license → add the domain) so it is allowed to activate.
                3. **Download** the release ZIP from your MusicDesk account and [install it](/support/installation/installing-labeldesk).
                4. The web installer walks you through the database, your admin account and branding.
                5. **Activate** with your license key when prompted. See [Activating your license](/support/licensing/activating-your-license).
                6. Set your logo, colours and domain under **Administration → Settings**.

                That's it — LabelDesk runs its background work on its own, so there is **no cron job to configure**.
                MD],
        ];
    }

    private function installation(): array
    {
        return [
            ['Server requirements',
                'PHP version, extensions, database and settings LabelDesk needs.',
                <<<'MD'
                | Requirement | Minimum |
                |---|---|
                | PHP | 8.2 (8.3 recommended) |
                | Extensions | bcmath, ctype, curl, fileinfo, filter, gd, json, mbstring, openssl, pdo, pdo_mysql, sodium, tokenizer, xml, zip (intl recommended) |
                | Database | MySQL 8.0+ or MariaDB 10.6+, an **empty** database |
                | Memory | `memory_limit` ≥ 256M (artwork and audio processing) |
                | Uploads | `upload_max_filesize` and `post_max_size` large enough for your masters — a 5-minute 24-bit/48 kHz WAV is ~85 MB |
                | Time | `max_execution_time` ≥ 120 |
                | Writable | `storage/`, `bootstrap/cache/`, and the app folder during install (to create `.env`) |
                | Outbound HTTPS | to `musicdesk.tech` for activation and verification |

                Node.js, Composer, Redis, Docker and SSH are **not** required. The installer's *Requirements* step checks all of the above and tells you exactly what is missing.
                MD],
            ['Installing LabelDesk on cPanel / shared hosting',
                'Upload the release ZIP, point the document root at public, and run the web installer.',
                <<<'MD'
                Use the **release ZIP** (`labeldesk-<version>.zip`) from your MusicDesk account. It already contains `vendor/` and `public/build/`, so no Composer, Node or SSH is needed. The source code on its own will show *"The upload is incomplete."*

                ## Before uploading
                - In **cPanel → MySQL Databases**, create a database and a user, and add the user to the database with **All Privileges**.
                - In **cPanel → Select PHP Version**, choose PHP 8.2+ and enable the extensions in [Server requirements](/support/installation/server-requirements).

                ## Option A (recommended): document root at `public`
                1. In **File Manager**, upload the ZIP to your home folder and choose **Extract**.
                2. In **cPanel → Domains**, set the domain's **document root** to `/home/USER/labeldesk/public`.
                3. Run **AutoSSL** so the site opens on `https://`.
                4. Open the domain — the installation wizard starts.

                ## Option B: files already in `public_html`
                Extract so that `public_html` contains `app/`, `public/`, `vendor/`, `.htaccess` and `index.php` **directly** (not in a sub-folder). The bundled `.htaccess` keeps private files safe. Turn on **Show Hidden Files** in File Manager to confirm `.htaccess` uploaded.

                ## After uploading
                - Opening `https://your-domain/.env` must return **403 Forbidden**.
                - *"The upload is incomplete"* means `vendor/` or `public/build/` is missing — upload the release ZIP again, not the source.

                **No cron job is needed** — LabelDesk runs the hourly license check, queued jobs and nightly backup by itself after each page load.
                MD],
            ['Installing on a VPS (Nginx)',
                'A quick command-line install on Ubuntu/Debian with Nginx and MariaDB.',
                <<<'MD'
                ```bash
                sudo apt install nginx mariadb-server php8.3-fpm \
                  php8.3-{bcmath,curl,gd,mbstring,mysql,xml,zip,intl}

                sudo mysql -e "CREATE DATABASE labeldesk CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
                  CREATE USER 'labeldesk'@'localhost' IDENTIFIED BY 'a-strong-password';
                  GRANT ALL ON labeldesk.* TO 'labeldesk'@'localhost';"

                sudo unzip labeldesk.zip -d /var/www/labeldesk
                sudo chown -R www-data:www-data /var/www/labeldesk/storage /var/www/labeldesk/bootstrap/cache
                ```

                Point your Nginx server block's root at `/var/www/labeldesk/public`, enable HTTPS (Let's Encrypt), then open the domain to run the installer. Use the **release ZIP** (with `vendor/` and `public/build/`), not the source repository.
                MD],
            ['Moving LabelDesk to a new server',
                'Migrate your install, database and files, then re-point your license domain.',
                <<<'MD'
                Moving hosts (for example to Hostinger) is a copy of three things plus a domain check.

                1. **Files** — copy the whole LabelDesk folder, including `.env`, `storage/` (artwork, masters, backups) and `plugins/`.
                2. **Database** — export the MySQL database on the old host and import it on the new one. Keep the same database name/user or update `.env`.
                3. **`.env`** — keep `APP_KEY` identical; changing it makes encrypted values (including the stored license signing key) unreadable.
                4. **Domain** — if the domain stays the same, the license keeps working. For a new domain, add it to your license in your MusicDesk account first, then activate.

                After the move, open **Administration → System** and confirm the background tasks and license check are green. If an upload of a new version fails on the new host, see [Uploading a release fails with a 500 error](/support/troubleshooting/uploading-a-release-fails-with-a-500-error).
                MD],
        ];
    }

    private function updates(): array
    {
        return [
            ['Updating LabelDesk over the air',
                'Install LabelDesk and add-on updates from inside the app, with one click.',
                <<<'MD'
                From **4.3.3**, LabelDesk can update itself under **Administration → Updates**, like WordPress.

                - LabelDesk checks MusicDesk.tech for new versions twice a day and shows a badge with the number of updates.
                - Click **Update** to install. LabelDesk takes a database backup first (when your plan includes backups), shows a short "being updated" page while files are replaced, then runs the database upgrade on the next page view. If anything fails, every file is put back.
                - **Automatic updates** are off until you switch them on — separately for LabelDesk and for each add-on.
                - `.env`, `storage/`, installed add-ons and your own `.htaccess` are never overwritten.

                Every package is checked against the MusicDesk.tech signature and its checksum before a single file is written. Updates are only offered while your **updates period** is current.
                MD],
            ['Updating by uploading files (FTP)',
                'When over-the-air updates are not available, upload the new files and let the database update itself.',
                <<<'MD'
                If your hosting does not let PHP write to the LabelDesk folder, update by hand:

                1. Download the new release ZIP from your MusicDesk account.
                2. Upload the files over your install (keep `.env`, `storage/`, `plugins/` and your `.htaccess`).
                3. Open any page. From **4.3.3** the **database update runs by itself** — the first page afterwards applies the changes and clears caches in the background while visitors briefly see a "being updated" page. No terminal needed.

                On a server with SSH you can instead run:

                ```bash
                php artisan down
                php artisan labeldesk:upgrade
                php artisan up
                ```

                Always back up your database first and test on a staging domain before production.
                MD],
            ['What changed in each version',
                'Where to find the LabelDesk changelog and release notes.',
                <<<'MD'
                Every release lists what's new on the **Administration → Updates** page (the changelog travels with the update) and in your MusicDesk account under **Downloads**.

                Each entry is grouped into **Added**, **Improved**, **Fixed** and **Security**. Recent highlights:

                - **4.4.x** — media storage to cloud/FTP, PDL distribution, enterprise multi-tier chains.
                - **4.3.3–4.3.5** — over-the-air updates, self-running database upgrades, signed release packages.
                - **4.3.2** — artist/label sign-up, nestable sub-labels, emailed deactivation codes.

                Read the full notes before a major update, and always keep a current backup.
                MD],
        ];
    }

    private function licensing(): array
    {
        return [
            ['Activating your license',
                'Enter your license key to unlock LabelDesk on your domain.',
                <<<'MD'
                After installing, LabelDesk asks for your **license key** (from your MusicDesk account, Licenses → reveal key). Enter it and LabelDesk verifies it with MusicDesk.tech for your domain, then unlocks.

                - A key covers a set of **production domains** (plus free staging/dev domains). Add or move domains in your MusicDesk account.
                - LabelDesk re-checks the license hourly. It keeps working offline for the token's lifetime if MusicDesk.tech is briefly unreachable.
                - **Annual** licenses include 12 months of updates and support; **lifetime** licenses include 12 months of updates you can renew.

                > Your domain must be **added to the license first**. If activation is refused with *"add this domain in your MusicDesk account"*, add it under Licenses → your license → Domains, then try again.
                MD],
            ['Managing domains',
                'Add, move or deactivate the domains your license runs on.',
                <<<'MD'
                In your **MusicDesk account → Licenses**, open a license to manage its domains.

                - **Add a domain** before you install LabelDesk on it. Staging and dev domains (for example `staging.` or `dev.` prefixes) are free and unlimited.
                - **Move a domain** when you change URLs — the same installation can carry its activation across, limited to 3 moves per 30 days.
                - **Deactivate** a domain to free the slot. Deactivating from inside LabelDesk needs a one-time code emailed to the license owner (a security measure since 4.3.2).

                A production domain that is already active on another license can't be reused until it is deactivated there.
                MD],
            ['Renewing updates and support',
                'Keep receiving new versions and support after your first 12 months.',
                <<<'MD'
                Your **updates period** controls which versions you can install and whether support is active.

                - **Annual license:** renew the license each year to keep updates, support and the software running.
                - **Lifetime license:** the software runs forever, but updates and support cover 12 months. Renew *updates* to install newer versions.

                When the period lapses, LabelDesk keeps running on the version you have — new versions and over-the-air updates pause until you renew. Renew from your MusicDesk account; the renewal applies at your next license check.
                MD],
            ['Add-on license keys',
                'Each add-on has its own key, separate from your main LabelDesk license.',
                <<<'MD'
                Add-ons are licensed separately. Each one has its **own key** (`LDAD-…`), issued by MusicDesk.tech, and runs on your main license's domains.

                - Buy an add-on in your MusicDesk account; its key appears under **Licenses → Add-ons**.
                - In LabelDesk, **Administration → Add-ons**, upload the add-on and activate it with that key.
                - An add-on included free with your plan also gets its own key automatically.
                - Keys are re-checked hourly. If an add-on key is revoked, suspended or expires, that add-on pauses and resumes when the key is valid again.

                See [Installing an add-on](/support/add-ons/installing-an-add-on).
                MD],
        ];
    }

    private function backups(): array
    {
        return [
            ['Backups in LabelDesk',
                'How the nightly backup works and how to restore.',
                <<<'MD'
                When your plan includes backups, LabelDesk takes a **nightly backup** of the database and important files automatically — no cron job required. It also takes a backup **before installing an update**.

                - See the last backup time under **Administration → System**.
                - Backups are kept on your server by default. Use the **Media storage** add-on to copy masters and artwork off-server (cloud or FTP).
                - To restore, import the database dump and restore the files on your server, keeping `APP_KEY` the same.

                Always keep an off-server copy of recent backups and your `.env` (which holds `APP_KEY`).
                MD],
        ];
    }

    private function addons(): array
    {
        $install = ['Installing an add-on',
            'Upload, activate with its key, update or remove an add-on.',
            <<<'MD'
            Add-ons are optional modules sold on MusicDesk.tech. Install them in **Administration → Add-ons**:

            1. **Upload** the signed `.zip` from your MusicDesk account. LabelDesk checks the signature and every file hash before extracting. Unsigned or changed packages are refused.
            2. **Activate** with the add-on's **own license key**. LabelDesk verifies it for your domain, runs the add-on's migrations and turns its features on.
            3. **Update** by uploading a newer version — it updates in place (older versions are refused).
            4. **Deactivate** keeps the data; **Delete** removes an inactive add-on's files.

            An add-on only runs while it is active and its key is valid. If the key lapses, the add-on pauses (its menus and routes disappear) and returns when the key is valid again.
            MD];

        $one = fn (string $name, string $slug, string $what, string $extra) => [
            $name.' add-on',
            $what,
            "## {$name}\n\n{$what}\n\n{$extra}\n\nInstall it from **Administration → Add-ons** with its own key — see [Installing an add-on](/support/add-ons/installing-an-add-on).",
        ];

        return [
            $install,
            $one('Bulk upload', 'bulk-upload', 'Import artists and releases with tracks from Excel or CSV templates.',
                'Download the template, fill in your catalogue, and upload it to create many artists and releases at once instead of entering them by hand.'),
            $one('DDEX delivery', 'ddex', 'Deliver releases to DSPs as DDEX ERN 4.3, with acknowledgement tracking.',
                'Generate standards-compliant deliveries and follow each store\'s acknowledgements from inside LabelDesk.'),
            $one('Media storage', 'media-storage', 'Copy master audio and original artwork to Google Drive, OneDrive, Dropbox, Zoho WorkDrive or FTP.',
                'Keep off-server copies of your masters, and optionally remove the server copy once every destination holds a verified copy — saving disk space while staying safe.'),
            $one('PDL distribution', 'pdl-distribution', 'Send releases to Phonographic Digital Limited (PDL) through the COSMOS ingestion API.',
                'Deliver metadata, artwork and audio to PDL and follow their review and release status without leaving LabelDesk.'),
            $one('REST API', 'rest-api', 'Read and write your catalogue from your own systems with API tokens.',
                'Issue API tokens and integrate LabelDesk with your website, finance tools or internal systems.'),
            $one('Incoming webhooks', 'incoming-webhooks', 'Let other systems push releases, sales and events into LabelDesk.',
                'Receive data from distributors or partners automatically via secure webhook endpoints.'),
            $one('Single sign-on (SSO)', 'sso', 'Sign in with Microsoft Entra ID, Google Workspace, Okta or any OpenID Connect provider.',
                'Let staff and label users sign in with your organisation\'s identity provider instead of a separate password.'),
            $one('Enterprise Connect', 'enterprise-connect', 'Connect installations parent-to-child into a multi-tier label chain.',
                'Propagate releases, metadata, takedowns and quality-control decisions up the chain to a root host, with white-label control, secure credentials, webhooks and enterprise audit logging.'),
        ];
    }

    private function troubleshooting(): array
    {
        return [
            ['“The upload is incomplete” on install',
                'You uploaded the source code instead of the release package.',
                <<<'MD'
                This means `vendor/` (PHP libraries) or `public/build/` (compiled assets) is missing. LabelDesk cannot run from the source code alone.

                **Fix:** download the **release ZIP** (`labeldesk-<version>.zip`) from your MusicDesk account and upload that — it already contains `vendor/` and `public/build/`. Make sure the extraction didn't leave the files inside a sub-folder.
                MD],
            ['“Could not check for updates”',
                'The Updates page can\'t reach MusicDesk.tech, or your updates period has lapsed.',
                <<<'MD'
                On **Administration → Updates**, this appears when LabelDesk can't reach MusicDesk.tech or there is nothing to install.

                - Check the server can make **outbound HTTPS** requests to `musicdesk.tech`.
                - Confirm your **updates period** is current (renew from your MusicDesk account if it lapsed).
                - Manual updates by FTP keep working regardless — see [Updating by uploading files](/support/updates/updating-by-uploading-files-ftp).
                MD],
            ['Uploading a release fails with a 500 error',
                'Usually a missing PHP extension or small upload/time limits on a new host.',
                <<<'MD'
                A 500 while uploading a release ZIP (on MusicDesk.tech or installing an add-on) is almost always the server:

                - **Missing PHP extensions** — `sodium` and `zip` are required for signing/verifying packages. Enable them (on Hostinger: hPanel → Advanced → PHP Configuration → PHP extensions).
                - **Upload limits too small** — raise `upload_max_filesize` to 128M, `post_max_size` to 136M, `memory_limit` to 512M and `max_execution_time` to 300.
                - **Storage not writable** — `storage/app/private` must be writable.

                The exact cause is in `storage/logs/laravel.log`. On MusicDesk.tech you can run `php artisan releases:check` to see what's wrong.
                MD],
            ['A license or domain error on activation',
                'What the common activation messages mean.',
                <<<'MD'
                | Message | Meaning / fix |
                |---|---|
                | *Add this domain in your MusicDesk account* | The domain isn't registered on the license. Add it under Licenses → Domains, then activate. |
                | *Domain is already active on another license* | Deactivate it on the other license first. |
                | *All production domains are in use* | Buy an extra domain or deactivate one. |
                | *License suspended / revoked / expired* | Check your billing in your MusicDesk account or contact support. |
                | *Domain blocked* | The domain was blocked for a failed security check — contact support. |

                Still stuck? [Open a ticket](/support/new) with your license number and the exact message.
                MD],
        ];
    }
}
