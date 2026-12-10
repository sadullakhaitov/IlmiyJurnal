<?php
declare(strict_types=1);

final class PublicController
{
    public static function home(): void
    {
        $journals = DB::all('SELECT * FROM journals WHERE active = 1 ORDER BY sort, id');
        $latest = DB::all(
            "SELECT s.*, j.slug AS journal_slug, j.title_uz AS j_title_uz, j.title_ru AS j_title_ru, j.title_en AS j_title_en
             FROM submissions s JOIN journals j ON j.id = s.journal_id
             JOIN issues i ON i.id = s.issue_id AND i.published = 1
             WHERE s.status = 'published' AND j.active = 1 ORDER BY s.published_at DESC, s.id DESC LIMIT 6"
        );
        $stats = [
            'journals' => count($journals),
            'articles' => (int)DB::val("SELECT COUNT(*) FROM submissions s JOIN issues i ON i.id = s.issue_id AND i.published = 1 WHERE s.status = 'published'"),
            'issues' => (int)DB::val('SELECT COUNT(*) FROM issues WHERE published = 1'),
            'authors' => (int)DB::val('SELECT COUNT(*) FROM users'),
        ];
        $services = DB::all('SELECT * FROM services WHERE active = 1 ORDER BY sort, id');
        view('public/home', [
            'title' => '',
            'journals' => $journals,
            'latest' => $latest,
            'stats' => $stats,
            'services' => $services,
        ]);
    }

    public static function journals(): void
    {
        $journals = DB::all('SELECT * FROM journals WHERE active = 1 ORDER BY sort, id');
        view('public/journals', ['title' => t('nav.journals'), 'journals' => $journals]);
    }

    private static function findJournal(string $slug): array
    {
        $j = DB::one('SELECT * FROM journals WHERE slug = ? AND active = 1', [$slug]);
        if (!$j) {
            abort(404);
        }
        return $j;
    }

    public static function journal(string $slug): void
    {
        $journal = self::findJournal($slug);
        $issue = DB::one(
            'SELECT * FROM issues WHERE journal_id = ? AND published = 1 ORDER BY year DESC, volume DESC, number DESC LIMIT 1',
            [$journal['id']]
        );
        $articles = $issue ? self::issueArticles((int)$issue['id']) : [];
        view('public/journal', [
            'title' => tr($journal, 'title'),
            'metaDescription' => excerpt(tr($journal, 'description'), 160),
            'journal' => $journal,
            'issue' => $issue,
            'articles' => $articles,
            'tab' => 'home',
        ]);
    }

    public static function journalInfo(string $slug, string $section): void
    {
        $journal = self::findJournal($slug);
        if (!in_array($section, ['about', 'guidelines', 'board'], true)) {
            abort(404);
        }
        $field = $section === 'about' ? 'description' : $section;
        $body = tr($journal, $field);
        if ($section === 'guidelines' && trim(strip_tags($body)) === '') {
            $page = DB::one("SELECT * FROM pages WHERE slug = 'author-guidelines'");
            $body = $page ? tr($page, 'body') : '';
        }
        view('public/journal_info', [
            'title' => t('journal.tab.' . $section) . ' — ' . tr($journal, 'title'),
            'journal' => $journal,
            'section' => $section,
            'body' => $body,
            'tab' => $section,
        ]);
    }

    public static function archive(string $slug): void
    {
        $journal = self::findJournal($slug);
        $issues = DB::all(
            'SELECT i.*, (SELECT COUNT(*) FROM submissions s WHERE s.issue_id = i.id AND s.status = \'published\') AS article_count
             FROM issues i WHERE i.journal_id = ? AND i.published = 1 ORDER BY i.year DESC, i.volume DESC, i.number DESC',
            [$journal['id']]
        );
        $byYear = [];
        foreach ($issues as $i) {
            $byYear[$i['year']][] = $i;
        }
        view('public/archive', [
            'title' => t('journal.tab.archive') . ' — ' . tr($journal, 'title'),
            'journal' => $journal,
            'byYear' => $byYear,
            'tab' => 'archive',
        ]);
    }

