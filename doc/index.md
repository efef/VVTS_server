# Main

This is the documentation pertaining to the _VVTS (VPN Vulnerability Testing Suite)_ server component. If you're looking for the VVTS documentation itself, [click here](https://github.com/MidnightBlueLabs/VVTS/doc).

## Preparation

In order to get the VVTS server component up and running, the following components are expected to be available on your system:
* `php` (`sudo apt install php`)
* `php-sqlite3` (`sudo apt install php-sqlite3`)

The server component is simplistic in nature and should work with any webserver that supports php. In order to warrant sound functionality, make sure that:
* The domain name used for this component resolves to a single IP address.
* The IP address hosting this component is not shared with the VPN endpoint used for validating the VPN client through VVTS.

### Token database location

Tokens are stored in an SQLite database. Set the `VVTS_DB_PATH` environment variable to choose where (for Apache: `SetEnv VVTS_DB_PATH /var/lib/vvts/tokens.sqlite`, with that directory writable only by the web server user, and outside the document root). Without it, the database is kept in a private directory `vvts-<uid>` in the system temp directory, which is created with mode `0700`; requests fail with an error (logged to the web server error log) if that directory is a symlink, is owned by another user or is accessible to others.

## enable Apache config on port 8843

#cat /etc/apache2/sites-available# cat vvts-8443.conf 
<IfModule mod_ssl.c>
<VirtualHost *:8443>
    ServerName vvts.surfcloud.nl
    DocumentRoot /var/www/html

    ErrorLog ${APACHE_LOG_DIR}/error.log
    CustomLog ${APACHE_LOG_DIR}/access.log combined

    SSLEngine on
    SSLCertificateFile /etc/letsencrypt/live/vvts.surfcloud.nl/fullchain.pem
    SSLCertificateKeyFile /etc/letsencrypt/live/vvts.surfcloud.nl/privkey.pem
    Include /etc/letsencrypt/options-ssl-apache.conf
    <Directory /var/www/html>
        Require all granted
    </Directory>
    <DirectoryMatch "/\.git">
        Require all denied
    </DirectoryMatch>
</VirtualHost>
</IfModule>
