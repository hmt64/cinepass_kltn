<?php

declare(strict_types=1);

namespace App\Services;

use Core\Database;

final class ChatbotService
{
    private const MEMORY_SCHEMA_VERSION = 1;
    private const MEMORY_LIMIT = 8;
    private const MEMORY_TTL_SECONDS = 86400;
    private const LLM_TIMEOUT_SECONDS = 4;
    private const LLM_RETRY = 2;
    private const LLM_CB_THRESHOLD = 3;
    private const LLM_CB_COOLDOWN_SECONDS = 60;

    public function handle(string $message, string $sessionId, ?int $userId): array
    {
        $message = trim($message);
        if ($message === '') {
            return $this->buildResponse('Vui long nhap noi dung can ho tro.', 'deterministic', [], [], []);
        }

        $memoryKey = $this->memoryKey($sessionId, $userId);
        $memory = $this->loadMemory($memoryKey);
        $this->cleanupExpiredMemory();

        $supervisor = $this->supervisor($message, $memory);
        $routerOutput = $this->router($supervisor, $memory);
        $this->updateConversationState($memoryKey, $supervisor, $routerOutput);
        $reply = $this->responseMerger($supervisor, $routerOutput, $memory);

        $this->appendMemory($memoryKey, 'user', $message, $memory);
        $this->appendMemory($memoryKey, 'assistant', $reply['text'], $memory);
        $this->extractPreferences($memoryKey, $message);

        $this->log('chatbot.intent', [
            'session_id' => $sessionId,
            'user_id' => $userId,
            'intent' => $supervisor['intent'],
            'confidence' => $supervisor['confidence'],
            'slots' => $supervisor['slots'],
        ]);

        return $this->buildResponse(
            $reply['text'],
            $reply['mode'],
            $supervisor,
            $routerOutput,
            $this->loadMemory($memoryKey)
        );
    }

    private function supervisor(string $message, array $memory): array
    {
        $rule = $this->ruleBasedClassifier($message, $memory);
        $llm = $this->llmClassifier($message, $memory);

        if ($llm !== null && $this->isValidSupervisor($llm)) {
            return $this->mergeSupervisorWithRules($llm, $rule);
        }

        return $rule;
    }

    private function mergeSupervisorWithRules(array $llm, array $rule): array
    {
        $lSlots = is_array($llm['slots'] ?? null) ? $llm['slots'] : [];
        $rSlots = is_array($rule['slots'] ?? null) ? $rule['slots'] : [];
        $mergedSlots = $lSlots;
        foreach (['movie_title', 'date_text', 'time_text', 'genre', 'age', 'advisory', 'cinema', 'actor', 'director', 'country'] as $k) {
            $lv = trim((string) ($mergedSlots[$k] ?? ''));
            $rv = trim((string) ($rSlots[$k] ?? ''));
            if ($lv === '' && $rv !== '') {
                $mergedSlots[$k] = $rSlots[$k];
            }
        }
        if (($rSlots['advisory'] ?? '') === '1') {
            $mergedSlots['advisory'] = '1';
        }
        $mtRule = $this->normalizeVi(trim((string) ($mergedSlots['movie_title'] ?? '')));
        if (($mergedSlots['advisory'] ?? '') === '1' && ($mtRule === '' || str_contains($mtRule, 'hay nhat') || str_contains($mtRule, 'tot nhat') || str_contains($mtRule, 'ngay mai') || str_contains($mtRule, 'hom nay'))) {
            $mergedSlots['movie_title'] = '';
        }
        $llm['slots'] = $mergedSlots;
        $llm['entities'] = $mergedSlots;

        $li = (string) ($llm['intent'] ?? '');
        $ri = (string) ($rule['intent'] ?? '');
        if (($rSlots['advisory'] ?? '') === '1' && $ri === 'recommend_movie' && ($li === 'search_movie' || $li === 'general_qa')) {
            $llm['intent'] = 'recommend_movie';
            $llm['intents'] = ['recommend_movie'];
            $llm['confidence'] = max((float) ($llm['confidence'] ?? 0), (float) ($rule['confidence'] ?? 0));
        }
        if ($li === 'general_qa' && $ri !== '' && $ri !== 'general_qa' && (($rSlots['advisory'] ?? '') !== '1' || $ri !== 'recommend_movie')) {
            $llm['intent'] = $ri;
            $llm['intents'] = is_array($rule['intents'] ?? null) ? $rule['intents'] : [$ri];
            $llm['confidence'] = max((float) ($llm['confidence'] ?? 0), (float) ($rule['confidence'] ?? 0));
        }

        return $llm;
    }

    private function router(array $supervisor, array $memory): array
    {
        $intents = $supervisor['intents'] ?? [$supervisor['intent']];
        $outputs = [];
        foreach ($intents as $intent) {
            switch ($intent) {
                case 'movies_today':
                    $outputs[$intent] = $this->agentMoviesToday($supervisor['slots']);
                    break;
                case 'search_movie':
                    $outputs[$intent] = $this->agentSearchMovie($supervisor['slots']);
                    break;
                case 'recommend_movie':
                    $outputs[$intent] = $this->agentRecommendMovie($supervisor['slots'], $memory);
                    break;
                case 'showtime_query':
                    $outputs[$intent] = $this->agentShowtimeQuery($supervisor['slots'], $memory);
                    break;
                case 'movie_detail':
                    $outputs[$intent] = $this->agentMovieDetail($supervisor['slots']);
                    break;
                default:
                    $outputs[$intent] = $this->agentGeneralQa($supervisor['slots']);
                    break;
            }
        }
        return $outputs;
    }

    private function responseMerger(array $supervisor, array $routerOutput, array $memory): array
    {
        $primaryIntent = $supervisor['intent'];
        $payload = $routerOutput[$primaryIntent] ?? ['text' => 'Minh chua xu ly duoc yeu cau nay.'];
        $deterministicText = (string) ($payload['text'] ?? 'Da ghi nhan yeu cau.');

        $enhanced = $this->llmRewriteResponse($deterministicText, $supervisor, $routerOutput, $memory);
        if ($enhanced !== null) {
            return ['text' => $enhanced, 'mode' => 'ai-assisted'];
        }

        return ['text' => $deterministicText, 'mode' => 'deterministic'];
    }

    private function ruleBasedClassifier(string $message, array $memory): array
    {
        $m = mb_strtolower($message, 'UTF-8');
        $mn = $this->normalizeVi($m);
        $slots = [
            'movie_title' => $this->extractMovieTitle($message),
            'date_text' => $this->extractDateText($m),
            'time_text' => $this->extractTimeText($m),
            'genre' => $this->extractGenre($m),
            'age' => $this->extractAge($m),
            'cinema' => $this->extractCinema($message),
            'actor' => $this->extractActor($message),
            'director' => $this->extractDirector($message),
            'country' => $this->extractCountry($message),
        ];

        $ctx = $memory['conversation_state'] ?? [];
        $pending = (string) ($ctx['pending_intent'] ?? '');
        $recent = $memory['recent_messages'] ?? [];
        $lastAssistant = '';
        for ($i = count($recent) - 1; $i >= 0; $i--) {
            if (($recent[$i]['role'] ?? '') === 'assistant') {
                $lastAssistant = (string) ($recent[$i]['content'] ?? '');
                break;
            }
        }
        $lastAn = $this->normalizeVi($lastAssistant);
        $botAskedMovie = str_contains($lastAn, 'phim nao')
            || str_contains($lastAn, 'bat dau tu phim')
            || str_contains($lastAn, 'tim phim nao')
            || str_contains($lastAn, 'ten phim');
        if (
            trim((string) $slots['movie_title']) === ''
            && $slots['genre'] === ''
            && ($pending === 'general_qa' || $botAskedMovie)
            && mb_strlen(trim($message)) >= 1
            && mb_strlen(trim($message)) <= 80
            && !str_contains($mn, 'tim phim')
            && !str_contains($mn, 'the loai')
        ) {
            $guess = trim(preg_replace('/^(phim|xem|ten phim|ten)\s+/iu', '', $message) ?? $message);
            if ($guess !== '') {
                $slots['movie_title'] = $guess;
            }
        }

        $advisory = str_contains($mn, 'hay nhat') || str_contains($mn, 'tot nhat')
            || str_contains($mn, 'nen xem') || str_contains($mn, 'hot nhat')
            || str_contains($mn, 'noi bat') || str_contains($mn, 'dang hot')
            || str_contains($mn, 'phim hot')
            || (str_contains($mn, 'phim hay') && (str_contains($mn, 'nao') || str_contains($mn, 'goi y') || str_contains($mn, 'hom nay') || str_contains($mn, 'ngay mai') || str_contains($mn, 'tuan')));
        if ($advisory) {
            $slots['advisory'] = '1';
            $mtAdv = $this->normalizeVi(trim((string) $slots['movie_title']));
            if ($mtAdv === '' || str_contains($mtAdv, 'hay nhat') || str_contains($mtAdv, 'tot nhat')
                || str_contains($mtAdv, 'ngay mai') || str_contains($mtAdv, 'hom nay') || str_contains($mtAdv, 'nen xem')
                || str_contains($mtAdv, 'tuan')) {
                $slots['movie_title'] = '';
            }
        }

        $intents = [];
        if (str_contains($mn, 'phim hom nay') || str_contains($mn, 'movies today') || str_contains($mn, 'hom nay co phim')) {
            $intents[] = 'movies_today';
        }
        if (str_contains($mn, 'goi y') || str_contains($mn, 'de xuat')) {
            $intents[] = 'recommend_movie';
        }
        if (str_contains($mn, 'suat') || str_contains($mn, 'gio chieu') || str_contains($mn, 'showtime')) {
            $intents[] = 'showtime_query';
        }
        if (
            $slots['cinema'] !== ''
            || str_contains($mn, 'rap')
            || str_contains($mn, 'cinema')
            || str_contains($mn, 'cgv')
            || str_contains($mn, 'lotte')
            || str_contains($mn, 'galaxy')
            || str_contains($mn, 'bhd')
        ) {
            $intents[] = 'showtime_query';
        }
        if (str_contains($mn, 'chi tiet') || str_contains($mn, 'noi dung')) {
            $intents[] = 'movie_detail';
        }
        if (
            str_contains($mn, 'tim phim') || $slots['movie_title'] !== '' || str_contains($mn, 'the loai') || $slots['genre'] !== ''
            || $slots['actor'] !== '' || $slots['director'] !== '' || $slots['country'] !== ''
            || str_contains($mn, 'dien vien') || str_contains($mn, 'dao dien') || str_contains($mn, 'quoc gia') || str_contains($mn, 'nuoc')
        ) {
            $intents[] = 'search_movie';
        }
        if ($intents === [] && $slots['date_text'] !== '') {
            if ($pending === 'showtime_query' || (int) ($ctx['last_movie_id'] ?? 0) > 0) {
                $intents[] = 'showtime_query';
            }
        }
        if ($intents === []) {
            $intents[] = 'general_qa';
        }
        $intents = array_values(array_unique($intents));
        if ($advisory) {
            $intents = array_values(array_unique(array_merge(['recommend_movie'], $intents)));
        }

        return [
            'intent' => $intents[0],
            'intents' => $intents,
            'confidence' => 0.72,
            'slots' => $slots,
            'entities' => $slots,
            'classifier' => 'rule-based',
        ];
    }

