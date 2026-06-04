<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\CrudService;
use App\Services\SiteService;
use App\Services\TemplateRenderer;
use Core\Auth;

final class SiteController
{
    private SiteService $service;
    private CrudService $crudService;
    private TemplateRenderer $renderer;

    public function __construct()
    {
        $this->service = new SiteService();
        $this->crudService = new CrudService();
        $this->renderer = new TemplateRenderer();
    }

    public function home(): void
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        $movies = $this->service->searchMovies($q);
        $user = Auth::user();

        $dynamicMovies = '';
        $sampleImages = [
            'movie-time1.jpg', 'movie-time2.jpg', 'movie-time3.jpg', 'movie-time4.jpg',
            'movie-time5.jpg', 'movie-time6.jpg', 'movie-time7.jpg', 'movie-time8.jpg',
            'movie-time9.jpg', 'movie-time10.jpg', 'movie-time11.jpg', 'movie-time12.jpg',
        ];
        foreach ($movies as $idx => $movie) {
            $tone = ($idx % 2 === 0) ? 'dark' : 'light';
            $side = ($idx % 4 < 2) ? 'left' : 'right';
            $img = $sampleImages[$idx % count($sampleImages)];
            $rating = number_format(4 + (($idx % 10) / 10), 1);

            $dynamicMovies .= '<div class="movie movie--test movie--test--' . $tone . ' movie--test--' . $side . '">'
                . '<div class="movie__images">'
                . '<a href="' . htmlspecialchars(url('/movie/' . (int) $movie['id']), ENT_QUOTES, 'UTF-8') . '" class="movie-beta__link">'
                . '<img alt="" src="' . htmlspecialchars(url('/resources/views/site/images/movie/' . $img), ENT_QUOTES, 'UTF-8') . '">'
                . '</a></div>'
                . '<div class="movie__info">'
                . '<a href="' . htmlspecialchars(url('/movie/' . (int) $movie['id']), ENT_QUOTES, 'UTF-8') . '" class="movie__title">'
                . htmlspecialchars((string) $movie['name'], ENT_QUOTES, 'UTF-8')
                . '</a>'
                . '<p class="movie__time">' . (int) ($movie['duration'] ?? 0) . ' min</p>'
                . '<p class="movie__option"><a href="#">' . htmlspecialchars((string) ($movie['genre_name'] ?? ''), ENT_QUOTES, 'UTF-8') . '</a> | <a href="#">' . htmlspecialchars((string) ($movie['country'] ?? ''), ENT_QUOTES, 'UTF-8') . '</a></p>'
                . '<div class="movie__rate"><div class="score"></div><span class="movie__rating">' . $rating . '</span></div>'
                . '<a href="' . htmlspecialchars(url('/booking/step-1?movie_id=' . (int) $movie['id']), ENT_QUOTES, 'UTF-8') . '" class="btn btn-md btn--warning">book a ticket</a>'
                . '</div></div>';
        }

        $searchForm = '<form id=\'search-form\' method=\'get\' class="search" action="' . htmlspecialchars(url('/'), ENT_QUOTES, 'UTF-8') . '">'
            . '<input type="text" class="search__field" placeholder="Search" name="q" value="' . htmlspecialchars($q, ENT_QUOTES, 'UTF-8') . '">'
            . '<select name="sorting_item" id="search-sort" class="search__sort" tabindex="0">'
            . '<option value="1" selected=\'selected\'>By title</option></select>'
            . '<button type=\'submit\' class="btn btn-md btn--danger search__button">search a movie</button>'
            . '</form>';

