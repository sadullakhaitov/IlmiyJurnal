<?php
declare(strict_types=1);

/**
 * Ma'lumotlar bazasi sxemasi. SQLite va MySQL uchun bir xil.
 * Sanalar 'Y-m-d H:i:s' satri sifatida saqlanadi (ikkala bazada bir xil ishlashi uchun).
 */
function schema_tables(): array
{
    $ml = fn(string $f, string $type = 'TEXT') => "{$f}_uz $type, {$f}_ru $type, {$f}_en $type";

    return [
        'settings' => 'name VARCHAR(100) NOT NULL PRIMARY KEY, value TEXT',

        'users' => '{ID},
            name VARCHAR(191) NOT NULL,
            email VARCHAR(191) NOT NULL,
            password VARCHAR(255) NOT NULL,
            phone VARCHAR(50),
            affiliation VARCHAR(255),
            degree VARCHAR(255),
            orcid VARCHAR(50),
            is_admin INTEGER NOT NULL DEFAULT 0,
            is_editor INTEGER NOT NULL DEFAULT 0,
            is_reviewer INTEGER NOT NULL DEFAULT 0,
            active INTEGER NOT NULL DEFAULT 1,
            created_at VARCHAR(19)',

        'journals' => '{ID},
            slug VARCHAR(100) NOT NULL,
            ' . $ml('title', 'VARCHAR(255)') . ',
            ' . $ml('description') . ',
            ' . $ml('guidelines') . ',
            ' . $ml('board') . ',
            issn_print VARCHAR(20),
            issn_online VARCHAR(20),
            frequency VARCHAR(100),
            languages VARCHAR(100),
            founded VARCHAR(10),
            indexing TEXT,
            cover VARCHAR(255),
            fee DECIMAL(12,2) NOT NULL DEFAULT 0,
            active INTEGER NOT NULL DEFAULT 1,
            sort INTEGER NOT NULL DEFAULT 0,
            created_at VARCHAR(19)',

        'journal_editors' => 'journal_id INTEGER NOT NULL, user_id INTEGER NOT NULL, PRIMARY KEY (journal_id, user_id)',

        'issues' => '{ID},
            journal_id INTEGER NOT NULL,
            volume INTEGER NOT NULL DEFAULT 1,
            number INTEGER NOT NULL DEFAULT 1,
            year INTEGER NOT NULL,
            title VARCHAR(255),
            cover VARCHAR(255),
            pdf VARCHAR(255),
            published INTEGER NOT NULL DEFAULT 0,
            published_at VARCHAR(19),
            created_at VARCHAR(19)',

        'submissions' => '{ID},
            journal_id INTEGER NOT NULL,
            user_id INTEGER NOT NULL,
            title TEXT NOT NULL,
            title_en TEXT,
            abstract TEXT,
            abstract_en TEXT,
            keywords VARCHAR(500),
            keywords_en VARCHAR(500),
            language VARCHAR(5),
            authors TEXT,
            cover_letter TEXT,
            status VARCHAR(30) NOT NULL DEFAULT \'submitted\',
            fee DECIMAL(12,2) NOT NULL DEFAULT 0,
            issue_id INTEGER,
            pages VARCHAR(30),
            doi VARCHAR(191),
            final_file VARCHAR(255),
            views INTEGER NOT NULL DEFAULT 0,
            downloads INTEGER NOT NULL DEFAULT 0,
            published_at VARCHAR(19),
            created_at VARCHAR(19),
            updated_at VARCHAR(19)',

        'submission_files' => '{ID},
            submission_id INTEGER NOT NULL,
            user_id INTEGER,
            kind VARCHAR(30) NOT NULL,
            original_name VARCHAR(255),
            stored_name VARCHAR(255) NOT NULL,
            size INTEGER NOT NULL DEFAULT 0,
            created_at VARCHAR(19)',

        'submission_events' => '{ID},
            submission_id INTEGER NOT NULL,
            user_id INTEGER,
            action VARCHAR(60) NOT NULL,
            note TEXT,
            created_at VARCHAR(19)',

        'reviews' => '{ID},
            submission_id INTEGER NOT NULL,
            reviewer_id INTEGER NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT \'pending\',
            recommendation VARCHAR(20),
            comments_author TEXT,
            comments_editor TEXT,
            file VARCHAR(255),
            due_date VARCHAR(10),
            created_at VARCHAR(19),
            completed_at VARCHAR(19)',

        'services' => '{ID},
            slug VARCHAR(100) NOT NULL,
            ' . $ml('name', 'VARCHAR(255)') . ',
            ' . $ml('description') . ',
            price DECIMAL(12,2) NOT NULL DEFAULT 0,
            icon VARCHAR(50),
            active INTEGER NOT NULL DEFAULT 1,
            sort INTEGER NOT NULL DEFAULT 0',

        'orders' => '{ID},
            user_id INTEGER NOT NULL,
            service_id INTEGER NOT NULL,
            submission_id INTEGER,
            details TEXT,
            file VARCHAR(255),
            result_file VARCHAR(255),
            admin_note TEXT,
            price DECIMAL(12,2) NOT NULL DEFAULT 0,
            status VARCHAR(20) NOT NULL DEFAULT \'new\',
            created_at VARCHAR(19),
            updated_at VARCHAR(19)',

        'payments' => '{ID},
            user_id INTEGER NOT NULL,
            submission_id INTEGER,
            order_id INTEGER,
            amount DECIMAL(12,2) NOT NULL DEFAULT 0,
            method VARCHAR(20),
            status VARCHAR(20) NOT NULL DEFAULT \'awaiting\',
            receipt VARCHAR(255),
            note TEXT,
            created_at VARCHAR(19),
            paid_at VARCHAR(19)',

        'pages' => '{ID},
            slug VARCHAR(100) NOT NULL,
            ' . $ml('title', 'VARCHAR(255)') . ',
            ' . $ml('body') . ',
            in_menu INTEGER NOT NULL DEFAULT 0,
            in_footer INTEGER NOT NULL DEFAULT 1,
            sort INTEGER NOT NULL DEFAULT 0,
            updated_at VARCHAR(19)',

        'login_attempts' => '{ID},
            ip VARCHAR(45) NOT NULL,
            email VARCHAR(191) NOT NULL,
            created_at VARCHAR(19) NOT NULL',

        'notifications' => '{ID},
            user_id INTEGER NOT NULL,
            message TEXT NOT NULL,
            link VARCHAR(255),
            is_read INTEGER NOT NULL DEFAULT 0,
            created_at VARCHAR(19)',
    ];
}