    private function agentMoviesToday(array $slots): array
    {
        $date = $this->normalizeDate($slots['date_text'] ?? 'hôm nay') ?? date('Y-m-d');
        $stmt = Database::pdo()->prepare(
            'SELECT DISTINCT m.id, m.name AS title, g.name AS genre, m.duration, m.release_date, m.thumbnail
             FROM showtimes st
             INNER JOIN movies m ON m.id = st.movie_id
             INNER JOIN genres g ON g.id = m.genre_id
             WHERE st.show_date = :d AND m.status = 1 AND st.status = 1
             ORDER BY m.name ASC'
        );
        $stmt->execute(['d' => $date]);
        $rows = $stmt->fetchAll();
        if ($rows === []) {
            return ['text' => 'Hom nay chua co phim phu hop. Ban muon xem ngay mai khong?', 'items' => []];
        }

        $lines = ["Danh sach phim ngay {$date}:"];
        foreach ($rows as $r) {
            $lines[] = '- #' . (int) $r['id'] . ' ' . (string) $r['title']
                . ' | ' . (string) $r['genre']
                . ' | ' . (int) ($r['duration'] ?? 0) . ' min';
        }
        return ['text' => implode("\n", $lines), 'items' => $rows];
    }

    private function refineSearchSlots(array $slots): array
    {
        $title = trim((string) ($slots['movie_title'] ?? ''));
        $genre = trim((string) ($slots['genre'] ?? ''));
        $country = trim((string) ($slots['country'] ?? ''));
        if ($title === '' || $genre === '') {
            if ($title !== '' && $country === '') {
                $fromTitleCountry = $this->extractCountry($title);
                if ($fromTitleCountry !== '') {
                    $slots['country'] = $fromTitleCountry;
                    $slots['movie_title'] = '';
                }
            }
            return $slots;
        }
        $gFromTitle = $this->extractGenre(mb_strtolower($title, 'UTF-8'));
        if ($gFromTitle !== '' && $gFromTitle === $genre) {
            $slots['movie_title'] = '';
        }

        return $slots;
    }

    private function agentSearchMovie(array $slots): array
    {
        $slots = $this->refineSearchSlots($slots);
        $keyword = trim((string) ($slots['movie_title'] ?? ''));
        $genre = trim((string) ($slots['genre'] ?? ''));
        $actor = trim((string) ($slots['actor'] ?? ''));
        $director = trim((string) ($slots['director'] ?? ''));
        $country = trim((string) ($slots['country'] ?? ''));
        if ($keyword === '' && $genre === '' && $actor === '' && $director === '' && $country === '') {
            return ['text' => 'Ban muon tim phim nao? Vui long cho ten phim hoac the loai.'];
        }

        $rows = $this->queryMovieSearch($keyword, $genre, false);
        if ($rows === [] && $keyword !== '' && $genre !== '') {
            $rows = $this->queryMovieSearch('', $genre, false);
        }
        if ($rows === [] && $keyword !== '') {
            $gKw = $this->extractGenre(mb_strtolower($keyword, 'UTF-8'));
            if ($gKw !== '') {
                $rows = $this->queryMovieSearch('', $gKw, false);
            }
        }
        if (count($rows) < 1 && $keyword !== '') {
            $rewritten = $this->rewriteKeyword($keyword);
            $rows = $this->queryMovieSearch($rewritten, $genre, true);
            if ($rows === [] && $genre !== '') {
                $rows = $this->queryMovieSearch('', $genre, false);
            }
            if ($rows === []) {
                $g2 = $this->extractGenre(mb_strtolower($rewritten, 'UTF-8'));
                if ($g2 !== '') {
                    $rows = $this->queryMovieSearch('', $g2, false);
                }
            }
        }
        $rows = $this->filterRowsByMeta($rows, $actor, $director, $country);

        $usedTmdbFallback = false;
        if ($rows === []) {
            $rows = $this->queryTmdbMovies($keyword, $genre, $actor, $director, $country);
            $usedTmdbFallback = $rows !== [];
        }

        if ($rows === []) {
            return ['text' => 'Khong tim thay phim phu hop. Ban co the doi tu khoa hoac the loai khac.', 'items' => []];
        }

        $top = $rows[0];
        $lines = [
            'Da tim thay phim phu hop:',
        ];
        foreach (array_slice($rows, 0, 5) as $r) {
            $lines[] = '- #' . (int) $r['id']
                . ' | ' . (string) $r['title']
                . ' | ' . (string) $r['genre']
                . ' | ' . (int) ($r['duration'] ?? 0) . ' min'
                . ' | ' . (string) ($r['release_date'] ?? '');
        }
        if (($top['source'] ?? 'local') === 'local' && (int) $top['id'] > 0) {
            $lines[] = $this->renderDateChoicesPrompt((int) $top['id']);
        } else {
            $lines[] = 'Ket qua nay den tu TMDB (tham khao). De dat ve, ban vui long tim theo phim dang co trong he thong rap noi bo.';
        }

        return [
            'text' => implode("\n", $lines),
            'items' => $rows,
            'top_movie_id' => (($top['source'] ?? 'local') === 'local') ? (int) $top['id'] : 0,
            'fallback' => $usedTmdbFallback ? 'tmdb' : 'local',
        ];
    }

    private function agentRecommendMovie(array $slots, array $memory): array
    {
        if (($slots['advisory'] ?? '') === '1') {
            return $this->agentMovieAdvisory($slots, $memory);
        }
        $prefs = $memory['user_preferences'] ?? [];
        $genre = (string) ($slots['genre'] ?? ($prefs['genre'] ?? ''));
        $age = (int) ($slots['age'] ?? 0);
        $stmt = Database::pdo()->prepare(
            'SELECT m.id, m.name AS title, g.name AS genre, m.duration, m.release_date, m.age_rating, m.thumbnail
             FROM movies m
             INNER JOIN genres g ON g.id = m.genre_id
             WHERE m.status = 1
             ORDER BY m.release_date DESC, m.id DESC
             LIMIT 20'
        );
        $stmt->execute();
        $rows = $stmt->fetchAll();
        $rows = array_values(array_filter($rows, function (array $r) use ($genre, $age): bool {
            if ($genre !== '' && !str_contains($this->normalizeVi((string) $r['genre']), $this->normalizeVi($genre))) {
                return false;
            }
            if ($age > 0 && (int) ($r['age_rating'] ?? 0) > $age) {
                return false;
            }
            return true;
        }));
        if ($rows === []) {
            $rows = $this->queryTmdbMovies('', $genre, '', '', '', 8);
            if ($rows !== []) {
                $lines = ['Goi y phim cho ban (du lieu TMDB tham khao):'];
                foreach (array_slice($rows, 0, 3) as $r) {
                    $lines[] = '- ' . (string) $r['title'] . ' | ' . (string) $r['genre'];
                }
                $lines[] = 'Can suat chieu va dat ve? Hay nhan ten phim de minh doi chieu lich chieu trong he thong rap noi bo.';
                return ['text' => implode("\n", $lines), 'items' => $rows, 'fallback' => 'tmdb'];
            }
            return ['text' => 'Chua co phim de xuat theo dieu kien hien tai.'];
        }

        $lines = ['Goi y phim cho ban:'];
        foreach (array_slice($rows, 0, 3) as $r) {
            $lines[] = '- #' . (int) $r['id'] . ' ' . (string) $r['title'] . ' | ' . (string) $r['genre'];
        }
        $lines[] = 'Ban muon xem chi tiet phim nao?';
        return ['text' => implode("\n", $lines), 'items' => $rows];
    }

    private function descriptionToBullets(string $desc, int $maxBullets = 3, int $maxLen = 190): array
    {
        $desc = trim(preg_replace('/\s+/u', ' ', $desc) ?? '');
        if ($desc === '') {
            return [];
        }
        $chunks = preg_split('/(?<=[.!?])\s+|;\s*|\n+/u', $desc, -1, PREG_SPLIT_NO_EMPTY);
        $out = [];
        if (is_array($chunks)) {
            foreach ($chunks as $c) {
                $c = trim((string) $c);
                if ($c === '') {
                    continue;
                }
                if (mb_strlen($c, 'UTF-8') > $maxLen) {
                    $c = mb_substr($c, 0, $maxLen, 'UTF-8') . '…';
                }
                $out[] = $c;
                if (count($out) >= $maxBullets) {
                    break;
                }
            }
        }
        if ($out === []) {
            $out[] = mb_substr($desc, 0, $maxLen, 'UTF-8') . (mb_strlen($desc, 'UTF-8') > $maxLen ? '…' : '');
        }

        return $out;
    }

    private function fetchAdvisoryFromShowtimes(\PDO $pdo, string $from, string $to, int $minDescLen): array
    {
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        $sql = 'SELECT m.id, m.name AS title, g.name AS genre, m.duration, m.release_date, m.description, m.director, m.actors, m.thumbnail, m.age_rating,
                st.show_date AS next_show_date
                FROM showtimes st
                INNER JOIN movies m ON m.id = st.movie_id
                INNER JOIN genres g ON g.id = m.genre_id
                WHERE st.show_date BETWEEN :a AND :b AND m.status = 1 AND st.status = 1';
        if ($minDescLen > 0) {
            $sql .= ' AND CHAR_LENGTH(COALESCE(m.description, \'\')) >= ' . (int) $minDescLen;
        }
        $sql .= ' ORDER BY st.show_date ASC, CHAR_LENGTH(COALESCE(m.description, \'\')) DESC, m.release_date DESC, m.id ASC
                LIMIT 120';
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['a' => $from, 'b' => $to]);
        $all = $stmt->fetchAll();
        $seen = [];
        $out = [];
        foreach ($all as $r) {
            $mid = (int) $r['id'];
            if (isset($seen[$mid])) {
                continue;
            }
            $seen[$mid] = true;
            $out[] = $r;
            if (count($out) >= 24) {
                break;
            }
        }

