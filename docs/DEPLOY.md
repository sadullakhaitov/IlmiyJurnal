# Bepul hostingga joylash

Platforma oddiy PHP hostingda ishlaydi: PHP 8.1+, `pdo_sqlite` yoki `pdo_mysql`, `mbstring` va Apache
(`.htaccess` bilan) kerak.

## 0-variant: Render (bir bosishda, ko'rsatish uchun)

[Deploy to Render](https://render.com/deploy?repo=https://github.com/sadullakhaitov/IlmiyJurnal/tree/claude/project-thread-gbtpw6) havolasini oching, GitHub bilan kiring, `ADMIN_EMAIL` va `ADMIN_PASSWORD` ni kiriting.
Sayt Docker orqali (PHP 8.3 + Apache + SQLite) yig'iladi va avtomatik o'rnatiladi. Bepul tarifda disk doimiy emas,
shuning uchun bu variant demo uchun. Batafsil: README dagi «Bir bosishda internetga chiqarish» bo'limi.

## 1-variant: InfinityFree (bepul, reklamasiz)

1. https://www.infinityfree.com da ro'yxatdan o'ting va hisob (account) yarating. Bepul subdomen
   (masalan, `ilmiyjurnal.rf.gd`) yoki o'z domeningizni tanlang.
2. **Control Panel → PHP Version** bo'limida PHP 8.1 yoki undan yuqorisini tanlang.
3. **Online File Manager** yoki FTP (FileZilla) orqali loyihaning **barcha fayllarini** `htdocs` papkasiga yuklang.
   Yashirin `.htaccess` fayllari ham yuklanganiga ishonch hosil qiling.
4. Saytni oching. O'rnatuvchi talablar ro'yxatini ko'rsatadi:
   - `PDO SQLite` ✔ bo'lsa, **SQLite** ni tanlang (eng oson yo'l).
   - Aks holda panelda **MySQL Databases** bo'limida baza yarating va o'rnatuvchida **MySQL** ni tanlab,
     panel bergan server, baza nomi, foydalanuvchi va parolni kiriting.
5. Administrator ma'lumotlarini kiriting va **O'rnatish** tugmasini bosing.
6. Admin panel → **Sozlamalar**: kontaktlar va to'lov rekvizitlarini kiriting.
7. Admin panel → **Jurnallar**: namuna jurnallarni o'zingiznikiga almashtiring (ISSN, tavsif, tahrir hay'ati, muqova).

> Bepul hostinglarda odatda cheklovlar bo'ladi: yuklanadigan fayl hajmi, kunlik so'rovlar soni va
> `mail()` funksiyasi. Yuklash chegarasi past bo'lsa, `config/config.php` dagi `upload_max_mb` qiymatini
> hosting ruxsat bergan chegaraga tushiring. Email bildirishnomalar ishlamasa, ular baribir sayt ichida
> (qo'ng'iroqcha belgisi) ko'rinadi.

## 2-variant: universitet serveri yoki VPS

Apache + PHP 8.1+ bo'lsa — fayllarni veb-papkaga ko'chiring va saytni oching. Nginx uchun namuna:

```nginx
server {
    listen 80;
    server_name journals.buxdu.uz;
    root /var/www/ilmiyjurnal;
    index index.php;
    client_max_body_size 50m;

    location ~ ^/(app|config|storage|docs|tests|tools|docker)/ { deny all; }
    location ~ /\. { deny all; }
    location ^~ /assets/uploads/ { location ~ \.php$ { deny all; } }

    location / { try_files $uri /index.php?$query_string; }
    location ~ \.php$ {
        try_files $uri =404;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }
}
```

`config/`, `storage/` va `assets/uploads/` papkalariga veb-server yozish huquqi kerak:

```bash
chown -R www-data:www-data config storage assets/uploads
```

## Sayt pastki papkada bo'lsa

Masalan, `https://buxdu.uz/jurnal/`. Platforma bazaviy manzilni avtomatik aniqlaydi. Agar havolalar
noto'g'ri bo'lsa, `.htaccess` dagi `RewriteBase /jurnal/` qatorini oching.

## HTTPS va to'liq manzil

HTTPS yoqilgandan keyin `config/config.php` dagi `'url'` qiymatiga saytning to'liq manzilini yozish
tavsiya etiladi (masalan, `'url' => 'https://journals.buxdu.uz'`). Bu sitemap va Google Scholar
havolalari uchun ishlatiladi.

## Zaxira nusxa (backup)

Muntazam ravishda quyidagilarni nusxalang:

- `storage/db/ilmiyjurnal.sqlite` (yoki MySQL dump);
- `storage/uploads/` — maqola fayllari va cheklar;
- `assets/uploads/` — muqovalar;
- `config/config.php`.

## Xatoliklarni ko'rish

Xatolar `storage/logs/php-error.log` fayliga yoziladi. Vaqtincha batafsil xatolarni ekranda ko'rish
uchun `config/config.php` da `'debug' => true` qiling. Ishlab turgan saytda buni `false` holatiga qaytarishni
unutmang.