        $html = $this->renderer->render('index.html', [
            "<form id='search-form' method='get' class=\"search\">" => $searchForm,
            '<a href="#" class="btn btn-md btn--danger location">find <span class="hidden-exrtasm">your city</span></a>' => '<button type="submit" class="btn btn-md btn--danger location">find <span class="hidden-exrtasm">your city</span></button>',
        ]);
        $html = $this->renderer->replaceBetween(
            $html,
            '<div class="movie movie--test movie--test--dark movie--test--left">',
            '<div class="row">',
            $dynamicMovies
        );
        echo $this->finalizeSiteHtml($html, url('/?open_login=1'), $this->openLoginRequested(), $this->openRegisterRequested());
    }

    public function movieDetail(array $params): void
    {
        $movieId = (int) ($params['id'] ?? 0);
        $movie = $this->service->findMovie($movieId);
        if (!$movie) {
            http_response_code(404);
            echo 'Movie not found';
            return;
        }

        $showtimes = $this->service->showtimesByMovie($movieId);
        $hasShowtimes = $showtimes !== [];
        $allCities = [];
        $allDates = [];
        $cityList = [];
        $dateList = [];
        $selectedCity = '';
        $selectedDate = '';
        $filteredShowtimes = [];
        if ($hasShowtimes) {
            foreach ($showtimes as $st) {
                $city = (string) ($st['cinema_city'] ?? '');
                $date = (string) ($st['show_date'] ?? '');
                if ($city !== '') {
                    $allCities[$city] = true;
                }
                if ($date !== '') {
                    $allDates[$date] = true;
                }
            }
            $cityList = array_keys($allCities);
            sort($cityList, SORT_NATURAL | SORT_FLAG_CASE);
            $dateList = array_keys($allDates);
            sort($dateList);

            $selectedCity = trim((string) ($_GET['city'] ?? ''));
            if ($selectedCity === '' || !isset($allCities[$selectedCity])) {
                $selectedCity = $cityList[0] ?? '';
            }
            $selectedDate = trim((string) ($_GET['date'] ?? ''));
            if ($selectedDate === '' || !isset($allDates[$selectedDate])) {
                $selectedDate = $dateList[0] ?? '';
            }

            $filteredShowtimes = array_values(array_filter(
                $showtimes,
                static fn(array $st): bool =>
                    (string) ($st['cinema_city'] ?? '') === $selectedCity
                    && (string) ($st['show_date'] ?? '') === $selectedDate
            ));
            if ($filteredShowtimes === []) {
                $filteredShowtimes = $showtimes;
                $selectedCity = (string) ($showtimes[0]['cinema_city'] ?? '');
                $selectedDate = (string) ($showtimes[0]['show_date'] ?? '');
            }
        }
        $html = $this->renderer->render('movie-page-full.html');
        $html = str_replace(
            '<h2 class="page-heading">The Hobbit: An Unexpected Journey</h2>',
            '<h2 class="page-heading">' . htmlspecialchars((string) $movie['name'], ENT_QUOTES, 'UTF-8') . '</h2>',
            $html
        );
        $html = str_replace(
            '<p class="movie__time">169 min</p>',
            '<p class="movie__time">' . (int) ($movie['duration'] ?? 0) . ' min</p>',
            $html
        );
        $html = str_replace(
            '<p class="movie__option"><strong>Director: </strong><a href="#">Peter Jackson</a></p>',
            '<p class="movie__option"><strong>Director: </strong>' . htmlspecialchars((string) ($movie['director'] ?? ''), ENT_QUOTES, 'UTF-8') . '</p>',
            $html
        );
        $bookBtnHtml = $hasShowtimes
            ? '<a href="' . htmlspecialchars(url('/booking/step-1?movie_id=' . (int) $movie['id']), ENT_QUOTES, 'UTF-8') . '" class="btn btn-md btn--warning">book a ticket for this movie</a>'
            : '<span class="btn btn-md btn--warning" style="opacity:.5;cursor:default;">Chưa có suất chiếu</span>';
        $html = str_replace(
            '<a href="#" class="btn btn-md btn--warning">book a ticket for this movie</a>',
            $bookBtnHtml,
            $html
        );

        $cityOptions = '';
        foreach ($cityList as $city) {
            $selected = $city === $selectedCity ? ' selected=\'selected\'' : '';
            $cityOptions .= '<option value="' . htmlspecialchars($city, ENT_QUOTES, 'UTF-8') . '"' . $selected . '>'
                . htmlspecialchars($city, ENT_QUOTES, 'UTF-8') . '</option>';
        }
        $cityForm = $hasShowtimes
            ? '<form id="select" class="select" method="get" action="' . htmlspecialchars(url('/movie/' . $movieId), ENT_QUOTES, 'UTF-8') . '">'
                . '<input type="hidden" name="date" value="' . htmlspecialchars($selectedDate, ENT_QUOTES, 'UTF-8') . '">'
                . '<select name="city" id="select-sort" class="select__sort" tabindex="0" onchange="this.form.submit()">'
                . $cityOptions
                . '</select></form>'
            : '<form id="select" class="select" method="get" action="#">'
                . '<select id="select-sort" class="select__sort" tabindex="0" disabled>'
                . '<option selected="selected">Chua co suat chieu</option>'
                . '</select></form>';
        $html = str_replace(
            '<form id=\'select\' class="select" method=\'get\'>'
            . PHP_EOL . '                          <select name="select_item" id="select-sort" class="select__sort" tabindex="0">'
            . PHP_EOL . '                            <option value="1" selected=\'selected\'>London</option>'
            . PHP_EOL . '                            <option value="2">New York</option>'
            . PHP_EOL . '                            <option value="3">Paris</option>'
            . PHP_EOL . '                            <option value="4">Berlin</option>'
            . PHP_EOL . '                            <option value="5">Moscow</option>'
            . PHP_EOL . '                            <option value="3">Minsk</option>'
            . PHP_EOL . '                            <option value="4">Warsawa</option>'
            . PHP_EOL . '                            <option value="5">Kiev</option>'
            . PHP_EOL . '                        </select>'
            . PHP_EOL . '                    </form>',
            $cityForm,
            $html
        );
        $html = str_replace(
            "<input type=\"text\" id=\"datepicker\" value='03/10/2014' class=\"datepicker__input\">",
            '<input type="text" id="datepicker" value="' . htmlspecialchars($hasShowtimes ? date('d/m/Y', strtotime($selectedDate)) : 'Chua co suat chieu', ENT_QUOTES, 'UTF-8') . '" class="datepicker__input" readonly>',
            $html
        );

        $byCinema = [];
        foreach ($filteredShowtimes as $st) {
            $key = (string) ($st['cinema_name'] ?? '');
            $byCinema[$key][] = $st;
        }

        if (!$hasShowtimes) {
            $timeRows = '<div class="time-select"><div class="time-select__group group--first">'
                . '<div class="col-sm-12"><p class="time-select__place">Phim nay da co trong CSDL nhung chua co suat chieu. Vui long quay lai sau.</p></div>'
                . '</div></div>';
        } else {
            $timeRows = '<div class="time-select">';
            $groupIdx = 0;
            foreach ($byCinema as $cinemaName => $rows) {
                $groupClass = $groupIdx === 0 ? ' group--first' : '';
                $timeRows .= '<div class="time-select__group' . $groupClass . '"><div class="col-sm-4"><p class="time-select__place">'
                    . htmlspecialchars($cinemaName, ENT_QUOTES, 'UTF-8')
                    . '</p></div><ul class="col-sm-8 items-wrap">';
                foreach ($rows as $i => $st) {
                    $bookUrl = url('/booking/step-2?showtime_id=' . (int) $st['id']);
                    $tm = substr((string) ($st['show_time'] ?? ''), 0, 5);
                    $active = ($groupIdx === 0 && $i === 0) ? ' active' : '';
                    $timeRows .= '<li><a href="' . htmlspecialchars($bookUrl, ENT_QUOTES, 'UTF-8') . '" class="time-select__item' . $active . '" data-time="'
                        . htmlspecialchars($tm, ENT_QUOTES, 'UTF-8') . '" '
                        . 'style="display:inline-block;color:inherit;text-decoration:none;" '
                        . 'onclick="event.stopPropagation();">'
                        . htmlspecialchars($tm, ENT_QUOTES, 'UTF-8')
                        . '</a></li>';
                }
                $timeRows .= '</ul></div>';
                $groupIdx++;
            }
            $timeRows .= '</div>';
        }
        $html = $this->renderer->replaceBetween($html, '<div class="time-select">', '<!-- hiden maps with multiple locator-->', $timeRows);

        echo $this->finalizeSiteHtml($html, url('/movie/' . $movieId . '?open_login=1'), $this->openLoginRequested(), $this->openRegisterRequested());
    }

    public function bookingStep1(): void
    {
        $movieId = (int) ($_GET['movie_id'] ?? 0);
        $movie = $this->service->findMovie($movieId);
        if (!$movie) {
            header('Location: ' . url('/'));
            return;
        }

        $showtimes = $this->service->showtimesByMovie($movieId);
        if ($showtimes === []) {
            header('Location: ' . url('/movie/' . (int) $movie['id']));
            return;
        }

        $allCities = [];
        $allDates = [];
        foreach ($showtimes as $st) {
            $city = (string) ($st['cinema_city'] ?? '');
            $date = (string) ($st['show_date'] ?? '');
            if ($city !== '') {
                $allCities[$city] = true;
            }
            if ($date !== '') {
                $allDates[$date] = true;
            }
        }
        $cityList = array_keys($allCities);
        sort($cityList, SORT_NATURAL | SORT_FLAG_CASE);
        $dateList = array_keys($allDates);
        sort($dateList);

        $selectedCity = trim((string) ($_GET['city'] ?? ''));
        if ($selectedCity === '' || !isset($allCities[$selectedCity])) {
            $selectedCity = $cityList[0] ?? '';
        }
        $selectedDate = trim((string) ($_GET['date'] ?? ''));
        if ($selectedDate === '' || !isset($allDates[$selectedDate])) {
            $selectedDate = $dateList[0] ?? '';
        }

        $filteredShowtimes = array_values(array_filter(
            $showtimes,
            static fn(array $st): bool =>
                (string) ($st['cinema_city'] ?? '') === $selectedCity
                && (string) ($st['show_date'] ?? '') === $selectedDate
        ));
        if ($filteredShowtimes === []) {
            $filteredShowtimes = $showtimes;
            $selectedCity = (string) ($showtimes[0]['cinema_city'] ?? '');
            $selectedDate = (string) ($showtimes[0]['show_date'] ?? '');
        }
        $html = $this->renderer->render('book1.html');
        $html = str_replace(
            '<h2 class="page-heading heading--outcontainer">Choose a movie</h2>',
            '<h2 class="page-heading heading--outcontainer">Choose a movie: ' . htmlspecialchars((string) $movie['name'], ENT_QUOTES, 'UTF-8') . '</h2>',
            $html
        );

        $cityOptions = '';
        foreach ($cityList as $idx => $city) {
            $selected = $city === $selectedCity ? ' selected=\'selected\'' : '';
            $cityOptions .= '<option value="' . htmlspecialchars($city, ENT_QUOTES, 'UTF-8') . '"' . $selected . '>'
                . htmlspecialchars($city, ENT_QUOTES, 'UTF-8') . '</option>';
        }
        $selectedDateDisplay = date('d/m/Y', strtotime($selectedDate));
        $html = str_replace(
            '<form id=\'select\' class="select" method=\'get\'>'
            . PHP_EOL . '                          <select name="select_item" id="select-sort" class="select__sort" tabindex="0">'
            . PHP_EOL . '                            <option value="1" selected=\'selected\'>London</option>'
            . PHP_EOL . '                            <option value="2">New York</option>'
            . PHP_EOL . '                            <option value="3">Paris</option>'
            . PHP_EOL . '                            <option value="4">Berlin</option>'
            . PHP_EOL . '                            <option value="5">Moscow</option>'
            . PHP_EOL . '                            <option value="3">Minsk</option>'
            . PHP_EOL . '                            <option value="4">Warsawa</option>'
            . PHP_EOL . '                            <option value="5">Kiev</option>'
            . PHP_EOL . '                        </select>'
            . PHP_EOL . '                    </form>',
            '<form id="select" class="select" method="get" action="' . htmlspecialchars(url('/booking/step-1'), ENT_QUOTES, 'UTF-8') . '">'
            . '<input type="hidden" name="movie_id" value="' . (int) $movie['id'] . '">'
            . '<input type="hidden" name="date" value="' . htmlspecialchars($selectedDate, ENT_QUOTES, 'UTF-8') . '">'
            . '<select name="city" id="select-sort" class="select__sort" tabindex="0" onchange="this.form.submit()">'
            . $cityOptions
            . '</select></form>',
            $html
        );
        $html = str_replace(
            "<input type=\"text\" id=\"datepicker\" value='03/10/2014' class=\"datepicker__input\">",
            '<input type="text" id="datepicker" value="' . htmlspecialchars($selectedDateDisplay, ENT_QUOTES, 'UTF-8')
            . '" class="datepicker__input" readonly>',
            $html
        );

        $byCinema = [];
        foreach ($filteredShowtimes as $st) {
            $key = (string) ($st['cinema_name'] ?? '');
            $byCinema[$key][] = $st;
        }

        $defaultShowtimeId = (int) ($filteredShowtimes[0]['id'] ?? 0);
        $timeRows = '<div class="time-select time-select--wide">';
        $groupIdx = 0;
        foreach ($byCinema as $cinemaName => $rows) {
            $groupClass = $groupIdx === 0 ? ' group--first' : '';
            $timeRows .= '<div class="time-select__group' . $groupClass . '">'
                . '<div class="col-sm-3"><p class="time-select__place">' . htmlspecialchars($cinemaName, ENT_QUOTES, 'UTF-8') . '</p></div>'
                . '<ul class="col-sm-6 items-wrap">';
            foreach ($rows as $i => $st) {
                $stId = (int) ($st['id'] ?? 0);
                $active = ($groupIdx === 0 && $i === 0) ? ' active' : '';
                $tm = substr((string) ($st['show_time'] ?? ''), 0, 5);
                $timeRows .= '<li class="time-select__item' . $active . '" data-time="' . htmlspecialchars($tm, ENT_QUOTES, 'UTF-8') . '" '
                    . 'onclick="var f=document.getElementById(\'showtime-id-input\');if(f){f.value=\'' . $stId . '\';}">'
                    . htmlspecialchars($tm, ENT_QUOTES, 'UTF-8')
                    . '</li>';
            }
            $timeRows .= '</ul></div>';
            $groupIdx++;
        }
        $timeRows .= '</div>';
        $html = $this->renderer->replaceBetween($html, '<div class="time-select time-select--wide">', '<div class="choose-indector choose-indector--time">', $timeRows);
        $step2Url = htmlspecialchars(url('/booking/step-2'), ENT_QUOTES, 'UTF-8');
        $formOpen = '<form id="film-and-time" class="booking-form" method="post" action="' . $step2Url . '">'
            . '<input type="hidden" name="movie_id" value="' . (int) $movie['id'] . '">'
            . '<input type="hidden" id="showtime-id-input" name="showtime_id" value="' . $defaultShowtimeId . '">';
        $html = preg_replace(
            '#<form[^>]*id=[\'"]film-and-time[\'"][^>]*>#i',
            $formOpen,
            $html,
            1
        ) ?? $html;
        $html = preg_replace(
            '#<a[^>]*class=[\'"]booking-pagination__next[\'"][^>]*>#i',
            '<a href="#" class="booking-pagination__next" onclick="var f=document.getElementById(\'film-and-time\');if(f){if(f.requestSubmit){f.requestSubmit();}else{f.submit();}}return false;">',
            $html,
            1
        ) ?? $html;
        echo $this->finalizeSiteHtml(
            $html,
            url('/booking/step-1?movie_id=' . (int) $movie['id'] . '&open_login=1'),
            $this->openLoginRequested(),
            $this->openRegisterRequested()
        );
    }

    public function bookingStep2(): void
    {
        $showtimeId = (int) ($_POST['showtime_id'] ?? ($_GET['showtime_id'] ?? 0));
        if ($showtimeId <= 0) {
            header('Location: ' . url('/'));
            return;
        }

        $showtimeRow = $this->service->findShowtime($showtimeId);
        if (!$showtimeRow) {
            header('Location: ' . url('/'));
            return;
        }

        if (!Auth::check()) {
            $_SESSION['redirect_after_login'] = url('/booking/step-2?showtime_id=' . $showtimeId);
            $movieId = (int) ($showtimeRow['movie_id'] ?? 0);
            header('Location: ' . ($movieId > 0 ? url('/movie/' . $movieId . '?open_login=1') : url('/?open_login=1')));
            return;
        }

        $seats = $this->service->seatsByShowtime($showtimeId);
        $html = $this->renderer->render('book2.html');
        $seatInner = $this->buildSeatMapSitsHtml($seats);
        $html = $this->renderer->replaceBetween($html, '<div class="sits">', '<aside class="sits__checked">', $seatInner);

        $maxCol = 0;
        $minCol = PHP_INT_MAX;
        foreach ($seats as $seat) {
            if (preg_match('/(\d+)$/', (string) ($seat['seat_number'] ?? ''), $mc)) {
                $col = (int) $mc[1];
                if ($col > $maxCol) {
                    $maxCol = $col;
                }
                if ($col < $minCol) {
                    $minCol = $col;
                }
            }
        }
        if ($maxCol > 0) {
            $footerNums = '<footer class="sits__number">';
            for ($i = 1; $i <= $maxCol; $i++) {
                $footerNums .= '<span class="sits__indecator">' . $i . '</span>';
            }
            $footerNums .= '</footer>';
            $html = preg_replace('#<footer\s+class="sits__number">.*?</footer>#s', $footerNums, $html, 1) ?? $html;
        }
        $step3Url = htmlspecialchars(url('/booking/step-3'), ENT_QUOTES, 'UTF-8');
        $formReplacement = '<form id="film-and-time" class="booking-form" method="post" data-server-booking="1" action="'
            . $step3Url
            . '"><input type="hidden" name="showtime_id" value="' . (int) $showtimeId . '">';
        $html = preg_replace(
            '#<form[^>]*id=[\'"]film-and-time[\'"][^>]*>#i',
            $formReplacement,
            $html,
            1
        ) ?? $html;
        $html = str_replace(
            [
                '<a href="book3-buy.html" class="booking-pagination__next">',
                '<a href="' . $step3Url . '" class="booking-pagination__next">',
            ],
            '<a href="#" class="booking-pagination__next" onclick="var f=document.getElementById(\'film-and-time\');if(f){if(f.requestSubmit){f.requestSubmit();}else{f.submit();}}return false;">',
            $html
        );
        $movieId = (int) ($showtimeRow['movie_id'] ?? 0);
        echo $this->finalizeSiteHtml(
            $html,
            $movieId > 0 ? url('/movie/' . $movieId . '?open_login=1') : url('/?open_login=1'),
            $this->openLoginRequested(),
            $this->openRegisterRequested()
        );
    }

    public function bookingStep3(): void
    {
        $showtimeId = (int) ($_POST['showtime_id'] ?? ($_GET['showtime_id'] ?? 0));
        if (!Auth::check()) {
            if ($showtimeId > 0) {
                $_SESSION['redirect_after_login'] = url('/booking/step-2?showtime_id=' . $showtimeId);
                $st = $this->service->findShowtime($showtimeId);
                $mid = $st !== null ? (int) ($st['movie_id'] ?? 0) : 0;
                header('Location: ' . ($mid > 0 ? url('/movie/' . $mid . '?open_login=1') : url('/?open_login=1')));
            } else {
                header('Location: ' . url('/?open_login=1'));
            }
            return;
        }

        $seatIds = array_map('intval', $_POST['seat_ids'] ?? ($_GET['seat_ids'] ?? []));
        $showtime = $this->service->findShowtime($showtimeId);
        if (!$showtime || $seatIds === []) {
            header('Location: ' . url('/'));
            return;
        }

        $allSeats = $this->service->seatsByShowtime($showtimeId);
        $seatMap = [];
        foreach ($allSeats as $seat) {
            $seatMap[(int) $seat['id']] = $seat;
        }

        $selectedSeats = [];
        $total = 0;
        foreach ($seatIds as $id) {
            if (!isset($seatMap[$id])) {
                continue;
            }
            $selectedSeats[] = $seatMap[$id];
            $total += (int) $seatMap[$id]['price'];
        }

        if ($selectedSeats === []) {
            header('Location: ' . url('/'));
            return;
        }

        $html = $this->renderer->render('book3-buy.html');
        $bookResult = '<ul class="book-result">'
            . '<li class="book-result__item">Tickets: <span class="book-result__count booking-ticket">' . count($selectedSeats) . '</span></li>'
            . '<li class="book-result__item">One item price: <span class="book-result__count booking-price">VND</span></li>'
            . '<li class="book-result__item">Total: <span class="book-result__count booking-cost">' . $total . ' VND</span></li>'
            . '</ul>';
        $html = $this->renderer->replaceBetween($html, '<ul class="book-result">', '<h2 class="page-heading">Choose payment method</h2>', $bookResult);
        $payment = '<div class="payment">'
            . '<label class="payment__item"><input type="radio" name="payment_method" value="cash" checked> Cash</label>'
            . '<label class="payment__item"><input type="radio" name="payment_method" value="momo"> MoMo</label>'
            . '<label class="payment__item"><input type="radio" name="payment_method" value="banking"> Banking</label>'
            . '</div>';
        $html = $this->renderer->replaceBetween($html, '<div class="payment">', '<h2 class="page-heading">Contact information</h2>', $payment);

        $authUser = Auth::user() ?? [];
        $prefillEmail = htmlspecialchars((string) ($authUser['email'] ?? ''), ENT_QUOTES, 'UTF-8');
        $prefillPhone = htmlspecialchars((string) ($authUser['phone'] ?? ''), ENT_QUOTES, 'UTF-8');

        $confirmForm = '<form id="contact-info" method="post" action="' . htmlspecialchars(url('/booking/confirm'), ENT_QUOTES, 'UTF-8') . '" class="form contact-info">'
            . '<input type="hidden" name="showtime_id" value="' . (int) $showtimeId . '">';
        foreach ($selectedSeats as $seat) {
            $confirmForm .= '<input type="hidden" name="seat_ids[]" value="' . (int) $seat['id'] . '">';
        }
        $confirmForm .= '<input type="email" name="user-mail" placeholder="Your email" class="form__mail" value="' . $prefillEmail . '">'
            . '<input type="tel" name="user-tel" placeholder="Phone number" class="form__mail" value="' . $prefillPhone . '">'
            . '<button type="submit" class="btn btn-md btn--warning btn--wide">purchase</button>'
            . '</form>';
        $html = $this->renderer->replaceBetween($html, "<form id='contact-info' method='post' novalidate=\"\" class=\"form contact-info\">", '</form>', $confirmForm);
        $html = str_replace('<a href="book-final.html" class="btn btn-md btn--warning btn--wide">purchase</a>', '', $html);
        $mid = (int) ($showtime['movie_id'] ?? 0);
        echo $this->finalizeSiteHtml(
            $html,
            $mid > 0 ? url('/movie/' . $mid . '?open_login=1') : url('/?open_login=1'),
            $this->openLoginRequested(),
            $this->openRegisterRequested()
        );
    }

    public function confirmBooking(): void
    {
        if (!Auth::check()) {
            header('Location: ' . url('/?open_login=1'));
            return;
        }

        $showtimeId = (int) ($_POST['showtime_id'] ?? 0);
        $seatIds = array_map('intval', $_POST['seat_ids'] ?? []);
        $paymentMethod = trim((string) ($_POST['payment_method'] ?? 'cash'));
        $userId = (int) (Auth::user()['id'] ?? 0);

        $booking = $this->service->createBooking($userId, $showtimeId, $seatIds, $paymentMethod);
        if (!$booking) {
            http_response_code(400);
            echo 'Cannot create booking. Seats may be unavailable.';
            return;
        }
        $summary = $this->service->bookingSummary((int) $booking['id']);
        if (!$summary) {
            echo 'Dat ve thanh cong. Ma dat ve: ' . htmlspecialchars((string) $booking['code'], ENT_QUOTES, 'UTF-8');
            return;
        }

        $bookingData = $summary['booking'];
        $items = $summary['items'];
        $seatNumbers = [];
        foreach ($items as $it) {
            $seatNumbers[] = (string) ($it['seat_number'] ?? '');
        }
        $seatText = implode(', ', array_filter($seatNumbers));
        $ticketCode = (string) ($items[0]['ticket_code'] ?? $bookingData['booking_code']);
        $showDate = date('d/m/Y', strtotime((string) ($bookingData['show_date'] ?? 'now')));
        $showTime = substr((string) ($bookingData['show_time'] ?? '00:00:00'), 0, 5);
        $totalText = number_format((int) ($bookingData['total_amount'] ?? 0), 0, ',', '.')
            . ' ' . (string) ($bookingData['currency'] ?? 'VND');

        $html = $this->renderer->render('book-final.html');
        $html = str_replace(
            '<strong class="ticket__number">a126bym4</strong>',
            '<strong class="ticket__number">' . htmlspecialchars($ticketCode, ENT_QUOTES, 'UTF-8') . '</strong>',
            $html
        );
        $html = str_replace(
            '<span class="ticket__item ticket__date">25/10/2013</span>',
            '<span class="ticket__item ticket__date">' . htmlspecialchars($showDate, ENT_QUOTES, 'UTF-8') . '</span>',
            $html
        );
        $html = str_replace(
            '<span class="ticket__item ticket__time">17:45</span>',
            '<span class="ticket__item ticket__time">' . htmlspecialchars($showTime, ENT_QUOTES, 'UTF-8') . '</span>',
            $html
        );
        $html = str_replace(
            '<span class="ticket__item">Cinema: <span class="ticket__cinema">Cineworld</span></span>',
            '<span class="ticket__item">Cinema: <span class="ticket__cinema">'
            . htmlspecialchars((string) ($bookingData['cinema_name'] ?? ''), ENT_QUOTES, 'UTF-8')
            . '</span></span>',
            $html
        );
        $html = str_replace(
            '<span class="ticket__item">Hall: <span class="ticket__hall">Visconti</span></span>',
            '<span class="ticket__item">Hall: <span class="ticket__hall">'
            . htmlspecialchars((string) ($bookingData['room_name'] ?? ''), ENT_QUOTES, 'UTF-8')
            . '</span></span>',
            $html
        );
        $html = str_replace(
            '<span class="ticket__item ticket__price">price: <strong class="ticket__cost">$60</strong></span>',
            '<span class="ticket__item ticket__price">price: <strong class="ticket__cost">'
            . htmlspecialchars($totalText, ENT_QUOTES, 'UTF-8')
            . '</strong></span>',
            $html
        );
        $html = str_replace(
            '<strong class="ticket__movie">The Fifth Estate (2013)</strong>',
            '<strong class="ticket__movie">'
            . htmlspecialchars((string) ($bookingData['movie_name'] ?? ''), ENT_QUOTES, 'UTF-8')
            . '</strong>',
            $html
        );
        $html = str_replace(
            '<span class="ticket__item ticket__item--primery">Sits: <span class="ticket__place">11F, 12F, 13F</span></span>',
            '<span class="ticket__item ticket__item--primery">Sits: <span class="ticket__place">'
            . htmlspecialchars($seatText, ENT_QUOTES, 'UTF-8')
            . '</span></span>',
            $html
        );
        echo $this->finalizeSiteHtml($html, url('/?open_login=1'), false, false);
    }

    public function loginForm(): void
    {
        if (Auth::check()) {
            header('Location: ' . url('/'));
            return;
        }

        header('Location: ' . url('/?open_login=1'));
    }

    public function login(): void
    {
        $identity = trim((string) ($_POST['identity'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $returnOnFail = $this->safeLoginErrorRedirect((string) ($_POST['return_url'] ?? ''));
        $user = $this->crudService->findUserForLogin($identity);

        if (!$user || !$this->crudService->verifyPassword($user, $password)) {
            $_SESSION['site_error'] = 'Dang nhap that bai.';
            header('Location: ' . $returnOnFail);
            return;
        }

        Auth::login($user);
        $redirect = (string) ($_SESSION['redirect_after_login'] ?? url('/'));
        unset($_SESSION['redirect_after_login']);
        header('Location: ' . $redirect);
    }

    public function logout(): void
    {
        Auth::logout();
        header('Location: ' . url('/'));
    }

    public function templatePage(array $params): void
    {
        $page = basename((string) ($params['page'] ?? ''));
        $blacklist = ['home', 'movie-detail', 'booking-step1', 'booking-step2', 'booking-step3', 'login'];
        if ($page === '' || in_array($page, $blacklist, true)) {
            http_response_code(404);
            echo 'Page not found';
            return;
        }

        $html = $this->renderer->render($page . '.html');
        echo $this->finalizeSiteHtml($html, url('/?open_login=1'), $this->openLoginRequested(), $this->openRegisterRequested());
    }

    public function register(): void
    {
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $username = trim((string) ($_POST['username'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $passwordConfirmation = (string) ($_POST['password_confirmation'] ?? '');
        $returnBase = $this->safeLoginErrorRedirect((string) ($_POST['return_url'] ?? ''));

        $err = $this->crudService->registerSiteUser($name, $email, $username, $phone, $password, $passwordConfirmation);
        if ($err !== null) {
            $_SESSION['site_error'] = $err;
            header('Location: ' . $this->urlWithOpenRegister($returnBase));
            return;
        }

        $user = $this->crudService->findUserForLogin($email);
        if ($user !== null) {
            Auth::login($user);
        }

        $redirect = (string) ($_SESSION['redirect_after_login'] ?? url('/'));
        unset($_SESSION['redirect_after_login']);
        header('Location: ' . $redirect);
    }

    private function finalizeSiteHtml(string $html, string $returnOnError, bool $openLogin, bool $openRegister): string
    {
        $authUser = Auth::user();
        return $this->renderer->injectSiteLoginOverlay($html, [
            'return_on_error' => $returnOnError,
            'open_login' => $openLogin,
            'open_register' => $openRegister,
            'site_error' => $this->readAndClearSiteError(),
            'auth_user_name' => (string) ($authUser['name'] ?? $authUser['username'] ?? $authUser['email'] ?? ''),
        ]);
    }

    private function openLoginRequested(): bool
    {
        return isset($_GET['open_login']) && (string) $_GET['open_login'] === '1';
    }

    private function openRegisterRequested(): bool
    {
        return isset($_GET['open_register']) && (string) $_GET['open_register'] === '1';
    }

    private function urlWithOpenRegister(string $url): string
    {
        if (str_contains($url, 'open_register=1')) {
            return $url;
        }

        return $url . (str_contains($url, '?') ? '&' : '?') . 'open_register=1';
    }

    private function readAndClearSiteError(): string
    {
        $e = (string) ($_SESSION['site_error'] ?? '');
        unset($_SESSION['site_error']);

        return $e;
    }

    private function safeLoginErrorRedirect(string $candidate): string
    {
        $default = url('/?open_login=1');
        $c = trim($candidate);
        if ($c === '') {
            return $default;
        }

        $base = base_path_url();
        if ($base !== '' && str_starts_with($c, $base)) {
            return $c;
        }

        if ($base === '' && str_starts_with($c, '/') && !str_starts_with($c, '//')) {
            return $c;
        }

        return $default;
    }

    private function buildSeatMapSitsHtml(array $seats): string
    {
        if ($seats === []) {
            return '<div class="sits"><aside class="sits__line"></aside><p class="text-center" style="padding:16px;">Chua co du lieu ghe.</p>';
        }

        usort($seats, static function (array $a, array $b): int {
            return strnatcasecmp((string) ($a['seat_number'] ?? ''), (string) ($b['seat_number'] ?? ''));
        });

        $prices = array_values(array_unique(array_map(static fn (array $s): int => (int) ($s['price'] ?? 0), $seats)));
        sort($prices, SORT_NUMERIC);
        $nc = count($prices);
        $tierClasses = ['sits-price--cheap', 'sits-price--middle', 'sits-price--expensive'];
        $tierPrices = ['10', '20', '30'];
        $priceMap = [];
        foreach ($prices as $i => $p) {
            if ($nc === 1) {
                $t = 0;
            } elseif ($nc === 2) {
                $t = $i === 0 ? 0 : 2;
            } else {
                $t = min(2, (int) floor($i * 2 / max(1, $nc - 1)));
            }
            $priceMap[$p] = [$tierClasses[$t], $tierPrices[$t]];
        }

        $byRow = [];
        $globalMaxCol = 0;
        foreach ($seats as $seat) {
            $sn = trim((string) ($seat['seat_number'] ?? ''));
            if (preg_match('/^([A-Za-z]+)(\d+)$/', $sn, $m)) {
                $rowKey = strtoupper($m[1]);
                $col = (int) $m[2];
                if ($col > $globalMaxCol) {
                    $globalMaxCol = $col;
                }
            } else {
                $rowKey = '_';
            }
            $byRow[$rowKey][] = $seat;
        }
        uksort($byRow, 'strnatcasecmp');

        foreach ($byRow as $rk => &$rowSeats) {
            usort($rowSeats, static function (array $a, array $b): int {
                $na = 0;
                $nb = 0;
                if (preg_match('/(\d+)$/', (string) ($a['seat_number'] ?? ''), $ma)) {
                    $na = (int) $ma[1];
                }
                if (preg_match('/(\d+)$/', (string) ($b['seat_number'] ?? ''), $mb)) {
                    $nb = (int) $mb[1];
                }
                return $na <=> $nb;
            });
        }
        unset($rowSeats);

        $line = '<aside class="sits__line">';
        foreach (array_keys($byRow) as $rk) {
            if ($rk === '_') {
                $line .= '<span class="sits__indecator">?</span>';
                continue;
            }
            $extra = $rk === 'J' ? ' additional-margin' : '';
            $line .= '<span class="sits__indecator' . $extra . '">' . htmlspecialchars($rk, ENT_QUOTES, 'UTF-8') . '</span>';
        }
        $line .= '</aside>';

        $rows = '';
        foreach ($byRow as $rk => $rowSeats) {
            $rowDivClass = 'sits__row' . ($rk === 'J' ? ' additional-margin' : '');
            $rows .= '<div class="' . $rowDivClass . '">';

            // Build index by column number for gap-aware rendering
            $colMap = [];
            foreach ($rowSeats as $seat) {
                if (preg_match('/(\d+)$/', (string) ($seat['seat_number'] ?? ''), $mc)) {
                    $colMap[(int) $mc[1]] = $seat;
                }
            }

            for ($col = 1; $col <= $globalMaxCol; $col++) {
                if (!isset($colMap[$col])) {
                    // Ghost seat to maintain column alignment
                    $rows .= '<span class="sits__place sits__place--ghost" style="visibility:hidden;pointer-events:none;"></span>';
                    continue;
                }
                $seat = $colMap[$col];
                $sn = (string) ($seat['seat_number'] ?? '');
                $price = (int) ($seat['price'] ?? 0);
                [$pClass, $dPrice] = $priceMap[$price] ?? ['sits-price--cheap', '10'];
                $available = (($seat['status'] ?? 'AVAILABLE') === 'AVAILABLE');
                $notClass = $available ? '' : ' sits-state--not';
                $id = (int) ($seat['id'] ?? 0);
                $escSn = htmlspecialchars($sn, ENT_QUOTES, 'UTF-8');
                $rows .= '<span class="sits__place ' . $pClass . $notClass . '" data-place="'
                    . $escSn . '" data-price="' . htmlspecialchars($dPrice, ENT_QUOTES, 'UTF-8')
                    . '" data-seat-id="' . $id . '">' . $escSn . '</span>';
            }

            $rows .= '</div>';
        }

        return '<div class="sits">' . $line . $rows;
    }
}