        return $out;
    }

    private function fetchAdvisoryCatalogOnly(\PDO $pdo): array
    {
        $stmt = $pdo->query(
            'SELECT m.id, m.name AS title, g.name AS genre, m.duration, m.release_date, m.description, m.director, m.actors, m.thumbnail, m.age_rating,
                    m.release_date AS next_show_date
             FROM movies m
             INNER JOIN genres g ON g.id = m.genre_id
             WHERE m.status = 1
             ORDER BY CHAR_LENGTH(COALESCE(m.description, \'\')) DESC, m.release_date DESC, m.id DESC
             LIMIT 16'
        );

        return $stmt === false ? [] : $stmt->fetchAll();
    }

    private function advisoryBulletsForMovie(array $r): array
    {
        $raw = trim((string) ($r['description'] ?? ''));
        $bullets = $this->descriptionToBullets($raw, 3, 200);
        if (count($bullets) >= 2 || (isset($bullets[0]) && mb_strlen((string) $bullets[0], 'UTF-8') > 40)) {
            return $bullets;
        }
        $out = [];
        $g = trim((string) ($r['genre'] ?? ''));
        $dur = (int) ($r['duration'] ?? 0);
        if ($g !== '') {
            $out[] = 'Phim thuộc thể loại ' . $g . ($dur > 0 ? ', khoảng ' . $dur . ' phút — phù hợp nếu bạn muốn đúng “gu” dòng phim này.' : '.');
        }
        if ($raw !== '') {
            $out[] = mb_substr($raw, 0, 220, 'UTF-8') . (mb_strlen($raw, 'UTF-8') > 220 ? '…' : '');
        }
        $actors = trim((string) ($r['actors'] ?? ''));
        if ($actors !== '' && mb_strlen($actors, 'UTF-8') < 200) {
            $out[] = 'Dàn diễn viên gồm: ' . $actors . '.';
        }
        if ($out === []) {
            $out[] = 'Xem thêm chi tiết và trailer ở link bên dưới để quyết định có hợp sở thích không nhé.';
        }

        return array_slice($out, 0, 4);
    }

    private function agentMovieAdvisory(array $slots, array $memory): array
    {
        $prefs = $memory['user_preferences'] ?? [];
        $genre = trim((string) ($slots['genre'] ?? ($prefs['genre'] ?? '')));
        $dateText = (string) ($slots['date_text'] ?? '');
        $parsedDate = $this->normalizeDate($dateText);
        $today = date('Y-m-d');
        $focus = $parsedDate ?? $today;
        $hasExplicitDate = $parsedDate !== null;

        $pdo = Database::pdo();
        $rows = [];
        $fromCatalog = false;

        $tiers = [
            [$focus, $focus, 8],
            [$focus, date('Y-m-d', strtotime($focus . ' +21 day')), 8],
            [$today, date('Y-m-d', strtotime($today . ' +60 day')), 8],
            [$focus, $focus, 0],
            [$today, date('Y-m-d', strtotime($today . ' +120 day')), 0],
        ];

        foreach ($tiers as [$from, $to, $minLen]) {
            $rows = $this->fetchAdvisoryFromShowtimes($pdo, $from, $to, $minLen);
            if ($rows !== []) {
                break;
            }
        }

        if ($rows === []) {
            $rows = $this->fetchAdvisoryCatalogOnly($pdo);
            $fromCatalog = true;
        }

        if ($genre !== '') {
            $gNorm = $this->normalizeVi($genre);
            $rows = array_values(array_filter($rows, function (array $r) use ($gNorm): bool {
                return str_contains($this->normalizeVi((string) ($r['genre'] ?? '')), $gNorm);
            }));
        }

        if ($rows === []) {
            $this->log('chatbot.advisory', ['focus' => $focus, 'count' => 0, 'catalog' => false]);

            return ['text' => 'Hiện không đọc được danh sách phim từ hệ thống. Bạn thử lại sau hoặc tìm theo tên phim cụ thể nhé.', 'items' => []];
        }

        $picked = array_slice($rows, 0, 3);
        $dmy = date('d/m/Y', strtotime($focus));
        $lines = [];
        if ($fromCatalog) {
            $lines[] = 'Lịch chiếu trong CSDL có thể chưa khớp ngày thực tế; dưới đây là vài phim có mô tả trong hệ thống để bạn tham khảo:';
        } elseif (!$hasExplicitDate) {
            $lines[] = 'Dựa trên phim đang có suất (trong khoảng ngày có trong CSDL), mình tóm nội dung để bạn dễ hình dung — “phim hay” ở đây là gợi ý theo mô tả & lịch có sẵn:';
        } else {
            $lines[] = 'Quanh ngày ' . $dmy . ' (theo dữ liệu suất chiếu đang lưu), đây là vài phim có mô tả rõ để bạn cân nhắc:';
        }
        $lines[] = '';

        $sep = "\n" . str_repeat('·', 18) . "\n";
        foreach ($picked as $idx => $r) {
            $id = (int) $r['id'];
            $title = (string) $r['title'];
            $g = (string) $r['genre'];
            $dur = (int) ($r['duration'] ?? 0);
            $detailUrl = url('/movie/' . $id);
            $bookUrl = url('/booking/step-1?movie_id=' . $id);
            $ns = (string) ($r['next_show_date'] ?? '');
            $bullets = $this->advisoryBulletsForMovie($r);
            $block = '◆ ' . $title . "\n";
            $block .= 'Thể loại: ' . $g . ($dur > 0 ? ' · ' . $dur . ' phút' : '');
            if ($ns !== '' && !$fromCatalog) {
                $block .= ' · Suất gần trong CSDL: ' . date('d/m/Y', strtotime($ns));
            }
            $block .= "\n";
            foreach ($bullets as $b) {
                $block .= '• ' . $b . "\n";
            }
            $dir = trim((string) ($r['director'] ?? ''));
            if ($dir !== '') {
                $block .= '• Đạo diễn: ' . $dir . "\n";
            }
            $block .= '→ Chi tiết: ' . $detailUrl . "\n→ Chọn ghế / đặt vé: " . $bookUrl;
            $lines[] = $block;
            if ($idx < count($picked) - 1) {
                $lines[] = $sep;
            }
        }
        $lines[] = '';
        $lines[] = 'Nếu bạn thích thể loại cụ thể, nhắn tiếp kiểu “phim [tên thể loại] ngày …” để mình lọc hẹp hơn.';

        $this->log('chatbot.advisory', ['focus' => $focus, 'count' => count($picked), 'catalog' => $fromCatalog]);

        return [
            'text' => implode("\n", $lines),
            'items' => array_slice($rows, 0, 6),
            'advisory' => true,
        ];
    }

    private function agentShowtimeQuery(array $slots, array $memory): array
    {
        $cinema = trim((string) ($slots['cinema'] ?? ($memory['user_preferences']['cinema'] ?? '')));
        $movie = $this->resolveMovieForShowtime($slots, $memory);
        if ($movie === null && $cinema !== '') {
            $start = date('Y-m-d');
            $end = date('Y-m-d', strtotime('+10 day'));
            $stmt = Database::pdo()->prepare(
                "SELECT st.id, st.show_date, st.show_time, c.name AS cinema_name, r.name AS room_name, m.name AS movie_title,
                        SUM(CASE WHEN s.status = 'AVAILABLE' THEN 1 ELSE 0 END) AS available_seats
                 FROM showtimes st
                 INNER JOIN cinemas c ON c.id = st.cinema_id
                 INNER JOIN rooms r ON r.id = st.room_id
                 INNER JOIN movies m ON m.id = st.movie_id
                 LEFT JOIN seats s ON s.showtime_id = st.id
                 WHERE st.status = 1
                   AND m.status = 1
                   AND st.show_date BETWEEN :start AND :end
                   AND LOWER(c.name) LIKE :cinema
                 GROUP BY st.id, st.show_date, st.show_time, c.name, r.name, m.name
                 ORDER BY st.show_date ASC, st.show_time ASC
                 LIMIT 20"
            );
            $stmt->execute([
                'start' => $start,
                'end' => $end,
                'cinema' => '%' . mb_strtolower($cinema, 'UTF-8') . '%',
            ]);
            $rows = $stmt->fetchAll();
            if ($rows === []) {
                return ['text' => 'Chua tim thay suat chieu o rap "' . $cinema . '" trong 10 ngay toi. Ban thu ten rap khac hoac bo sung ten phim nhe.'];
            }
            $lines = ['Suat chieu tai rap "' . $cinema . '" (tu hom nay den 10 ngay toi):'];
            foreach ($rows as $r) {
                $id = (int) $r['id'];
                $lines[] = '- ' . (string) $r['show_date']
                    . ' | ' . (string) $r['show_time']
                    . ' | ' . (string) $r['movie_title']
                    . ' | ' . (string) $r['cinema_name'] . ' - ' . (string) $r['room_name']
                    . ' | Con trong: ' . (int) $r['available_seats']
                    . ' | Link: ' . url('/booking/step-2?showtime_id=' . $id);
            }
            return ['text' => implode("\n", $lines), 'items' => $rows];
        }
        if ($movie === null) {
            return ['text' => 'Ban muon xem suat chieu cua phim nao? (Neu can, ban co the noi them rap: CGV/Lotte/Galaxy/BHD)'];
        }
        $date = $this->normalizeDate((string) ($slots['date_text'] ?? ''));
        if ($date === null) {
            return ['text' => $this->renderDateChoicesPrompt((int) $movie['id']), 'movie' => $movie, 'items' => []];
        }

        $stmt = Database::pdo()->prepare(
            "SELECT st.id, st.show_date, st.show_time, c.name AS cinema_name, r.name AS room_name,
                    SUM(CASE WHEN s.status = 'AVAILABLE' THEN 1 ELSE 0 END) AS available_seats
             FROM showtimes st
             INNER JOIN cinemas c ON c.id = st.cinema_id
             INNER JOIN rooms r ON r.id = st.room_id
             LEFT JOIN seats s ON s.showtime_id = st.id
             WHERE st.movie_id = :movie_id AND st.show_date = :show_date AND st.status = 1
               AND (:cinema = '' OR LOWER(c.name) LIKE :cinema_like)
             GROUP BY st.id, st.show_date, st.show_time, c.name, r.name
             ORDER BY st.show_time ASC"
        );
        $stmt->execute([
            'movie_id' => (int) $movie['id'],
            'show_date' => $date,
            'cinema' => $cinema,
            'cinema_like' => '%' . mb_strtolower($cinema, 'UTF-8') . '%',
        ]);
        $rows = $stmt->fetchAll();
        if ($rows === []) {
            return ['text' => 'Khong co suat chieu vao ngay ban chon. ' . $this->renderDateChoicesPrompt((int) $movie['id']), 'items' => [], 'movie' => $movie];
        }

        $lines = ["Suat chieu {$date}:"];
        foreach ($rows as $r) {
            $id = (int) $r['id'];
            $link = url('/booking/step-2?showtime_id=' . $id);
            $lines[] = '- Suat #' . $id
                . ' | ' . (string) $movie['title']
                . ' | ' . (string) $r['cinema_name'] . ' - ' . (string) $r['room_name']
                . ' | ' . (string) $r['show_time']
                . ' | Con trong: ' . (int) $r['available_seats']
                . ' | Link: ' . $link;
        }
        return ['text' => implode("\n", $lines), 'items' => $rows, 'movie' => $movie];
    }

    private function agentMovieDetail(array $slots): array
    {
        $keyword = trim((string) ($slots['movie_title'] ?? ''));
        if ($keyword === '') {
            return ['text' => 'Ban muon xem chi tiet phim nao?'];
        }
        $rows = $this->queryMovieSearch($keyword, '', false);
        if ($rows === []) {
            $tmdb = $this->queryTmdbMovies($keyword, '', '', '', '', 1);
            if ($tmdb !== []) {
                $m = $tmdb[0];
                $text = 'Thong tin tham khao tu TMDB: ' . (string) $m['title']
                    . "\nThe loai: " . (string) $m['genre']
                    . "\nThoi luong: " . (int) ($m['duration'] ?? 0) . ' min'
                    . "\nNgay phat hanh: " . (string) ($m['release_date'] ?? '')
                    . "\nChi tiet: " . (string) ($m['detail_url'] ?? '')
                    . "\nNeu ban muon dat ve, minh se tim tiep phim tu CSDL noi bo de lay suat chieu.";
                return ['text' => $text, 'item' => $m, 'fallback' => 'tmdb'];
            }
            return ['text' => 'Khong tim thay phim de xem chi tiet.'];
        }
        $m = $rows[0];
        $text = 'Phim #' . (int) $m['id'] . ': ' . (string) $m['title']
            . "\nThe loai: " . (string) $m['genre']
            . "\nThoi luong: " . (int) ($m['duration'] ?? 0) . ' min'
            . "\nNgay khoi chieu: " . (string) ($m['release_date'] ?? '')
            . "\nBan muon xem suat chieu hom nay hay ngay mai?";
        return ['text' => $text, 'item' => $m];
    }

    private function agentGeneralQa(array $slots): array
    {
        return ['text' => 'Mình có thể hỗ trợ: tìm phim, xem suất chiếu, gợi ý phim, kiểm tra ghế trống. Bạn muốn bắt đầu với tên phim (ví dụ: Avatar) hay thể loại?'];
    }

    private function queryMovieSearch(string $keyword, string $genre, bool $isRetry): array
    {
        $pdo = Database::pdo();
        $sql = 'SELECT m.id, m.name AS title, g.name AS genre, m.duration, m.release_date, m.description, m.age_rating, m.thumbnail, m.actors, m.director, m.country
                FROM movies m
                INNER JOIN genres g ON g.id = m.genre_id
                WHERE m.status = 1';
        $params = [];
        if ($keyword !== '') {
            $sql .= ' AND (m.name LIKE :q OR m.description LIKE :q OR m.actors LIKE :q OR m.director LIKE :q)';
            $params['q'] = '%' . $keyword . '%';
        }
        $sql .= ' ORDER BY m.release_date DESC, m.id DESC LIMIT 15';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        if ($genre !== '') {
            $genreNorm = $this->normalizeVi($genre);
            $rows = array_values(array_filter($rows, function (array $r) use ($genreNorm): bool {
                return str_contains($this->normalizeVi((string) ($r['genre'] ?? '')), $genreNorm);
            }));
        }
        $this->log('chatbot.search', ['keyword' => $keyword, 'genre' => $genre, 'retry' => $isRetry, 'count' => count($rows)]);
        return $rows;
    }

    private function tmdbApiKey(): string
    {
        return trim((string) (getenv('TMDB_API_KEY') ?: ''));
    }

    private function tmdbBearerToken(): string
    {
        return trim((string) (getenv('TMDB_BEARER_TOKEN') ?: getenv('TMDB_READ_ACCESS_TOKEN') ?: ''));
    }

    private function tmdbRequest(string $path, array $query = []): ?array
    {
        $apiKey = $this->tmdbApiKey();
        $bearer = $this->tmdbBearerToken();
        if ($apiKey === '' && $bearer === '') {
            return null;
        }
        $query['language'] = $query['language'] ?? 'vi-VN';
        if ($apiKey !== '') {
            $query['api_key'] = $apiKey;
        }
        $url = 'https://api.themoviedb.org/3/' . ltrim($path, '/');
        $qs = http_build_query($query);
        if ($qs !== '') {
            $url .= '?' . $qs;
        }
        $headers = "Accept: application/json\r\n";
        if ($bearer !== '') {
            $headers .= "Authorization: Bearer {$bearer}\r\n";
        }
        $ctx = stream_context_create([
            'http' => [
                'method' => 'GET',
                'header' => $headers,
                'timeout' => 4,
            ],
        ]);
        $raw = @file_get_contents($url, false, $ctx);
        if ($raw === false) {
            return null;
        }
        $json = json_decode($raw, true);
        return is_array($json) ? $json : null;
    }

    private function queryTmdbMovies(
        string $keyword,
        string $genre,
        string $actor = '',
        string $director = '',
        string $country = '',
        int $limit = 8
    ): array
    {
        $rows = [];
        $genreMap = [];
        $genreNameById = [];
        $genresResp = $this->tmdbRequest('genre/movie/list');
        foreach (($genresResp['genres'] ?? []) as $g) {
            $name = trim((string) ($g['name'] ?? ''));
            $id = (int) ($g['id'] ?? 0);
            if ($name !== '' && $id > 0) {
                $genreMap[$this->normalizeVi($name)] = $id;
                $genreNameById[$id] = $name;
            }
        }

        $genreId = 0;
        if ($genre !== '') {
            $needle = $this->normalizeVi($genre);
            foreach ($genreMap as $nm => $gid) {
                if (str_contains($nm, $needle) || str_contains($needle, $nm)) {
                    $genreId = (int) $gid;
                    break;
                }
            }
        }

        $countryCode = $this->tmdbResolveCountryCode($country);
        $actorId = $this->tmdbResolvePersonId($actor);
        $directorId = $this->tmdbResolvePersonId($director);
        $hasDiscoverFilters = $genreId > 0 || $countryCode !== '' || $actorId > 0 || $directorId > 0;

        if ($keyword !== '' && !$hasDiscoverFilters) {
            $endpoint = 'search/movie';
            $resp = $this->tmdbRequest('search/movie', ['query' => $keyword, 'page' => 1, 'include_adult' => 'false']);
        } else {
            $endpoint = 'discover/movie';
            $q = ['page' => 1, 'sort_by' => 'popularity.desc', 'include_adult' => 'false'];
            if ($genreId > 0) {
                $q['with_genres'] = (string) $genreId;
            }
            if ($countryCode !== '') {
                $q['with_origin_country'] = $countryCode;
            }
            if ($actorId > 0) {
                $q['with_cast'] = (string) $actorId;
            }
            if ($directorId > 0) {
                $q['with_crew'] = (string) $directorId;
            }
            $resp = $this->tmdbRequest('discover/movie', $q);
        }
        $rawResults = $resp['results'] ?? [];
        $rawPreview = [];
        if (is_array($rawResults)) {
            foreach (array_slice($rawResults, 0, 10) as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $rawPreview[] = [
                    'id' => (int) ($item['id'] ?? 0),
                    'title' => (string) ($item['title'] ?? $item['original_title'] ?? ''),
                    'release_date' => (string) ($item['release_date'] ?? ''),
                    'genre_ids' => array_values(array_map('intval', (array) ($item['genre_ids'] ?? []))),
                    'vote_average' => (float) ($item['vote_average'] ?? 0),
                    'poster_path' => (string) ($item['poster_path'] ?? ''),
                ];
            }
        }
        $this->log('chatbot.tmdb.response', [
            'endpoint' => $endpoint ?? '',
            'query' => [
                'keyword' => $keyword,
                'genre' => $genre,
                'actor' => $actor,
                'director' => $director,
                'country' => $country,
                'genre_id' => $genreId,
                'actor_id' => $actorId,
                'director_id' => $directorId,
                'country_code' => $countryCode,
            ],
            'result_count' => is_array($rawResults) ? count($rawResults) : 0,
            'results_preview' => $rawPreview,
        ]);
        $results = $rawResults;
        if (!is_array($results)) {
            return [];
        }

        foreach ($results as $r) {
            $tmdbId = (int) ($r['id'] ?? 0);
            if ($tmdbId <= 0) {
                continue;
            }
            $title = trim((string) ($r['title'] ?? $r['original_title'] ?? ''));
            if ($title === '') {
                continue;
            }
            if ($keyword !== '' && !str_contains($this->normalizeVi($title), $this->normalizeVi($keyword))) {
                continue;
            }
            $releaseDate = (string) ($r['release_date'] ?? '');
            $extra = $this->tmdbFetchMovieExtra($tmdbId);
            $genreNames = [];
            foreach ((array) ($r['genre_ids'] ?? []) as $gid) {
                $gid = (int) $gid;
                if ($gid <= 0) {
                    continue;
                }
                if (isset($genreNameById[$gid])) {
                    $genreNames[] = (string) $genreNameById[$gid];
                }
            }
            $rows[] = [
                'id' => 0,
                'tmdb_id' => $tmdbId,
                'source' => 'tmdb',
                'title' => $title,
                'genre' => $genreNames !== [] ? implode(', ', array_slice(array_unique($genreNames), 0, 3)) : ($genre !== '' ? $genre : 'Unknown'),
                'duration' => (int) ($extra['duration'] ?? 0),
                'release_date' => $releaseDate,
                'description' => (string) ($extra['description'] ?? (string) ($r['overview'] ?? '')),
                'thumbnail' => (string) ($extra['thumbnail'] ?? ''),
                'poster_path' => (string) ($r['poster_path'] ?? ''),
                'detail_url' => 'https://www.themoviedb.org/movie/' . $tmdbId,
                'booking_url' => '#',
                'director' => (string) ($extra['director'] ?? ''),
                'actors' => (string) ($extra['actors'] ?? ''),
                'country' => (string) ($extra['country'] ?? ''),
                'trailer_url' => (string) ($extra['trailer_url'] ?? ''),
                'age_rating' => (int) ($extra['age_rating'] ?? 0),
            ];
            if (count($rows) >= $limit) {
                break;
            }
        }

        $this->log('chatbot.tmdb.search', [
            'keyword' => $keyword,
            'genre' => $genre,
            'actor' => $actor,
            'director' => $director,
            'country' => $country,
            'count' => count($rows),
        ]);
        return $this->persistTmdbMoviesToLocal($rows);
    }

    private function persistTmdbMoviesToLocal(array $rows): array
    {
        if ($rows === []) {
            return [];
        }
        $pdo = Database::pdo();
        $selectByName = $pdo->prepare(
            'SELECT m.id, m.name, m.release_date, m.genre_id, g.name AS genre,
                    m.director, m.actors, m.description, m.thumbnail, m.trailer_url, m.duration, m.country, m.age_rating
             FROM movies m
             INNER JOIN genres g ON g.id = m.genre_id
             WHERE LOWER(m.name) = LOWER(:name)
             ORDER BY m.id DESC
             LIMIT 5'
        );
        $selectGenre = $pdo->prepare('SELECT id FROM genres WHERE LOWER(name) = LOWER(:name) LIMIT 1');
        $insertGenre = $pdo->prepare('INSERT INTO genres (name, description, status) VALUES (:name, :description, 1)');
        $insertMovie = $pdo->prepare(
            'INSERT INTO movies
            (genre_id, name, director, actors, description, thumbnail, trailer_url, release_date, duration, country, age_rating, status)
            VALUES
            (:genre_id, :name, :director, :actors, :description, :thumbnail, :trailer_url, :release_date, :duration, :country, :age_rating, 1)'
        );
        $updateMovie = $pdo->prepare(
            'UPDATE movies
             SET director = :director,
                 actors = :actors,
                 description = :description,
                 thumbnail = :thumbnail,
                 trailer_url = :trailer_url,
                 duration = :duration,
                 country = :country,
                 age_rating = :age_rating
             WHERE id = :id'
        );

        $inserted = 0;
        $insertedTitles = [];
        $existingTitles = [];
        $resolved = [];
        foreach ($rows as $r) {
            $title = trim((string) ($r['title'] ?? ''));
            if ($title === '') {
                continue;
            }
            $releaseDate = trim((string) ($r['release_date'] ?? ''));
            $selectByName->execute(['name' => $title]);
            $candidates = $selectByName->fetchAll();

            $local = null;
            if (is_array($candidates) && $candidates !== []) {
                if ($releaseDate !== '') {
                    foreach ($candidates as $cand) {
                        if ((string) ($cand['release_date'] ?? '') === $releaseDate) {
                            $local = $cand;
                            break;
                        }
                    }
                }
                if ($local === null) {
                    $local = $candidates[0];
                }
            }

            if ($local === null) {
                $genreText = trim((string) ($r['genre'] ?? ''));
                $genreName = trim(explode(',', $genreText)[0] ?? '');
                if ($genreName === '') {
                    $genreName = 'Khac';
                }
                $selectGenre->execute(['name' => $genreName]);
                $genreId = (int) ($selectGenre->fetchColumn() ?: 0);
                if ($genreId <= 0) {
                    $insertGenre->execute([
                        'name' => $genreName,
                        'description' => 'Auto-created by TMDB fallback',
                    ]);
                    $genreId = (int) $pdo->lastInsertId();
                }

                $insertMovie->execute([
                    'genre_id' => $genreId,
                    'name' => $title,
                    'director' => trim((string) ($r['director'] ?? '')) ?: null,
                    'actors' => trim((string) ($r['actors'] ?? '')) ?: null,
                    'description' => trim((string) ($r['description'] ?? '')) ?: null,
                    'thumbnail' => trim((string) ($r['thumbnail'] ?? '')) ?: null,
                    'trailer_url' => trim((string) ($r['trailer_url'] ?? '')) ?: null,
                    'release_date' => $releaseDate !== '' ? $releaseDate : null,
                    'duration' => (int) ($r['duration'] ?? 0) > 0 ? (int) $r['duration'] : null,
                    'country' => trim((string) ($r['country'] ?? '')) ?: null,
                    'age_rating' => (int) ($r['age_rating'] ?? 0) > 0 ? (int) $r['age_rating'] : null,
                ]);
                $local = [
                    'id' => (int) $pdo->lastInsertId(),
                    'name' => $title,
                    'release_date' => $releaseDate,
                    'genre' => $genreName,
                ];
                $inserted++;
                $insertedTitles[] = [
                    'id' => (int) $local['id'],
                    'name' => $title,
                    'release_date' => $releaseDate,
                    'genre' => $genreName,
                ];
            } else {
                $newDirector = trim((string) ($r['director'] ?? ''));
                $newActors = trim((string) ($r['actors'] ?? ''));
                $newDesc = trim((string) ($r['description'] ?? ''));
                $newThumb = trim((string) ($r['thumbnail'] ?? ''));
                $newTrailer = trim((string) ($r['trailer_url'] ?? ''));
                $newDuration = (int) ($r['duration'] ?? 0);
                $newCountry = trim((string) ($r['country'] ?? ''));
                $newAge = (int) ($r['age_rating'] ?? 0);

                $merged = [
                    'director' => trim((string) ($local['director'] ?? '')) !== '' ? (string) $local['director'] : ($newDirector !== '' ? $newDirector : null),
                    'actors' => trim((string) ($local['actors'] ?? '')) !== '' ? (string) $local['actors'] : ($newActors !== '' ? $newActors : null),
                    'description' => trim((string) ($local['description'] ?? '')) !== '' ? (string) $local['description'] : ($newDesc !== '' ? $newDesc : null),
                    'thumbnail' => trim((string) ($local['thumbnail'] ?? '')) !== '' ? (string) $local['thumbnail'] : ($newThumb !== '' ? $newThumb : null),
                    'trailer_url' => trim((string) ($local['trailer_url'] ?? '')) !== '' ? (string) $local['trailer_url'] : ($newTrailer !== '' ? $newTrailer : null),
                    'duration' => (int) ($local['duration'] ?? 0) > 0 ? (int) $local['duration'] : ($newDuration > 0 ? $newDuration : null),
                    'country' => trim((string) ($local['country'] ?? '')) !== '' ? (string) $local['country'] : ($newCountry !== '' ? $newCountry : null),
                    'age_rating' => (int) ($local['age_rating'] ?? 0) > 0 ? (int) $local['age_rating'] : ($newAge > 0 ? $newAge : null),
                ];
                $updateMovie->execute([
                    'id' => (int) ($local['id'] ?? 0),
                    'director' => $merged['director'],
                    'actors' => $merged['actors'],
                    'description' => $merged['description'],
                    'thumbnail' => $merged['thumbnail'],
                    'trailer_url' => $merged['trailer_url'],
                    'duration' => $merged['duration'],
                    'country' => $merged['country'],
                    'age_rating' => $merged['age_rating'],
                ]);
                $existingTitles[] = [
                    'id' => (int) ($local['id'] ?? 0),
                    'name' => (string) ($local['name'] ?? $title),
                    'release_date' => (string) ($local['release_date'] ?? ''),
                ];
            }

            $resolved[] = [
                'id' => (int) ($local['id'] ?? 0),
                'source' => 'local',
                'title' => (string) ($local['name'] ?? $title),
                'genre' => (string) ($local['genre'] ?? ($r['genre'] ?? '')),
                'duration' => (int) ($r['duration'] ?? 0),
                'release_date' => (string) ($local['release_date'] ?? $releaseDate),
                'description' => (string) ($r['description'] ?? ''),
                'thumbnail' => trim((string) ($r['thumbnail'] ?? '')),
                'poster_path' => (string) ($r['poster_path'] ?? ''),
                'detail_url' => url('/movie/' . (int) ($local['id'] ?? 0)),
                'booking_url' => url('/booking/step-1?movie_id=' . (int) ($local['id'] ?? 0)),
            ];
        }

        $this->log('chatbot.tmdb.persist', [
            'input_count' => count($rows),
            'resolved_count' => count($resolved),
            'inserted' => $inserted,
            'inserted_movies' => $insertedTitles,
            'existing_movies' => $existingTitles,
        ]);
        return $resolved;
    }

    private function tmdbResolvePersonId(string $name): int
    {
        $name = trim($name);
        if ($name === '') {
            return 0;
        }
        $resp = $this->tmdbRequest('search/person', ['query' => $name, 'page' => 1, 'include_adult' => 'false']);
        $first = $resp['results'][0] ?? null;
        return is_array($first) ? (int) ($first['id'] ?? 0) : 0;
    }

    private function tmdbFetchMovieExtra(int $tmdbId): array
    {
        if ($tmdbId <= 0) {
            return [];
        }
        $resp = $this->tmdbRequest('movie/' . $tmdbId, ['append_to_response' => 'credits,videos,release_dates']);
        if (!is_array($resp)) {
            return [];
        }

        $director = '';
        foreach ((array) ($resp['credits']['crew'] ?? []) as $crew) {
            if (!is_array($crew)) {
                continue;
            }
            if (strtolower((string) ($crew['job'] ?? '')) === 'director') {
                $director = trim((string) ($crew['name'] ?? ''));
                break;
            }
        }

        $actors = [];
        foreach (array_slice((array) ($resp['credits']['cast'] ?? []), 0, 8) as $cast) {
            if (!is_array($cast)) {
                continue;
            }
            $name = trim((string) ($cast['name'] ?? ''));
            if ($name !== '') {
                $actors[] = $name;
            }
        }

        $country = '';
        foreach ((array) ($resp['production_countries'] ?? []) as $pc) {
            if (!is_array($pc)) {
                continue;
            }
            $nm = trim((string) ($pc['name'] ?? ''));
            if ($nm !== '') {
                $country = $nm;
                break;
            }
        }

        $trailerUrl = '';
        foreach ((array) ($resp['videos']['results'] ?? []) as $v) {
            if (!is_array($v)) {
                continue;
            }
            $site = strtolower((string) ($v['site'] ?? ''));
            $type = strtolower((string) ($v['type'] ?? ''));
            $key = trim((string) ($v['key'] ?? ''));
            if ($site === 'youtube' && $key !== '' && ($type === 'trailer' || $type === 'teaser')) {
                $trailerUrl = 'https://www.youtube.com/watch?v=' . $key;
                break;
            }
        }

        $cert = '';
        foreach ((array) ($resp['release_dates']['results'] ?? []) as $rd) {
            if (!is_array($rd)) {
                continue;
            }
            $iso = strtoupper((string) ($rd['iso_3166_1'] ?? ''));
            $dates = (array) ($rd['release_dates'] ?? []);
            foreach ($dates as $d) {
                if (!is_array($d)) {
                    continue;
                }
                $c = trim((string) ($d['certification'] ?? ''));
                if ($c === '') {
                    continue;
                }
                if ($iso === 'VN') {
                    $cert = $c;
                    break 2;
                }
                if ($cert === '' && $iso === 'US') {
                    $cert = $c;
                } elseif ($cert === '') {
                    $cert = $c;
                }
            }
        }

        return [
            'duration' => (int) ($resp['runtime'] ?? 0),
            'description' => trim((string) ($resp['overview'] ?? '')),
            'thumbnail' => trim((string) ($resp['poster_path'] ?? '')),
            'trailer_url' => $trailerUrl,
            'director' => $director,
            'actors' => $actors !== [] ? implode(', ', $actors) : '',
            'country' => $country,
            'age_rating' => $this->mapCertificationToAge($cert),
        ];
    }

    private function mapCertificationToAge(string $certification): int
    {
        $c = strtoupper(trim($certification));
        if ($c === '') {
            return 0;
        }
        if (preg_match('/(\d{1,2})/', $c, $m)) {
            return (int) $m[1];
        }
        $map = [
            'G' => 0,
            'PG' => 10,
            'PG-13' => 13,
            'R' => 17,
            'NC-17' => 17,
        ];
        return $map[$c] ?? 0;
    }

    private function tmdbResolveCountryCode(string $country): string
    {
        $n = $this->normalizeVi($country);
        if ($n === '') {
            return '';
        }
        if (preg_match('/^[a-z]{2}$/', $n)) {
            return strtoupper($n);
        }
        $map = [
            'viet nam' => 'VN', 'vietnam' => 'VN',
            'my' => 'US', 'usa' => 'US', 'united states' => 'US',
            'han quoc' => 'KR', 'korea' => 'KR',
            'nhat ban' => 'JP', 'japan' => 'JP',
            'trung quoc' => 'CN', 'china' => 'CN',
            'thai lan' => 'TH', 'thailand' => 'TH',
            'an do' => 'IN', 'india' => 'IN',
            'phap' => 'FR', 'france' => 'FR',
            'anh' => 'GB', 'uk' => 'GB', 'united kingdom' => 'GB',
        ];
        return $map[$n] ?? '';
    }

    private function filterRowsByMeta(array $rows, string $actor, string $director, string $country): array
    {
        if ($actor === '' && $director === '' && $country === '') {
            return $rows;
        }
        $an = $this->normalizeVi($actor);
        $dn = $this->normalizeVi($director);
        $cn = $this->normalizeVi($country);
        return array_values(array_filter($rows, function (array $r) use ($an, $dn, $cn): bool {
            if ($an !== '' && !str_contains($this->normalizeVi((string) ($r['actors'] ?? '')), $an)) {
                return false;
            }
            if ($dn !== '' && !str_contains($this->normalizeVi((string) ($r['director'] ?? '')), $dn)) {
                return false;
            }
            if ($cn !== '' && !str_contains($this->normalizeVi((string) ($r['country'] ?? '')), $cn)) {
                return false;
            }
            return true;
        }));
    }

    private function llmClassifier(string $message, array $memory): ?array
    {
        if ($this->llmBearerToken() === '' || $this->isLlmCircuitOpen()) {
            return null;
        }

        $ctx = $memory['conversation_state'] ?? [];
        $pending = (string) ($ctx['pending_intent'] ?? '');
        $lastMovie = (string) ($ctx['last_movie_title'] ?? '');
        $contextHint = $pending !== '' || $lastMovie !== ''
            ? ' Conversation context: pending_intent=' . $pending . '; last_movie=' . $lastMovie . '.'
            : '';
        $prompt = 'You are a classifier for a Vietnamese cinema booking assistant. '
            . 'Return ONLY valid JSON with keys: intent (one of movies_today, search_movie, recommend_movie, showtime_query, movie_detail, general_qa), '
            . 'intents (array of same strings), confidence (0-1 number), slots (object with optional keys movie_title, date_text, time_text, genre, age, advisory, cinema, actor, director, country), entities (same as slots). '
            . 'If user asks which movie is best/hottest/worth watching for a day (e.g. phim hay nhat ngay mai), use recommend_movie and set slots.advisory to "1". '
            . 'If user names a movie or says "phim <name>", use search_movie and put the title in slots.movie_title.'
            . $contextHint
            . ' User message: ' . $message;
        $result = $this->callLlm($prompt);
        if ($result === null) {
            $this->recordLlmFailure();
            return null;
        }
        $this->resetLlmFailures();
        $json = json_decode($result, true);
        if (!is_array($json) || !$this->isValidSupervisor($json)) {
            return null;
        }
        $json['classifier'] = 'llm';
        return $json;
    }

    private function llmRewriteResponse(string $baseText, array $supervisor, array $routerOutput, array $memory): ?string
    {
        if ($this->llmBearerToken() === '' || $this->isLlmCircuitOpen()) {
            return null;
        }
        $isAdvisory = (($supervisor['slots']['advisory'] ?? '') === '1')
            || !empty($routerOutput['recommend_movie']['advisory']);
        if ($isAdvisory) {
            $prompt = 'Ban la tu van vien rap phim. Viet lai noi dung goi y duoi day bang tieng Viet CO DAU, than thien, sinh dong nhu dang tu van truc tiep. '
                . 'Giu nguyen ten phim, the loai, thoi luong, ten dao dien, tat ca URL va cau bullet (y nghi factual giu nguyen, co the viet lai cach dien dat). '
                . 'Khong them phim moi khong co trong danh sach. Goi y ngan vi sao tung phim co the hop so thich dua tren mo ta. Van ban: ' . $baseText;
        } else {
            $prompt = 'Rewrite this assistant reply in natural Vietnamese WITH diacritics (unicode). '
                . 'Keep every fact, number, date, link URL, showtime id, and movie id exactly the same. Do not add new facts. Text: ' . $baseText;
        }
        $result = $this->callLlm($prompt);
        if ($result === null) {
            $this->recordLlmFailure();
            return null;
        }
        $this->resetLlmFailures();
        return trim($result);
    }

    private function llmBearerToken(): string
    {
        $k = trim((string) (getenv('LLM_API_KEY') ?: getenv('OPENAI_API_KEY') ?: ''));
        return $k;
    }

    private function llmChatUrl(): string
    {
        $base = trim((string) (getenv('LLM_BASE_URL') ?: 'https://api.openai.com/v1'));
        if ($base === '') {
            $base = 'https://api.openai.com/v1';
        }
        return rtrim($base, '/') . '/chat/completions';
    }

    private function llmModelId(): string
    {
        $m = trim((string) (getenv('LLM_MODEL') ?: ''));
        return $m !== '' ? $m : 'gpt-4o-mini';
    }

    private function callLlm(string $prompt): ?string
    {
        $apiKey = $this->llmBearerToken();
        if ($apiKey === '') {
            return null;
        }

        $url = $this->llmChatUrl();
        $payload = json_encode([
            'model' => $this->llmModelId(),
            'messages' => [
                ['role' => 'system', 'content' => 'Return plain text or strict JSON as requested.'],
                ['role' => 'user', 'content' => $prompt],
            ],
            'temperature' => 0.2,
        ]);
        if ($payload === false) {
            return null;
        }

        $attempt = 0;
        while ($attempt < self::LLM_RETRY) {
            $attempt++;
            $ctx = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => "Content-Type: application/json\r\nAuthorization: Bearer " . $apiKey . "\r\n",
                    'content' => $payload,
                    'timeout' => self::LLM_TIMEOUT_SECONDS,
                ],
            ]);
            $raw = @file_get_contents($url, false, $ctx);
            if ($raw !== false) {
                $data = json_decode($raw, true);
                $content = (string) ($data['choices'][0]['message']['content'] ?? '');
                if ($content !== '') {
                    return $content;
                }
            }
            usleep((int) (200000 * $attempt));
        }
        return null;
    }

    private function normalizeDate(string $dateText): ?string
    {
        $s = mb_strtolower(trim($dateText), 'UTF-8');
        if ($s === '') {
            return null;
        }
        if (str_contains($s, 'hôm nay') || str_contains($s, 'hom nay') || $s === 'today') {
            return date('Y-m-d');
        }
        if (str_contains($s, 'ngày mai') || str_contains($s, 'ngay mai') || $s === 'tomorrow') {
            return date('Y-m-d', strtotime('+1 day'));
        }
        if (preg_match('/\b(\d{4}-\d{2}-\d{2})\b/', $s, $m)) {
            return $m[1];
        }
        if (preg_match('/\b(\d{2})\/(\d{2})\/(\d{4})\b/', $s, $m)) {
            return $m[3] . '-' . $m[2] . '-' . $m[1];
        }
        return null;
    }

    private function extractMovieTitle(string $message): string
    {
        $plain = $this->normalizeVi($message);
        if (
            str_contains($plain, 'dien vien')
            || str_contains($plain, 'dao dien')
            || str_contains($plain, 'quoc gia')
            || str_contains($plain, 'the loai')
            || preg_match('/^phim\s+cua\s+/u', $plain)
            || preg_match('/^phim\s+.*\s+cua\s+(my|han|han quoc|nhat|nhat ban|trung|trung quoc|thai|thai lan|an do|phap|anh|uc)\b/u', $plain)
        ) {
            return '';
        }
        $patterns = [
            '/(?:tim\\s+phim|tìm\\s+phim|movie)\\s*[:\-]?\s*(.+)$/iu',
            '/(?:xem\\s+phim|xem)\\s*[:\-]?\s*(.+)$/iu',
            '/^phim\\s+(.+)$/iu',
        ];
        foreach ($patterns as $p) {
            if (preg_match($p, trim($message), $m) && isset($m[1]) && trim((string) $m[1]) !== '') {
                return trim((string) $m[1]);
            }
        }
        return '';
    }

    private function extractDateText(string $messageLower): string
    {
        foreach (['hôm nay', 'hom nay', 'ngày mai', 'ngay mai', 'today', 'tomorrow'] as $k) {
            if (str_contains($messageLower, $k)) {
                return $k;
            }
        }
        if (preg_match('/\b\d{4}-\d{2}-\d{2}\b/', $messageLower, $m)) {
            return $m[0];
        }
        return '';
    }

    private function extractTimeText(string $messageLower): string
    {
        if (preg_match('/\b(\d{1,2}:\d{2})\b/', $messageLower, $m)) {
            return $m[1];
        }
        foreach (['toi nay', 'sang', 'chieu', 'toi'] as $k) {
            if (str_contains($messageLower, $k)) {
                return $k;
            }
        }
        return '';
    }

    private function extractGenre(string $messageLower): string
    {
        $plain = $this->normalizeVi($messageLower);
        $genres = [
            'hanh dong' => ['hanh dong', 'action'],
            'ngon tinh' => ['ngon tinh', 'romance', 'tinh cam'],
            'kinh di' => ['kinh di', 'horror'],
            'hai' => ['hai', 'comedy'],
            'co trang' => ['co trang'],
            'hoat hinh' => ['hoat hinh', 'animation'],
            'ca nhac' => ['ca nhac', 'music'],
            'vien tuong' => ['vien tuong', 'sci fi', 'scifi'],
        ];
        foreach ($genres as $canonical => $aliases) {
            foreach ($aliases as $a) {
                if (str_contains($plain, $a)) {
                    return $canonical;
                }
            }
        }
        if (preg_match('/the loai\\s*(phim)?\\s*([a-z\\s]+)/', $plain, $m)) {
            return trim((string) ($m[2] ?? ''));
        }
        return '';
    }

    private function extractCinema(string $message): string
    {
        $plain = $this->normalizeVi($message);
        $chains = ['cgv', 'lotte', 'galaxy', 'bhd'];
        foreach ($chains as $chain) {
            if (str_contains($plain, $chain)) {
                return strtoupper($chain);
            }
        }
        if (preg_match('/(?:rap|rap phim|cinema)\s+([a-z0-9\s\-\.\&]{2,60})/iu', $plain, $m)) {
            return trim((string) ($m[1] ?? ''));
        }
        return '';
    }

    private function extractActor(string $message): string
    {
        $plain = $this->normalizeVi($message);
        if (preg_match('/(?:dien vien|actor)\s*[:\-]?\s*([a-z0-9\.\-\s]{2,80})/iu', $plain, $m)) {
            return trim((string) ($m[1] ?? ''));
        }
        return '';
    }

    private function extractDirector(string $message): string
    {
        $plain = $this->normalizeVi($message);
        if (preg_match('/(?:dao dien|director)\s*[:\-]?\s*([a-z0-9\.\-\s]{2,80})/iu', $plain, $m)) {
            return trim((string) ($m[1] ?? ''));
        }
        return '';
    }

    private function extractCountry(string $message): string
    {
        $plain = $this->normalizeVi($message);
        if (preg_match('/(?:quoc gia|nuoc)\s*[:\-]?\s*([a-z\s]{2,40})/iu', $plain, $m)) {
            $raw = trim((string) ($m[1] ?? ''));
            if ($raw !== '') {
                return $raw;
            }
        }

        $aliases = [
            'viet nam' => ['viet nam', 'vietnam', 'vn'],
            'my' => ['my', 'nuoc my', 'usa', 'us', 'hoa ky', 'america'],
            'han quoc' => ['han quoc', 'han', 'korea', 'kr'],
            'nhat ban' => ['nhat ban', 'nhat', 'japan', 'jp'],
            'trung quoc' => ['trung quoc', 'trung', 'china', 'cn'],
            'thai lan' => ['thai lan', 'thai', 'thailand', 'th'],
            'an do' => ['an do', 'india', 'in'],
            'phap' => ['phap', 'france', 'fr'],
            'anh' => ['anh', 'uk', 'united kingdom', 'gb'],
            'uc' => ['uc', 'australia', 'au'],
        ];
        foreach ($aliases as $canonical => $keys) {
            foreach ($keys as $k) {
                if (preg_match('/\b' . preg_quote($k, '/') . '\b/u', $plain)) {
                    return $canonical;
                }
            }
        }
        return '';
    }

    private function extractAge(string $messageLower): int
    {
        if (preg_match('/\b(\d{1,2})\s*\+?\s*tuoi\b/u', $messageLower, $m)) {
            return (int) $m[1];
        }
        return 0;
    }

    private function rewriteKeyword(string $keyword): string
    {
        $k = preg_replace('/\s+/', ' ', trim($keyword)) ?? $keyword;
        return mb_strtoupper($k, 'UTF-8');
    }

    private function normalizeVi(string $text): string
    {
        $s = mb_strtolower(trim($text), 'UTF-8');
        $map = [
            'à' => 'a', 'á' => 'a', 'ạ' => 'a', 'ả' => 'a', 'ã' => 'a',
            'â' => 'a', 'ầ' => 'a', 'ấ' => 'a', 'ậ' => 'a', 'ẩ' => 'a', 'ẫ' => 'a',
            'ă' => 'a', 'ằ' => 'a', 'ắ' => 'a', 'ặ' => 'a', 'ẳ' => 'a', 'ẵ' => 'a',
            'è' => 'e', 'é' => 'e', 'ẹ' => 'e', 'ẻ' => 'e', 'ẽ' => 'e',
            'ê' => 'e', 'ề' => 'e', 'ế' => 'e', 'ệ' => 'e', 'ể' => 'e', 'ễ' => 'e',
            'ì' => 'i', 'í' => 'i', 'ị' => 'i', 'ỉ' => 'i', 'ĩ' => 'i',
            'ò' => 'o', 'ó' => 'o', 'ọ' => 'o', 'ỏ' => 'o', 'õ' => 'o',
            'ô' => 'o', 'ồ' => 'o', 'ố' => 'o', 'ộ' => 'o', 'ổ' => 'o', 'ỗ' => 'o',
            'ơ' => 'o', 'ờ' => 'o', 'ớ' => 'o', 'ợ' => 'o', 'ở' => 'o', 'ỡ' => 'o',
            'ù' => 'u', 'ú' => 'u', 'ụ' => 'u', 'ủ' => 'u', 'ũ' => 'u',
            'ư' => 'u', 'ừ' => 'u', 'ứ' => 'u', 'ự' => 'u', 'ử' => 'u', 'ữ' => 'u',
            'ỳ' => 'y', 'ý' => 'y', 'ỵ' => 'y', 'ỷ' => 'y', 'ỹ' => 'y',
            'đ' => 'd',
        ];
        $s = strtr($s, $map);
        $s = preg_replace('/\s+/', ' ', $s) ?? $s;
        return $s;
    }

    private function isValidSupervisor(array $data): bool
    {
        return isset($data['intent'], $data['confidence'], $data['slots'])
            && is_string($data['intent'])
            && is_numeric($data['confidence'])
            && is_array($data['slots']);
    }

    public function resetMemory(string $sessionId, ?int $userId): void
    {
        $key = $this->memoryKey($sessionId, $userId);
        if (isset($_SESSION['chatbot_memory'][$key])) {
            unset($_SESSION['chatbot_memory'][$key]);
        }
    }

    private function memoryKey(string $sessionId, ?int $userId): string
    {
        return ($userId !== null ? 'u:' . $userId : 's:' . $sessionId);
    }

    private function loadMemory(string $key): array
    {
        if (!isset($_SESSION['chatbot_memory'])) {
            $_SESSION['chatbot_memory'] = [];
        }
        if (!isset($_SESSION['chatbot_memory'][$key])) {
            $_SESSION['chatbot_memory'][$key] = [
                'schema_version' => self::MEMORY_SCHEMA_VERSION,
                'updated_at' => time(),
                'recent_messages' => [],
                'summary' => '',
                'user_preferences' => [],
                'conversation_state' => [
                    'pending_intent' => '',
                    'last_movie_id' => 0,
                    'last_movie_title' => '',
                ],
            ];
        }
        return $_SESSION['chatbot_memory'][$key];
    }

    private function appendMemory(string $key, string $role, string $content, array $current): void
    {
        $mem = $this->loadMemory($key);
        $mem['recent_messages'][] = [
            'role' => $role,
            'content' => $content,
            'ts' => time(),
        ];
        if (count($mem['recent_messages']) > self::MEMORY_LIMIT) {
            $overflow = array_splice($mem['recent_messages'], 0, count($mem['recent_messages']) - self::MEMORY_LIMIT);
            $summaryLines = [];
            foreach ($overflow as $msg) {
                $summaryLines[] = $msg['role'] . ': ' . mb_substr((string) $msg['content'], 0, 80, 'UTF-8');
            }
            $existingSummary = (string) ($mem['summary'] ?? '');
            $mem['summary'] = trim($existingSummary . ' | ' . implode(' | ', $summaryLines));
        }
        $mem['updated_at'] = time();
        $_SESSION['chatbot_memory'][$key] = $mem;
    }

    private function extractPreferences(string $key, string $message): void
    {
        $mem = $this->loadMemory($key);
        $lower = mb_strtolower($message, 'UTF-8');
        $genre = $this->extractGenre($lower);
        if ($genre !== '') {
            $mem['user_preferences']['genre'] = $genre;
        }
        $time = $this->extractTimeText($lower);
        if ($time !== '') {
            $mem['user_preferences']['time_slot'] = $time;
        }
        $cinema = $this->extractCinema($message);
        if ($cinema !== '') {
            $mem['user_preferences']['cinema'] = $cinema;
        }
        $mem['updated_at'] = time();
        $_SESSION['chatbot_memory'][$key] = $mem;
    }

    private function cleanupExpiredMemory(): void
    {
        if (!isset($_SESSION['chatbot_memory']) || !is_array($_SESSION['chatbot_memory'])) {
            return;
        }
        $now = time();
        foreach ($_SESSION['chatbot_memory'] as $k => $mem) {
            $updatedAt = (int) ($mem['updated_at'] ?? 0);
            if ($updatedAt > 0 && ($now - $updatedAt) > self::MEMORY_TTL_SECONDS) {
                unset($_SESSION['chatbot_memory'][$k]);
            }
        }
    }

    private function buildMovieCardsPayload(array $routerOutput, string $primaryIntent): array
    {
        $items = [];
        if ($primaryIntent === 'search_movie' && isset($routerOutput['search_movie']['items'])) {
            $items = $routerOutput['search_movie']['items'];
        } elseif ($primaryIntent === 'recommend_movie' && isset($routerOutput['recommend_movie']['items'])) {
            $items = $routerOutput['recommend_movie']['items'];
        } elseif ($primaryIntent === 'movies_today' && isset($routerOutput['movies_today']['items'])) {
            $items = $routerOutput['movies_today']['items'];
        }
        if ($items === []) {
            return [];
        }
        $cards = [];
        foreach (array_slice($items, 0, 6) as $r) {
            $id = (int) ($r['id'] ?? 0);
            $source = (string) ($r['source'] ?? 'local');
            $thumb = trim((string) ($r['thumbnail'] ?? ''));
            $poster = '';
            if ($thumb !== '') {
                if (str_starts_with($thumb, 'http://') || str_starts_with($thumb, 'https://')) {
                    $poster = $thumb;
                } elseif (str_starts_with($thumb, '/')) {
                    $poster = 'https://image.tmdb.org/t/p/w500' . $thumb;
                } else {
                    $safeThumb = basename(str_replace(['\\', "\0"], '', $thumb));
                    $poster = $safeThumb !== '' ? url('/resources/views/site/images/movie/' . $safeThumb) : '';
                }
            }
            if ($poster === '' && $source === 'tmdb') {
                $posterPath = trim((string) ($r['poster_path'] ?? ''));
                if ($posterPath !== '') {
                    $poster = 'https://image.tmdb.org/t/p/w500' . $posterPath;
                }
            }
            $detailUrl = $source === 'tmdb'
                ? (string) ($r['detail_url'] ?? '')
                : ($id > 0 ? url('/movie/' . $id) : '');
            $bookingUrl = $source === 'tmdb'
                ? '#'
                : ($id > 0 ? url('/booking/step-1?movie_id=' . $id) : '#');
            $cards[] = [
                'id' => $id,
                'title' => (string) ($r['title'] ?? ''),
                'genre' => (string) ($r['genre'] ?? ''),
                'duration' => (int) ($r['duration'] ?? 0),
                'release_date' => (string) ($r['release_date'] ?? ''),
                'poster_url' => $poster,
                'detail_url' => $detailUrl,
                'booking_url' => $bookingUrl,
                'badge' => $this->movieCardBadge((string) ($r['release_date'] ?? ''), max(1, $id)),
            ];
        }

        return $cards;
    }

    private function movieCardBadge(string $releaseDate, int $movieId): string
    {
        if ($releaseDate !== '') {
            $t = strtotime($releaseDate . ' 12:00:00');
            if ($t !== false) {
                $now = time();
                if ($t > $now && ($t - $now) < 35 * 86400) {
                    return 'Sắp chiếu HOT';
                }
                if ($t <= $now && ($now - $t) < 90 * 86400) {
                    return 'Mới ra rạp';
                }
            }
        }
        $hints = ['Deal vé xem phim', 'Đang được săn vé', 'Top tuần này', 'Cực cuốn — đừng bỏ lỡ'];

        return $hints[$movieId % count($hints)];
    }

    private function buildResponse(string $text, string $mode, array $supervisor, array $routerOutput, array $memory): array
    {
        $intent = (string) ($supervisor['intent'] ?? '');

        return [
            'mode' => $mode,
            'response' => $text,
            'movie_cards' => $this->buildMovieCardsPayload($routerOutput, $intent),
            'supervisor' => $supervisor,
            'router' => $routerOutput,
            'memory' => [
                'schema_version' => $memory['schema_version'] ?? self::MEMORY_SCHEMA_VERSION,
                'summary' => $memory['summary'] ?? '',
                'recent_messages' => $memory['recent_messages'] ?? [],
                'user_preferences' => $memory['user_preferences'] ?? [],
            ],
            'next_step_hint' => $this->nextStepHint($text),
        ];
    }

    private function nextStepHint(string $text): string
    {
        if (str_contains($text, 'Ban muon')) {
            return 'clarify';
        }
        return 'continue';
    }

    private function log(string $event, array $context): void
    {
        $line = date('c') . ' ' . $event . ' ' . json_encode($context, JSON_UNESCAPED_UNICODE) . PHP_EOL;
        @file_put_contents(BASE_PATH . '/storage_chatbot.log', $line, FILE_APPEND);
    }

    private function isLlmCircuitOpen(): bool
    {
        $cb = $_SESSION['chatbot_llm_cb'] ?? ['fails' => 0, 'opened_at' => 0];
        if (($cb['fails'] ?? 0) < self::LLM_CB_THRESHOLD) {
            return false;
        }
        $openedAt = (int) ($cb['opened_at'] ?? 0);
        if ($openedAt === 0) {
            return false;
        }
        return (time() - $openedAt) < self::LLM_CB_COOLDOWN_SECONDS;
    }

    private function recordLlmFailure(): void
    {
        $cb = $_SESSION['chatbot_llm_cb'] ?? ['fails' => 0, 'opened_at' => 0];
        $cb['fails'] = (int) ($cb['fails'] ?? 0) + 1;
        if ($cb['fails'] >= self::LLM_CB_THRESHOLD) {
            $cb['opened_at'] = time();
        }
        $_SESSION['chatbot_llm_cb'] = $cb;
    }

    private function resetLlmFailures(): void
    {
        $_SESSION['chatbot_llm_cb'] = ['fails' => 0, 'opened_at' => 0];
    }

    private function updateConversationState(string $memoryKey, array $supervisor, array $routerOutput): void
    {
        $mem = $this->loadMemory($memoryKey);
        $state = $mem['conversation_state'] ?? [
            'pending_intent' => '',
            'last_movie_id' => 0,
            'last_movie_title' => '',
        ];
        $state['pending_intent'] = (string) ($supervisor['intent'] ?? '');

        if (isset($routerOutput['search_movie']['top_movie_id'])) {
            $topMovieId = (int) $routerOutput['search_movie']['top_movie_id'];
            if ($topMovieId > 0) {
                $state['last_movie_id'] = $topMovieId;
                $items = $routerOutput['search_movie']['items'] ?? [];
                if (isset($items[0]['title'])) {
                    $state['last_movie_title'] = (string) $items[0]['title'];
                }
                $state['pending_intent'] = 'showtime_query';
            }
        } elseif (isset($routerOutput['showtime_query']['movie']['id'])) {
            $state['last_movie_id'] = (int) $routerOutput['showtime_query']['movie']['id'];
            $state['last_movie_title'] = (string) ($routerOutput['showtime_query']['movie']['title'] ?? '');
            $state['pending_intent'] = 'showtime_query';
        } elseif (isset($routerOutput['movie_detail']['item']['id'])) {
            $state['last_movie_id'] = (int) $routerOutput['movie_detail']['item']['id'];
            $state['last_movie_title'] = (string) ($routerOutput['movie_detail']['item']['title'] ?? '');
        }

        $mem['conversation_state'] = $state;
        $mem['updated_at'] = time();
        $_SESSION['chatbot_memory'][$memoryKey] = $mem;
    }

    private function resolveMovieForShowtime(array $slots, array $memory): ?array
    {
        $movieTitle = trim((string) ($slots['movie_title'] ?? ''));
        if ($movieTitle !== '') {
            $movies = $this->queryMovieSearch($movieTitle, '', false);
            if ($movies !== []) {
                return $movies[0];
            }
            return null;
        }

        $ctx = $memory['conversation_state'] ?? [];
        $movieId = (int) ($ctx['last_movie_id'] ?? 0);
        if ($movieId <= 0) {
            return null;
        }
        $stmt = Database::pdo()->prepare(
            'SELECT m.id, m.name AS title, g.name AS genre, m.duration, m.release_date, m.description, m.age_rating
             FROM movies m
             INNER JOIN genres g ON g.id = m.genre_id
             WHERE m.id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $movieId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    private function renderDateChoicesPrompt(int $movieId): string
    {
        $choices = $this->nextTenDaysWithShowtime($movieId);
        if ($choices === []) {
            return 'Phim hien chua co suat trong 10 ngay toi.';
        }
        $labels = [];
        foreach ($choices as $d) {
            $labels[] = $d . ' (' . date('d/m', strtotime($d)) . ')';
        }
        return 'Ban hay chon ngay chieu (tu hom nay den 10 ngay toi): ' . implode(', ', $labels);
    }

    private function nextTenDaysWithShowtime(int $movieId): array
    {
        $start = date('Y-m-d');
        $end = date('Y-m-d', strtotime('+10 day'));
        $stmt = Database::pdo()->prepare(
            'SELECT DISTINCT st.show_date
             FROM showtimes st
             WHERE st.movie_id = :movie_id
               AND st.status = 1
               AND st.show_date BETWEEN :start AND :end
             ORDER BY st.show_date ASC'
        );
        $stmt->execute([
            'movie_id' => $movieId,
            'start' => $start,
            'end' => $end,
        ]);
        return array_map(static fn(array $r): string => (string) $r['show_date'], $stmt->fetchAll());
    }
}

