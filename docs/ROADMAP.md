# Rivojlantirish rejasi

## Birinchi versiyada (MVP) tayyor

- [x] Ko'p jurnal, sonlar, arxiv, maqola sahifalari, PDF, qidiruv
- [x] Ro'yxatdan o'tish, rollar: muallif, taqrizchi, muharrir (jurnal bo'yicha), admin
- [x] Maqola yuborish → taqriz → qaror → tuzatish → qabul → to'lov → nashr
- [x] Ikki tomonlama yashirin taqriz, tarix (timeline), bildirishnomalar
- [x] To'lov: bank rekvizitlari + chek yuklash + admin tasdig'i
- [x] Xizmatlar (DOI, plagiat, tahrir, tarjima, sahifalash) va buyurtmalar
- [x] Admin panel, uch tilli interfeys va kontent
- [x] SEO: Google Scholar teglari, sitemap, hreflang, Open Graph
- [x] Veb-o'rnatuvchi (terminalsiz), SQLite/MySQL

## Keyingi bosqich

1. **Click va Payme integratsiyasi** — merchant shartnomasi va kalitlari olingandan keyin. Kerak bo'ladi:
   Click uchun `prepare/complete` callback, Payme uchun Merchant API (JSON-RPC) va `payments` jadvaliga
   tranzaksiya ID ustuni. Hozirgi chek yuklash usuli zaxira sifatida qoladi.
2. **Parolni email orqali tiklash** — SMTP sozlamalari bilan (bepul hostinglarda `mail()` ko'pincha cheklangan).
   Hozircha administrator foydalanuvchiga yangi parol o'rnatadi.
3. **Crossref XML eksporti** — chop etilgan son uchun DOI depozit faylini avtomatik yaratish.
4. **OAI-PMH** — Google Scholar, BASE, CyberLeninka kabi bazalarga avtomatik indekslash uchun.
5. **Maqola statistikasi** — oylik ko'rishlar va yuklab olishlar grafigi.
6. **Antiplagiat API** bilan integratsiya.
7. **Taqrizchilarga eslatma** — muddat yaqinlashganda avtomatik xabar (cron).
8. **Mobil ilova / PWA** — o'qish uchun.
