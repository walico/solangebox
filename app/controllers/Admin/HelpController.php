<?php

declare(strict_types=1);

final class AdminHelpController
{
    public function index(): void
    {
        Auth::requireLogin();
        $q = trim((string) ($_GET['q'] ?? ''));
        $topic = (string) ($_GET['topic'] ?? '');
        $status = (string) ($_GET['status'] ?? '');
        if (!in_array($status, ['open', 'answered', 'closed'], true)) {
            $status = '';
        }
        $articles = HelpArticles::all();
        if ($topic !== '' && in_array($topic, HelpArticles::topics(), true)) {
            $articles = array_values(array_filter($articles, static fn ($row) => $row['topic'] === $topic));
        }
        if ($q !== '') {
            $needle = strtolower($q);
            $articles = array_values(array_filter($articles, static function ($row) use ($needle) {
                return str_contains(strtolower($row['q'] . ' ' . $row['a']), $needle);
            }));
        }
        $sql = 'SELECT * FROM support_requests';
        $params = [];
        if ($status !== '') {
            $sql .= ' WHERE status = :status';
            $params['status'] = $status;
        }
        $sql .= ' ORDER BY id DESC';
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        layout('admin', 'admin/help', [
            'title' => 'Help centre',
            'hide_page_title' => true,
            'q' => $q,
            'topic' => $topic,
            'status' => $status,
            'articles' => $articles,
            'topics' => HelpArticles::topics(),
            'requests' => $stmt->fetchAll(),
        ]);
    }

    public function contact(): void
    {
        Auth::requireLogin();
        Csrf::verify();
        $topic = trim((string) ($_POST['topic'] ?? 'general'));
        $subject = trim((string) ($_POST['subject'] ?? ''));
        $body = trim((string) ($_POST['body'] ?? ''));
        if ($subject === '' || $body === '') {
            flash('error', 'Add a subject and a message.');
            redirect('admin/help');
        }
        $reference = 'HP-' . strtoupper(substr(unique_token(4), 0, 6));
        db()->prepare(
            'INSERT INTO support_requests (topic, subject, body, status, reference, user_id)
             VALUES (:topic, :subject, :body, \'open\', :reference, :user_id)'
        )->execute([
            'topic' => $topic !== '' ? $topic : 'general',
            'subject' => mb_substr($subject, 0, 120),
            'body' => mb_substr($body, 0, 2000),
            'reference' => $reference,
            'user_id' => Auth::id(),
        ]);
        $to = (string) config('mail.from', 'noreply@shoppane.local');
        Mailer::send(
            $to,
            'Support ' . $reference . ' · ' . $subject,
            $body . "\n\nShop: " . setting('shop_name', 'Shop') . "\nFrom: " . ((Auth::user()['email'] ?? '') ?: (Auth::user()['username'] ?? ''))
        );
        flash('success', 'Request ' . $reference . ' sent.');
        redirect('admin/help');
    }
}