function schema_indexes(): array
{
    return [
        'CREATE UNIQUE INDEX ux_users_email ON users (email)',
        'CREATE UNIQUE INDEX ux_journals_slug ON journals (slug)',
        'CREATE UNIQUE INDEX ux_services_slug ON services (slug)',
        'CREATE UNIQUE INDEX ux_pages_slug ON pages (slug)',
        'CREATE INDEX ix_issues_journal ON issues (journal_id, published)',
        'CREATE INDEX ix_sub_journal ON submissions (journal_id, status)',
        'CREATE INDEX ix_sub_user ON submissions (user_id)',
        'CREATE INDEX ix_sub_issue ON submissions (issue_id)',
        'CREATE INDEX ix_files_sub ON submission_files (submission_id)',
        'CREATE INDEX ix_events_sub ON submission_events (submission_id)',
        'CREATE INDEX ix_reviews_sub ON reviews (submission_id)',
        'CREATE INDEX ix_reviews_user ON reviews (reviewer_id)',
        'CREATE INDEX ix_orders_user ON orders (user_id)',
        'CREATE INDEX ix_payments_user ON payments (user_id)',
        'CREATE INDEX ix_payments_sub ON payments (submission_id)',
        'CREATE INDEX ix_notif_user ON notifications (user_id, is_read)',
        'CREATE INDEX ix_login_ip ON login_attempts (ip, created_at)',
        'CREATE INDEX ix_login_email ON login_attempts (email, created_at)',
    ];
}

