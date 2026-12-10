# IlmiyJurnal — Buxoro davlat universiteti ilmiy jurnallar platformasi

Ilmiy jurnallarni onlayn yuritish uchun yengil platforma: maqola qabul qilish, ikki tomonlama yashirin taqriz,
tahririyat qarorlari, to'lovlar, nashr va ochiq arxiv. Uch tilli (o'zbek, rus, ingliz).

**Texnologiya:** sof PHP 8.1+ (framework yo'q), SQLite yoki MySQL. Composer, Node.js va terminal shart emas —
istalgan oddiy (shu jumladan bepul) PHP hostingda ishlaydi.

## Imkoniyatlar

| Bo'lim | Nima qiladi |
|---|---|
| **Ochiq sayt** | Bosh sahifa, jurnallar, jurnal sahifasi (haqida, talablar, tahrir hay'ati), sonlar arxivi, maqola sahifasi, PDF, qidiruv, xizmatlar, statik sahifalar |
| **Muallif** | Ro'yxatdan o'tish, maqola yuborish (bir nechta muallif, fayl), holatni kuzatish, tahrirlangan variant yuborish, to'lov cheki yuklash, xizmat buyurtma qilish, bildirishnomalar |
| **Taqrizchi** | Tayinlangan maqolalar, yashirin taqriz formasi (tavsiya, muallif va muharrir uchun izohlar, fayl), rad etish |
| **Muharrir** | O'z jurnallari maqolalari, taqrizchi tayinlash, qaror (taqrizga, tuzatishga, qabul, rad), sonni tanlab nashr etish (sahifalar, DOI, yakuniy PDF) |
| **Admin** | Jurnallar, sonlar, foydalanuvchilar va rollar, to'lovlarni tasdiqlash, buyurtmalar, xizmatlar, sahifalar, sayt sozlamalari |
| **SEO** | Har sahifada `meta description`, Open Graph, `hreflang`, `canonical`; maqolalarda Google Scholar (`citation_*`) teglari; `sitemap.xml`, `robots.txt` |
| **Xavfsizlik** | CSRF himoyasi, parollar `password_hash`, tayyorlangan SQL so'rovlar, fayllar veb-papkadan tashqarida, fayl turini tekshirish, rollar bo'yicha huquqlar |

### Maqola yo'li

```
Yangi ──▶ Taqrizda ──▶ Qabul qilindi ──▶ (to'lov tasdiqlanadi) ──▶ Chop etildi
  │  ▲         │  │
  │  └ Tuzatish ◀┘  └──▶ Rad etildi
  └─────────────────────▶ Rad etildi
```

## Tez boshlash (kompyuterda)

```bash
php -S 127.0.0.1:8080 index.php
```

Brauzerda `http://127.0.0.1:8080` ni oching — o'rnatuvchi chiqadi. SQLite'ni tanlang, administrator
ma'lumotlarini kiriting va **O'rnatish** tugmasini bosing.

## Bir bosishda internetga chiqarish (Render, bepul)

[![Deploy to Render](https://render.com/images/deploy-to-render-button.svg)](https://render.com/deploy?repo=https://github.com/sadullakhaitov/IlmiyJurnal/tree/claude/project-thread-gbtpw6)

1. Tugmani bosing va Render'ga GitHub hisobingiz bilan kiring.
2. `ADMIN_EMAIL` va `ADMIN_PASSWORD` (kamida 8 belgi) qiymatlarini kiriting va **Apply / Deploy** ni bosing.
3. 3–5 daqiqadan so'ng `https://ilmiyjurnal-xxxx.onrender.com` ko'rinishidagi manzil tayyor bo'ladi. Uni boshqalarga yuborish mumkin.

Sayt namuna jurnallar bilan avtomatik o'rnatiladi. Bepul tarif cheklovlari: 15 daqiqa ishlatilmasa sayt «uxlaydi»
(keyingi ochilish ~1 daqiqa), disk doimiy emas — qayta ishga tushganda kiritilgan ma'lumotlar o'chadi.
Ko'rsatish (demo) uchun mos; doimiy ishlatish uchun pullik tarif yoki [docs/DEPLOY.md](docs/DEPLOY.md) dagi hostinglardan foydalaning.

Xuddi shu `Dockerfile` istalgan Docker platformasida ishlaydi:

```bash
docker build -t ilmiyjurnal .
docker run -p 8080:8080 -e ADMIN_EMAIL=admin@buxdu.uz -e ADMIN_PASSWORD=parol123 ilmiyjurnal
```

## Brauzerda sinab ko'rish (GitHub Codespaces)

Kompyuterga hech narsa o'rnatmasdan, to'liq ishlaydigan saytni ochish mumkin:

1. GitHub'da repozitoriyani oching va kerakli branchni tanlang.
2. Yashil **Code** tugmasi → **Codespaces** yorlig'i → **Create codespace on ...** ni bosing.
3. 1–2 daqiqa kuting. Sayt yangi brauzer oynasida o'zi ochiladi. Ochilmasa, pastdagi **Ports** yorlig'ida
   8080 qatoridagi globus belgisini bosing.
4. Birinchi ochilishda o'rnatuvchi chiqadi: **SQLite** ni tanlang, administrator email va parolini kiriting,
   «Namuna jurnallar» belgisini qoldiring va **O'rnatish** ni bosing.

Codespace'ni ishlatib bo'lgach, github.com/codespaces sahifasida uni to'xtating (bepul limit: oyiga ~60 soat).
Sayt manzili sizning GitHub hisobingizga bog'langan: boshqalar uni ochishi uchun Ports yorlig'ida 8080 portini
**Public** qilish kerak.

## Serverga joylash

Batafsil qo'llanma: [docs/DEPLOY.md](docs/DEPLOY.md). Qisqasi:

1. Barcha fayllarni hostingning `htdocs` / `public_html` papkasiga yuklang.
2. Saytni oching — o'rnatuvchi ishga tushadi.
3. Admin panelda **Sozlamalar** bo'limida manzil, telefon, email va **to'lov rekvizitlari**ni kiriting.

## Papkalar tuzilmasi

```
index.php            yagona kirish nuqtasi
app/
  bootstrap.php      ishga tushirish
  routes.php         barcha manzillar
  controllers/       mantiq (Public, Auth, Submission, Editor, Review, Payment, Admin, Install)
  views/             HTML shablonlar
  lang/              uz.php, ru.php, en.php — tarjimalar
  schema.php         baza sxemasi va boshlang'ich ma'lumotlar
assets/              CSS, JS, rasmlar (assets/uploads — muqovalar)
config/config.php    o'rnatuvchi yaratadi (gitga kirmaydi)
storage/             baza, maqola fayllari, loglar (brauzerdan yopiq)
tests/e2e_smoke.py   to'liq jarayon testi
```

## Test

Toza o'rnatilgan saytda:

```bash
python3 tests/e2e_smoke.py http://127.0.0.1:8080 admin@email.uz parol
```

Test 101 ta tekshiruvni bajaradi: ochiq sahifalar (3 tilda), ro'yxatdan o'tish, maqola yuborish, taqriz,
qaror, to'lov, nashr, Google Scholar teglari, qidiruv, huquqlar, yashirin taqriz, HTML tozalash va login cheklovi.

## Tarjima qo'shish yoki matnni o'zgartirish

Barcha interfeys matnlari `app/lang/*.php` fayllarida. Jurnal, sahifa va xizmat matnlari admin paneldan
uch tilda kiritiladi.

## Keyingi qadamlar

[docs/ROADMAP.md](docs/ROADMAP.md) ga qarang: Click/Payme integratsiyasi, parolni email orqali tiklash,
Crossref DOI eksporti, OAI-PMH va boshqalar.