    public static function issue(string $slug, string $id): void
    {
        $journal = self::findJournal($slug);
        $issue = DB::one('SELECT * FROM issues WHERE id = ? AND journal_id = ? AND published = 1', [(int)$id, $journal['id']]);
        if (!$issue) {
            abort(404);
        }
        view('public/issue', [
            'title' => self::issueLabel($issue) . ' — ' . tr($journal, 'title'),
            'journal' => $journal,
            'issue' => $issue,
            'articles' => self::issueArticles((int)$issue['id']),
            'tab' => 'archive',
        ]);
    }

    public static function issueLabel(array $issue): string
    {
        $label = t('issue.label', ['v' => $issue['volume'], 'n' => $issue['number'], 'y' => $issue['year']]);
        return trim((string)$issue['title']) !== '' ? $label . ': ' . $issue['title'] : $label;
    }

    private static function issueArticles(int $issueId): array
    {
        return DB::all(
            "SELECT * FROM submissions WHERE issue_id = ? AND status = 'published' ORDER BY published_at, id",
            [$issueId]
        );
    }

    public static function issuePdf(string $id): void
    {
        $issue = DB::one('SELECT * FROM issues WHERE id = ? AND published = 1', [(int)$id]);
        if (!$issue || !$issue['pdf']) {
            abort(404);
        }
        send_file(upload_path($issue['pdf']), 'issue-' . $issue['year'] . '-' . $issue['volume'] . '-' . $issue['number'] . '.pdf', true);
    }

    private static function publishedArticle(int $id): array
    {
        $a = DB::one(
            "SELECT s.*, j.slug AS journal_slug FROM submissions s JOIN journals j ON j.id = s.journal_id
             JOIN issues i ON i.id = s.issue_id AND i.published = 1
             WHERE s.id = ? AND s.status = 'published' AND j.active = 1",
            [$id]
        );
        if (!$a) {
            abort(404);
        }
        return $a;
    }

    public static function article(string $id): void
    {
        $article = self::publishedArticle((int)$id);
        DB::q('UPDATE submissions SET views = views + 1 WHERE id = ?', [$article['id']]);
        $journal = DB::one('SELECT * FROM journals WHERE id = ?', [$article['journal_id']]);
        $issue = $article['issue_id'] ? DB::one('SELECT * FROM issues WHERE id = ?', [$article['issue_id']]) : null;
        view('public/article', [
            'title' => $article['title'],
            'metaDescription' => excerpt($article['abstract'], 160),
            'ogType' => 'article',
            'article' => $article,
            'journal' => $journal,
            'issue' => $issue,
            'authors' => Workflow::authors($article),
        ]);
    }

    public static function articlePdf(string $id): void
    {
        $article = self::publishedArticle((int)$id);
        if (!$article['final_file']) {
            abort(404);
        }
        DB::q('UPDATE submissions SET downloads = downloads + 1 WHERE id = ?', [$article['id']]);
        send_file(upload_path($article['final_file']), slugify(mb_substr($article['title'], 0, 80)) . '.pdf', true);
    }

