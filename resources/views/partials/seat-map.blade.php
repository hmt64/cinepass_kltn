@props(['seatStatuses' => [], 'seatRows' => []])

<style>
    @import url('https://fonts.googleapis.com/css2?family=Oswald:wght@500;700&family=Roboto:wght@500;700&display=swap');
    .place-form-area { background-color: #0f172a !important; color: #fff !important; padding: 40px 0; }
    .sits-anchor {
        border-top: 4px solid #fff !important; border-radius: 100% 100% 0 0 / 40px 40px 0 0 !important;
        padding: 25px 0 !important; color: #fff !important; font-size: 26px !important; text-align: center;
        width: 80%; margin: 0 auto 50px !important;
    }
    .sits { display: flex; flex-direction: column; align-items: center; }
    .sits__row { display: flex !important; align-items: center !important; margin-bottom: 10px !important; }
    .sits__place {
        display: flex !important; align-items: center !important; justify-content: center !important;
        background: #fff !important; color: #32214a !important; width: 50px !important; height: 35px !important;
        margin: 0 5px !important; border-radius: 6px !important; font-size: 15px !important; font-weight: 700 !important;
        cursor: pointer; transition: 0.2s;
    }
    .sits__place.sits-state--paid {
        background: #dc2626 !important; color: #fff !important; cursor: not-allowed !important; pointer-events: none;
    }
    .sits__place.sits-state--held {
        background: #eab308 !important; color: #1c1917 !important; cursor: not-allowed !important; pointer-events: none;
    }
    .sits__place.sits-picked {
        background: #4ade80 !important; color: #052e16 !important;
    }
    .sits__place:hover:not(.sits-state--paid):not(.sits-state--held):not(.sits-picked) {
        background: #e2e8f0 !important; color: #0f172a !important;
    }
    .sits__indecator { color: #fff !important; width: 34px; text-align: center; font-weight: 700; font-family: Oswald, sans-serif; font-size: 16px !important; }
    /*
     * style3860.css dùng .sits .sits__row .sits__place { text-indent: -9999px } để ẩn chữ (theme cũ dùng pseudo-element).
     * Ghi đè để luôn hiện mã ghế trên trang Laravel.
     */
    .place-form-area .sits .sits__row {
        font-size: 16px !important;
    }
    .place-form-area .sits .sits__row .sits__place {
        text-indent: 0 !important;
        position: relative !important;
        z-index: 2 !important;
        line-height: 35px !important;
    }
    .place-form-area .sits .sits__row .sits__place:before,
    .place-form-area .sits .sits__row .sits__place:after {
        display: none !important;
        content: none !important;
    }
    .place-form-area .sits .sits__row .sits__place:hover {
        text-indent: 0 !important;
    }
    .place-form-area .sits .sits__row .sits-state--paid,
    .place-form-area .sits .sits__row .sits-state--held {
        text-indent: 0 !important;
    }
</style>

<div class="place-form-area">
    <section class="container">
        <div class="sits-anchor">Màn hình</div>
        <div class="sits">
            @foreach($seatRows as $rowLabel => $seatList)
                <div class="sits__row">
                    <aside class="sits__indecator">{{ $rowLabel }}</aside>
                    @foreach($seatList as $seatData)
                        @php
                            $seatNum = str_pad((string) $seatData[0], 2, '0', STR_PAD_LEFT);
                            $place = $rowLabel.$seatNum;
                            $price = $seatData[1];
                            $class = 'sits__place';
                            $st = $seatStatuses[$place] ?? null;
                            if ($st === 'paid') {
                                $class .= ' sits-state--paid';
                            } elseif ($st === 'held') {
                                $class .= ' sits-state--held';
                            }
                        @endphp
                        <span class="{{ $class }}" data-place="{{ $place }}" data-price="{{ $price }}">{{ $place }}</span>
                    @endforeach
                    <aside class="sits__indecator">{{ $rowLabel }}</aside>
                </div>
            @endforeach
        </div>
    </section>
</div>