/** Sxema versiyasi: yangi jadval/indeks qo'shilganda oshiriladi, mavjud saytlar avtomatik yangilanadi. */
const SCHEMA_VERSION = 2;

/** O'rnatilgan saytda sxemani yangilaydi (CREATE ... IF NOT EXISTS — xavfsiz, takroriy ishga tushirsa bo'ladi). */
function schema_upgrade(): void
{
    if ((int)setting('schema_version', '1') >= SCHEMA_VERSION) {
        return;
    }
    schema_install();
    save_setting('schema_version', (string)SCHEMA_VERSION);
}

function schema_install(): void
{
    $mysql = DB::driver() === 'mysql';
    $id = $mysql ? 'id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY' : 'id INTEGER PRIMARY KEY AUTOINCREMENT';
    $suffix = $mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';
    foreach (schema_tables() as $table => $cols) {
        DB::pdo()->exec("CREATE TABLE IF NOT EXISTS $table (" . str_replace('{ID}', $id, $cols) . ")$suffix");
    }
    foreach (schema_indexes() as $sql) {
        try {
            DB::pdo()->exec($sql);
        } catch (PDOException) {
            // indeks allaqachon mavjud
        }
    }
}

/** Boshlang'ich ma'lumotlar: sozlamalar, sahifalar, xizmatlar va namuna jurnallar. */
function schema_seed(bool $demo): void
{
    $settings = [
        'site_name_uz' => 'IlmiyJurnal — Buxoro davlat universiteti',
        'site_name_ru' => 'IlmiyJurnal — Бухарский государственный университет',
        'site_name_en' => 'IlmiyJurnal — Bukhara State University',
        'site_tagline_uz' => 'Buxoro davlat universitetining ilmiy jurnallar platformasi',
        'site_tagline_ru' => 'Платформа научных журналов Бухарского государственного университета',
        'site_tagline_en' => 'Scientific journals platform of Bukhara State University',
        'site_description_uz' => "Ilmiy maqolalarni onlayn yuborish, ikki tomonlama yashirin taqriz, ochiq kirish (Open Access) va DOI bilan nashr etish platformasi.",
        'site_description_ru' => 'Платформа для онлайн-подачи научных статей, двойного слепого рецензирования и публикации в открытом доступе с DOI.',
        'site_description_en' => 'Platform for online manuscript submission, double-blind peer review and Open Access publishing with DOI.',
        'contact_address_uz' => "Buxoro sh., Muhammad Iqbol ko'chasi, 11",
        'contact_address_ru' => 'г. Бухара, ул. Мухаммада Икбола, 11',
        'contact_address_en' => '11 Muhammad Iqbol St., Bukhara, Uzbekistan',
        'contact_phone' => '',
        'contact_email' => '',
        'payment_details_uz' => "Qabul qiluvchi: Buxoro davlat universiteti\nH/r: ____________________\nBank: ____________________\nMFO: _____   STIR: _________\nTo'lov maqsadi: Maqola nashri uchun (maqola raqami ko'rsatilsin)",
        'payment_details_ru' => "Получатель: Бухарский государственный университет\nР/с: ____________________\nБанк: ____________________\nМФО: _____   ИНН: _________\nНазначение: За публикацию статьи (укажите номер статьи)",
        'payment_details_en' => "Recipient: Bukhara State University\nAccount: ____________________\nBank: ____________________\nMFO: _____   TIN: _________\nPurpose: Article publication fee (state the submission number)",
        'mail_enabled' => '0',
        'mail_from' => '',
    ];
    foreach ($settings as $k => $v) {
        save_setting($k, $v);
    }

    $pages = [
        ['about', 'Platforma haqida', 'О платформе', 'About the platform', 1,
            "<p>IlmiyJurnal — Buxoro davlat universitetining ilmiy jurnallarini yagona platformada jamlovchi elektron nashriyot tizimi. Platforma maqolalarni onlayn qabul qilish, taqrizdan o'tkazish, nashr etish va arxivlashning to'liq siklini ta'minlaydi.</p><p>Barcha nashrlar ochiq kirish (Open Access) tamoyili asosida bepul o'qish uchun taqdim etiladi.</p>",
            '<p>IlmiyJurnal — электронная издательская система, объединяющая научные журналы Бухарского государственного университета на единой платформе. Платформа обеспечивает полный цикл: онлайн-приём статей, рецензирование, публикацию и архивирование.</p><p>Все публикации доступны бесплатно по принципу открытого доступа (Open Access).</p>',
            '<p>IlmiyJurnal is an electronic publishing system that brings the scientific journals of Bukhara State University together on a single platform. It covers the full cycle: online submission, peer review, publication and archiving.</p><p>All publications are freely available under the Open Access principle.</p>'],
        ['author-guidelines', 'Mualliflar uchun qoidalar', 'Правила для авторов', 'Author guidelines', 1,
            "<h3>Umumiy talablar</h3><ul><li>Maqola o'zbek, rus yoki ingliz tilida, avval nashr etilmagan bo'lishi kerak.</li><li>Hajmi: 5–15 sahifa (A4, Times New Roman, 14 pt, 1,5 interval).</li><li>Annotatsiya (150–250 so'z) va 5–8 ta kalit so'z — maqola tilida va ingliz tilida.</li><li>Adabiyotlar ro'yxati matndagi havolalar tartibida, kamida 10 ta manba.</li><li>Fayl formati: DOC, DOCX yoki PDF.</li></ul><h3>Maqola tuzilmasi</h3><p>Kirish, Adabiyotlar tahlili va metodologiya, Natijalar, Muhokama, Xulosa, Adabiyotlar.</p><h3>Plagiat</h3><p>Barcha maqolalar antiplagiat tizimida tekshiriladi. Originallik darajasi kamida 75% bo'lishi talab etiladi.</p>",
            '<h3>Общие требования</h3><ul><li>Статья на узбекском, русском или английском языке, ранее не опубликованная.</li><li>Объём: 5–15 страниц (A4, Times New Roman, 14 pt, интервал 1,5).</li><li>Аннотация (150–250 слов) и 5–8 ключевых слов — на языке статьи и на английском.</li><li>Список литературы в порядке ссылок в тексте, не менее 10 источников.</li><li>Формат файла: DOC, DOCX или PDF.</li></ul><h3>Структура статьи</h3><p>Введение, Обзор литературы и методология, Результаты, Обсуждение, Заключение, Литература.</p><h3>Плагиат</h3><p>Все статьи проверяются системой антиплагиат. Оригинальность — не менее 75%.</p>',
            '<h3>General requirements</h3><ul><li>Manuscripts in Uzbek, Russian or English that have not been published before.</li><li>Length: 5–15 pages (A4, Times New Roman, 14 pt, 1.5 spacing).</li><li>Abstract (150–250 words) and 5–8 keywords in the article language and in English.</li><li>References in order of citation, at least 10 sources.</li><li>File format: DOC, DOCX or PDF.</li></ul><h3>Structure</h3><p>Introduction, Literature review and methods, Results, Discussion, Conclusion, References.</p><h3>Plagiarism</h3><p>All manuscripts are checked for plagiarism. At least 75% originality is required.</p>'],
        ['ethics', 'Nashr etikasi', 'Публикационная этика', 'Publication ethics', 0,
            "<p>Platformadagi jurnallar COPE (Committee on Publication Ethics) tavsiyalariga amal qiladi. Mualliflar, taqrizchilar va tahririyat a'zolari plagiat, ma'lumotlarni soxtalashtirish va manfaatlar to'qnashuviga yo'l qo'ymasliklari shart.</p><p>Taqriz ikki tomonlama yashirin (double-blind) tarzda o'tkaziladi: muallif taqrizchini, taqrizchi muallifni bilmaydi.</p>",
            '<p>Журналы платформы следуют рекомендациям COPE (Committee on Publication Ethics). Авторы, рецензенты и редакция обязаны не допускать плагиата, фальсификации данных и конфликта интересов.</p><p>Рецензирование двойное слепое: автор не знает рецензента, рецензент не знает автора.</p>',
            '<p>Journals on the platform follow COPE (Committee on Publication Ethics) guidelines. Authors, reviewers and editors must avoid plagiarism, data fabrication and conflicts of interest.</p><p>Peer review is double-blind: authors and reviewers do not know each other.</p>'],
        ['open-access', 'Ochiq kirish siyosati', 'Политика открытого доступа', 'Open access policy', 0,
            "<p>Barcha maqolalar nashr etilgan kundan boshlab bepul va cheklovsiz o'qish, yuklab olish va tarqatish uchun ochiq. Maqolalar Creative Commons Attribution 4.0 (CC BY 4.0) litsenziyasi asosida tarqatiladi.</p>",
            '<p>Все статьи с момента публикации доступны бесплатно и без ограничений для чтения, скачивания и распространения на условиях лицензии Creative Commons Attribution 4.0 (CC BY 4.0).</p>',
            '<p>All articles are freely available to read, download and share from the day of publication under the Creative Commons Attribution 4.0 (CC BY 4.0) license.</p>'],
        ['faq', "Ko'p beriladigan savollar", 'Часто задаваемые вопросы', 'FAQ', 0,
            "<h3>Maqolani qanday yuboraman?</h3><p>Ro'yxatdan o'ting, shaxsiy kabinetda «Maqola yuborish» tugmasini bosing, jurnalni tanlang va formani to'ldiring.</p><h3>Taqriz qancha davom etadi?</h3><p>Odatda 2–4 hafta.</p><h3>Maqola holatini qayerdan bilaman?</h3><p>Shaxsiy kabinetdagi «Mening maqolalarim» bo'limida va bildirishnomalarda.</p>",
            '<h3>Как отправить статью?</h3><p>Зарегистрируйтесь, в личном кабинете нажмите «Отправить статью», выберите журнал и заполните форму.</p><h3>Сколько длится рецензирование?</h3><p>Обычно 2–4 недели.</p><h3>Где узнать статус статьи?</h3><p>В разделе «Мои статьи» личного кабинета и в уведомлениях.</p>',
            '<h3>How do I submit a manuscript?</h3><p>Register, click “Submit a manuscript” in your dashboard, choose a journal and fill in the form.</p><h3>How long does review take?</h3><p>Usually 2–4 weeks.</p><h3>Where can I see my manuscript status?</h3><p>In “My submissions” in your dashboard and in notifications.</p>'],
        ['contacts', 'Aloqa', 'Контакты', 'Contacts', 1,
            "<p>Savollar bo'yicha tahririyatga murojaat qiling. Manzil va telefon raqamlari sahifa pastida keltirilgan.</p>",
            '<p>По всем вопросам обращайтесь в редакцию. Адрес и телефоны указаны внизу страницы.</p>',
            '<p>Please contact the editorial office with any questions. Address and phone numbers are listed at the bottom of the page.</p>'],
    ];
    foreach ($pages as $i => [$slug, $tuz, $tru, $ten, $menu, $buz, $bru, $ben]) {
        DB::insert('pages', [
            'slug' => $slug, 'title_uz' => $tuz, 'title_ru' => $tru, 'title_en' => $ten,
            'body_uz' => $buz, 'body_ru' => $bru, 'body_en' => $ben,
            'in_menu' => $menu, 'in_footer' => 1, 'sort' => $i, 'updated_at' => now(),
        ]);
    }

    $services = [
        ['doi', 'doi', 'DOI berish', 'Присвоение DOI', 'DOI assignment', "Maqolaga Crossref orqali xalqaro DOI identifikatori berish.", 'Присвоение статье международного идентификатора DOI через Crossref.', 'Registration of an international DOI via Crossref.', 50000],
        ['plagiarism', 'shield', 'Plagiatga tekshirish', 'Проверка на плагиат', 'Plagiarism check', "Maqolani antiplagiat tizimida tekshirish va hisobot berish.", 'Проверка статьи в системе антиплагиат с отчётом.', 'Plagiarism check with a similarity report.', 30000],
        ['editing', 'pen', 'Ilmiy tahrir', 'Научное редактирование', 'Scientific editing', "Maqola matnini ilmiy va uslubiy jihatdan tahrir qilish.", 'Научная и стилистическая редактура текста статьи.', 'Scientific and stylistic editing of the manuscript.', 100000],
        ['translation', 'globe', 'Maqola tarjimasi', 'Перевод статьи', 'Translation', "O'zbek, rus va ingliz tillari o'rtasida ilmiy tarjima.", 'Научный перевод между узбекским, русским и английским.', 'Scientific translation between Uzbek, Russian and English.', 150000],
        ['layout', 'layout', 'Sahifalash (vyorstka)', 'Вёрстка статьи', 'Layout', "Maqolani jurnal talablari bo'yicha sahifalash.", 'Вёрстка статьи по требованиям журнала.', 'Typesetting according to journal requirements.', 40000],
    ];
    foreach ($services as $i => [$slug, $icon, $nuz, $nru, $nen, $duz, $dru, $den, $price]) {
        DB::insert('services', [
            'slug' => $slug, 'icon' => $icon, 'name_uz' => $nuz, 'name_ru' => $nru, 'name_en' => $nen,
            'description_uz' => $duz, 'description_ru' => $dru, 'description_en' => $den,
            'price' => $price, 'active' => 1, 'sort' => $i,
        ]);
    }

    if (!$demo) {
        return;
    }

    $journals = [
        ['ilmiy-axborot', 'BuxDU Ilmiy axboroti', 'Научный вестник БухГУ', 'Scientific Reports of Bukhara State University',
            "Buxoro davlat universitetining ko'p sohali ilmiy jurnali. Tabiiy, aniq, ijtimoiy-gumanitar fanlar bo'yicha original maqolalar va sharhlarni nashr etadi.",
            'Многопрофильный научный журнал Бухарского государственного университета. Публикует оригинальные статьи и обзоры по естественным, точным и социально-гуманитарным наукам.',
            'Multidisciplinary scientific journal of Bukhara State University publishing original articles and reviews in natural, exact, social sciences and humanities.',
            'Oyda bir marta', 'uz, ru, en', 0],
        ['pedagogik-mahorat', 'Pedagogik mahorat', 'Педагогическое мастерство', 'Pedagogical Skill',
            "Pedagogika, ta'lim metodikasi va psixologiya sohasidagi ilmiy-metodik jurnal.",
            'Научно-методический журнал в области педагогики, методики обучения и психологии.',
            'Scientific and methodological journal on pedagogy, teaching methods and psychology.',
            'Ikki oyda bir marta', 'uz, ru, en', 0],
    ];
    foreach ($journals as $i => [$slug, $tuz, $tru, $ten, $duz, $dru, $den, $freq, $langs, $fee]) {
        $jid = DB::insert('journals', [
            'slug' => $slug, 'title_uz' => $tuz, 'title_ru' => $tru, 'title_en' => $ten,
            'description_uz' => $duz, 'description_ru' => $dru, 'description_en' => $den,
            'guidelines_uz' => '', 'guidelines_ru' => '', 'guidelines_en' => '',
            'board_uz' => "<p><strong>Bosh muharrir:</strong> —</p><p><strong>Tahrir hay'ati:</strong> —</p>",
            'board_ru' => '<p><strong>Главный редактор:</strong> —</p><p><strong>Редколлегия:</strong> —</p>',
            'board_en' => '<p><strong>Editor-in-Chief:</strong> —</p><p><strong>Editorial board:</strong> —</p>',
            'frequency' => $freq, 'languages' => $langs, 'fee' => $fee, 'active' => 1, 'sort' => $i, 'created_at' => now(),
        ]);
        DB::insert('issues', [
            'journal_id' => $jid, 'volume' => 1, 'number' => 1, 'year' => (int)date('Y'),
            'published' => 0, 'created_at' => now(),
        ]);
    }
}
