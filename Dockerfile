# IlmiyJurnal — Docker obrazi (Render, Koyeb, VPS va boshqalar uchun).
# PHP 8.3 + Apache, SQLite. Birinchi ishga tushishda sayt avtomatik o'rnatiladi (docker/entrypoint.sh).
FROM php:8.3-apache

RUN a2enmod rewrite headers expires deflate \
    && sed -ri 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf \
    && printf 'upload_max_filesize=20M\npost_max_size=25M\nmemory_limit=256M\nexpose_php=Off\n' > /usr/local/etc/php/conf.d/ilmiyjurnal.ini

WORKDIR /var/www/html
COPY . /var/www/html
RUN rm -rf .git .devcontainer tests \
    && chown -R www-data:www-data config storage assets/uploads \
    && chmod +x docker/entrypoint.sh

ENV PORT=8080
EXPOSE 8080
ENTRYPOINT ["/var/www/html/docker/entrypoint.sh"]
CMD ["apache2-foreground"]
