# Firefly QSL / Smooth QSL
Firefly QSL is a simple QSL manager designed for amateur radio clubs
and individuals who don't need the complex QSL management system of
major contesters and DXpeditions. The primary design consideration
is a simple, effective way for hams of all computer skill levels
to be able to upload ADIF logs and to provide a quick and easy way
for other hams to download their QSLs. Designed
originally to support the Silvercreek Amateur Radio Association's 40th
Anniversary Special Event.

Smooth QSL has been rebranded as Firefly QSL to match the
Firefly Field Day Logger application.

## Major Changes from v2.x to v3
The following are the major changes in version 3:
* Full administrative login structure and session manager
* Support for multiple source callsigns to be loaded
* All libraries updated to the latest versions
* Refactoring the UI to be fully responsive
* Dark mode
* Configuration file has changed from `qslconf.php` to `config.php`
* New web-based Card Designer: upload the QSL card image and drag the
    callsign and QSO fields into place. This replaces all of the `$qsl_*`
    card layout settings that used to be in the configuration file


# Installation
## Prerequisites
* A websever running PHP 8.2 or better with the PDO, pdo_mysql, and
    imagick libraries available.
* A database running MariaDB 11+
* ImageMagick 6.x or better
* Basic ability to use an xxMP stack (e.g. LAMP, WAMP, etc.)