    public static function search(): void
    {
        $q = mb_substr((string)input('q'), 0, 100);
        $journalId = input_int('journal');
        $result = ['items' => [], 'page' => 1, 'pages' => 1, 'total' => 0];
        if (mb_strlen($q) >= 2) {
            // '!' belgisi ESCAPE sifatida: SQLite va MySQL'da bir xil ishlaydi (teskari chiziq MySQL'da sintaksis xatosi beradi).
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';
            $where = "s.status = 'published' AND j.active = 1 AND (s.title LIKE ? ESCAPE '!' OR s.title_en LIKE ? ESCAPE '!'
                OR s.abstract LIKE ? ESCAPE '!' OR s.keywords LIKE ? ESCAPE '!' OR s.keywords_en LIKE ? ESCAPE '!' OR s.authors LIKE ? ESCAPE '!')";
            $params = array_fill(0, 6, $like);
            if ($journalId) {
                $where .= ' AND s.journal_id = ?';
                $params[] = $journalId;
            }
            $from = "FROM submissions s JOIN journals j ON j.id = s.journal_id JOIN issues i ON i.id = s.issue_id AND i.published = 1 WHERE $where";
            $result = paginate(
                "SELECT COUNT(*) $from",
                "SELECT s.*, j.title_uz AS j_title_uz, j.title_ru AS j_title_ru, j.title_en AS j_title_en $from ORDER BY s.published_at DESC",
                $params
            );
        }
        view('public/search', [
            'title' => t('search.title'),
            'q' => $q,
            'journalId' => $journalId,
            'journals' => DB::all('SELECT * FROM journals WHERE active = 1 ORDER BY sort, id'),
            'result' => $result,
        ]);
    }

    public static function services(): void
    {
        view('public/services', [
            'title' => t('nav.services'),
            'services' => DB::all('SELECT * FROM services WHERE active = 1 ORDER BY sort, id'),
        ]);
    }

    public static function page(string $slug): void
    {
        $page = DB::one('SELECT * FROM pages WHERE slug = ?', [$slug]);
        if (!$page) {
            abort(404);
        }
        view('public/page', [
            'title' => tr($page, 'title'),
            'metaDescription' => excerpt(tr($page, 'body'), 160),
            'page' => $page,
        ]);
    }

    public static function sitemap(): void
    {
        header('Content-Type: application/xml; charset=utf-8');
        $urls = ['/', '/journals', '/services', '/search'];
        foreach (DB::all('SELECT slug FROM journals WHERE active = 1') as $j) {
            $urls[] = '/journal/' . $j['slug'];
            $urls[] = '/journal/' . $j['slug'] . '/archive';
            $urls[] = '/journal/' . $j['slug'] . '/info/about';
        }
        foreach (DB::all('SELECT i.id, j.slug FROM issues i JOIN journals j ON j.id = i.journal_id WHERE i.published = 1 AND j.active = 1') as $i) {
            $urls[] = '/journal/' . $i['slug'] . '/issue/' . $i['id'];
        }
        foreach (DB::all("SELECT s.id FROM submissions s JOIN issues i ON i.id = s.issue_id AND i.published = 1 JOIN journals j ON j.id = s.journal_id WHERE s.status = 'published' AND j.active = 1") as $a) {
            $urls[] = '/article/' . $a['id'];
        }
        foreach (DB::all('SELECT slug FROM pages') as $p) {
            $urls[] = '/page/' . $p['slug'];
        }
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
        foreach ($urls as $u) {
            foreach (LOCALES as $loc) {
                echo '  <url><loc>' . e(abs_url($u, [], $loc)) . '</loc>';
                foreach (LOCALES as $alt) {
                    echo '<xhtml:link rel="alternate" hreflang="' . $alt . '" href="' . e(abs_url($u, [], $alt)) . '"/>';
                }
                echo "</url>\n";
            }
        }
        echo '</urlset>';
    }

    public static function robots(): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        $origin = preg_replace('#^(https?://[^/]+).*$#', '$1', site_origin());
        echo "User-agent: *\n";
        foreach (LOCALES as $loc) {
            foreach (['admin', 'editor', 'dashboard', 'submission', 'review', 'file', 'payment', 'orders', 'login', 'register'] as $p) {
                echo 'Disallow: ' . base_path() . "/$loc/$p\n";
            }
        }
        echo "Disallow: " . base_path() . "/storage/\n";
        echo "\nSitemap: " . $origin . base_path() . "/sitemap.xml\n";
    }
}
