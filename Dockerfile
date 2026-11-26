# CBT System — production image (used by Railway or any Docker host)
FROM php:8.3-apache

RUN docker-php-ext-install pdo_mysql \
 && a2enmod headers \
 && { \
      echo 'ServerTokens Prod'; \
      echo 'ServerSignature Off'; \
      echo '<DirectoryMatch "^/var/www/html/(sql|docker|docs)(/|$)">'; \
      echo '  Require all denied'; \
      echo '</DirectoryMatch>'; \
      echo '<FilesMatch "^(Dockerfile|README\.md|\.dockerignore)$">'; \
      echo '  Require all denied'; \
      echo '</FilesMatch>'; \
    } > /etc/apache2/conf-enabled/cbt.conf \
 && { \
      echo 'upload_max_filesize = 4M'; \
      echo 'post_max_size = 8M'; \
      echo 'expose_php = Off'; \
      echo 'display_errors = Off'; \
      echo 'log_errors = On'; \
    } > /usr/local/etc/php/conf.d/cbt.ini

WORKDIR /var/www/html
COPY . /var/www/html/
RUN chown -R www-data:www-data /var/www/html \
 && chmod +x /var/www/html/docker/entrypoint.sh

ENV PORT=8080
EXPOSE 8080
CMD ["/var/www/html/docker/entrypoint.sh"]