## New Installation
1. Download the [latest stable release](https://github.com/jxmx/firefly-qsl/releases/latest).
2. Edit `config.php` and change the configuration parameters as necessary.
    You must change the password: logins are refused while it is still the
    shipped default. Settings can instead go in a `config.local.php` next to
    it (see the end of `config.php`), which keeps passwords out of git.
3. Copy or upload all of the files to your webserver directory or hosting account.
4. Ensure the `templates` subdirectory is writable by the
webserver. If this is being installed in a hosting provider than this is
likely the default.
5. Create the MySQL database as needed and load the `qsl.sql` into your MySQL server
6. Check the install with `php check_install.php` on the server. To use it
    from a browser before you can log in, set `$install_check_enabled = true`
    in `config.php` and set it back to `false` when you are done.
7. Log in and open **Card Designer** from the menu to upload your QSL card
and lay it out (see below). If you don't have card artwork yet, use the
example cards in `examples/` to try things out.

## Upgrading from 2.x to 3
1. Backup your existing data and database
2. Download the [latest stable release](https://github.com/jxmx/firefly-qsl/releases/latest).
3. Edit the new `config.php` and merge the configuration from the old `qsoconfig.php`
    into the new file. `$qsl_load_key` has been replaced with `$club_password`,
    and the QSL card settings (`$qsl_template`, fonts, offsets, etc.) are gone:
    the card is now laid out in the Card Designer (step 8).

4. It is recommended to delete the existing website files and upload fresh ones from
    the latest release rather than try to hand-deleve the changes.
5. Ensure the `templates` subdirectory is writable by the
    webserver. If this is being installed in a hosting provider than this is
    likely the default.

6. Source the contents of `upgrade_2_to_3.sql` into the database. This makes
    changes to the qsos table, adds the card_layouts table, and deletes other
    now-unused tables.

7. Check the install with `php check_install.php` (see New Installation).

8. Log in, open **Card Designer** from the menu, upload your card image, and
    place the fields to match your old configuration.

## Upgrading an existing 3.x installation
Installations created from 3.x before the station callsign column was widened
store at most 10 characters of the station callsign. Source
`upgrade_3_station_width.sql` into the database to allow up to 20, needed
for long special-event calls such as `PI26SANTA/P`. Running it again is
harmless.

## Basic Coniderations
The application is designed to have simple, user-friendly URLs. For example,
putting the base files in a subdirectory `/qsl` resultes in the URL
`https://example.com/qsl` for the main application. All references to
includes, configs, images, etc. are all relative paths so the application
should be installable virtually anywhere.

Cards are sent straight to the browser and are not saved on the server.
Installs upgraded from an earlier version can delete the old `cards/`
directory and `qslmaint.php`.

## Security
Firefly QSL is meant to face the public internet. Some points to know:

* **Use HTTPS.** Redirect plain HTTP to HTTPS in the web server. The login
  cookie is marked Secure, and HSTS is sent, whenever a page is served over
  HTTPS.
* **Password.** A strong password is the only thing protecting the loader.
  Rather than storing the password itself, you can set `$club_password_hash`
  (the comment in `config.php` shows how to make one). After 10 failed logins
  from one address, that address must wait 15 minutes. A login ends after
  2 hours without activity.
* **Rate limits** for logins and card rendering are kept per client address
  in the system temp directory. Behind a reverse proxy every visitor shares
  the proxy's address, so the limits apply to all of them together.
* **Embedding.** Only the public pages may be shown in a frame on another
  site, and only on the sites in `$embed_allowed_sites` (any site by
  default). The login and station pages refuse to be framed.
* **Web server hardening.** The included `.htaccess` files (Apache) block
  `.git` and other hidden files, `lib/`, the SQL, Markdown and ADIF files, and
  the command-line loader, and stop anything but images being served from
  `templates/`. They need `AllowOverride All` (or at least
  `Options`, `AuthConfig` and `FileInfo`). On nginx, add the equivalent to the
  site's `server` block:

  ```nginx
  location ~ /\.(?!well-known/)                                { deny all; }
  location ~ ^/(.*/)?lib/                                      { deny all; }
  location ~ \.(sql|adi|adif|md|scss|map|bak|orig|swp|dist)$  { deny all; }
  location ~ (config\.local|qsladifloader-cli|adif_parser)\.php$ { deny all; }
  location ~ ^/(.*/)?templates/.*\.(?!(jpe?g|png|webp)$)[^/]+$ { deny all; }
  ```
* Don't keep log files in the web directory. Upload them through the loader.

# Using Firefly QSL
For those uploading ADIFs, all the ham needs is the
`$club_callsign` and `$club_password` that was set in
`config.php`. Firefly QSL operates on a semi-trust basis in that
hams are relied upon to use their legitimate call signs as is
expected throughout amateur radio. Setting a strong password is the
only protection against mischef such as loading bogus QSOs or
malicious actors attempting to DoS the database by filling it up
or overworking the system.

The load process uses the following workflow:
1. Navigate to `https://example.com/qsl/load`
2. Enter the callsign of the QSLs. This does not have to match
the club callsigh. For example, a 1X1 or other call can be
loaded. Select the ADIF file, set the location from which the
contacts were made, and upload the ADIF file.
3. Review the ADIF checkload on the next screen. Click Commit
4. A "receipt" page will appear.

The QSL retrieval process is straight forward:
1. A ham navigates to `https://example.com/qsl`
2. Enters their callsign
3. Selects the QSO(s) they want to print on the card or certificate
4. Requests the print
5. QSL card is displayed. Save or print as desired.

# Designing the QSL card
Firefly QSL uses ImageMagick to draw text on top of your QSL card image.
The card is set up in the web interface: log in with the club callsign and
password, then choose **Card Designer** from the menu.

## Example cards
The `examples/` directory has a sample card design for the fictional
station Q1ABC (Questionable ARC) that you can use to test an installation
or learn the designer before your own artwork is ready:

| File | Use |
|------|-----|
| `q1abc-single-template.jpg` | Blank single-QSO card: upload this on the **Single-QSO card** tab |
| `q1abc-multi-template.jpg` | Blank multi-QSO card with four QSO rows: upload this on the **Multi-QSO card** tab |
| `q1abc-single-example.jpg` | What the single-QSO card looks like filled in |
| `q1abc-multi-example.jpg` | What the multi-QSO card looks like filled in |

Upload a template, drag the fields onto the blank spaces (use the
`-example` image as a guide), then click **Preview card** to compare. Both
cards are 1800 × 1200 pixels (6 × 4 inches at 300 DPI), which is a good
size for your own artwork too.

## Using the designer

1. Upload the card image (JPEG, PNG or WebP). Use the full-resolution
   artwork you want people to print; the server's upload size limit is
   shown on the page and comes from PHP's `upload_max_filesize` and
   `post_max_size` settings.
2. Drag fields from the **Fields** list onto the card: the worked callsign,
   date, time, frequency or band, mode, RST, operator, station, QTH,
   comment, or a "full QSO line" that prints everything in one line.
3. Drag each field into place. Select a field to set its font, size, color,
   alignment, and an optional label printed before the value (for example
   `RST: `). Arrow keys nudge the selected field.
4. Click **Preview card** to see the card with sample QSOs, then
   **Save layout**.

The text you drag around in the designer is drawn by the server with the
same fonts and code used for the real cards, so what you see is what
prints. The font list is every font ImageMagick has installed on the
server (`check_install.php` lists them too).

There are two cards:

* **Single-QSO card** is used when someone prints one QSO. It must be set
  up before anyone can print cards.
* **Multi-QSO card** is optional. When it is set up, people can put several
  QSOs on one certificate. Set **Max QSOs** and **Row spacing**, then place
  the first QSO's fields; faded copies show where the other rows will print.
  **Copy single-QSO design** starts from the single card. Without a
  multi-QSO card, each card holds one QSO.

If you replace the image with one of a different size, the existing layout
is scaled to match.

# Embedding Firefly QSL in another Site
The public pages (search, QSO list and card) can be embedded in another
site, such as a club website or a QRZ.com page, with an `<iframe>`:

```html
<iframe src="https://example.com/qsl/"
  sandbox="allow-forms allow-scripts allow-same-origin allow-downloads allow-modals"
  width="1000" height="700" style="border: 0;"
  title="Get your QSL card"></iframe>
```

If you use the `sandbox` attribute it must include all of those values:
`allow-forms` for the search, `allow-scripts` and `allow-modals` for the
QSO selection checks, `allow-same-origin` for the theme choice, and
`allow-downloads` for the card download. `sandbox="allow-downloads"` on its
own blocks the search. Leaving `sandbox` off entirely also works.

`$embed_allowed_sites` in `config.php` sets which sites may embed the
public pages. The default, `"*"`, allows any site. To allow only some, list
them, for example `"https://www.qrz.com https://example.org"`. The pages
for the station (login, loader, Card Designer, ADIF export) can never be
shown in a frame on another site, and the station's menu is hidden when the
public pages are framed. Load logs and design the card by opening Firefly
QSL directly.

# Contributing and Support
All code contributions will be considered if you send me a pull request
on GitHub. However I have certain design and simplicity goals for
this system and may not accept pulls that I deem to be too
complex or contravenes one of my design goals.

I'll do my best to answer questions or fix bug as you find them but
this is a part-part-part time project for me. I will help as I can
with installation-related questions insofar as they deal with unclear
directions or bugs on particular platforms but I will not help with
general installation and configuration of a webserver, PHP, MySQL, etc.
