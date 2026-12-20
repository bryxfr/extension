# SEO Urls (bryxfr/seourls)

Readable addresses for phpBB: `/f3-forum-name`, `/f3p25-forum-name`, `/t12-topic-title`, `/t12p20-topic-title`, `/p45`, `/u5`, `/g7-group-name`, and words for other pages (`/memberlist`, `/staff`, `/contact`, `/viewonline`, `/search`, `/login`, `/register`, `/terms`, `/privacy`, `/profile`, `/privmsg`, `/post`, `/report`, `/modcp`).

## Requirements

- phpBB 3.3.19 or later (3.3.x), PHP 7.2 or later.
- Apache with `mod_rewrite` and phpBB's `.htaccess` (with `RewriteEngine on`) at the board root. Other web servers: translate `contrib/htaccess.txt` by hand.

## Installation

1. Copy the extension to `ext/bryxfr/seourls/`.
2. ACP › Customise › Manage extensions: enable **SEO Urls**.

Enabling writes the rules of `contrib/htaccess.txt` in the board `.htaccess`, right after `RewriteEngine on`, between `# BEGIN bryxfr/seourls` and `# END bryxfr/seourls`. The file is changed under a lock, copied first to `.htaccess.bryxfr-seourls.bak`, then read again; other rules are kept. When the file cannot be written, readable links stay off and a critical log entry says so: paste the lines of `contrib/htaccess.txt` by hand, then enable the extension again (rules pasted by hand are recognised).

## Behaviour

- The number is what counts; the title is only for reading. A forum name or topic title is written only for readers allowed to see it (`f_list`, `f_read`, `m_approve` for an unapproved topic); hidden groups never give their name.
- Former phpBB addresses of public pages, wrong titles, upper case and trailing slashes are redirected with a 301 to the expected address (never for forms or AJAX requests).
- A link to a post leads to the page of its topic with its anchor (`#p45`); "show this post" of an ignored member keeps `/p45`.
- Session ids, sort and search parameters are kept as query parameters, including those phpBB appends to a link (print view, bookmark, private message folders).
- Attachments keep phpBB's `download/file.php` address.

## Disable and delete data

Disabling or deleting the data turns the rules into 301 redirections to the phpBB addresses (between `# BEGIN bryxfr/seourls readable addresses redirected` and its END marker), so addresses already shared or indexed keep working. Deleting the data also removes the `bryxfr_seourls_rules` config key. The `.bak` copy of the `.htaccess` file is left for the administrator.

## Notes

- No phpBB core file is changed.
- No remote version check.
