<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\ShowtimeSlot;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Chatbot service — adapted for the cinepass Laravel project.
 *
 * DB schema mapping (datvephim → cinepass):
 *   movies          → phim          (name → tieu_de, genre_id → id_loai,
 *                                    duration → thoi_luong_phim, release_date → date_phat_hanh,
 *                                    description → mo_ta, thumbnail → img,
 *                                    actors → dienvien, director → daodien,
 *                                    country → quoc_gia, age_rating → gia_han_tuoi)
 *   genres          → loaiphim
 *   showtimes       → lichchieu (schedule) + khung_gio_chieu (time slot)
 *   cinemas         → rapchieu
 *   rooms           → phongchieu
 *   seats           → ve (trang_thai: 0=held, 1/2=paid)
 *
 * TMDB integration removed per project requirements.
 */
final class ChatbotService
{
    private const MEMORY_SCHEMA_VERSION = 1;
    private const MEMORY_LIMIT          = 8;
    private const MEMORY_TTL_SECONDS    = 86400;
    private const LLM_TIMEOUT_SECONDS   = 4;
    private const LLM_RETRY             = 2;
    private const LLM_CB_THRESHOLD      = 3;
    private const LLM_CB_COOLDOWN_SECONDS = 60;

    public function handle(string $message, string $sessionId, ?int $userId): array
    {
        $message = trim($message);
        if ($message === '') {
            return $this->buildResponse('Vui lòng nhập nội dung cần hỗ trợ.', 'deterministic', [], [], []);
        }

        $memoryKey = $this->memoryKey($sessionId, $userId);
        $memory    = $this->loadMemory($memoryKey);
        $this->cleanupExpiredMemory();

        $supervisor   = $this->supervisor($message, $memory);
        $routerOutput = $this->router($supervisor, $memory);
        $this->updateConversationState($memoryKey, $supervisor, $routerOutput);
        $reply = $this->responseMerger($supervisor, $routerOutput, $memory);

        $this->appendMemory($memoryKey, 'user', $message, $memory);
        $this->appendMemory($memoryKey, 'assistant', $reply['text'], $memory);
        $this->extractPreferences($memoryKey, $message);

        $response = $this->buildResponse(
            $reply['text'],
            $reply['mode'],
            $supervisor,
            $routerOutput,
            $this->loadMemory($memoryKey)
        );

        $this->log('chatbot.turn', [
            'session_id'       => $sessionId,
            'user_id'          => $userId,
            'message'          => mb_substr($message, 0, 400),
            'intent'           => $supervisor['intent'] ?? '',
            'intents'          => $supervisor['intents'] ?? [],
            'classifier'       => $supervisor['classifier'] ?? '',
            'confidence'       => $supervisor['confidence'] ?? null,
            'slots'            => $supervisor['slots'] ?? [],
            'mode'             => $reply['mode'] ?? 'deterministic',
            'cards'            => count($response['movie_cards'] ?? []),
            'response_preview' => mb_substr((string) ($reply['text'] ?? ''), 0, 280),
        ]);

        return $response;
    }

    public function resetMemory(string $sessionId, ?int $userId): void
    {
        $key   = $this->memoryKey($sessionId, $userId);
        $store = $this->getMemoryStore();
        unset($store[$key]);
        $this->setMemoryStore($store);
    }

    // ─── Supervisor ───────────────────────────────────────────────────────────

    private function supervisor(string $message, array $memory): array
    {
        $rule = $this->ruleBasedClassifier($message, $memory);
        $llm  = $this->llmClassifier($message, $memory);

        if ($llm !== null && $this->isValidSupervisor($llm)) {
            return $this->mergeSupervisorWithRules($llm, $rule);
        }

        return $rule;
    }

    private function mergeSupervisorWithRules(array $llm, array $rule): array
    {
        $lSlots      = is_array($llm['slots'] ?? null) ? $llm['slots'] : [];
        $rSlots      = is_array($rule['slots'] ?? null) ? $rule['slots'] : [];
        $mergedSlots = $lSlots;

        foreach (['movie_title', 'date_text', 'time_text', 'time_preset', 'range_mode', 'genre', 'age', 'advisory', 'cinema', 'actor', 'director', 'country'] as $k) {
            $lv = trim((string) ($mergedSlots[$k] ?? ''));
            $rv = trim((string) ($rSlots[$k] ?? ''));
            if ($lv === '' && $rv !== '') {
                $mergedSlots[$k] = $rSlots[$k];
            }
        }

        if ($this->isPlaceholderCinemaName((string) ($mergedSlots['cinema'] ?? ''))) {
            $mergedSlots['cinema'] = '';
        }

        if (($rSlots['advisory'] ?? '') === '1') {
            $mergedSlots['advisory'] = '1';
        }

        $mtRule = $this->normalizeVi(trim((string) ($mergedSlots['movie_title'] ?? '')));
        if (
            ($mergedSlots['advisory'] ?? '') === '1'
            && ($mtRule === '' || str_contains($mtRule, 'hay nhat') || str_contains($mtRule, 'tot nhat')
                || str_contains($mtRule, 'ngay mai') || str_contains($mtRule, 'hom nay'))
        ) {
            $mergedSlots['movie_title'] = '';
        }

        $llm['slots']   = $mergedSlots;
        $llm['entities'] = $mergedSlots;

        $li = (string) ($llm['intent'] ?? '');
        $ri = (string) ($rule['intent'] ?? '');

        if (($rSlots['advisory'] ?? '') === '1' && $ri === 'recommend_movie' && ($li === 'search_movie' || $li === 'general_qa')) {
            $llm['intent']     = 'recommend_movie';
            $llm['intents']    = ['recommend_movie'];
            $llm['confidence'] = max((float) ($llm['confidence'] ?? 0), (float) ($rule['confidence'] ?? 0));
        }

        if (
            $li === 'general_qa' && $ri !== '' && $ri !== 'general_qa'
            && (($rSlots['advisory'] ?? '') !== '1' || $ri !== 'recommend_movie')
        ) {
            $llm['intent']     = $ri;
            $llm['intents']    = is_array($rule['intents'] ?? null) ? $rule['intents'] : [$ri];
            $llm['confidence'] = max((float) ($llm['confidence'] ?? 0), (float) ($rule['confidence'] ?? 0));
        }

        return $llm;
    }

    // ─── Rule-based Classifier ────────────────────────────────────────────────

