# SEO Urls (bryxfr/seourls)

Readable addresses: `/f3-forum-name`, `/t12-topic-title`, `/t12p20-topic-title`, `/p45`, `/u5`, `/g7-group-name`, and words for other pages (`/memberlist`, `/staff`, `/contact`, `/viewonline`, `/search`, `/login`, `/register`, `/terms`, `/privacy`, `/profile`, `/privmsg`, `/post`, `/report`, `/modcp`).

## Requirements

- phpBB 3.3.19 or later (3.3.x), PHP 7.2 or later. Checked on phpBB 3.3.20 with PHP 8.1 (o2switch default).
- Apache with `mod_rewrite` and phpBB's `.htaccess` (with `RewriteEngine on`) at the board root. Other web servers: translate `contrib/htaccess.txt` by hand.

## Installation

1. Copy the extension to `ext/bryxfr/seourls/`.
2. ACP › Customise › Manage extensions: enable **SEO Urls**.

Enabling writes the rules of `contrib/htaccess.txt` in the board `.htaccess`, right after `RewriteEngine on`, between `# BEGIN bryxfr/seourls` and `# END bryxfr/seourls`. The file is changed under a lock, copied first to `.htaccess.bryxfr-seourls.bak`, then read again; other rules are kept. When the file cannot be written, readable links stay off and a critical log entry says so: paste the lines of `contrib/htaccess.txt` by hand, then enable the extension again.

A hosting setup that routes readable addresses itself can answer the `bryxfr.seourls.htaccess` event with `write = false`.

## Behaviour

- The number is what counts; the title is only for reading. A forum name or topic title is written only for readers allowed to see it (`f_list`, `f_read`, `m_approve` for an unapproved topic); hidden groups never give their name.
- A link to a post keeps its anchor (`#p45`); "show this post" of an ignored member keeps `/p45`.
- Session ids, pagination, sort and search parameters are kept as query parameters.
- Attachments keep phpBB's `download/file.php` address.

## Disable and delete data

Disabling or deleting the data turns the rules into 301 redirections to the phpBB addresses (between `# BEGIN bryxfr/seourls readable addresses redirected` and its END marker), so addresses already shared or indexed keep working. The `.bak` copy of the `.htaccess` file is left for the administrator.

## Notes

- No remote version check.
