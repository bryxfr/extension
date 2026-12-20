# Changelog

## 1.0.0

- Readable addresses, English words: `/f3-forum-name`, `/f3p25-forum-name`, `/t12-topic-title`, `/t12p20-topic-title`, `/p45`, `/u5`, `/g7-group-name`, and fixed words for other pages (`/memberlist`, `/staff`, `/contact`, `/viewonline`, `/search`, `/login`, `/register`, `/terms`, `/privacy`, `/profile`, `/privmsg`, `/post`, `/report`, `/modcp`).
- Links written by phpBB (`append_sid()`, pagination, jump box, member list sort links, usernames) use the readable addresses; session ids, sort and search parameters stay as query parameters. Parameters that phpBB appends to a link after `append_sid()` (print view, bookmark, watch, poll results, private message folders) are kept as a query string.
- phpBB addresses of public pages, wrong or old titles, upper case and trailing slashes are redirected with a 301 to the expected address, after phpBB's permission checks; never for a form submission or an AJAX request. The canonical link uses the readable address.
- Titles only for readers allowed to see them: forum names need `f_list`, topic titles `f_read` (and `m_approve` for an unapproved or soft deleted topic); hidden groups never give their name; a shadow topic never gives the title of the moved topic.
- A link to a post shown on the current topic page leads to that page with phpBB's `#p45` anchor; other post links use `/p45`, redirected to the page of the topic; "show this post" of an ignored member keeps `/p45?view=show`.
- Attachments keep phpBB's `download/file.php` address; the attachment upload address of the posting and private message pages is made absolute.
- Enabling writes the rules of `contrib/htaccess.txt` in the board `.htaccess`, right after `RewriteEngine on`, between `# BEGIN bryxfr/seourls` and `# END bryxfr/seourls`: under an exclusive lock, with a copy in `.htaccess.bryxfr-seourls.bak`, checked by reading the file again (put back as it was otherwise). Rules pasted by hand are recognised and never doubled.
- Disabling or deleting the data turns the rules into 301 redirections to the phpBB addresses (`seourls=0` parameter, no redirection loop with cached 301s), between `# BEGIN/END bryxfr/seourls readable addresses redirected`, board in a sub-folder included.
- A failed `.htaccess` write is recorded in the critical log (`LOG_BRYXFR_SEOURLS_HTACCESS_ADD_FAILED`, `LOG_BRYXFR_SEOURLS_HTACCESS_KEEP_FAILED`).
- No phpBB core file changed, no remote version check.