    private function ruleBasedClassifier(string $message, array $memory): array
    {
        $m  = mb_strtolower($message, 'UTF-8');
        $mn = $this->normalizeVi($m);

        $slots = [
            'movie_title' => $this->extractMovieTitle($message),
            'date_text'   => $this->extractDateText($m),
            'time_text'   => $this->extractTimeText($m),
            'genre'       => $this->extractGenre($m),
            'age'         => $this->extractAge($m),
            'cinema'      => $this->extractCinema($message),
            'actor'       => $this->extractActor($message),
            'director'    => $this->extractDirector($message),
            'country'     => $this->extractCountry($message),
            'time_preset' => '',
            'range_mode'  => '',
        ];

        $slots = $this->applyTemporalSlots($slots, $mn);
        if ($this->isPlaceholderCinemaName((string) ($slots['cinema'] ?? ''))) {
            $slots['cinema'] = '';
        }

        $ctx     = $memory['conversation_state'] ?? [];
        $pending = (string) ($ctx['pending_intent'] ?? '');
        $recent  = $memory['recent_messages'] ?? [];

        $lastAssistant = '';
        for ($i = count($recent) - 1; $i >= 0; $i--) {
            if (($recent[$i]['role'] ?? '') === 'assistant') {
                $lastAssistant = (string) ($recent[$i]['content'] ?? '');
                break;
            }
        }

        $lastAn      = $this->normalizeVi($lastAssistant);
        $botAskedMovie = str_contains($lastAn, 'phim nao')
            || str_contains($lastAn, 'bat dau tu phim')
            || str_contains($lastAn, 'tim phim nao')
            || str_contains($lastAn, 'ten phim');

        $bareAge = $this->extractViewerAgeReply($message);
        $awaitingAge = ! empty($ctx['awaiting_viewer_age']);
        $botAskedAge = str_contains($lastAn, 'bao nhieu tuoi')
            || str_contains($lastAn, 'cho minh biet bao nhieu tuoi')
            || str_contains($lastAn, 'tra loi chinh xac');

        if (
            $bareAge > 0
            && (
                $awaitingAge
                || $botAskedAge
                || $pending === 'age_rating'
                || ((int) ($ctx['last_movie_id'] ?? 0) > 0 && $this->isBareAgeReply($mn))
            )
        ) {
            $slots['viewer_age'] = $bareAge;

            return [
                'intent'     => 'age_rating',
                'intents'    => ['age_rating'],
                'confidence' => 0.9,
                'slots'      => $slots,
                'entities'   => $slots,
                'classifier' => 'rule-based',
            ];
        }

        if (
            trim((string) $slots['movie_title']) === ''
            && $slots['genre'] === ''
            && ($pending === 'general_qa' || $botAskedMovie)
            && mb_strlen(trim($message)) >= 1
            && mb_strlen(trim($message)) <= 80
            && ! str_contains($mn, 'tim phim')
            && ! str_contains($mn, 'the loai')
        ) {
            $guess = trim(preg_replace('/^(phim|xem|ten phim|ten)\s+/iu', '', $message) ?? $message);
            if ($guess !== '') {
                $slots['movie_title'] = self::stripShowtimeQuestionTail($guess);
            }
        }

        $advisory = str_contains($mn, 'hay nhat') || str_contains($mn, 'tot nhat')
            || str_contains($mn, 'nen xem') || str_contains($mn, 'hot nhat')
            || str_contains($mn, 'noi bat') || str_contains($mn, 'dang hot')
            || str_contains($mn, 'phim hot')
            || (str_contains($mn, 'phim hay') && (
                str_contains($mn, 'nao') || str_contains($mn, 'goi y')
                || str_contains($mn, 'hom nay') || str_contains($mn, 'ngay mai')
                || str_contains($mn, 'tuan')
            ));

        if ($advisory) {
            $slots['advisory'] = '1';
            $mtAdv             = $this->normalizeVi(trim((string) $slots['movie_title']));
            if (
                $mtAdv === '' || str_contains($mtAdv, 'hay nhat') || str_contains($mtAdv, 'tot nhat')
                || str_contains($mtAdv, 'ngay mai') || str_contains($mtAdv, 'hom nay')
                || str_contains($mtAdv, 'nen xem') || str_contains($mtAdv, 'tuan')
            ) {
                $slots['movie_title'] = '';
            }
        }

        $intents = [];

        if ($this->isMoviesBrowseQuery($mn, $slots)) {
            $intents[] = 'movies_today';
        }

        if ($this->isCinemaNearbyQuery($mn)) {
            $intents[] = 'cinema_nearby';
        }
        if ($this->isPaymentSupportQuery($mn)) {
            $intents[] = 'payment_support';
        }
        if ($this->isSeatAdviceQuery($mn)) {
            $intents[] = 'seat_advice';
        }
        if ($this->isBookingGuideQuery($mn)) {
            $intents[] = 'booking_guide';
        }
        if ($this->isAccountHelpQuery($mn)) {
            $intents[] = 'account_help';
        }
        if ($this->isNowShowingQuery($mn)) {
            $intents[] = 'now_showing';
        }
        if ($this->isCheapestMoviesQuery($mn)) {
            $intents[] = 'cheapest_movies';
        }
        if ($this->isPopularMoviesQuery($mn)) {
            $intents[] = 'popular_movies';
        }
        if ($this->isComboPromoQuery($mn)) {
            $intents[] = 'combo_promo';
        }

        if ($this->isAgeEligibilityQuery($mn)) {
            $viewerAge = (int) ($slots['age'] ?? 0);
            if ($viewerAge > 0) {
                $slots['viewer_age'] = $viewerAge;
            }
            $mtFromAge = $this->extractMovieFromAgeQuestion($message);
            if ($mtFromAge !== '') {
                $slots['movie_title'] = $mtFromAge;
            }
            $intents[] = 'age_rating';
        }

        if (
            (str_contains($mn, 'thoi gian chieu') || str_contains($mn, 'gio chieu'))
            && $this->messageHasTemporalAnchor($mn)
            && trim((string) ($slots['movie_title'] ?? '')) === ''
        ) {
            $intents[] = 'movies_today';
        }

        if (str_contains($mn, 'goi y') || str_contains($mn, 'de xuat') || str_contains($mn, 'so thich')) {
            $intents[] = 'recommend_movie';
        }
        if (str_contains($mn, 'suat') || str_contains($mn, 'gio chieu') || str_contains($mn, 'showtime')) {
            $intents[] = 'showtime_query';
        }
        if (
            str_contains($mn, 'chieu khi nao')
            || str_contains($mn, 'khi nao chieu')
            || str_contains($mn, 'bao gio chieu')
            || str_contains($mn, 'bao gio co chieu')
            || str_contains($mn, 'luc nao chieu')
            || str_contains($mn, 'may gio chieu')
            || str_contains($mn, 'dat ve khi nao')
        ) {
            $intents[] = 'showtime_query';
        }
        $hasNamedCinema = trim((string) ($slots['cinema'] ?? '')) !== '';
        $asksCinemaList = $this->isGenericCinemaListingQuery($mn);
        if (
            $hasNamedCinema
            || (
                ! $asksCinemaList
                && (
                    str_contains($mn, 'rap')
                    || str_contains($mn, 'cinema')
                    || str_contains($mn, 'cgv')
                    || str_contains($mn, 'lotte')
                    || str_contains($mn, 'galaxy')
                    || str_contains($mn, 'bhd')
                )
            )
        ) {
            $intents[] = 'showtime_query';
        }
        if (str_contains($mn, 'chi tiet') || str_contains($mn, 'noi dung')) {
            $intents[] = 'movie_detail';
        }
        if (
            str_contains($mn, 'tim phim') || $slots['movie_title'] !== '' || str_contains($mn, 'the loai') || $slots['genre'] !== ''
            || $slots['actor'] !== '' || $slots['director'] !== '' || $slots['country'] !== ''
            || str_contains($mn, 'dien vien') || str_contains($mn, 'dao dien')
            || str_contains($mn, 'quoc gia') || str_contains($mn, 'nuoc')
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

        // Khi có tên phim + hỏi “chiếu khi nào”, ưu tiên showtime_query là intent chính (không để search_movie đứng trước).
        if (in_array('showtime_query', $intents, true) && in_array('search_movie', $intents, true) && trim((string) ($slots['movie_title'] ?? '')) !== '') {
            $rest    = array_values(array_diff($intents, ['showtime_query', 'search_movie']));
            $intents = array_values(array_merge(['showtime_query'], $rest, ['search_movie']));
        }

        // “Chiều nay có phim gì” — không có tên phim: ưu tiên movies_today hơn showtime_query (từ khóa “suất”).
        if (
            in_array('movies_today', $intents, true)
            && in_array('showtime_query', $intents, true)
            && trim((string) ($slots['movie_title'] ?? '')) === ''
        ) {
            $rest    = array_values(array_diff($intents, ['movies_today', 'showtime_query']));
            $intents = array_values(array_merge(['movies_today'], $rest, ['showtime_query']));
        }

        // “Tuần sau có phim gì hay” — ưu tiên lịch chiếu hơn gợi ý chung.
        if (
            in_array('movies_today', $intents, true)
            && in_array('recommend_movie', $intents, true)
            && $this->isBrowseListPhrase($mn)
        ) {
            $rest    = array_values(array_diff($intents, ['movies_today', 'recommend_movie']));
            $intents = array_values(array_merge(['movies_today'], $rest, ['recommend_movie']));
        }

        $intents = $this->sortIntentsBySurveyPriority($intents);

        // Sau sort: «tối nay có phim gì / rạp chiếu phim nào» — browse toàn hệ thống, không tìm rạp tên «chieu phim nao».
        if (
            in_array('movies_today', $intents, true)
            && in_array('showtime_query', $intents, true)
            && trim((string) ($slots['movie_title'] ?? '')) === ''
        ) {
            $rest    = array_values(array_diff($intents, ['movies_today', 'showtime_query']));
            $intents = array_values(array_merge(['movies_today'], $rest, ['showtime_query']));
        }

        // «Rạp gần đây có suất chiếu gì» — liệt kê rạp, không coi cả câu là tên rạp.
        if (
            in_array('cinema_nearby', $intents, true)
            && in_array('showtime_query', $intents, true)
            && $this->isCinemaNearbyQuery($mn)
        ) {
            $rest    = array_values(array_diff($intents, ['cinema_nearby', 'showtime_query']));
            $intents = array_values(array_merge(['cinema_nearby'], $rest, ['showtime_query']));
        }

        if (in_array('age_rating', $intents, true)) {
            $rest    = array_values(array_diff($intents, ['age_rating', 'search_movie', 'general_qa', 'recommend_movie']));
            $intents = array_values(array_merge(['age_rating'], $rest));
        }

        $slots['raw_message'] = $mn;

        return [
            'intent'     => $intents[0],
            'intents'    => $intents,
            'confidence' => 0.72,
            'slots'      => $slots,
            'entities'   => $slots,
            'classifier' => 'rule-based',
        ];
    }

    // ─── Router ───────────────────────────────────────────────────────────────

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
                case 'age_rating':
                    $outputs[$intent] = $this->agentAgeRating($supervisor['slots'], $memory);
                    break;
                case 'cinema_nearby':
                    $outputs[$intent] = $this->agentCinemaNearby($supervisor['slots'], $memory);
                    break;
                case 'payment_support':
                    $outputs[$intent] = $this->agentPaymentSupport($supervisor['slots']);
                    break;
                case 'seat_advice':
                    $outputs[$intent] = $this->agentSeatAdvice($supervisor['slots'], $memory);
                    break;
                case 'booking_guide':
                    $outputs[$intent] = $this->agentBookingGuide();
                    break;
                case 'account_help':
                    $outputs[$intent] = $this->agentAccountHelp((string) ($supervisor['slots']['raw_message'] ?? ''));
                    break;
                case 'now_showing':
                    $outputs[$intent] = $this->agentNowShowing();
                    break;
                case 'cheapest_movies':
                    $outputs[$intent] = $this->agentCheapestMovies();
                    break;
                case 'popular_movies':
                    $outputs[$intent] = $this->agentPopularMovies();
                    break;
                case 'combo_promo':
                    $outputs[$intent] = $this->agentComboPromo();
                    break;
                default:
                    $outputs[$intent] = $this->agentGeneralQa($supervisor['slots']);
                    break;
            }
        }

        return $outputs;
    }

    // ─── Response Merger ──────────────────────────────────────────────────────

    private function responseMerger(array $supervisor, array $routerOutput, array $memory): array
    {
        $primaryIntent   = $supervisor['intent'];
        $payload         = $routerOutput[$primaryIntent] ?? ['text' => 'Minh chua xu ly duoc yeu cau nay.'];
        $deterministicText = (string) ($payload['text'] ?? 'Da ghi nhan yeu cau.');

        if ($primaryIntent === 'age_rating') {
            return ['text' => $deterministicText, 'mode' => 'deterministic'];
        }

        $enhanced = $this->llmRewriteResponse($deterministicText, $supervisor, $routerOutput, $memory);
        if ($enhanced !== null) {
            return ['text' => $enhanced, 'mode' => 'ai-assisted'];
        }

        return ['text' => $deterministicText, 'mode' => 'deterministic'];
    }

    // ─── Agents ───────────────────────────────────────────────────────────────

    private function agentMoviesToday(array $slots): array
    {
        $window = $this->resolveBrowseWindow($slots);
        $genre  = trim((string) ($slots['genre'] ?? ''));
        $cinema = trim((string) ($slots['cinema'] ?? ''));

        $movies = $this->queryDistinctMoviesForBrowse($window, $genre, $cinema);

        $this->log('chatbot.browse', [
            'window'  => $window,
            'genre'   => $genre,
            'cinema'  => $cinema,
            'movies'  => count($movies),
            'slots'   => [
                'date_text'   => $slots['date_text'] ?? '',
                'time_preset' => $slots['time_preset'] ?? '',
                'range_mode'  => $slots['range_mode'] ?? '',
            ],
        ]);

        if ($movies === []) {
            $preset = (string) ($slots['time_preset'] ?? '');
            $hint   = $this->browseEmptyHint($preset);

            return [
                'text'          => 'Chưa có suất chiếu phù hợp trong khung «' . $window['label'] . '».'
                    . ($genre !== '' ? ' Thể loại: ' . $genre . '.' : '')
                    . ($cinema !== '' ? ' Rạp: ' . $cinema . '.' : '')
                    . ' Bạn chọn gợi ý bên dưới hoặc đổi khung giờ nhé.',
                'items'         => [],
                'quick_replies' => $this->browseEmptyQuickReplies($preset),
                'ui'            => [
                    'type'     => 'empty_schedule',
                    'title'    => 'Chưa có suất trong khung này',
                    'subtitle' => $window['label'],
                    'detail'   => trim($hint),
                ],
            ];
        }

        $showtimes = $this->queryShowtimeLinesForBrowse($window, $genre, $cinema, 14);

        $this->log('chatbot.browse.result', [
            'label'     => $window['label'],
            'movies'    => count($movies),
            'showtimes' => count($showtimes),
        ]);

        $count   = count($movies);
        $lines   = [
            'Có ' . $count . ' phim có suất trong «' . $window['label'] . '».',
            'Chọn phim trên thẻ bên dưới để xem chi tiết hoặc đặt vé.',
        ];
        if ($genre !== '') {
            $lines[] = 'Lọc thể loại: ' . $genre . '.';
        }
        if ($cinema !== '') {
            $lines[] = 'Lọc rạp: ' . $cinema . '.';
        }

        $rawMn = (string) ($slots['raw_message'] ?? '');
        if ($showtimes !== [] && (str_contains($rawMn, 'rap') || str_contains($rawMn, 'rapchieu'))) {
            $byCinema = [];
            foreach ($showtimes as $st) {
                $cn = (string) ($st['cinema_name'] ?? 'Rạp');
                $byCinema[$cn] = ($byCinema[$cn] ?? 0) + 1;
            }
            if ($byCinema !== []) {
                $lines[] = '';
                $lines[] = 'Rạp có suất trong khung thời gian này:';
                foreach ($byCinema as $name => $cnt) {
                    $lines[] = '• ' . $name . ' (' . $cnt . ' suất trong danh sách)';
                }
            }
        }

        if ($showtimes !== [] && (str_contains($rawMn, 'rap') || str_contains($rawMn, 'rapchieu'))) {
            $lines[] = 'Xem danh sách rạp có suất trên thẻ phim hoặc trang Rạp chiếu.';
        }

        return [
            'text'          => implode("\n", $lines),
            'items'         => $movies,
            'quick_replies' => [
                'Tối nay còn suất nào',
                'Ngày mai có phim gì',
                'Cuối tuần có phim gì',
            ],
        ];
    }

    private function agentSearchMovie(array $slots): array
    {
        $slots    = $this->refineSearchSlots($slots);
        $keyword  = trim((string) ($slots['movie_title'] ?? ''));
        $genre    = trim((string) ($slots['genre'] ?? ''));
        $actor    = trim((string) ($slots['actor'] ?? ''));
        $director = trim((string) ($slots['director'] ?? ''));
        $country  = trim((string) ($slots['country'] ?? ''));

        if ($keyword === '' && $genre === '' && $actor === '' && $director === '' && $country === '') {
            return ['text' => 'Bạn muốn tìm phim nào? Vui lòng cho tên phim hoặc thể loại.'];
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
            $rows      = $this->queryMovieSearch($rewritten, $genre, true);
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

        if ($rows === []) {
            return ['text' => 'Không tìm thấy phim phù hợp. Bạn có thể đổi từ khóa hoặc thể loại khác.', 'items' => []];
        }

        $top   = $rows[0];
        $lines = ['Đã tìm thấy phim phù hợp:'];
        foreach (array_slice($rows, 0, 5) as $r) {
            $lines[] = '- #' . (int) $r['id']
                . ' | ' . (string) $r['title']
                . ' | ' . (string) $r['genre']
                . ' | ' . (int) ($r['duration'] ?? 0) . ' min'
                . ' | ' . (string) ($r['release_date'] ?? '');
        }
        $lines[] = $this->renderDateChoicesPrompt((int) $top['id']);

        return [
            'text'          => implode("\n", $lines),
            'items'         => $rows,
            'top_movie_id'  => (int) $top['id'],
        ];
    }

    private function agentRecommendMovie(array $slots, array $memory): array
    {
        if (($slots['advisory'] ?? '') === '1') {
            return $this->agentMovieAdvisory($slots, $memory);
        }

        $prefs = $memory['user_preferences'] ?? [];
        $genre = (string) ($slots['genre'] ?? ($prefs['genre'] ?? ''));
        $age   = (int) ($slots['age'] ?? 0);

        $stmt = $this->pdo()->prepare(
            'SELECT p.id, p.tieu_de AS title, l.name AS genre, p.thoi_luong_phim AS duration,
                    p.date_phat_hanh AS release_date, p.gia_han_tuoi AS age_rating, p.img AS thumbnail
             FROM phim p
             INNER JOIN loaiphim l ON l.id = p.id_loai
             ORDER BY p.date_phat_hanh DESC, p.id DESC
             LIMIT 20'
        );
        $stmt->execute();
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $rows = array_values(array_filter($rows, function (array $r) use ($genre, $age): bool {
            if ($genre !== '' && ! str_contains($this->normalizeVi((string) $r['genre']), $this->normalizeVi($genre))) {
                return false;
            }
            if ($age > 0 && (int) ($r['age_rating'] ?? 0) > $age) {
                return false;
            }
            return true;
        }));

        if ($rows === []) {
            return ['text' => 'Chua co phim de xuat theo dieu kien hien tai.'];
        }

        $lines = ['Goi y phim cho ban:'];
        foreach (array_slice($rows, 0, 3) as $r) {
            $lines[] = '- #' . (int) $r['id'] . ' ' . (string) $r['title'] . ' | ' . (string) $r['genre'];
        }
        $lines[] = 'Bạn muốn xem chi tiết phim nào?';

        return ['text' => implode("\n", $lines), 'items' => $rows];
    }

    private function agentMovieAdvisory(array $slots, array $memory): array
    {
        $prefs          = $memory['user_preferences'] ?? [];
        $genre          = trim((string) ($slots['genre'] ?? ($prefs['genre'] ?? '')));
        $dateText       = (string) ($slots['date_text'] ?? '');
        $parsedDate     = $this->normalizeDate($dateText);
        $today          = date('Y-m-d');
        $focus          = $parsedDate ?? $today;
        $hasExplicitDate = $parsedDate !== null;

        $pdo  = $this->pdo();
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
            $rows        = $this->fetchAdvisoryCatalogOnly($pdo);
            $fromCatalog = true;
        }

        if ($genre !== '') {
            $gNorm = $this->normalizeVi($genre);
            $rows  = array_values(array_filter($rows, function (array $r) use ($gNorm): bool {
                return str_contains($this->normalizeVi((string) ($r['genre'] ?? '')), $gNorm);
            }));
        }

        if ($rows === []) {
            $this->log('chatbot.advisory', ['focus' => $focus, 'count' => 0, 'catalog' => false]);
            return ['text' => 'Hiện không đọc được danh sách phim từ hệ thống. Bạn thử lại sau hoặc tìm theo tên phim cụ thể nhé.', 'items' => []];
        }

        $picked = array_slice($rows, 0, 3);
        $dmy    = date('d/m/Y', strtotime($focus));
        $lines  = [];

        if ($fromCatalog) {
            $lines[] = 'Lịch chiếu trong CSDL có thể chưa khớp ngày thực tế; dưới đây là vài phim có mô tả trong hệ thống để bạn tham khảo:';
        } elseif (! $hasExplicitDate) {
            $lines[] = 'Dựa trên phim đang có suất (trong khoảng ngày có trong CSDL), mình tóm nội dung để bạn dễ hình dung — "phim hay" ở đây là gợi ý theo mô tả & lịch có sẵn:';
        } else {
            $lines[] = 'Quanh ngày ' . $dmy . ' (theo dữ liệu suất chiếu đang lưu), đây là vài phim có mô tả rõ để bạn cân nhắc:';
        }
        $lines[] = '';

        $sep = "\n" . str_repeat('·', 18) . "\n";
        foreach ($picked as $idx => $r) {
            $id        = (int) $r['id'];
            $title     = (string) $r['title'];
            $g         = (string) $r['genre'];
            $dur       = (int) ($r['duration'] ?? 0);
            $detailUrl = route('movies.show', $id);
            $bookUrl   = route('booking.schedule', $id);
            $ns        = (string) ($r['next_show_date'] ?? '');
            $bullets   = $this->advisoryBulletsForMovie($r);

            $block = '◆ ' . $title . "\n";
            $block .= 'Thể loại: ' . $g . ($dur > 0 ? ' · ' . $dur . ' phút' : '');
            if ($ns !== '' && ! $fromCatalog) {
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
        $lines[] = 'Nếu bạn thích thể loại cụ thể, nhắn tiếp kiểu "phim [tên thể loại] ngày …" để mình lọc hẹp hơn.';

        $this->log('chatbot.advisory', ['focus' => $focus, 'count' => count($picked), 'catalog' => $fromCatalog]);

        return [
            'text'     => implode("\n", $lines),
            'items'    => array_slice($rows, 0, 6),
            'advisory' => true,
        ];
    }

    private function agentShowtimeQuery(array $slots, array $memory): array
    {
        // Lịch theo phim: mặc định mọi rạp; chỉ lọc rạp khi người dùng nêu rõ trong câu (slots.cinema).
        $cinemaExplicit = trim((string) ($slots['cinema'] ?? ''));
        $cinemaBrowse   = $cinemaExplicit !== ''
            ? $cinemaExplicit
            : trim((string) ($memory['user_preferences']['cinema'] ?? ''));
        $movie = $this->resolveMovieForShowtime($slots, $memory);

        if ($movie === null && $cinemaBrowse !== '') {
            $cinema = $cinemaBrowse;
            $start = date('Y-m-d');
            $end   = date('Y-m-d', strtotime('+10 day'));

            $stmt = $this->pdo()->prepare(
                'SELECT kgc.id, DATE(lc.ngay_chieu) AS show_date, kgc.thoi_gian_chieu AS show_time,
                        r.name AS cinema_name, pc.name AS room_name, p.tieu_de AS movie_title,
                        p.id AS movie_id, lc.id AS schedule_id
                 FROM khung_gio_chieu kgc
                 INNER JOIN lichchieu lc ON lc.id = kgc.id_lich_chieu
                 INNER JOIN rapchieu r ON r.id = lc.id_rap
                 INNER JOIN phongchieu pc ON pc.id = kgc.id_phong
                 INNER JOIN phim p ON p.id = lc.id_phim
                 WHERE DATE(lc.ngay_chieu) BETWEEN :start AND :end
                   AND LOWER(r.name) LIKE :cinema
                 ORDER BY DATE(lc.ngay_chieu) ASC, kgc.thoi_gian_chieu ASC
                 LIMIT 20'
            );
            $stmt->execute([
                'start'  => $start,
                'end'    => $end,
                'cinema' => '%' . mb_strtolower($cinema, 'UTF-8') . '%',
            ]);
            $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            if ($rows === []) {
                return ['text' => 'Chưa tìm thấy suất chiếu ở rạp «' . $cinema . '» trong 10 ngày tới. Bạn thử tên rạp khác hoặc bổ sung tên phim nhé.'];
            }

            $lines = ['Suất chiếu tại rạp «' . $cinema . '» (từ hôm nay đến 10 ngày tới):'];
            foreach ($rows as $r) {
                $lines[] = $this->formatShowtimeLine($r, (string) ($r['movie_title'] ?? ''));
            }

            return ['text' => implode("\n", $lines), 'items' => $rows];
        }

        if ($movie === null) {
            return ['text' => 'Bạn muốn xem suất chiếu của phim nào? (Nếu cần, bạn có thể nói thêm rạp: CGV/Lotte/Galaxy/BHD)'];
        }

        $date = $this->normalizeDate((string) ($slots['date_text'] ?? ''));
        if ($date === null) {
            return $this->answerShowtimeWithoutDate($movie, $cinemaExplicit);
        }

        $today   = date('Y-m-d');
        $nowTime = date('H:i:s');
        $sql     = 'SELECT kgc.id, DATE(lc.ngay_chieu) AS show_date, kgc.thoi_gian_chieu AS show_time,
                    r.name AS cinema_name, pc.name AS room_name, lc.id AS schedule_id
             FROM khung_gio_chieu kgc
             INNER JOIN lichchieu lc ON lc.id = kgc.id_lich_chieu
             INNER JOIN rapchieu r ON r.id = lc.id_rap
             INNER JOIN phongchieu pc ON pc.id = kgc.id_phong
             WHERE lc.id_phim = :movie_id
               AND DATE(lc.ngay_chieu) = :show_date
               AND (:cinema = \'\' OR LOWER(r.name) LIKE :cinema_like)';
        $params = [
            'movie_id'    => (int) $movie['id'],
            'show_date'   => $date,
            'cinema'      => $cinemaExplicit,
            'cinema_like' => '%' . mb_strtolower($cinemaExplicit, 'UTF-8') . '%',
        ];
        if ($date === $today) {
            $sql .= ' AND TIME(kgc.thoi_gian_chieu) >= :now_cut';
            $params['now_cut'] = $nowTime;
        }
        $sql .= ' ORDER BY r.name ASC, kgc.thoi_gian_chieu ASC';
        $stmt = $this->pdo()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        if ($rows === []) {
            return ['text' => 'Không có suất chiếu vào ngày bạn chọn. ' . $this->renderDateChoicesPrompt((int) $movie['id']), 'items' => [], 'movie' => $movie];
        }

        $scope = $cinemaExplicit !== '' ? 'tại rạp «' . $cinemaExplicit . '»' : 'tại mọi rạp';
        $lines = ['Suất chiếu ngày ' . date('d/m/Y', strtotime($date)) . ' (' . $scope . '):'];
        foreach ($rows as $r) {
            $lines[] = $this->formatShowtimeLine($r);
        }

        return ['text' => implode("\n", $lines), 'items' => $rows, 'movie' => $movie];
    }

    /**
     * Câu hỏi "chiếu khi nào" khi chưa chọn ngày cụ thể: thông báo ngày phát hành (khởi chiếu catalogue),
     * rồi kiểm tra suất trong CSDL; nếu có suất thì kèm thẻ phim (movie_cards).
     *
     * @param  array<string, mixed>  $movie
     * @return array<string, mixed>
     */
    private function answerShowtimeWithoutDate(array $movie, string $cinema): array
    {
        $movieId = (int) ($movie['id'] ?? 0);
        $title   = (string) ($movie['title'] ?? '');
        $relRaw  = trim((string) ($movie['release_date'] ?? ''));
        $relFmt  = 'chưa cập nhật';
        if ($relRaw !== '' && strtotime($relRaw) !== false) {
            $relFmt = date('d/m/Y', strtotime($relRaw));
        }

        $lines   = [];
        $lines[] = 'Khởi chiếu (catalogue): ' . $relFmt . '.';

        $rows = $this->upcomingShowtimesForMovie($movieId, $cinema, 40);
        if ($rows === []) {
            $lines[] = '';
            $scope = $cinema !== '' ? ' tại rạp «' . $cinema . '»' : ' (đã kiểm tra mọi rạp)';
            $lines[] = 'Hiện chưa có suất chiếu nào từ hôm nay cho phim này' . $scope . '. Bạn có thể quay lại sau hoặc mở trang chi tiết phim để xem cập nhật.';

            return [
                'text'             => implode("\n", $lines),
                'movie'            => $movie,
                'items'            => [],
                'movie_card_items' => [],
            ];
        }

        $lines[] = '';
        $scope = $cinema !== '' ? ' (rạp «' . $cinema . '»)' : ' (mọi rạp)';
        $lines[] = 'Lịch chiếu từ hôm nay' . $scope . ':';
        foreach (array_slice($rows, 0, 20) as $r) {
            $lines[] = $this->formatShowtimeLine($r);
        }

        $lines[] = '';
        $lines[] = $this->renderDateChoicesPrompt($movieId);

        $cardMovie = $movie;
        if (trim((string) ($cardMovie['thumbnail'] ?? '')) === '' && $title !== '') {
            $found = $this->queryMovieSearch($title, '', false);
            if ($found !== []) {
                $cardMovie = $found[0];
            }
        }

        return [
            'text'             => implode("\n", $lines),
            'movie'            => $movie,
            'items'            => $rows,
            'movie_card_items' => [$cardMovie],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function upcomingShowtimesForMovie(int $movieId, string $cinema, int $limit = 40): array
    {
        if ($movieId < 1) {
            return [];
        }

        $today   = date('Y-m-d');
        $nowTime = date('H:i:s');
        $lim     = max(1, min(50, $limit));

        $cinemaNorm = trim($cinema);
        $stmt       = $this->pdo()->prepare(
            'SELECT kgc.id, DATE(lc.ngay_chieu) AS show_date, kgc.thoi_gian_chieu AS show_time,
                    r.name AS cinema_name, pc.name AS room_name, lc.id AS schedule_id
             FROM khung_gio_chieu kgc
             INNER JOIN lichchieu lc ON lc.id = kgc.id_lich_chieu
             INNER JOIN rapchieu r ON r.id = lc.id_rap
             INNER JOIN phongchieu pc ON pc.id = kgc.id_phong
             WHERE lc.id_phim = :movie_id
               AND (
                    DATE(lc.ngay_chieu) > :today_after
                    OR (DATE(lc.ngay_chieu) = :today_eq AND TIME(kgc.thoi_gian_chieu) >= :now_cut)
               )
               AND (:cinema = \'\' OR LOWER(r.name) LIKE :cinema_like)
             ORDER BY DATE(lc.ngay_chieu) ASC, r.name ASC, kgc.thoi_gian_chieu ASC
             LIMIT ' . $lim
        );
        $stmt->execute([
            'movie_id'    => $movieId,
            'today_after' => $today,
            'today_eq'    => $today,
            'now_cut'     => $nowTime,
            'cinema'      => $cinemaNorm,
            'cinema_like' => $cinemaNorm === '' ? '%' : '%' . mb_strtolower($cinemaNorm, 'UTF-8') . '%',
        ]);
        $out = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        if (! is_array($out)) {
            return [];
        }

        return array_values(array_filter($out, static function (array $r): bool {
            return ! ShowtimeSlot::hasStarted($r['show_date'] ?? '', $r['show_time'] ?? '');
        }));
    }

    private function agentMovieDetail(array $slots): array
    {
        $keyword = trim((string) ($slots['movie_title'] ?? ''));
        if ($keyword === '') {
            return ['text' => 'Bạn muốn xem chi tiết phim nào?'];
        }

        $rows = $this->queryMovieSearch($keyword, '', false);
        if ($rows === []) {
            return ['text' => 'Không tìm thấy phim để xem chi tiết.'];
        }

        $m       = $rows[0];
        $actor   = trim((string) ($m['actors'] ?? ''));
        $director = trim((string) ($m['director'] ?? ''));
        $country = trim((string) ($m['country'] ?? ''));
        $desc    = trim((string) ($m['description'] ?? ''));

        $lines   = [];
        $lines[] = (string) $m['title'] . ' — ' . (string) $m['genre']
            . ' · ' . (int) ($m['duration'] ?? 0) . ' phút · Khởi chiếu: ' . (string) ($m['release_date'] ?? '—');
        if ($director !== '') {
            $lines[] = 'Đạo diễn: ' . $director;
        }
        if ($actor !== '') {
            $lines[] = 'Diễn viên: ' . $actor;
        }
        if ($country !== '') {
            $lines[] = 'Quốc gia: ' . $country;
        }
        if ($desc !== '') {
            $lines[] = 'Tóm tắt: ' . mb_substr($desc, 0, 280, 'UTF-8') . (mb_strlen($desc, 'UTF-8') > 280 ? '…' : '');
        }
        $lines[] = 'Chi tiết: ' . route('movies.show', (int) $m['id']);
        $lines[] = 'Đặt vé / suất: ' . route('booking.schedule', (int) $m['id']);

        return ['text' => implode("\n", $lines), 'item' => $m];
    }

    /**
     * Kiểm tra người X tuổi có được xem phim (gia_han_tuoi) — ưu tiên phim vừa hỏi trong phiên.
     *
     * @param array<string, mixed> $slots
     * @param array<string, mixed> $memory
     *
     * @return array<string, mixed>
     */
    private function agentAgeRating(array $slots, array $memory): array
    {
        $viewerAge = (int) ($slots['viewer_age'] ?? $slots['age'] ?? 0);
        $movie     = $this->resolveMovieForAgeCheck($slots, $memory);

        if ($movie === null) {
            return [
                'text' => 'Bạn muốn kiểm tra độ tuổi xem phim nào? Hãy nêu tên phim, hoặc tìm phim trước rồi hỏi lại «X tuổi có xem được không».',
            ];
        }

        if ($viewerAge <= 0) {
            $minAge = max(0, (int) ($movie['age_rating'] ?? 0));

            return [
                'text' => 'Phim «' . (string) $movie['title'] . '»'
                    . ($minAge > 0 ? ' giới hạn T' . $minAge . ' (từ ' . $minAge . ' tuổi).' : ' chưa ghi giới hạn tuổi trong hệ thống.')
                    . ' Bạn cho mình biết bao nhiêu tuổi để trả lời chính xác nhé.',
                'item'               => $movie,
                'top_movie_id'       => (int) $movie['id'],
                'awaiting_viewer_age' => true,
            ];
        }

        $minAge = (int) ($movie['age_rating'] ?? 0);
        if ($minAge <= 0) {
            $minAge = 13;
        }

        $title = (string) $movie['title'];
        $lines = [];

        if ($viewerAge >= $minAge) {
            $lines[] = 'Có. Phim «' . $title . '» phân loại T' . $minAge . ' — người từ ' . $minAge . ' tuổi trở lên được xem.';
            $lines[] = 'Bạn ' . $viewerAge . ' tuổi đủ điều kiện mua vé phim này tại CinePass.';
        } else {
            $lines[] = 'Không. Phim «' . $title . '» yêu cầu từ ' . $minAge . ' tuổi trở lên (T' . $minAge . ').';
            $lines[] = 'Bạn ' . $viewerAge . ' tuổi chưa đủ điều kiện tự mua vé — có thể xem cùng người giám hộ theo quy định của rạp (nếu rạp cho phép).';
        }

        $lines[] = 'Chi tiết phim: ' . route('movies.show', (int) $movie['id']);
        $lines[] = 'Đặt vé: ' . route('booking.schedule', (int) $movie['id']);

        return [
            'text'         => implode("\n", $lines),
            'item'         => $movie,
            'top_movie_id' => (int) $movie['id'],
        ];
    }

    private function agentGeneralQa(array $slots): array
    {
        $lines   = [];
        $lines[] = 'Mình là trợ lý CinePass — ưu tiên hỗ trợ theo nhu cầu phổ biến nhất:';
        $lines[] = '';
        $lines[] = '1. Tìm suất chiếu nhanh — «chiều nay có phim gì», «[tên phim] chiếu khi nào»';
        $lines[] = '2. Rạp & suất gần bạn — «rạp gần đây», «suất chiếu tại CGV»';
        $lines[] = '3. Thanh toán / mã giảm — «lỗi thanh toán», «mã giảm giá», «hết giờ thanh toán»';
        $lines[] = '4. Gợi ý phim theo gu — «phim hành động hay», «gợi ý phim cho gia đình»';
        $lines[] = '5. Chọn ghế — «nên ngồi ghế nào», «ghế giữa có tốt không»';
        $lines[] = '6. Hướng dẫn đặt vé — «cách đặt vé lần đầu»';
        $lines[] = '7. Thông tin phim — «diễn viên phim X», «đạo diễn …»';
        $lines[] = '8. Tài khoản — «đổi mật khẩu», «quên mật khẩu», «cập nhật hồ sơ»';
        $lines[] = '9. Giá / combo / phim hot — «phim giá rẻ nhất», «combo ưu đãi», «phim đặt vé nhiều»';
        $lines[] = '';
        $lines[] = 'Bạn muốn bắt đầu từ mục nào? (Gõ câu hỏi hoặc chọn gợi ý bên dưới.)';

        return ['text' => implode("\n", $lines)];
    }

    /**
     * P1 — Rạp & suất chiếu (danh sách rạp + suất sớm nhất trong 7 ngày).
     *
     * @param array<string, mixed> $slots
     * @param array<string, mixed> $memory
     *
     * @return array<string, mixed>
     */
    private function agentCinemaNearby(array $slots, array $memory): array
    {
        $cinemaFilter = trim((string) ($slots['cinema'] ?? ($memory['user_preferences']['cinema'] ?? '')));
        $today        = date('Y-m-d');
        $end          = date('Y-m-d', strtotime('+7 day'));

        $sql = 'SELECT r.id, r.name, r.dia_chi,
                    COUNT(DISTINCT kgc.id) AS slot_count,
                    MIN(CONCAT(DATE(lc.ngay_chieu), " ", kgc.thoi_gian_chieu)) AS next_show
                FROM rapchieu r
                LEFT JOIN lichchieu lc ON lc.id_rap = r.id
                LEFT JOIN khung_gio_chieu kgc ON kgc.id_lich_chieu = lc.id
                    AND DATE(lc.ngay_chieu) BETWEEN :start AND :end
                    AND (
                        DATE(lc.ngay_chieu) > :today_after
                        OR (DATE(lc.ngay_chieu) = :today_eq AND TIME(kgc.thoi_gian_chieu) >= :now_cut)
                    )
                WHERE 1=1';
        $params = [
            'start'        => $today,
            'end'          => $end,
            'today_after'  => $today,
            'today_eq'     => $today,
            'now_cut'      => date('H:i:s'),
        ];

        if ($cinemaFilter !== '') {
            $sql .= ' AND LOWER(r.name) LIKE :cinema_like';
            $params['cinema_like'] = '%' . mb_strtolower($cinemaFilter, 'UTF-8') . '%';
        }

        $sql .= ' GROUP BY r.id, r.name, r.dia_chi ORDER BY slot_count DESC, r.name ASC LIMIT 12';

        $stmt = $this->pdo()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        if ($rows === []) {
            return [
                'text' => 'Chưa có thông tin rạp trong hệ thống. Xem danh sách tại: ' . route('pages.cinemas'),
            ];
        }

        $lines   = [];
        $lines[] = 'Danh sách rạp CinePass' . ($cinemaFilter !== '' ? ' (lọc: ' . $cinemaFilter . ')' : '') . ' — suất từ bây giờ trong 7 ngày tới:';
        $lines[] = 'Trang chọn rạp: ' . route('pages.cinemas');
        $lines[] = '';

        foreach ($rows as $r) {
            $addr = trim((string) ($r['dia_chi'] ?? ''));
            $cnt  = (int) ($r['slot_count'] ?? 0);
            $line = '• **' . (string) $r['name'] . '**';
            if ($addr !== '') {
                $line .= ' — ' . $addr;
            }
            if ($cnt > 0) {
                $ns = (string) ($r['next_show'] ?? '');
                $line .= ' · ' . $cnt . ' suất · sớm nhất: ' . ($ns !== '' ? date('d/m H:i', strtotime($ns)) : '—');
            } else {
                $line .= ' · (chưa có suất trong 7 ngày tới)';
            }
            $lines[] = $line;
        }

        $lines[] = '';
        $lines[] = 'Gợi ý: hỏi «chiều nay có phim gì» hoặc «[tên phim] chiếu khi nào» để xem chi tiết từng suất và đặt vé.';

        return ['text' => str_replace('**', '', implode("\n", $lines)), 'cinemas' => $rows];
    }

    /**
     * P2 — Thanh toán, lỗi, mã giảm (hướng dẫn theo luồng CinePass).
     *
     * @param array<string, mixed> $slots
     *
     * @return array<string, mixed>
     */
    private function agentPaymentSupport(array $slots): array
    {
        $payMin  = (int) config('cinepass.booking_payment_timeout_minutes', 4);
        $warnSec = (int) config('cinepass.booking_payment_warn_seconds', 120);
        $bank    = config('cinepass.fake_bank_transfer', []);

        $lines   = [];
        $lines[] = 'Hỗ trợ thanh toán & mã giảm giá (CinePass):';
        $lines[] = '';
        $lines[] = '**Thời gian giữ vé:** Sau khi chọn ghế, bạn có **' . $payMin . ' phút** để thanh toán. Hết giờ, đơn chờ hủy và ghế được nhả lại.';
        $lines[] = 'Trang thanh toán cảnh báo khi còn khoảng **' . (int) floor($warnSec / 60) . ' phút** (nếu bật đếm ngược).';
        $lines[] = '';
        $lines[] = '**Cách thanh toán:** Chọn ghế → combo (nếu có) → xác nhận → trang **Thanh toán** (MoMo / chuyển khoản / tiền mặt tại quầy — tùy màn hình).';
        if (is_array($bank) && ($bank['bank_name'] ?? '') !== '') {
            $lines[] = 'Chuyển khoản demo: ' . (string) $bank['bank_name']
                . ' — STK ' . (string) ($bank['account_number'] ?? '')
                . ' — ' . (string) ($bank['account_holder'] ?? '');
        }
        $lines[] = '';
        $lines[] = '**Mã giảm / khuyến mãi:** Nếu có chương trình, thường được công bố tại mục **Tin tức** trên web hoặc tại quầy. Chatbot chưa áp mã tự động — bạn nhập/áp dụng theo hướng dẫn trên trang thanh toán (khi có).';
        $lines[] = 'Tin tức: ' . route('pages.news');
        $lines[] = '';
        $lines[] = '**Lỗi thường gặp:**';
        $lines[] = '• «Hết giờ thanh toán» — đặt lại suất và ghế.';
        $lines[] = '• «Ghế đã được chọn» — chọn ghế khác hoặc đợi vài phút.';
        $lines[] = '• «Chưa đăng nhập» — đăng nhập trước khi thanh toán: ' . route('account.login');
        $lines[] = '• Thanh toán treo — chụp màn hình, liên hệ hotline/quầy vé qua ' . route('pages.contact');

        return ['text' => str_replace('**', '', implode("\n", $lines))];
    }

    /**
     * P4 — Gợi ý vị trí ghế (mẹo chung + liên kết chọn ghế).
     *
     * @param array<string, mixed> $slots
     * @param array<string, mixed> $memory
     *
     * @return array<string, mixed>
     */
    private function agentSeatAdvice(array $slots, array $memory): array
    {
        $mn = $this->normalizeVi(mb_strtolower((string) ($slots['raw_message'] ?? ''), 'UTF-8'));

        $lines   = [];
        $lines[] = 'Gợi ý chọn ghế (tham khảo — bản đồ ghế thực tế hiển thị khi đặt vé):';
        $lines[] = '';

        if (str_contains($mn, 'doi') || str_contains($mn, 'cap') || str_contains($mn, 'hen ho')) {
            $lines[] = '• **Cặp đôi:** Hàng giữa (D–G), ghế đôi hoặc 2 ghế cạnh nhau ở giữa — tránh hàng quá sát màn hình.';
        } elseif (str_contains($mn, 'gia dinh') || str_contains($mn, 'tre em') || str_contains($mn, 'be')) {
            $lines[] = '• **Gia đình / trẻ em:** Hàng giữa–sau (E–H), lối đi rộng; tránh ghế sát loa hai bên nếu trẻ nhạy cảm âm thanh.';
        } elseif (str_contains($mn, '3d') || str_contains($mn, 'imax')) {
            $lines[] = '• **3D / màn lớn:** Ngồi giữa rạp, khoảng 2/3 khoảng cách từ màn hình — góc nhìn ổn định.';
        } else {
            $lines[] = '• **Xem phổ thông:** Giữa rạp, hàng D–G — cân bằng góc nhìn và âm thanh.';
            $lines[] = '• **Tiết kiệm / ít đông:** Hai bên hoặc hàng trước–sau giữa (tùy sở thích).';
            $lines[] = '• **Tránh:** Góc quá gần hoặc hàng đầu nếu không thích ngửa cổ.';
        }

        $ctx     = $memory['conversation_state'] ?? [];
        $movieId = (int) ($ctx['last_movie_id'] ?? 0);
        if ($movieId > 0) {
            $lines[] = '';
            $lines[] = 'Bạn đang quan tâm phim trước đó — chọn suất & ghế tại: ' . route('booking.schedule', $movieId);
        } else {
            $lines[] = '';
            $lines[] = 'Chọn phim & suất trước: ' . route('movies.now-showing');
        }

        $lines[] = 'Trên màn chọn ghế, ghế trống (thường màu sáng) mới chọn được; ghế xám hoặc đỏ là đã giữ hoặc đã bán.';

        return ['text' => str_replace('**', '', implode("\n", $lines))];
    }

    /** Tài khoản — đổi / lấy lại mật khẩu, cập nhật hồ sơ. */
    private function agentAccountHelp(string $mn): array
    {
        $plain = $this->normalizeVi(mb_strtolower($mn, 'UTF-8'));

        if (
            str_contains($plain, 'quen')
            || str_contains($plain, 'lay lai')
            || str_contains($plain, 'khoi phuc')
            || (str_contains($plain, 'mat khau') && ! str_contains($plain, 'doi'))
        ) {
            return [
                'text' => "Lấy lại mật khẩu:\n"
                    . "1. Mở trang: " . route('account.forgot-password') . "\n"
                    . "2. Nhập email đã đăng ký.\n"
                    . "3. Kiểm tra hộp thư (cả thư rác) để nhận link đặt lại mật khẩu.\n"
                    . "Nếu không nhận được email, liên hệ hỗ trợ: " . route('pages.contact'),
            ];
        }

        if (str_contains($plain, 'doi') || str_contains($plain, 'thay doi')) {
            return [
                'text' => "Đổi mật khẩu (cần đăng nhập):\n"
                    . "1. Đăng nhập: " . route('account.login') . "\n"
                    . "2. Vào «Đổi mật khẩu»: " . route('account.change-password') . "\n"
                    . "3. Nhập mật khẩu hiện tại và mật khẩu mới.\n"
                    . "Hoặc cập nhật thông tin cá nhân tại: " . route('account.profile'),
            ];
        }

        return [
            'text' => "Cập nhật thông tin tài khoản:\n"
                . "1. Đăng nhập: " . route('account.login') . "\n"
                . "2. Mở «Hồ sơ / Tài khoản»: " . route('account.profile') . "\n"
                . "3. Sửa họ tên, email, số điện thoại… rồi lưu.\n"
                . "Đổi mật khẩu: " . route('account.change-password'),
        ];
    }

    /** Phim đang có suất chiếu (từ hôm nay trở đi). */
    private function agentNowShowing(): array
    {
        $today = date('Y-m-d');
        $stmt  = $this->pdo()->prepare(
            'SELECT DISTINCT p.id, p.tieu_de AS title, l.name AS genre,
                    p.thoi_luong_phim AS duration, p.date_phat_hanh AS release_date, p.img AS thumbnail
             FROM phim p
             INNER JOIN loaiphim l ON l.id = p.id_loai
             INNER JOIN lichchieu lc ON lc.id_phim = p.id
             WHERE DATE(lc.ngay_chieu) >= :today
             ORDER BY p.tieu_de ASC
             LIMIT 24'
        );
        $stmt->execute(['today' => $today]);
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        if ($rows === []) {
            return [
                'text'  => 'Hiện chưa có phim nào trong lịch chiếu từ hôm nay. Xem «Sắp chiếu»: ' . route('movies.coming-soon'),
                'items' => [],
            ];
        }

        $lines   = ['Phim đang / sắp có suất chiếu trong hệ thống (từ ' . date('d/m/Y') . '):'];
        $lines[] = 'Danh sách đầy đủ: ' . route('movies.now-showing');
        $lines[] = '';
        foreach ($rows as $r) {
            $lines[] = '• ' . (string) $r['title'] . ' — ' . (string) $r['genre'];
        }

        return ['text' => implode("\n", $lines), 'items' => $rows];
    }

    /** Phim có giá vé tham chiếu thấp nhất (theo loại ghế trong CSDL). */
    private function agentCheapestMovies(): array
    {
        $today = date('Y-m-d');
        $stmt  = $this->pdo()->prepare(
            'SELECT p.id, p.tieu_de AS title, l.name AS genre, MIN(lg.gia) AS min_price,
                    p.img AS thumbnail, p.date_phat_hanh AS release_date, p.thoi_luong_phim AS duration
             FROM phim p
             INNER JOIN loaiphim l ON l.id = p.id_loai
             INNER JOIN lichchieu lc ON lc.id_phim = p.id
             CROSS JOIN loai_ghe lg
             WHERE DATE(lc.ngay_chieu) >= :today AND lg.gia > 0
             GROUP BY p.id, p.tieu_de, l.name, p.img, p.date_phat_hanh, p.thoi_luong_phim
             ORDER BY min_price ASC, p.tieu_de ASC
             LIMIT 8'
        );
        $stmt->execute(['today' => $today]);
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        if ($rows === []) {
            return ['text' => 'Chưa đủ dữ liệu để so sánh giá. Bạn chọn phim trên ' . route('movies.now-showing') . ' rồi xem giá từng ghế khi đặt vé.', 'items' => []];
        }

        $lines   = ['Phim có mức giá vé tham chiếu thấp (loại ghế rẻ nhất trong CSDL, từ hôm nay):'];
        $lines[] = '(Giá thực tế tùy loại ghế bạn chọn khi đặt.)';
        $lines[] = '';
        foreach ($rows as $r) {
            $price = (int) ($r['min_price'] ?? 0);
            $lines[] = '• ' . (string) $r['title'] . ' — từ ' . number_format($price, 0, ',', '.') . 'đ/ghế'
                . ' · ' . route('booking.schedule', (int) $r['id']);
        }

        return ['text' => implode("\n", $lines), 'items' => $rows];
    }

    /** Phim có nhiều vé đã thanh toán nhất (theo lịch sử đặt). */
    private function agentPopularMovies(): array
    {
        $stmt = $this->pdo()->query(
            'SELECT p.id, p.tieu_de AS title, l.name AS genre, COUNT(v.id) AS ticket_count,
                    p.img AS thumbnail, p.date_phat_hanh AS release_date, p.thoi_luong_phim AS duration
             FROM ve v
             INNER JOIN phim p ON p.id = v.id_phim
             INNER JOIN loaiphim l ON l.id = p.id_loai
             WHERE v.trang_thai IN (1, 2)
             GROUP BY p.id, p.tieu_de, l.name, p.img, p.date_phat_hanh, p.thoi_luong_phim
             ORDER BY ticket_count DESC, p.tieu_de ASC
             LIMIT 8'
        );
        $rows = $stmt !== false ? $stmt->fetchAll(\PDO::FETCH_ASSOC) : [];

        if ($rows === []) {
            return [
                'text'  => 'Chưa có đủ dữ liệu đặt vé để xếp hạng. Bạn có thể xem phim đang chiếu: ' . route('movies.now-showing'),
                'items' => [],
            ];
        }

        $lines   = ['Phim có lượt đặt vé (đã thanh toán) nhiều nhất trong hệ thống:'];
        $lines[] = '';
        foreach ($rows as $r) {
            $lines[] = '• ' . (string) $r['title'] . ' — ' . (int) ($r['ticket_count'] ?? 0) . ' lượt'
                . ' · ' . (string) $r['genre'];
        }
        $lines[] = '';
        $lines[] = 'Đặt vé: chọn phim trên thẻ bên dưới hoặc ' . route('movies.now-showing');

        return ['text' => implode("\n", $lines), 'items' => $rows];
    }

    /** Combo bắp nước & ưu đãi. */
    private function agentComboPromo(): array
    {
        $lines   = [];
        $lines[] = 'Combo & ưu đãi tại CinePass:';
        $lines[] = '';

        $combos = [];
        if (\Illuminate\Support\Facades\Schema::hasTable('combo')) {
            $rows = DB::select('SELECT ten, mo_ta, gia FROM combo ORDER BY thu_tu ASC, id ASC LIMIT 8');
            foreach ($rows as $r) {
                $combos[] = (array) $r;
            }
        }
        if ($combos === []) {
            foreach ((array) config('cinepass.combos', []) as $c) {
                $combos[] = [
                    'ten'  => (string) ($c['name'] ?? ''),
                    'mo_ta' => (string) ($c['desc'] ?? ''),
                    'gia'  => (int) ($c['price'] ?? 0),
                ];
            }
        }

        if ($combos !== []) {
            $lines[] = 'Combo bắp nước (chọn sau khi chọn ghế):';
            foreach ($combos as $c) {
                $gia = (int) ($c['gia'] ?? 0);
                $lines[] = '• ' . (string) ($c['ten'] ?? '')
                    . ($gia > 0 ? ' — ' . number_format($gia, 0, ',', '.') . 'đ' : '')
                    . (trim((string) ($c['mo_ta'] ?? '')) !== '' ? ' (' . $c['mo_ta'] . ')' : '');
            }
        }

        $lines[] = '';
        $lines[] = 'Khuyến mãi / giảm giá: xem mục Tin tức — ' . route('pages.news');
        $lines[] = 'Khi đặt vé: sau bước chọn ghế bạn có thể thêm combo trước khi thanh toán.';

        return ['text' => implode("\n", $lines)];
    }

    /** P5 — Hướng dẫn đặt vé từng bước. */
    private function agentBookingGuide(): array
    {
        $lines   = [];
        $lines[] = 'Hướng dẫn đặt vé CinePass (lần đầu):';
        $lines[] = '';
        $lines[] = '**Bước 1 — Chọn phim:** ' . route('movies.now-showing') . ' hoặc tìm tên phim.';
        $lines[] = '**Bước 2 — Chọn rạp, ngày, suất:** Trang lịch chiếu của phim.';
        $lines[] = '**Bước 3 — Chọn ghế:** Nhấn ghế trống trên sơ đồ (có thể chọn nhiều ghế).';
        $lines[] = '**Bước 4 — Combo bắp nước (tuỳ chọn):** Bỏ qua hoặc thêm combo.';
        $lines[] = '**Bước 5 — Đăng nhập & xác nhận:** Kiểm tra thông tin vé.';
        $lines[] = '**Bước 6 — Thanh toán:** Hoàn tất trong **' . (int) config('cinepass.booking_payment_timeout_minutes', 4) . ' phút** — xem «Hỗ trợ thanh toán» nếu gặp lỗi.';
        $lines[] = '';
        $lines[] = 'Sau khi thanh toán: xem vé tại **Vé của tôi** (cần đăng nhập).';
        $lines[] = 'Đăng ký / đăng nhập: ' . route('account.register') . ' · ' . route('account.login');

        return ['text' => str_replace('**', '', implode("\n", $lines))];
    }

    /**
     * @param list<string> $intents
     *
     * @return list<string>
     */
    private function sortIntentsBySurveyPriority(array $intents): array
    {
        $prio = config('chatbot_capabilities.intent_priority', []);
        usort($intents, static function (string $a, string $b) use ($prio): int {
            return ((int) ($prio[$b] ?? 0)) <=> ((int) ($prio[$a] ?? 0));
        });

        return array_values(array_unique($intents));
    }

    private function isAgeEligibilityQuery(string $mn): bool
    {
        $hasViewerAge = (bool) preg_match('/\b\d{1,2}\s*\+?\s*tuoi\b/u', $mn);

        $asksEligible = str_contains($mn, 'coi duoc')
            || str_contains($mn, 'xem duoc')
            || str_contains($mn, 'duoc xem')
            || str_contains($mn, 'duoc khong')
            || str_contains($mn, 'co xem duoc')
            || str_contains($mn, 'co duoc xem')
            || str_contains($mn, 'du dieu kien')
            || str_contains($mn, 'du tuoi')
            || str_contains($mn, 'gioi han tuoi')
            || str_contains($mn, 'tre em xem')
            || str_contains($mn, 'tre con xem');

        if ($hasViewerAge && $asksEligible) {
            return true;
        }

        if ($asksEligible && (str_contains($mn, 'tuoi') || str_contains($mn, 'tre'))) {
            return true;
        }

        return str_contains($mn, 'bao nhieu tuoi') && str_contains($mn, 'xem');
    }

    private function isCinemaNearbyQuery(string $mn): bool
    {
        return str_contains($mn, 'rap gan')
            || str_contains($mn, 'rap gan nhat')
            || str_contains($mn, 'rap gan day')
            || str_contains($mn, 'gan day co rap')
            || str_contains($mn, 'gan day co suat')
            || str_contains($mn, 'rap nao gan')
            || str_contains($mn, 'tim rap')
            || str_contains($mn, 'danh sach rap')
            || (str_contains($mn, 'rap') && str_contains($mn, 'gan nhat'))
            || str_contains($mn, 'suat chieu gan');
    }

    private function isAccountHelpQuery(string $mn): bool
    {
        if (
            (str_contains($mn, 'cap nhat') || str_contains($mn, 'sua'))
            && (str_contains($mn, 'tai khoan') || str_contains($mn, 'ho so') || str_contains($mn, 'thong tin'))
        ) {
            return true;
        }

        if (! str_contains($mn, 'mat khau') && ! str_contains($mn, 'password')) {
            return false;
        }

        return str_contains($mn, 'doi')
            || str_contains($mn, 'thay doi')
            || str_contains($mn, 'lay lai')
            || str_contains($mn, 'quen')
            || str_contains($mn, 'khoi phuc')
            || str_contains($mn, 'reset')
            || str_contains($mn, 'lam the nao');
    }

    private function isNowShowingQuery(string $mn): bool
    {
        return str_contains($mn, 'dang chieu')
            || str_contains($mn, 'phim dang chieu')
            || str_contains($mn, 'now showing')
            || str_contains($mn, 'phim nao dang chieu');
    }

    private function isCheapestMoviesQuery(string $mn): bool
    {
        return (str_contains($mn, 'gia re') || str_contains($mn, 're nhat') || str_contains($mn, 'gia ve re'))
            && str_contains($mn, 'phim');
    }

    private function isPopularMoviesQuery(string $mn): bool
    {
        return (str_contains($mn, 'dat ve nhieu') || str_contains($mn, 'luot dat') || str_contains($mn, 'ban chay')
            || str_contains($mn, 'xem nhieu') || str_contains($mn, 'hot nhat'))
            && str_contains($mn, 'phim');
    }

    private function isComboPromoQuery(string $mn): bool
    {
        return str_contains($mn, 'combo')
            || (str_contains($mn, 'uu dai') && ! str_contains($mn, 'dat ve'))
            || str_contains($mn, 'bap nuoc')
            || (str_contains($mn, 'giam gia') && ! str_contains($mn, 'ma giam'));
    }

    private function isPaymentSupportQuery(string $mn): bool
    {
        if ($this->isComboPromoQuery($mn) && ! str_contains($mn, 'thanh toan') && ! str_contains($mn, 'loi')) {
            return false;
        }

        return str_contains($mn, 'thanh toan')
            || str_contains($mn, 'ma giam')
            || str_contains($mn, 'ma khuyen mai')
            || str_contains($mn, 'voucher')
            || str_contains($mn, 'coupon')
            || str_contains($mn, 'giam gia')
            || str_contains($mn, 'loi thanh toan')
            || str_contains($mn, 'khong thanh toan')
            || str_contains($mn, 'het gio thanh toan')
            || str_contains($mn, 'momo')
            || str_contains($mn, 'chuyen khoan')
            || str_contains($mn, 'qr thanh toan');
    }

    private function isSeatAdviceQuery(string $mn): bool
    {
        return (str_contains($mn, 'ghe') || str_contains($mn, 'cho ngoi'))
            && (
                str_contains($mn, 'goi y')
                || str_contains($mn, 'nen ngoi')
                || str_contains($mn, 'nen chon')
                || str_contains($mn, 'vi tri')
                || str_contains($mn, 'chon ghe')
                || str_contains($mn, 'cho nao')
                || str_contains($mn, 'tot nhat')
                || str_contains($mn, 'giua')
            );
    }

    private function isBookingGuideQuery(string $mn): bool
    {
        return (str_contains($mn, 'dat ve') || str_contains($mn, 'mua ve') || str_contains($mn, 'book ve'))
            && (
                str_contains($mn, 'huong dan')
                || str_contains($mn, 'cach dat')
                || str_contains($mn, 'lam sao')
                || str_contains($mn, 'lan dau')
                || str_contains($mn, 'tung buoc')
                || str_contains($mn, 'huong dan dat')
            );
    }

    // ─── DB helpers ───────────────────────────────────────────────────────────

    private function pdo(): \PDO
    {
        $pdo = DB::connection()->getPdo();
        $pdo->setAttribute(\PDO::ATTR_DEFAULT_FETCH_MODE, \PDO::FETCH_ASSOC);
        return $pdo;
    }

    private function queryMovieSearch(string $keyword, string $genre, bool $isRetry): array
    {
        $sql = 'SELECT p.id, p.tieu_de AS title, l.name AS genre,
                       p.thoi_luong_phim AS duration, p.date_phat_hanh AS release_date,
                       p.mo_ta AS description, p.gia_han_tuoi AS age_rating,
                       p.img AS thumbnail, p.dienvien AS actors,
                       p.daodien AS director, p.quoc_gia AS country
                FROM phim p
                INNER JOIN loaiphim l ON l.id = p.id_loai
                WHERE 1=1';
        $params = [];

        if ($keyword !== '') {
            $sql .= ' AND (p.tieu_de LIKE :q_title OR p.mo_ta LIKE :q_desc OR p.dienvien LIKE :q_actor OR p.daodien LIKE :q_dir)';
            $like = '%' . $keyword . '%';
            $params['q_title'] = $like;
            $params['q_desc']   = $like;
            $params['q_actor']  = $like;
            $params['q_dir']    = $like;
        }

        $sql  .= ' ORDER BY p.date_phat_hanh DESC, p.id DESC LIMIT 15';
        $stmt  = $this->pdo()->prepare($sql);
        $stmt->execute($params);
        $rows  = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        if ($genre !== '') {
            $genreNorm = $this->normalizeVi($genre);
            $rows      = array_values(array_filter($rows, function (array $r) use ($genreNorm): bool {
                return str_contains($this->normalizeVi((string) ($r['genre'] ?? '')), $genreNorm);
            }));
        }

        $this->log('chatbot.search', ['keyword' => $keyword, 'genre' => $genre, 'retry' => $isRetry, 'count' => count($rows)]);

        return $rows;
    }

    private function fetchAdvisoryFromShowtimes(\PDO $pdo, string $from, string $to, int $minDescLen): array
    {
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        $sql = 'SELECT p.id, p.tieu_de AS title, l.name AS genre, p.thoi_luong_phim AS duration,
                       p.date_phat_hanh AS release_date, p.mo_ta AS description,
                       p.daodien AS director, p.dienvien AS actors,
                       p.img AS thumbnail, p.gia_han_tuoi AS age_rating,
                       DATE(lc.ngay_chieu) AS next_show_date
                FROM lichchieu lc
                INNER JOIN phim p ON p.id = lc.id_phim
                INNER JOIN loaiphim l ON l.id = p.id_loai
                WHERE DATE(lc.ngay_chieu) BETWEEN :a AND :b';

        if ($minDescLen > 0) {
            $sql .= ' AND CHAR_LENGTH(COALESCE(p.mo_ta, \'\')) >= ' . (int) $minDescLen;
        }

        $sql .= ' ORDER BY DATE(lc.ngay_chieu) ASC,
                           CHAR_LENGTH(COALESCE(p.mo_ta, \'\')) DESC,
                           p.date_phat_hanh DESC, p.id ASC
                  LIMIT 120';

        $stmt = $pdo->prepare($sql);
        $stmt->execute(['a' => $from, 'b' => $to]);
        $all = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $seen = [];
        $out  = [];
        foreach ($all as $r) {
            $mid = (int) $r['id'];
            if (isset($seen[$mid])) {
                continue;
            }
            $seen[$mid] = true;
            $out[]      = $r;
            if (count($out) >= 24) {
                break;
            }
        }

        return $out;
    }

    private function fetchAdvisoryCatalogOnly(\PDO $pdo): array
    {
        $stmt = $pdo->query(
            'SELECT p.id, p.tieu_de AS title, l.name AS genre, p.thoi_luong_phim AS duration,
                    p.date_phat_hanh AS release_date, p.mo_ta AS description,
                    p.daodien AS director, p.dienvien AS actors,
                    p.img AS thumbnail, p.gia_han_tuoi AS age_rating,
                    p.date_phat_hanh AS next_show_date
             FROM phim p
             INNER JOIN loaiphim l ON l.id = p.id_loai
             ORDER BY CHAR_LENGTH(COALESCE(p.mo_ta, \'\')) DESC,
                      p.date_phat_hanh DESC, p.id DESC
             LIMIT 16'
        );

        if ($stmt === false) {
            return [];
        }

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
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
            if ($an !== '' && ! str_contains($this->normalizeVi((string) ($r['actors'] ?? '')), $an)) {
                return false;
            }
            if ($dn !== '' && ! str_contains($this->normalizeVi((string) ($r['director'] ?? '')), $dn)) {
                return false;
            }
            if ($cn !== '' && ! str_contains($this->normalizeVi((string) ($r['country'] ?? '')), $cn)) {
                return false;
            }
            return true;
        }));
    }

    private function resolveMovieForShowtime(array $slots, array $memory): ?array
    {
        $movieTitle = $this->stripShowtimeQuestionTail(trim((string) ($slots['movie_title'] ?? '')));
        if ($movieTitle !== '') {
            $movies = $this->queryMovieSearch($movieTitle, '', false);
            return $movies !== [] ? $movies[0] : null;
        }

        $ctx     = $memory['conversation_state'] ?? [];
        $movieId = (int) ($ctx['last_movie_id'] ?? 0);
        if ($movieId <= 0) {
            return null;
        }

        $stmt = $this->pdo()->prepare(
            'SELECT p.id, p.tieu_de AS title, l.name AS genre,
                    p.thoi_luong_phim AS duration, p.date_phat_hanh AS release_date,
                    p.mo_ta AS description, p.gia_han_tuoi AS age_rating, p.img AS thumbnail
             FROM phim p
             INNER JOIN loaiphim l ON l.id = p.id_loai
             WHERE p.id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $movieId]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /** Dòng lịch chiếu gọn: ngày · giờ · rạp (không phòng, không link). */
    private function formatShowtimeLine(array $row, ?string $movieTitle = null): string
    {
        $dateRaw = trim((string) ($row['show_date'] ?? ''));
        $timeRaw = trim((string) ($row['show_time'] ?? ''));
        $cinema  = trim((string) ($row['cinema_name'] ?? ''));

        $dateFmt = '—';
        if ($dateRaw !== '' && strtotime($dateRaw) !== false) {
            $dateFmt = date('d/m/Y', strtotime($dateRaw));
        }

        $timeFmt = '—';
        if ($timeRaw !== '' && preg_match('/(\d{1,2}:\d{2})/', $timeRaw, $m)) {
            $timeFmt = $m[1];
        }

        $parts = [$dateFmt, $timeFmt];
        $title = trim((string) ($movieTitle ?? ''));
        if ($title !== '') {
            $parts[] = $title;
        }
        if ($cinema !== '') {
            $parts[] = $cinema;
        }

        return '• ' . implode(' · ', $parts);
    }

    /** Các ngày có suất từ hôm nay trở đi (mọi rạp). */
    private function futureShowDatesForMovie(int $movieId, int $maxDates = 30): array
    {
        $today   = date('Y-m-d');
        $nowTime = date('H:i:s');
        $lim     = max(1, min(60, $maxDates));

        $stmt = $this->pdo()->prepare(
            'SELECT DISTINCT DATE(lc.ngay_chieu) AS show_date
             FROM lichchieu lc
             INNER JOIN khung_gio_chieu kgc ON kgc.id_lich_chieu = lc.id
             WHERE lc.id_phim = :movie_id
               AND (
                    DATE(lc.ngay_chieu) > :today_after
                    OR (DATE(lc.ngay_chieu) = :today_eq AND TIME(kgc.thoi_gian_chieu) >= :now_cut)
               )
             ORDER BY DATE(lc.ngay_chieu) ASC
             LIMIT ' . $lim
        );
        $stmt->execute([
            'movie_id'    => $movieId,
            'today_after' => $today,
            'today_eq'    => $today,
            'now_cut'     => $nowTime,
        ]);

        return array_map(
            static fn (array $r): string => (string) $r['show_date'],
            $stmt->fetchAll(\PDO::FETCH_ASSOC)
        );
    }

    private function nextTenDaysWithShowtime(int $movieId): array
    {
        return $this->futureShowDatesForMovie($movieId);
    }

    private function refineSearchSlots(array $slots): array
    {
        $title   = trim((string) ($slots['movie_title'] ?? ''));
        $genre   = trim((string) ($slots['genre'] ?? ''));
        $country = trim((string) ($slots['country'] ?? ''));

        if ($title === '' || $genre === '') {
            if ($title !== '' && $country === '') {
                $fromTitleCountry = $this->extractCountry($title);
                if ($fromTitleCountry !== '') {
                    $slots['country']     = $fromTitleCountry;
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

    private function renderDateChoicesPrompt(int $movieId): string
    {
        $choices = $this->futureShowDatesForMovie($movieId);
        if ($choices === []) {
            return 'Phim hiện chưa có suất từ hôm nay trở đi (mọi rạp).';
        }

        $labels = [];
        foreach ($choices as $d) {
            $labels[] = date('d/m/Y', strtotime($d));
        }

        return 'Các ngày có suất (từ hôm nay, mọi rạp): ' . implode(', ', $labels);
    }

    // ─── Movie card payload ───────────────────────────────────────────────────

    private function buildMovieCardsPayload(array $routerOutput, string $primaryIntent): array
    {
        $items = [];
        if ($primaryIntent === 'search_movie' && isset($routerOutput['search_movie']['items'])) {
            $items = $routerOutput['search_movie']['items'];
        } elseif ($primaryIntent === 'recommend_movie' && isset($routerOutput['recommend_movie']['items'])) {
            $items = $routerOutput['recommend_movie']['items'];
        } elseif ($primaryIntent === 'movies_today' && isset($routerOutput['movies_today']['items'])) {
            $items = $routerOutput['movies_today']['items'];
        } elseif ($primaryIntent === 'showtime_query' && isset($routerOutput['showtime_query']['movie_card_items']) && is_array($routerOutput['showtime_query']['movie_card_items'])) {
            $items = $routerOutput['showtime_query']['movie_card_items'];
        } elseif ($primaryIntent === 'now_showing' && isset($routerOutput['now_showing']['items'])) {
            $items = $routerOutput['now_showing']['items'];
        } elseif ($primaryIntent === 'popular_movies' && isset($routerOutput['popular_movies']['items'])) {
            $items = $routerOutput['popular_movies']['items'];
        } elseif ($primaryIntent === 'cheapest_movies' && isset($routerOutput['cheapest_movies']['items'])) {
            $items = $routerOutput['cheapest_movies']['items'];
        }

        if ($items === []) {
            return [];
        }

        $cards = [];
        foreach (array_slice($items, 0, 6) as $r) {
            $id    = (int) ($r['id'] ?? 0);
            $thumb = trim((string) ($r['thumbnail'] ?? ''));
            $poster = '';

            if ($thumb !== '') {
                if (str_starts_with($thumb, 'http://') || str_starts_with($thumb, 'https://')) {
                    $poster = $thumb;
                } else {
                    $safeThumb = basename(str_replace(['\\', "\0"], '', $thumb));
                    $poster    = $safeThumb !== '' ? asset('site/imgavt/' . $safeThumb) : '';
                }
            }

            $detailUrl  = $id > 0 ? route('movies.show', $id) : '';
            $bookingUrl = $id > 0 ? route('booking.schedule', $id) : '#';

            $cards[] = [
                'id'           => $id,
                'title'        => (string) ($r['title'] ?? ''),
                'genre'        => (string) ($r['genre'] ?? ''),
                'duration'     => (int) ($r['duration'] ?? 0),
                'release_date' => (string) ($r['release_date'] ?? ''),
                'poster_url'   => $poster,
                'detail_url'   => $detailUrl,
                'booking_url'  => $bookingUrl,
                'badge'        => $this->movieCardBadge((string) ($r['release_date'] ?? ''), max(1, $id)),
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

    // ─── Advisory text helpers ────────────────────────────────────────────────

    private function advisoryBulletsForMovie(array $r): array
    {
        $raw     = trim((string) ($r['description'] ?? ''));
        $bullets = $this->descriptionToBullets($raw, 3, 200);

        if (count($bullets) >= 2 || (isset($bullets[0]) && mb_strlen((string) $bullets[0], 'UTF-8') > 40)) {
            return $bullets;
        }

        $out = [];
        $g   = trim((string) ($r['genre'] ?? ''));
        $dur = (int) ($r['duration'] ?? 0);

        if ($g !== '') {
            $out[] = 'Phim thuộc thể loại ' . $g . ($dur > 0 ? ', khoảng ' . $dur . ' phút — phù hợp nếu bạn muốn đúng "gu" dòng phim này.' : '.');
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

    private function descriptionToBullets(string $desc, int $maxBullets = 3, int $maxLen = 190): array
    {
        $desc = trim(preg_replace('/\s+/u', ' ', $desc) ?? '');
        if ($desc === '') {
            return [];
        }

        $chunks = preg_split('/(?<=[.!?])\s+|;\s*|\n+/u', $desc, -1, PREG_SPLIT_NO_EMPTY);
        $out    = [];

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

    // ─── LLM layer ────────────────────────────────────────────────────────────

    private function llmClassifier(string $message, array $memory): ?array
    {
        if ($this->llmBearerToken() === '' || $this->isLlmCircuitOpen()) {
            return null;
        }

        $ctx       = $memory['conversation_state'] ?? [];
        $pending   = (string) ($ctx['pending_intent'] ?? '');
        $lastMovie = (string) ($ctx['last_movie_title'] ?? '');

        $contextHint = $pending !== '' || $lastMovie !== ''
            ? ' Conversation context: pending_intent=' . $pending . '; last_movie=' . $lastMovie . '.'
            : '';

        $prompt = 'You are a classifier for a Vietnamese cinema booking assistant. '
            . 'Return ONLY valid JSON with keys: intent (one of movies_today, search_movie, recommend_movie, showtime_query, movie_detail, cinema_nearby, payment_support, seat_advice, booking_guide, account_help, now_showing, cheapest_movies, popular_movies, combo_promo, general_qa), '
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

        if (! is_array($json) || ! $this->isValidSupervisor($json)) {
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
            || ! empty($routerOutput['recommend_movie']['advisory']);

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
        return trim((string) (env('LLM_API_KEY', env('OPENAI_API_KEY', ''))));
    }

    private function llmChatUrl(): string
    {
        $base = trim((string) env('LLM_BASE_URL', 'https://api.openai.com/v1'));

        return rtrim($base !== '' ? $base : 'https://api.openai.com/v1', '/') . '/chat/completions';
    }

    private function llmModelId(): string
    {
        $m = trim((string) env('LLM_MODEL', ''));

        return $m !== '' ? $m : 'gpt-4o-mini';
    }

    private function callLlm(string $prompt): ?string
    {
        $apiKey = $this->llmBearerToken();
        if ($apiKey === '') {
            return null;
        }

        $payload = json_encode([
            'model'       => $this->llmModelId(),
            'messages'    => [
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
                    'method'  => 'POST',
                    'header'  => "Content-Type: application/json\r\nAuthorization: Bearer " . $apiKey . "\r\n",
                    'content' => $payload,
                    'timeout' => self::LLM_TIMEOUT_SECONDS,
                ],
            ]);
            $raw = @file_get_contents($this->llmChatUrl(), false, $ctx);
            if ($raw !== false) {
                $data    = json_decode($raw, true);
                $content = (string) ($data['choices'][0]['message']['content'] ?? '');
                if ($content !== '') {
                    return $content;
                }
            }
            usleep((int) (200000 * $attempt));
        }

        return null;
    }

    // ─── Circuit breaker ──────────────────────────────────────────────────────

    private function isLlmCircuitOpen(): bool
    {
        $cb = $this->readLlmCircuitState();
        if ((int) ($cb['fails'] ?? 0) < self::LLM_CB_THRESHOLD) {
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
        $cb          = $this->readLlmCircuitState();
        $cb['fails'] = (int) ($cb['fails'] ?? 0) + 1;
        if ($cb['fails'] >= self::LLM_CB_THRESHOLD) {
            $cb['opened_at'] = time();
        }
        $this->writeLlmCircuitState($cb);
    }

    private function resetLlmFailures(): void
    {
        $this->writeLlmCircuitState(['fails' => 0, 'opened_at' => 0]);
    }

    /**
     * @return array{fails: int, opened_at: int}
     */
    private function readLlmCircuitState(): array
    {
        $path = storage_path('app/chatbot_llm_cb.json');
        if (! is_file($path)) {
            return ['fails' => 0, 'opened_at' => 0];
        }
        $raw = @file_get_contents($path);
        if ($raw === false || $raw === '') {
            return ['fails' => 0, 'opened_at' => 0];
        }
        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : ['fails' => 0, 'opened_at' => 0];
    }

    /**
     * @param array{fails: int, opened_at: int} $state
     */
    private function writeLlmCircuitState(array $state): void
    {
        $this->writeJsonFile(storage_path('app/chatbot_llm_cb.json'), $state);
    }

    // ─── Memory management (file — hoạt động trên route /api không cần session) ─

    private function memoryStorePath(): string
    {
        return storage_path('app/chatbot_memory.json');
    }

    private function getMemoryStore(): array
    {
        $path = $this->memoryStorePath();
        if (! is_file($path)) {
            return [];
        }
        $raw = @file_get_contents($path);
        if ($raw === false || $raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    private function setMemoryStore(array $store): void
    {
        $this->writeJsonFile($this->memoryStorePath(), $store);
    }

    private function writeJsonFile(string $path, array $data): void
    {
        $dir = dirname($path);
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $json = json_encode($data, JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            return;
        }

        @file_put_contents($path, $json, LOCK_EX);
    }

    private function memoryKey(string $sessionId, ?int $userId): string
    {
        return ($userId !== null ? 'u:' . $userId : 's:' . $sessionId);
    }

    private function loadMemory(string $key): array
    {
        $store = $this->getMemoryStore();

        if (! isset($store[$key])) {
            $store[$key] = [
                'schema_version'      => self::MEMORY_SCHEMA_VERSION,
                'updated_at'          => time(),
                'recent_messages'     => [],
                'summary'             => '',
                'user_preferences'    => [],
                'conversation_state'  => [
                    'pending_intent'   => '',
                    'last_movie_id'    => 0,
                    'last_movie_title' => '',
                ],
            ];
            $this->setMemoryStore($store);
        }

        return $store[$key];
    }

    private function appendMemory(string $key, string $role, string $content, array $current): void
    {
        $store = $this->getMemoryStore();
        $mem   = $store[$key] ?? $this->loadMemory($key);

        $mem['recent_messages'][] = [
            'role'    => $role,
            'content' => $content,
            'ts'      => time(),
        ];

        if (count($mem['recent_messages']) > self::MEMORY_LIMIT) {
            $overflow = array_splice($mem['recent_messages'], 0, count($mem['recent_messages']) - self::MEMORY_LIMIT);
            $summaryLines = [];
            foreach ($overflow as $msg) {
                $summaryLines[] = $msg['role'] . ': ' . mb_substr((string) $msg['content'], 0, 80, 'UTF-8');
            }
            $existingSummary  = (string) ($mem['summary'] ?? '');
            $mem['summary']   = trim($existingSummary . ' | ' . implode(' | ', $summaryLines));
        }

        $mem['updated_at'] = time();
        $store[$key]       = $mem;
        $this->setMemoryStore($store);
    }

    private function extractPreferences(string $key, string $message): void
    {
        $store = $this->getMemoryStore();
        $mem   = $store[$key] ?? $this->loadMemory($key);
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
        $store[$key]       = $mem;
        $this->setMemoryStore($store);
    }

    private function cleanupExpiredMemory(): void
    {
        $store = $this->getMemoryStore();
        if ($store === []) {
            return;
        }

        $now     = time();
        $changed = false;
        foreach ($store as $k => $mem) {
            $updatedAt = (int) ($mem['updated_at'] ?? 0);
            if ($updatedAt > 0 && ($now - $updatedAt) > self::MEMORY_TTL_SECONDS) {
                unset($store[$k]);
                $changed = true;
            }
        }

        if ($changed) {
            $this->setMemoryStore($store);
        }
    }

    private function updateConversationState(string $memoryKey, array $supervisor, array $routerOutput): void
    {
        $store = $this->getMemoryStore();
        $mem   = $store[$memoryKey] ?? $this->loadMemory($memoryKey);

        $state = $mem['conversation_state'] ?? [
            'pending_intent'   => '',
            'last_movie_id'    => 0,
            'last_movie_title' => '',
        ];
        $state['pending_intent'] = (string) ($supervisor['intent'] ?? '');

        if (isset($routerOutput['search_movie']['top_movie_id'])) {
            $topMovieId = (int) $routerOutput['search_movie']['top_movie_id'];
            if ($topMovieId > 0) {
                $state['last_movie_id']    = $topMovieId;
                $items                     = $routerOutput['search_movie']['items'] ?? [];
                if (isset($items[0]['title'])) {
                    $state['last_movie_title'] = (string) $items[0]['title'];
                }
                $state['pending_intent'] = 'showtime_query';
            }
        } elseif (isset($routerOutput['showtime_query']['movie']['id'])) {
            $state['last_movie_id']    = (int) $routerOutput['showtime_query']['movie']['id'];
            $state['last_movie_title'] = (string) ($routerOutput['showtime_query']['movie']['title'] ?? '');
            $state['pending_intent']   = 'showtime_query';
        } elseif (isset($routerOutput['movie_detail']['item']['id'])) {
            $state['last_movie_id']    = (int) $routerOutput['movie_detail']['item']['id'];
            $state['last_movie_title'] = (string) ($routerOutput['movie_detail']['item']['title'] ?? '');
        } elseif (isset($routerOutput['age_rating'])) {
            $ageOut = $routerOutput['age_rating'];
            $topId  = (int) ($ageOut['top_movie_id'] ?? ($ageOut['item']['id'] ?? 0));
            if ($topId > 0) {
                $state['last_movie_id']    = $topId;
                $state['last_movie_title'] = (string) ($ageOut['item']['title'] ?? $state['last_movie_title']);
            }
            if (! empty($ageOut['awaiting_viewer_age'])) {
                $state['awaiting_viewer_age'] = true;
                $state['pending_intent']      = 'age_rating';
            } else {
                $state['awaiting_viewer_age'] = false;
            }
        }

        $mem['conversation_state'] = $state;
        $mem['updated_at']         = time();
        $store[$memoryKey]         = $mem;
        $this->setMemoryStore($store);
    }

    // ─── Build response ───────────────────────────────────────────────────────

    private function buildResponse(string $text, string $mode, array $supervisor, array $routerOutput, array $memory): array
    {
        $intent  = (string) ($supervisor['intent'] ?? '');
        $primary = $routerOutput[$intent] ?? [];

        return [
            'mode'           => $mode,
            'response'       => $text,
            'movie_cards'    => $this->buildMovieCardsPayload($routerOutput, $intent),
            'quick_replies'  => $this->extractQuickReplies($primary, $intent),
            'ui'             => is_array($primary['ui'] ?? null) ? $primary['ui'] : null,
            'supervisor'     => $supervisor,
            'router'         => $routerOutput,
            'memory'         => [
                'schema_version'   => $memory['schema_version'] ?? self::MEMORY_SCHEMA_VERSION,
                'summary'          => $memory['summary'] ?? '',
                'recent_messages'  => $memory['recent_messages'] ?? [],
                'user_preferences' => $memory['user_preferences'] ?? [],
            ],
            'next_step_hint' => $this->nextStepHint($text),
        ];
    }

    /**
     * @param array<string, mixed> $primaryOutput
     *
     * @return list<string>
     */
    private function extractQuickReplies(array $primaryOutput, string $intent): array
    {
        $fromAgent = $primaryOutput['quick_replies'] ?? null;
        if (is_array($fromAgent) && $fromAgent !== []) {
            $out = [];
            foreach ($fromAgent as $q) {
                $q = trim((string) $q);
                if ($q !== '') {
                    $out[] = $q;
                }
            }

            return array_values(array_unique($out));
        }

        return match ($intent) {
            'movies_today'    => ['Chiều nay có phim gì', 'Tối nay có phim gì', 'Ngày mai có phim gì'],
            'showtime_query'  => ['Phim đang chiếu', 'Tối nay có suất nào'],
            'search_movie'    => ['Phim đang chiếu', 'Gợi ý phim hay'],
            'recommend_movie' => ['Phim hành động hay', 'Phim đang chiếu'],
            default           => [],
        };
    }

    /**
     * @return list<string>
     */
    private function browseEmptyQuickReplies(string $timePreset): array
    {
        return match ($timePreset) {
            'evening'   => ['Chiều nay có phim gì', 'Ngày mai tối có phim gì', 'Cuối tuần có phim gì', 'Phim đang chiếu'],
            'afternoon' => ['Tối nay có phim gì', 'Ngày mai có phim gì', 'Cuối tuần có phim gì'],
            'morning', 'noon' => ['Chiều nay có phim gì', 'Tối nay có phim gì', 'Ngày mai có phim gì'],
            default     => ['Tối nay có phim gì', 'Ngày mai có phim gì', 'Cuối tuần có phim gì', 'Phim đang chiếu'],
        };
    }

    private function nextStepHint(string $text): string
    {
        if (str_contains($text, 'Bạn muốn') || str_contains($text, 'Ban muon')) {
            return 'clarify';
        }

        return 'continue';
    }

    // ─── Browse showtimes (hôm nay / chiều tối / cuối tuần…) ─────────────────

    /**
     * @param array<string, mixed> $slots
     *
     * @return array<string, mixed>
     */
    private function applyTemporalSlots(array $slots, string $mn): array
    {
        if (preg_match('/\bcuoi\s+tuan(\s+nay)?\b/u', $mn)
            || preg_match('/\b(t7|thu\s*7)\s*(va|&|,)?\s*(cn|chu\s*nhat)\b/u', $mn)
            || preg_match('/\b(cn|chu\s*nhat)\s*(va|&|,)?\s*(t7|thu\s*7)\b/u', $mn)) {
            $slots['range_mode'] = 'weekend_to_sunday';
        } elseif (preg_match('/\btuan\s+sau\b/u', $mn) || preg_match('/\btuan\s+toi\b/u', $mn)) {
            $slots['range_mode'] = 'next_week';
        } elseif (preg_match('/\btuan\s+nay\b/u', $mn) || preg_match('/\btrong\s+tuan\b/u', $mn)) {
            $slots['range_mode'] = 'week_to_sunday';
        }

        if (preg_match('/\b(chieu\s+nay|chieu\s+hom\s+nay)\b/u', $mn)) {
            $slots['date_text']    = $slots['date_text'] !== '' ? $slots['date_text'] : 'hom nay';
            $slots['time_preset']  = 'afternoon';
        } elseif (preg_match('/\b(toi\s+nay|dem\s+nay)\b/u', $mn)) {
            $slots['date_text']   = $slots['date_text'] !== '' ? $slots['date_text'] : 'hom nay';
            $slots['time_preset'] = 'evening';
        } elseif (preg_match('/\b(sang\s+nay|sang\s+hom\s+nay)\b/u', $mn)) {
            $slots['date_text']   = $slots['date_text'] !== '' ? $slots['date_text'] : 'hom nay';
            $slots['time_preset'] = 'morning';
        } elseif (preg_match('/\b(trua\s+nay)\b/u', $mn)) {
            $slots['date_text']   = $slots['date_text'] !== '' ? $slots['date_text'] : 'hom nay';
            $slots['time_preset'] = 'noon';
        }

        if (preg_match('/\b(ngay\s+)?mai\s+chieu\b/u', $mn)) {
            $slots['date_text']   = 'ngay mai';
            $slots['time_preset'] = 'afternoon';
        } elseif (preg_match('/\b(ngay\s+)?mai\s+toi\b/u', $mn)) {
            $slots['date_text']   = 'ngay mai';
            $slots['time_preset'] = 'evening';
        } elseif (preg_match('/\b(ngay\s+)?mai\s+sang\b/u', $mn)) {
            $slots['date_text']   = 'ngay mai';
            $slots['time_preset'] = 'morning';
        }

        if (
            str_contains($mn, 'tu gio') || str_contains($mn, 'tu bay gio')
            || str_contains($mn, 'con suat hom nay') || str_contains($mn, 'con ve hom nay')
            || str_contains($mn, 'tu luc nay')
        ) {
            $slots['date_text']   = $slots['date_text'] !== '' ? $slots['date_text'] : 'hom nay';
            $slots['time_preset'] = 'rest_of_day';
        }

        if (($slots['time_preset'] ?? '') === '' && ($slots['date_text'] ?? '') !== '') {
            $tt = $this->normalizeVi((string) ($slots['time_text'] ?? ''));
            if ($tt === 'chieu' || $tt === 'chieu nay') {
                $slots['time_preset'] = 'afternoon';
            } elseif ($tt === 'toi' || $tt === 'toi nay') {
                $slots['time_preset'] = 'evening';
            } elseif ($tt === 'sang' || $tt === 'sang nay') {
                $slots['time_preset'] = 'morning';
            } elseif ($tt === 'trua' || $tt === 'trua nay') {
                $slots['time_preset'] = 'noon';
            }
        }

        if (preg_match('/\bngay\s+kia\b/u', $mn) || preg_match('/\bngay\s+mo\b/u', $mn) || preg_match('/\bmot\b/u', $mn)) {
            $slots['date_text'] = 'ngay kia';
        }

        return $slots;
    }

    /**
     * @param array<string, mixed> $slots
     */
    private function isMoviesBrowseQuery(string $mn, array $slots): bool
    {
        // “Tuần sau có phim hay” vẫn là browse theo lịch, không chuyển sang gợi ý chung.
        if (($slots['advisory'] ?? '') === '1' && ! $this->isBrowseListPhrase($mn)) {
            return false;
        }

        $title = trim((string) ($slots['movie_title'] ?? ''));
        if ($title !== '' && ! $this->isBrowseListPhrase($mn)) {
            return false;
        }

        if (! $this->isBrowseListPhrase($mn) && ! $this->messageHasTemporalAnchor($mn)) {
            return false;
        }

        if (
            str_contains($mn, 'phim hom nay')
            || str_contains($mn, 'movies today')
            || str_contains($mn, 'hom nay co phim')
            || str_contains($mn, 'hom nay co suat')
        ) {
            return true;
        }

        if ($this->isBrowseListPhrase($mn) && $this->messageHasTemporalAnchor($mn)) {
            return true;
        }

        if (
            $this->messageHasTemporalAnchor($mn)
            && (
                str_contains($mn, 'co phim')
                || str_contains($mn, 'co suat')
                || preg_match('/\bphim\s+(gi|nao|j)\b/u', $mn)
                || preg_match('/\bchieu\s+(gi|nao)\b/u', $mn)
            )
        ) {
            return true;
        }

        if (
            ($slots['range_mode'] ?? '') !== ''
            && (
                str_contains($mn, 'co phim')
                || str_contains($mn, 'phim gi')
                || str_contains($mn, 'phim nao')
            )
        ) {
            return true;
        }

        if (preg_match('/\bphim\s+nao\b/u', $mn) && $this->messageHasTemporalAnchor($mn)) {
            return true;
        }

        if (
            (str_contains($mn, 'thoi gian chieu') || str_contains($mn, 'gio chieu'))
            && $this->messageHasTemporalAnchor($mn)
        ) {
            return true;
        }

        return false;
    }

    private function isBrowseListPhrase(string $mn): bool
    {
        return (bool) preg_match(
            '/(co\s+phim(\s+gi|\s+nao|\s+j|\s+ko)?(\s+hay|\s+hot)?|co\s+suat|phim\s+(gi|nao|j)(\s+hay|\s+hot)?\b|chieu\s+(gi|nao)|xem\s+(gi|nao)|dat\s+ve\s+(gi|duoc)|con\s+suat|lich\s+chieu|thoi\s+gian\s+chieu|rap\s+chieu\s+phim\s+(nao|gi|j))/u',
            $mn
        );
    }

    /**
     * Cụm «rạp chiếu phim nào», «rạp nào» — hỏi danh sách rạp/suất, không phải tên rạp cụ thể.
     */
    private function isGenericCinemaListingQuery(string $mn): bool
    {
        return (bool) preg_match(
            '/\b(rap\s+)?(chieu\s+)?phim\s+(nao|gi|j)\b/u',
            $mn
        )
            || (bool) preg_match('/\brap\s+(nao|gi|j|chieu\s+phim)\b/u', $mn)
            || (bool) preg_match('/\brap\s+chieu\s+phim\s+(nao|gi|j)\b/u', $mn)
            || (bool) preg_match('/\b(o\s+)?rap\s+nao\b/u', $mn)
            || (bool) preg_match('/\bco\s+rap\s+nao\b/u', $mn);
    }

    /**
     * Giá trị slot cinema bị regex bắt nhầm từ câu hỏi mơ hồ (vd. «chieu phim nao»).
     */
    private function isPlaceholderCinemaName(string $cinema): bool
    {
        $n = trim($this->normalizeVi($cinema));
        if ($n === '') {
            return false;
        }

        $exact = [
            'chieu phim nao', 'chieu phim gi', 'chieu phim j',
            'rap chieu phim nao', 'rap chieu phim gi', 'rap chieu phim',
            'rap chieu', 'rap phim nao', 'rap phim gi', 'rap nao', 'rap gi',
            'phim nao', 'phim gi', 'chieu nao', 'chieu gi', 'nao', 'gi', 'j',
        ];

        if (in_array($n, $exact, true)) {
            return true;
        }

        return (bool) preg_match(
            '/^(rap\s+)?(chieu\s+)?(phim\s+)?(nao|gi|j)$/u',
            $n
        ) || (bool) preg_match('/^(rap\s+)?chieu\s+phim(\s+nao|\s+gi|\s+j)?$/u', $n);
    }

    private function messageHasTemporalAnchor(string $mn): bool
    {
        $anchors = [
            'hom nay', 'ngay mai', 'ngay kia', 'ngay mo', 'mai chieu', 'mai toi', 'mai sang',
            'chieu nay', 'toi nay', 'dem nay', 'sang nay', 'trua nay',
            'cuoi tuan', 'cuoi tuan nay', 'tuan nay', 'tuan sau', 'tuan toi', 'trong tuan',
            'thu 7', 'chu nhat', 'cn nay', 't7 cn', 't7',
            'tu gio', 'tu bay gio', 'con suat hom nay',
        ];

        foreach ($anchors as $a) {
            if (str_contains($mn, $a)) {
                return true;
            }
        }

        return ($this->normalizeDate($this->extractDateText($mn)) !== null);
    }

    /**
     * @param array<string, mixed> $slots
     *
     * @return array{start_date: string, end_date: string, label: string, time_from: ?string, time_to: ?string, filter_from_now: bool}
     */
    private function resolveBrowseWindow(array $slots): array
    {
        $today     = date('Y-m-d');
        $nowTime   = date('H:i:s');
        $preset    = (string) ($slots['time_preset'] ?? '');
        $rangeMode = (string) ($slots['range_mode'] ?? '');
        $bounds    = $this->timePresetBounds($preset);

        if ($rangeMode === 'next_week') {
            $dow              = (int) date('N');
            $daysToNextMonday = $dow === 7 ? 1 : (8 - $dow);
            $startDate        = date('Y-m-d', strtotime('+' . $daysToNextMonday . ' day'));
            $endDate          = date('Y-m-d', strtotime($startDate . ' +6 day'));
            $label            = 'tuần sau (' . date('d/m/Y', strtotime($startDate))
                . ' – ' . date('d/m/Y', strtotime($endDate)) . ')';

            return [
                'start_date'        => $startDate,
                'end_date'          => $endDate,
                'label'             => $label,
                'time_from'         => $bounds['from'],
                'time_to'           => $bounds['to'],
                'filter_from_now'   => false,
                'now_time'          => $nowTime,
                'rest_of_day_today' => false,
            ];
        }

        if ($rangeMode === 'weekend_to_sunday' || $rangeMode === 'week_to_sunday') {
            $dow           = (int) date('N');
            $daysToSunday  = 7 - $dow;
            $endDate       = date('Y-m-d', strtotime('+' . $daysToSunday . ' day'));
            $endDmy        = date('d/m/Y', strtotime($endDate));
            $label         = $rangeMode === 'weekend_to_sunday'
                ? 'từ bây giờ đến hết Chủ nhật (' . $endDmy . ')'
                : 'tuần này (đến hết Chủ nhật ' . $endDmy . ')';

            return [
                'start_date'        => $today,
                'end_date'          => $endDate,
                'label'             => $label,
                'time_from'         => $bounds['from'],
                'time_to'           => $bounds['to'],
                'filter_from_now'   => true,
                'now_time'          => $nowTime,
                'rest_of_day_today' => $preset === 'rest_of_day',
            ];
        }

        $dateText = trim((string) ($slots['date_text'] ?? ''));
        if ($dateText === '') {
            $dateText = 'hom nay';
        }

        $single = $this->normalizeDate($dateText) ?? $today;
        $label  = $this->browseWindowLabel($dateText, $preset, $single);

        $filterFromNow = ($single === $today);
        $timeFrom      = $bounds['from'];
        $timeTo        = $bounds['to'];

        if ($preset === 'rest_of_day' && $single === $today) {
            $timeFrom = max($nowTime, $timeFrom ?? '00:00:00');
            $timeTo   = $bounds['to'] ?? '23:59:59';
        }

        return [
            'start_date'        => $single,
            'end_date'          => $single,
            'label'             => $label,
            'time_from'         => $timeFrom,
            'time_to'           => $timeTo,
            'filter_from_now'   => $filterFromNow,
            'now_time'          => $nowTime,
            'rest_of_day_today' => $preset === 'rest_of_day',
        ];
    }

    /**
     * @return array{from: ?string, to: ?string}
     */
    private function timePresetBounds(string $preset): array
    {
        return match ($preset) {
            'morning'      => ['from' => '06:00:00', 'to' => '11:59:59'],
            'noon'         => ['from' => '11:00:00', 'to' => '13:59:59'],
            'afternoon'    => ['from' => '12:00:00', 'to' => '23:59:59'],
            'evening'      => ['from' => '18:00:00', 'to' => '23:59:59'],
            'rest_of_day'  => ['from' => null, 'to' => '23:59:59'],
            default        => ['from' => null, 'to' => null],
        };
    }

    private function browseWindowLabel(string $dateText, string $preset, string $isoDate): string
    {
        $dmy = date('d/m/Y', strtotime($isoDate));
        $plain = $this->normalizeVi($dateText);

        $dayPart = match ($plain) {
            'hom nay', 'today'     => 'Hôm nay',
            'ngay mai', 'tomorrow' => 'Ngày mai',
            'ngay kia'             => 'Ngày kia',
            default                => $dmy,
        };

        $timePart = match ($preset) {
            'morning'     => 'sáng',
            'noon'        => 'trưa',
            'afternoon'   => 'chiều',
            'evening'     => 'tối',
            'rest_of_day' => 'từ bây giờ',
            default       => '',
        };

        if ($timePart !== '') {
            return $dayPart . ' (' . $timePart . ') — ' . $dmy;
        }

        return $dayPart . ' (' . $dmy . ')';
    }

    /**
     * @param array{start_date: string, end_date: string, label: string, time_from: ?string, time_to: ?string, filter_from_now: bool, now_time: string, rest_of_day_today: bool} $window
     *
     * @return list<array<string, mixed>>
     */
    private function queryDistinctMoviesForBrowse(array $window, string $genre, string $cinema): array
    {
        $genre = trim($genre);
        $sql   = 'SELECT DISTINCT p.id, p.tieu_de AS title, l.name AS genre,
                    p.thoi_luong_phim AS duration, p.date_phat_hanh AS release_date, p.img AS thumbnail
             FROM lichchieu lc
             INNER JOIN khung_gio_chieu kgc ON kgc.id_lich_chieu = lc.id
             INNER JOIN phim p ON p.id = lc.id_phim
             INNER JOIN loaiphim l ON l.id = p.id_loai
             INNER JOIN rapchieu r ON r.id = lc.id_rap
             WHERE DATE(lc.ngay_chieu) BETWEEN :start AND :end';

        $params = [
            'start' => $window['start_date'],
            'end'   => $window['end_date'],
        ];

        $sql .= $this->browseTimeSqlFragment($window, $params);
        $sql .= $this->browseGenreCinemaSql($genre, $cinema, $params);

        $needsPhpGenreFilter = $genre !== '' && ! isset($params['genre_id']);
        $sql                .= ' ORDER BY p.tieu_de ASC LIMIT ' . ($needsPhpGenreFilter ? 120 : 24);

        $stmt = $this->pdo()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        $rows = is_array($rows) ? $rows : [];

        if ($needsPhpGenreFilter) {
            $rows = $this->filterBrowseRowsByGenre($rows, $genre);
        }

        return array_slice($rows, 0, 24);
    }

    /**
     * @param array{start_date: string, end_date: string, label: string, time_from: ?string, time_to: ?string, filter_from_now: bool, now_time: string, rest_of_day_today: bool} $window
     *
     * @return list<array<string, mixed>>
     */
    private function queryShowtimeLinesForBrowse(array $window, string $genre, string $cinema, int $limit): array
    {
        $lim = max(1, min(30, $limit));

        $sql = 'SELECT kgc.id, DATE(lc.ngay_chieu) AS show_date, kgc.thoi_gian_chieu AS show_time,
                    r.name AS cinema_name, p.tieu_de AS movie_title, p.id AS movie_id, lc.id AS schedule_id
             FROM khung_gio_chieu kgc
             INNER JOIN lichchieu lc ON lc.id = kgc.id_lich_chieu
             INNER JOIN rapchieu r ON r.id = lc.id_rap
             INNER JOIN phim p ON p.id = lc.id_phim
             INNER JOIN loaiphim l ON l.id = p.id_loai
             WHERE DATE(lc.ngay_chieu) BETWEEN :start AND :end';

        $params = [
            'start' => $window['start_date'],
            'end'   => $window['end_date'],
        ];

        $genre = trim($genre);
        $sql  .= $this->browseTimeSqlFragment($window, $params);
        $sql  .= $this->browseGenreCinemaSql($genre, $cinema, $params);

        $needsPhpGenreFilter = $genre !== '' && ! isset($params['genre_id']);
        $fetchLim            = $needsPhpGenreFilter ? min(120, $lim * 8) : $lim;
        $sql                .= ' ORDER BY DATE(lc.ngay_chieu) ASC, kgc.thoi_gian_chieu ASC LIMIT ' . $fetchLim;

        $stmt = $this->pdo()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        $rows = is_array($rows) ? $rows : [];

        if ($needsPhpGenreFilter) {
            $rows = $this->filterBrowseRowsByGenre($rows, $genre);
        }

        return array_slice($rows, 0, $lim);
    }

    /**
     * @param array{start_date: string, end_date: string, time_from: ?string, time_to: ?string, filter_from_now: bool, now_time: string, rest_of_day_today: bool} $window
     * @param array<string, mixed> $params
     */
    private function browseTimeSqlFragment(array $window, array &$params): string
    {
        $sql      = '';
        $today    = date('Y-m-d');
        $timeFrom = $window['time_from'];
        $timeTo   = $window['time_to'];

        if ($timeFrom !== null) {
            $sql .= ' AND TIME(kgc.thoi_gian_chieu) >= :t_from';
            $params['t_from'] = $timeFrom;
        }
        if ($timeTo !== null) {
            $sql .= ' AND TIME(kgc.thoi_gian_chieu) <= :t_to';
            $params['t_to'] = $timeTo;
        }

        if ($window['filter_from_now']) {
            $sql .= ' AND (
                DATE(lc.ngay_chieu) > :today_after
                OR (DATE(lc.ngay_chieu) = :today_eq AND TIME(kgc.thoi_gian_chieu) >= :now_cut)
            )';
            $params['today_after'] = $today;
            $params['today_eq']    = $today;
            $params['now_cut']     = $window['now_time'];
        }

        return $sql;
    }

    /**
     * Map slot thể loại (không dấu, vd. "hanh dong") → id_loaiphim (DB: "Hành Động").
     */
    private function resolveLoaiPhimIdForGenre(string $genre): ?int
    {
        $needle = $this->normalizeVi(trim($genre));
        if ($needle === '') {
            return null;
        }

        foreach (DB::select('SELECT id, name FROM loaiphim') as $row) {
            $norm = $this->normalizeVi((string) $row->name);
            if ($norm === $needle || str_contains($norm, $needle) || str_contains($needle, $norm)) {
                return (int) $row->id;
            }
        }

        return null;
    }

    /**
     * Lọc sau truy vấn khi không map được id_loaiphim (so khớp tên đã bỏ dấu).
     *
     * @param list<array<string, mixed>> $rows
     *
     * @return list<array<string, mixed>>
     */
    private function filterBrowseRowsByGenre(array $rows, string $genre): array
    {
        $needle = $this->normalizeVi(trim($genre));
        if ($needle === '') {
            return $rows;
        }

        return array_values(array_filter($rows, function (array $r) use ($needle): bool {
            $g = $this->normalizeVi((string) ($r['genre'] ?? ''));

            return $g !== '' && (str_contains($g, $needle) || str_contains($needle, $g));
        }));
    }

    /**
     * @param array<string, mixed> $params
     */
    private function browseGenreCinemaSql(string $genre, string $cinema, array &$params): string
    {
        $sql = '';
        if ($genre !== '') {
            $genreId = $this->resolveLoaiPhimIdForGenre($genre);
            if ($genreId !== null) {
                $sql .= ' AND p.id_loai = :genre_id';
                $params['genre_id'] = $genreId;
            }
            // Không dùng LOWER(l.name) LIKE '%hanh dong%' — không khớp "Hành Động" trong DB.
        }
        if ($cinema !== '') {
            $sql .= ' AND LOWER(r.name) LIKE :cinema_like';
            $params['cinema_like'] = '%' . mb_strtolower($cinema, 'UTF-8') . '%';
        }

        return $sql;
    }

    private function browseEmptyHint(string $timePreset): string
    {
        return match ($timePreset) {
            'afternoon' => 'Lọc buổi chiều: từ khoảng 12h đến hết ngày.',
            'evening'   => 'Lọc buổi tối: từ khoảng 18h trở đi.',
            'morning'   => 'Lọc buổi sáng: khoảng 6h–12h.',
            'noon'      => 'Lọc buổi trưa: khoảng 11h–14h.',
            default     => '',
        };
    }

    private function formatShowTime(string $raw): string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return '';
        }
        $ts = strtotime($raw);

        return $ts !== false ? date('H:i', $ts) : $raw;
    }

    // ─── Entity extractors ────────────────────────────────────────────────────

    private function stripShowtimeQuestionTail(string $title): string
    {
        $t = trim($title);
        if ($t === '') {
            return $t;
        }
        $patterns = [
            '/\s+(chiếu|chieu)\s+khi\s+n(ao|ào).*$/iu',
            '/\s+khi\s+n(ao|ào)\s+(chiếu|chieu).*$/iu',
            '/\s+(bao\s+)?gi[oơ]\s+(chiếu|chieu|co).*/iu',
            '/\s+l[uú]c\s+n(ao|ào).*/iu',
            '/\s+chieu\s+khi\s+n(ao|ào).*$/iu',
        ];
        foreach ($patterns as $p) {
            $next = preg_replace($p, '', $t);
            if (is_string($next)) {
                $t = trim($next);
            }
        }

        return $t;
    }

    /**
     * @param array<string, mixed> $slots
     * @param array<string, mixed> $memory
     *
     * @return array<string, mixed>|null
     */
    private function resolveMovieForAgeCheck(array $slots, array $memory): ?array
    {
        $keyword = trim((string) ($slots['movie_title'] ?? ''));
        if ($keyword !== '') {
            $found = $this->findMovieByKeywordFuzzy($keyword);
            if ($found !== null) {
                return $found;
            }
        }

        $ctx = $memory['conversation_state'] ?? [];
        $id  = (int) ($ctx['last_movie_id'] ?? 0);
        if ($id > 0) {
            $row = $this->fetchMovieRowById($id);
            if ($row !== null) {
                return $row;
            }
        }

        $lastTitle = trim((string) ($ctx['last_movie_title'] ?? ''));
        if ($lastTitle !== '') {
            return $this->findMovieByKeywordFuzzy($lastTitle);
        }

        return null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findMovieByKeywordFuzzy(string $keyword): ?array
    {
        $keyword = trim($keyword);
        if ($keyword === '') {
            return null;
        }

        $rows = $this->queryMovieSearch($keyword, '', false);
        if ($rows !== []) {
            return $rows[0];
        }

        $normKw = $this->normalizeVi($keyword);
        foreach (preg_split('/\s+/u', $normKw) ?: [] as $word) {
            $word = trim((string) $word);
            if (mb_strlen($word, 'UTF-8') < 3) {
                continue;
            }
            $partials = $this->queryMovieSearch($word, '', false);
            foreach ($partials as $candidate) {
                $titleNorm = $this->normalizeVi((string) ($candidate['title'] ?? ''));
                if (str_contains($titleNorm, $word)) {
                    return $candidate;
                }
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function fetchMovieRowById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $stmt = $this->pdo()->prepare(
            'SELECT p.id, p.tieu_de AS title, l.name AS genre, p.thoi_luong_phim AS duration,
                    p.date_phat_hanh AS release_date, p.mo_ta AS description, p.gia_han_tuoi AS age_rating,
                    p.img AS thumbnail, p.dienvien AS actors, p.daodien AS director, p.quoc_gia AS country
             FROM phim p
             INNER JOIN loaiphim l ON l.id = p.id_loai
             WHERE p.id = ?
             LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        return is_array($row) ? $row : null;
    }

    private function extractMovieFromAgeQuestion(string $message): string
    {
        $plain = $this->normalizeVi($message);
        $patterns = [
            '/\bcoi phim\s+(.+?)(?:\s+duoc|\s+khong|\?|$)/u',
            '/\bxem phim\s+(.+?)(?:\s+duoc|\s+khong|\?|$)/u',
            '/\bphim\s+(.+?)\s+(?:coi|xem)\s*(?:duoc|duoc khong)/u',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $plain, $m) && isset($m[1])) {
                $title = $this->stripShowtimeQuestionTail(trim((string) $m[1]));
                $title = preg_replace('/\s+duoc\s+khong\s*$/u', '', $title) ?? $title;
                if ($title !== '' && ! str_contains($this->normalizeVi($title), 'tuoi')) {
                    return $title;
                }
            }
        }

        return '';
    }

    private function extractMovieTitle(string $message): string
    {
        $plain = $this->normalizeVi($message);

        if ($this->isAgeEligibilityQuery($plain)) {
            $fromAge = $this->extractMovieFromAgeQuestion($message);
            if ($fromAge !== '') {
                return $fromAge;
            }

            return '';
        }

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

        if (preg_match('/^phim\s+(hom nay|ngay mai|ngay kia|hay|gi|nao|j|hot|dang chieu)\b/u', $plain)) {
            return '';
        }
        if (preg_match('/^phim\s+nao\b/u', $plain)) {
            return '';
        }

        $patterns = [
            '/(?:tim\s+phim|tìm\s+phim|movie)\s*[:\-]?\s*(.+)$/iu',
            '/(?:xem\s+phim|xem)\s*[:\-]?\s*(.+)$/iu',
            '/^phim\s+(.+)$/iu',
        ];

        foreach ($patterns as $p) {
            if (preg_match($p, trim($message), $m) && isset($m[1]) && trim((string) $m[1]) !== '') {
                return $this->stripShowtimeQuestionTail(trim((string) $m[1]));
            }
        }

        return '';
    }

    private function extractDateText(string $messageLower): string
    {
        $plain = $this->normalizeVi($messageLower);

        $ordered = [
            'chieu nay', 'toi nay', 'dem nay', 'sang nay', 'trua nay',
            'cuoi tuan nay', 'cuoi tuan', 'tuan nay',
            'ngay kia', 'ngay mo', 'hom nay', 'ngay mai', 'today', 'tomorrow',
        ];
        foreach ($ordered as $k) {
            if (str_contains($plain, $k)) {
                if (in_array($k, ['chieu nay', 'toi nay', 'dem nay', 'sang nay', 'trua nay'], true)) {
                    return 'hom nay';
                }
                if ($k === 'cuoi tuan nay' || $k === 'cuoi tuan') {
                    return $k;
                }
                if ($k === 'tuan nay') {
                    return $k;
                }
                if ($k === 'ngay kia' || $k === 'ngay mo') {
                    return 'ngay kia';
                }

                return $k;
            }
        }
        if (preg_match('/\b\d{4}-\d{2}-\d{2}\b/', $messageLower, $m)) {
            return $m[0];
        }

        return '';
    }

    private function normalizeDate(string $dateText): ?string
    {
        $dateText = trim($dateText);
        if ($dateText === '') {
            return null;
        }

        $plain = $this->normalizeVi($dateText);
        if ($plain === 'hom nay' || $plain === 'today') {
            return date('Y-m-d');
        }
        if ($plain === 'ngay mai' || $plain === 'tomorrow') {
            return date('Y-m-d', strtotime('+1 day'));
        }
        if ($plain === 'ngay kia' || $plain === 'ngay mo') {
            return date('Y-m-d', strtotime('+2 day'));
        }
        if ($plain === 'cuoi tuan' || $plain === 'cuoi tuan nay' || $plain === 'tuan nay') {
            return date('Y-m-d');
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateText) === 1) {
            $parsed = strtotime($dateText);
            return $parsed !== false ? date('Y-m-d', $parsed) : null;
        }

        if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $dateText, $m) === 1) {
            $candidate = sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]);
            $parsed = strtotime($candidate);
            return $parsed !== false ? date('Y-m-d', $parsed) : null;
        }

        $parsed = strtotime($dateText);
        if ($parsed === false) {
            return null;
        }

        return date('Y-m-d', $parsed);
    }

    private function extractTimeText(string $messageLower): string
    {
        if (preg_match('/\b(\d{1,2}:\d{2})\b/', $messageLower, $m)) {
            return $m[1];
        }
        foreach (['toi nay', 'sang nay', 'trua nay', 'chieu nay', 'sang', 'trua', 'chieu', 'toi'] as $k) {
            if (str_contains($messageLower, $k)) {
                return $k;
            }
        }

        return '';
    }

    private function extractGenre(string $messageLower): string
    {
        $plain  = $this->normalizeVi($messageLower);
        $genres = [
            'hanh dong' => ['hanh dong', 'action'],
            'ngon tinh' => ['ngon tinh', 'romance', 'tinh cam'],
            'kinh di'   => ['kinh di', 'horror'],
            'hai'       => ['hai', 'comedy'],
            'co trang'  => ['co trang'],
            'hoat hinh' => ['hoat hinh', 'animation'],
            'ca nhac'   => ['ca nhac', 'music'],
            'vien tuong' => ['vien tuong', 'sci fi', 'scifi'],
        ];

        foreach ($genres as $canonical => $aliases) {
            foreach ($aliases as $a) {
                if (str_contains($plain, $a)) {
                    return $canonical;
                }
            }
        }

        if (preg_match('/the loai\s*(phim)?\s*([a-z\s]+)/', $plain, $m)) {
            return trim((string) ($m[2] ?? ''));
        }

        return '';
    }

    private function extractCinema(string $message): string
    {
        $plain  = $this->normalizeVi($message);
        $chains = ['cgv', 'lotte', 'galaxy', 'bhd'];

        foreach ($chains as $chain) {
            if (str_contains($plain, $chain)) {
                return strtoupper($chain);
            }
        }

        if (preg_match('/(?:rap|rap phim|cinema)\s+([a-z0-9\s\-\.\&]{2,60})/iu', $plain, $m)) {
            $candidate = trim((string) ($m[1] ?? ''));
            if ($candidate !== '' && ! $this->isPlaceholderCinemaName($candidate)) {
                return $candidate;
            }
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
            'viet nam'  => ['viet nam', 'vietnam', 'vn'],
            'my'        => ['my', 'nuoc my', 'usa', 'us', 'hoa ky', 'america'],
            'han quoc'  => ['han quoc', 'han', 'korea', 'kr'],
            'nhat ban'  => ['nhat ban', 'nhat', 'japan', 'jp'],
            'trung quoc' => ['trung quoc', 'trung', 'china', 'cn'],
            'thai lan'  => ['thai lan', 'thai', 'thailand', 'th'],
            'an do'     => ['an do', 'india', 'in'],
            'phap'      => ['phap', 'france', 'fr'],
            'anh'       => ['anh', 'uk', 'united kingdom', 'gb'],
            'uc'        => ['uc', 'australia', 'au'],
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
        $bare = $this->extractViewerAgeReply($messageLower);

        return $bare > 0 ? $bare : 0;
    }

    private function extractViewerAgeReply(string $message): int
    {
        $trim  = trim($message);
        $lower = mb_strtolower($trim, 'UTF-8');

        if (preg_match('/^\s*(\d{1,2})\s*$/u', $trim, $m)) {
            return (int) $m[1];
        }
        if (preg_match('/^\s*(\d{1,2})\s*\+?\s*tuoi\s*$/u', $lower, $m)) {
            return (int) $m[1];
        }
        if (preg_match('/^\s*tuoi\s*(\d{1,2})\s*$/u', $lower, $m)) {
            return (int) $m[1];
        }
        if (preg_match('/\b(\d{1,2})\s*\+?\s*tuoi\b/u', $lower, $m)) {
            return (int) $m[1];
        }

        return 0;
    }

    private function isBareAgeReply(string $mn): bool
    {
        return (bool) preg_match('/^\s*\d{1,2}(?:\s*tuoi)?\s*$/u', $mn);
    }

    private function rewriteKeyword(string $keyword): string
    {
        return mb_strtoupper(preg_replace('/\s+/', ' ', trim($keyword)) ?? $keyword, 'UTF-8');
    }

    private function normalizeVi(string $text): string
    {
        $s   = mb_strtolower(trim($text), 'UTF-8');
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

    private function log(string $event, array $context): void
    {
        if (! config('chatbot.logging_enabled', true)) {
            return;
        }

        $channel = (string) config('chatbot.log_channel', 'single');
        try {
            Log::channel($channel)->info($event, $context);
        } catch (\Throwable) {
            try {
                Log::channel('single')->info($event, $context);
            } catch (\Throwable) {
                // Bỏ qua nếu không ghi được log — không làm hỏng phản hồi chatbot.
            }
        }
    }
}
