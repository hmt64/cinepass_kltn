{{-- Chatbot floating widget --}}
<style id="floating-btns-css">
/* Back-to-top button */
/* Pure CSS (no SVG dependency) */
.top-scroll {
    position: fixed !important;
    right: 18px !important;
    bottom: 20px !important;
    width: 54px !important;
    height: 54px !important;
    border-radius: 50% !important;
    overflow: hidden !important;
    box-shadow: 0 4px 14px rgba(0,0,0,.45) !important;
    z-index: 10010 !important;
}
.top-scroll a {
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    width: 54px !important;
    height: 54px !important;
    border-radius: 50% !important;
    background: rgba(45, 42, 52, 0.88) !important;
    background-image: none !important;
    text-decoration: none !important;
    transition: background-color 0.18s ease !important;
}
.top-scroll a:hover {
    background: rgba(220, 38, 38, 0.88) !important;
    background-image: none !important;
}
/* Up arrow via CSS border */
.top-scroll a::before {
    content: '' !important;
    display: block !important;
    width: 0 !important;
    height: 0 !important;
    border-left: 9px solid transparent !important;
    border-right: 9px solid transparent !important;
    border-bottom: 13px solid rgba(255,255,255,0.92) !important;
    margin-bottom: -2px !important;
}
/* AI chatbot toggle above back-to-top */
#chatbot-float {
    bottom: 84px !important;
    right: 18px !important;
}
</style>

<style id="chatbot-typing-css">
@keyframes chatbot-typing-bounce{0%,80%,100%{opacity:.35;transform:translateY(0);}40%{opacity:1;transform:translateY(-4px);}}
.chatbot-typing-dot{display:inline-block;width:7px;height:7px;border-radius:50%;background:#666;animation:chatbot-typing-bounce 1.15s infinite ease-in-out;vertical-align:middle}
.chatbot-typing-dot:nth-child(2){animation-delay:.18s}.chatbot-typing-dot:nth-child(3){animation-delay:.36s}
#chatbot-panel{font-size:11px;}
#chatbot-suggestions{display:none;flex-wrap:wrap;gap:5px;padding:5px 7px 4px;border-top:1px solid #f0f0f0;background:#fff;min-height:36px;}
#chatbot-suggestions .chatbot-chip,
.chatbot-chip{display:inline-block;padding:3px 8px;border-radius:14px;border:1px solid #e8d48a;background:#fffbea;color:#5c4a12;font-size:9.5px;font-weight:500;cursor:pointer;white-space:nowrap;transition:background .15s,transform .1s;line-height:1.3;}
.chatbot-chip:hover{background:#f5c518;color:#1a1200;transform:translateY(-1px);}
.chatbot-movie-row{width:100%;}
.chatbot-movie-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;}
.chatbot-movie-grid--single{display:block;}
.chatbot-movie-card{background:#fff;border-radius:14px;overflow:hidden;box-shadow:0 6px 18px rgba(0,0,0,.12);border:1px solid rgba(0,0,0,.06);transition:transform .15s ease,box-shadow .15s ease;}
.chatbot-movie-card:hover{transform:translateY(-2px);box-shadow:0 10px 24px rgba(0,0,0,.16);}
.chatbot-movie-card--hero{display:flex;flex-direction:column;border:1px solid #e8e8e8;border-radius:16px;box-shadow:0 6px 20px rgba(0,0,0,.1);overflow:hidden;}
.chatbot-movie-card--hero:hover{transform:translateY(-1px);box-shadow:0 10px 26px rgba(0,0,0,.12);}
.chatbot-movie-hero-top{display:flex;flex-direction:row;align-items:stretch;gap:12px;padding:12px 12px 8px;min-width:0;}
.chatbot-movie-hero-main{flex:1;min-width:0;display:flex;flex-direction:column;gap:6px;justify-content:flex-start;}
.chatbot-movie-card--hero .chatbot-movie-poster-wrap{position:relative;flex:0 0 38%;width:38%;max-width:128px;min-width:96px;height:auto;min-height:148px;border-radius:12px;overflow:hidden;background:linear-gradient(140deg,#ff6b35 0%,#f7931e 40%,#9b59b6 100%);}
.chatbot-movie-card--hero .chatbot-movie-poster-wrap img{width:100%;height:100%;min-height:148px;object-fit:cover;display:block;}
.chatbot-movie-card--hero .chatbot-movie-badge{font-size:8px;padding:4px 6px;left:4px;right:4px;bottom:4px;}
.chatbot-movie-card--hero .chatbot-movie-title{font-size:14px;line-height:1.35;-webkit-line-clamp:4;max-height:none;}
.chatbot-movie-highlight{display:block;word-break:break-word;overflow-wrap:anywhere;font-size:13px;font-weight:800;color:#e73c2c;line-height:1.4;margin-top:2px;}
.chatbot-movie-highlight small{display:inline;font-weight:600;font-size:11px;color:#999;text-decoration:line-through;margin-left:6px;}
.chatbot-movie-hero-main .chatbot-movie-meta{margin-top:0;font-size:11px;color:#555;line-height:1.45;word-break:break-word;}
.chatbot-movie-stars-wrap{display:flex;flex-direction:column;align-items:flex-start;gap:5px;width:100%;min-width:0;margin-top:4px;}
.chatbot-movie-card--hero .chatbot-movie-stars{font-size:13px;line-height:1.2;letter-spacing:2px;white-space:nowrap;}
.chatbot-movie-card--hero .chatbot-movie-review-hint{font-size:10px;color:#888;font-weight:500;line-height:1.35;margin:0;max-width:100%;word-break:break-word;}
.chatbot-movie-hero-main .chatbot-movie-stars{margin-top:0;}
.chatbot-movie-review-hint{font-size:10px;color:#888;margin-left:6px;font-weight:500;}
.chatbot-movie-poster-wrap{position:relative;height:118px;background:linear-gradient(140deg,#ff6b35 0%,#f7931e 40%,#9b59b6 100%);}
.chatbot-movie-poster-wrap img{width:100%;height:100%;object-fit:cover;display:block;}
.chatbot-movie-badge{position:absolute;bottom:6px;left:6px;right:6px;font-size:9px;font-weight:800;line-height:1.2;padding:5px 8px;border-radius:8px;background:linear-gradient(90deg,#e74c3c,#f39c12);color:#fff;text-align:center;box-shadow:0 2px 8px rgba(0,0,0,.22);}
.chatbot-movie-body{padding:8px 9px 10px;}
.chatbot-movie-title{font-weight:800;font-size:12px;line-height:1.25;color:#1a1a1a;max-height:2.55em;overflow:hidden;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;}
.chatbot-movie-meta{font-size:10px;color:#555;margin-top:4px;line-height:1.35;}
.chatbot-movie-stars{font-size:11px;color:#f5c518;letter-spacing:0;margin-top:4px;line-height:1.3;}
.chatbot-movie-actions{display:flex;flex-direction:column;gap:5px;margin-top:8px;}
.chatbot-movie-actions--hero{flex-direction:row;padding:0 12px 12px;margin-top:0;gap:8px;}
.chatbot-movie-actions--hero .chatbot-movie-btn{flex:1;padding:10px 8px;font-size:12px;border-radius:12px;}
.chatbot-movie-btn{display:block;text-align:center;padding:6px 8px;border-radius:10px;font-size:11px;font-weight:700;text-decoration:none;box-sizing:border-box;}
.chatbot-movie-btn--primary{background:linear-gradient(180deg,#ff9a56,#ff6b35);color:#fff;box-shadow:0 2px 8px rgba(255,107,53,.35);}
.chatbot-movie-btn--secondary{background:#fff;color:#444;border:1px solid #ddd;}
@media(max-width:300px){.chatbot-movie-grid{grid-template-columns:1fr;}}
@media(max-width:320px){.chatbot-movie-hero-top{flex-direction:column;align-items:stretch;}.chatbot-movie-card--hero .chatbot-movie-poster-wrap{max-width:none;width:100%;flex:none;min-height:180px;}}
.chatbot-reply-wrap{margin-bottom:8px;max-width:100%;}
.chatbot-reply-bubble{background:#fff;border:1px solid #ececec;border-radius:12px 12px 12px 4px;padding:7px 9px;font-size:10px!important;line-height:1.38;color:#333;box-shadow:0 2px 8px rgba(0,0,0,.05);}
.chatbot-reply-bubble p{margin:0 0 4px;font-size:10px!important;line-height:1.38;}
.chatbot-reply-bubble p:last-child{margin-bottom:0;}
.chatbot-showtime-head{font-size:9.5px!important;color:#666;margin-bottom:3px!important;font-weight:600;}
.chatbot-showtime-line{font-size:9px!important;line-height:1.32!important;color:#777;margin:0!important;padding-left:2px;}
.chatbot-empty-card{margin-top:6px;padding:8px 9px;border-radius:10px;background:linear-gradient(135deg,#fff8e6 0%,#fff 55%);border:1px solid #f5d76e;}
.chatbot-empty-card__icon{font-size:16px;line-height:1;margin-bottom:4px;}
.chatbot-empty-card__title{font-weight:700;font-size:10px;color:#1a1a1a;margin:0 0 3px;}
.chatbot-empty-card__sub{font-size:9.5px;color:#666;margin:0 0 4px;}
.chatbot-empty-card__detail{font-size:9px;color:#888;margin:0;line-height:1.35;}
.chatbot-inline-chips{display:flex;flex-wrap:wrap;gap:5px;margin-top:6px;}
.chatbot-inline-chips .chatbot-chip{font-size:9.5px!important;padding:3px 8px!important;font-weight:500!important;}
#chatbot-messages .chatbot-user-msg{margin-bottom:7px;padding:6px 9px;border-radius:12px 12px 4px 12px;background:#fff3cd;text-align:right;white-space:pre-line;font-size:10.5px!important;line-height:1.38;color:#333;}
</style>

<div id="chatbot-float" style="position:fixed;right:18px;bottom:84px;z-index:10020;">
    <button id="chatbot-toggle" type="button" style="width:54px;height:54px;border-radius:50%;border:0;background:#f5c518;color:#222;font-weight:700;box-shadow:0 4px 12px rgba(0,0,0,.25);">AI</button>
</div>

<div id="chatbot-panel" style="display:none;position:fixed;right:18px;bottom:148px;width:340px;max-width:92vw;height:440px;background:#fff;border:1px solid #ddd;z-index:10021;box-shadow:0 8px 24px rgba(0,0,0,.2);">
    <div style="padding:10px 12px;background:#2f2a2e;color:#fff;font-weight:700;display:flex;align-items:center;">
        🎬 <span style="margin-left:6px;flex:1;">AI Tư vấn đặt vé</span>
        <button id="chatbot-reset" type="button" title="Xóa lịch sử chat"
            style="border:0;background:transparent;color:#ccc;font-size:14px;line-height:1;padding:0 5px;cursor:pointer;opacity:.8;"
            onmouseover="this.style.opacity=1" onmouseout="this.style.opacity=.8">🔄</button>
        <button id="chatbot-close" type="button" title="Thu gọn"
            style="border:0;background:transparent;color:#ccc;font-size:18px;line-height:1;padding:0 3px;cursor:pointer;opacity:.8;"
            onmouseover="this.style.opacity=1" onmouseout="this.style.opacity=.8">−</button>
    </div>
    <div id="chatbot-messages" style="height:268px;overflow:auto;padding:8px;font-size:10px;line-height:1.38;background:#fafafa;"></div>
    <div id="chatbot-suggestions"></div>
    <div style="padding:8px;border-top:1px solid #eee;background:#fff;">
        <input id="chatbot-input" type="text" placeholder="Tìm phim, suất chiếu..."
            style="width:74%;height:32px;padding:0 8px;border:1px solid #ccc;font-size:11px;">
        <button id="chatbot-send" type="button"
            style="width:24%;height:32px;border:0;background:#f5c518;font-size:11px;">Gửi</button>
    </div>
</div>

@php
    $chatbotUseHttps = request()->isSecure()
        || str_starts_with((string) config('app.url'), 'https://')
        || filter_var(env('FORCE_HTTPS', false), FILTER_VALIDATE_BOOLEAN);
    $chatbotChatUrl  = $chatbotUseHttps ? secure_url('/api/chat') : url('/api/chat');
    $chatbotResetUrl = $chatbotUseHttps ? secure_url('/api/chat/reset') : url('/api/chat/reset');
@endphp
<script>
document.addEventListener('DOMContentLoaded', function () {
    function chatbotApiUrl(raw) {
        if (typeof raw !== 'string' || raw === '') return raw;
        if (window.location.protocol === 'https:' && raw.indexOf('http://') === 0) {
            return 'https://' + raw.slice(7);
        }
        return raw;
    }
    var CHAT_API  = chatbotApiUrl(@json($chatbotChatUrl));
    var RESET_API = chatbotApiUrl(@json($chatbotResetUrl));

    var p  = document.getElementById('chatbot-panel');
    var t  = document.getElementById('chatbot-toggle');
    var c  = document.getElementById('chatbot-close');
    var rb = document.getElementById('chatbot-reset');
    var s  = document.getElementById('chatbot-send');
    var i  = document.getElementById('chatbot-input');
    var m  = document.getElementById('chatbot-messages');
    var sg = document.getElementById('chatbot-suggestions');

    var chatBusy = false, typingRow = null, _restoringHistory = false;
    var HIST_KEY = 'chatbot_hist_' + sid();

    var CHIPS = [
        'Chiều nay có phim gì',
        'Lỗi thanh toán / hết giờ thanh toán',
        'Gợi ý phim hành động hay',
        'Nên chọn ghế nào cho cặp đôi',
        'Hướng dẫn đặt vé lần đầu',
        'Phim Doraemon chiếu khi nào'
    ];

    function sid() {
        var k = 'chatbot_session_id', v = localStorage.getItem(k);
        if (!v) { v = 's' + Math.random().toString(36).slice(2) + Date.now(); localStorage.setItem(k, v); }
        return v;
    }

    function histLoad() { try { var d = localStorage.getItem(HIST_KEY); return d ? JSON.parse(d) : []; } catch(e) { return []; } }
    function histSave(arr) { try { localStorage.setItem(HIST_KEY, JSON.stringify(arr.slice(-30))); } catch(e) {} }
    function histClear() { try { localStorage.removeItem(HIST_KEY); } catch(e) {} }
    function histAppend(role, text, cards, meta) {
        var arr = histLoad();
        arr.push({role:role,text:text,cards:cards||null,replies:(meta&&meta.replies)||null,ui:(meta&&meta.ui)||null,ts:Date.now()});
        histSave(arr);
    }

    function showSuggestions() {
        if (!sg || chatBusy) return;
        var pool = CHIPS.slice();
        for (var ri = pool.length - 1; ri > 0; ri--) { var rj = Math.floor(Math.random()*(ri+1)); var rt = pool[ri]; pool[ri]=pool[rj]; pool[rj]=rt; }
        var picks = pool.slice(0,5);
        sg.innerHTML = '';
        picks.forEach(function(q) {
            var b = document.createElement('button');
            b.type = 'button'; b.className = 'chatbot-chip'; b.textContent = q;
            b.addEventListener('click', function() { if(chatBusy) return; hideSuggestions(); sendText(q); });
            sg.appendChild(b);
        });
        sg.style.display = 'flex';
    }
    function hideSuggestions() { if(sg) sg.style.display='none'; }

    function removeTypingIndicator() { if(typingRow&&typingRow.parentNode){typingRow.parentNode.removeChild(typingRow);} typingRow=null; }

    function showTypingIndicator() {
        if (!m) return;
        removeTypingIndicator();
        typingRow = document.createElement('div');
        typingRow.id = 'chatbot-typing-row';
        typingRow.style.marginBottom = '10px'; typingRow.style.textAlign = 'left';
        var bubble = document.createElement('div');
        bubble.style.cssText = 'display:inline-block;background:#e8e8e8;border-radius:14px;padding:12px 16px;box-shadow:0 1px 2px rgba(0,0,0,.06);';
        for (var di = 0; di < 3; di++) { var dot = document.createElement('span'); dot.className = 'chatbot-typing-dot'; if(di<2)dot.style.marginRight='5px'; bubble.appendChild(dot); }
        typingRow.appendChild(bubble);
        var hint = document.createElement('div');
        hint.textContent = 'Đang soạn tin nhắn...';
        hint.style.cssText = 'font-size:9px;color:#888;margin-top:4px;padding-left:4px;';
        typingRow.appendChild(hint);
        m.appendChild(typingRow); m.scrollTop = m.scrollHeight;
    }

    function setChatBusy(on) {
        chatBusy = !!on;
        if (on) { showTypingIndicator(); } else { removeTypingIndicator(); }
        if (i) { i.disabled=chatBusy; i.style.opacity=chatBusy?'0.55':'1'; i.style.cursor=chatBusy?'not-allowed':'text'; }
        if (s) {
            s.disabled = chatBusy; s.style.opacity = chatBusy?'0.55':'1'; s.style.cursor = chatBusy?'not-allowed':'pointer';
            if (chatBusy) { if(s.dataset._lbl===undefined) s.dataset._lbl=s.textContent; s.textContent='...'; }
            else if (s.dataset._lbl!==undefined) s.textContent = s.dataset._lbl;
        }
        if (m) { m.style.pointerEvents = chatBusy ? 'none' : 'auto'; }
    }

    function esc(str) { return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }

    function isShowtimeLine(line) {
        return /^[•\-]\s+\d{1,2}\/\d{1,2}\/\d{4}/.test(String(line).trim());
    }
    function isShowtimeHead(line) {
        var s = String(line).trim();
        return /^(Lịch chiếu|Suất chiếu|Khởi chiếu|Các ngày có suất)/.test(s);
    }

    function fmtBot(text) {
        var h = esc(text).replace(/\n/g,'<br>');
        // Chỉ link URL đầy đủ (bot trả về https://...) — tránh 19/05/2026, xám/đỏ thành link
        h = h.replace(/(https?:\/\/[^\s<]+)/g, function(u) {
            return '<a href="'+u+'" target="_blank" rel="noopener" style="color:#1a73e8;text-decoration:underline;word-break:break-all;">'+u+'</a>';
        });
        return h;
    }

    function addDateChips(container, text) {
        var ds = (text.match(/\b\d{4}-\d{2}-\d{2}\b/g)||[]);
        if (!ds.length) return;
        var unique = [];
        for (var k = 0; k < ds.length; k++) { if(unique.indexOf(ds[k])===-1) unique.push(ds[k]); }
        if (!unique.length) return;
        var wrap = document.createElement('div'); wrap.style.marginTop='8px';
        for (var x = 0; x < unique.length; x++) {
            var b = document.createElement('button');
            b.type='button'; b.textContent=unique[x];
            b.style.cssText='margin-right:6px;margin-bottom:6px;border:1px solid #e0c46a;background:#fff7da;padding:4px 8px;border-radius:14px;';
            (function(v){ b.addEventListener('click',function(){ if(chatBusy) return; sendText(v); }); })(unique[x]);
            wrap.appendChild(b);
        }
        container.appendChild(wrap);
    }

    function appendInlineChips(parent, replies) {
        if (!parent || !replies || !replies.length) return;
        var wrap = document.createElement('div');
        wrap.className = 'chatbot-inline-chips';
        replies.forEach(function(q) {
            var b = document.createElement('button');
            b.type = 'button'; b.className = 'chatbot-chip'; b.textContent = q;
            b.addEventListener('click', function() { if (chatBusy) return; sendText(q); });
            wrap.appendChild(b);
        });
        parent.appendChild(wrap);
    }

    function appendEmptyUiCard(parent, ui) {
        if (!parent || !ui || ui.type !== 'empty_schedule') return;
        var card = document.createElement('div');
        card.className = 'chatbot-empty-card';
        var ic = document.createElement('div');
        ic.className = 'chatbot-empty-card__icon';
        ic.textContent = '\uD83C\uDFAC';
        var t = document.createElement('p');
        t.className = 'chatbot-empty-card__title';
        t.textContent = ui.title || '';
        var s = document.createElement('p');
        s.className = 'chatbot-empty-card__sub';
        s.textContent = ui.subtitle || '';
        card.appendChild(ic);
        card.appendChild(t);
        card.appendChild(s);
        if (ui.detail) {
            var dt = document.createElement('p');
            dt.className = 'chatbot-empty-card__detail';
            dt.textContent = ui.detail;
            card.appendChild(dt);
        }
        parent.appendChild(card);
    }

    function addMsg(role, text, _skipSave, meta) {
        if (!m) return null;
        meta = meta || {};
        var d = document.createElement('div');
        if (role === 'user') {
            d.className = 'chatbot-user-msg';
            d.style.cssText = '';
            d.textContent = text;
        } else {
            d.className = 'chatbot-reply-wrap';
            var bubble = document.createElement('div');
            bubble.className = 'chatbot-reply-bubble';
            var parts = String(text).split(/\n+/).filter(function(x){ return x.trim() !== ''; });
            if (!parts.length) parts = [text];
            parts.forEach(function(line) {
                var p = document.createElement('p');
                if (isShowtimeLine(line)) {
                    p.className = 'chatbot-showtime-line';
                } else if (isShowtimeHead(line)) {
                    p.className = 'chatbot-showtime-head';
                }
                p.innerHTML = fmtBot(line);
                bubble.appendChild(p);
            });
            appendEmptyUiCard(bubble, meta.ui);
            addDateChips(bubble, text);
            d.appendChild(bubble);
            appendInlineChips(d, meta.replies);
        }
        m.appendChild(d); m.scrollTop = m.scrollHeight;
        if (!_skipSave && !_restoringHistory) histAppend(role, text, null, meta);
        return d;
    }

    function appendMovieCards(cards) {
        if (!m||!cards||!cards.length) return;
        var row = document.createElement('div'); row.className = 'chatbot-movie-row';
        if (cards.length===1) row.classList.add('chatbot-movie-row--single');
        var grid = document.createElement('div');
        grid.className = cards.length===1 ? 'chatbot-movie-grid chatbot-movie-grid--single' : 'chatbot-movie-grid';

        if (cards.length===1) {
            var c1=cards[0], card=document.createElement('div'); card.className='chatbot-movie-card chatbot-movie-card--hero';
            var top=document.createElement('div'); top.className='chatbot-movie-hero-top';
            var pw=document.createElement('div'); pw.className='chatbot-movie-poster-wrap';
            var im=document.createElement('img'); im.alt=''; im.onerror=function(){this.style.display='none';};
            if(c1.poster_url){im.src=c1.poster_url;}else{im.style.display='none';} pw.appendChild(im);
            if(c1.badge){var bd=document.createElement('span');bd.className='chatbot-movie-badge';bd.textContent=c1.badge;pw.appendChild(bd);}
            var main=document.createElement('div'); main.className='chatbot-movie-hero-main';
            var tt=document.createElement('div'); tt.className='chatbot-movie-title'; tt.textContent=c1.title||'';
            var hl=document.createElement('div'); hl.className='chatbot-movie-highlight';
            var dura=c1.duration?(c1.duration+' ph\u00fat \u00b7 \u01afu \u0111\u00e3i \u0111\u1eb7t online'):'\u01afu \u0111\u00e3i \u0111\u1eb7t v\u00e9 online'; hl.appendChild(document.createTextNode(dura));
            if(c1.release_date){var sm=document.createElement('small');sm.textContent=' KC '+c1.release_date;hl.appendChild(sm);}
            var meta=document.createElement('div'); meta.className='chatbot-movie-meta';
            var mp=[]; if(c1.genre)mp.push(c1.genre); mp.push('\u0110\u1eb7t v\u00e9 online \u2014 ch\u1ecdn gh\u1ebf ngay'); meta.textContent=mp.join(' \u00b7 ');
            var sw=document.createElement('div'); sw.className='chatbot-movie-stars-wrap';
            var st=document.createElement('div'); st.className='chatbot-movie-stars'; st.textContent=new Array(6).join('\u2605');
            var rh=document.createElement('div'); rh.className='chatbot-movie-review-hint'; rh.textContent='K\u1ebft qu\u1ea3 kh\u1edbp t\u00ecm ki\u1ebfm';
            sw.appendChild(st); sw.appendChild(rh);
            main.appendChild(tt); main.appendChild(hl); main.appendChild(meta); main.appendChild(sw);
            top.appendChild(pw); top.appendChild(main);
            var act=document.createElement('div'); act.className='chatbot-movie-actions chatbot-movie-actions--hero';
            var b1=document.createElement('a'); b1.className='chatbot-movie-btn chatbot-movie-btn--primary'; b1.href=c1.booking_url||'#'; b1.textContent='\u0110\u1eb7t v\u00e9 ngay';
            var b2=document.createElement('a'); b2.className='chatbot-movie-btn chatbot-movie-btn--secondary'; b2.href=c1.detail_url||'#'; b2.textContent='Xem chi ti\u1ebft';
            act.appendChild(b1); act.appendChild(b2); card.appendChild(top); card.appendChild(act); grid.appendChild(card);
        } else {
            for (var ci=0;ci<cards.length;ci++) {
                var c2=cards[ci],card2=document.createElement('div'); card2.className='chatbot-movie-card';
                var pw2=document.createElement('div'); pw2.className='chatbot-movie-poster-wrap';
                var im2=document.createElement('img'); im2.alt=''; im2.onerror=function(){this.style.display='none';};
                if(c2.poster_url){im2.src=c2.poster_url;}else{im2.style.display='none';} pw2.appendChild(im2);
                if(c2.badge){var bd2=document.createElement('span');bd2.className='chatbot-movie-badge';bd2.textContent=c2.badge;pw2.appendChild(bd2);}
                var body=document.createElement('div'); body.className='chatbot-movie-body';
                var tt2=document.createElement('div'); tt2.className='chatbot-movie-title'; tt2.textContent=c2.title||'';
                var meta2=document.createElement('div'); meta2.className='chatbot-movie-meta';
                var mp2=[]; if(c2.genre)mp2.push(c2.genre); if(c2.duration)mp2.push(c2.duration+' ph\u00fat'); if(c2.release_date)mp2.push(c2.release_date);
                meta2.textContent=mp2.join(' \u00b7 ');
                var st2=document.createElement('div'); st2.className='chatbot-movie-stars';
                var n2=4+(ci%2); st2.textContent=new Array(n2+1).join('\u2605')+new Array(6-n2).join('\u2606');
                var act2=document.createElement('div'); act2.className='chatbot-movie-actions';
                var b1b=document.createElement('a'); b1b.className='chatbot-movie-btn chatbot-movie-btn--primary'; b1b.href=c2.booking_url||'#'; b1b.textContent='\u0110\u1eb7t v\u00e9';
                var b2b=document.createElement('a'); b2b.className='chatbot-movie-btn chatbot-movie-btn--secondary'; b2b.href=c2.detail_url||'#'; b2b.textContent='Chi ti\u1ebft';
                act2.appendChild(b1b); act2.appendChild(b2b);
                body.appendChild(tt2); body.appendChild(meta2); body.appendChild(st2); body.appendChild(act2);
                card2.appendChild(pw2); card2.appendChild(body); grid.appendChild(card2);
            }
        }
        row.appendChild(grid); m.appendChild(row); m.scrollTop = m.scrollHeight;
    }

    function restoreHistory() {
        var arr = histLoad(); if(!arr||!arr.length) return;
        _restoringHistory = true;
        arr.forEach(function(entry) {
            addMsg(entry.role, entry.text, true, {replies: entry.replies, ui: entry.ui});
            if (entry.cards&&entry.cards.length) appendMovieCards(entry.cards);
        });
        _restoringHistory = false;
    }

    var MIN_REPLY_MS = 700;

    async function sendRequest(q) {
        setChatBusy(true); hideSuggestions(); var t0 = Date.now();
        try {
            var r = await fetch(CHAT_API, {method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-Requested-With':'XMLHttpRequest'},credentials:'same-origin',body:JSON.stringify({message:q,session_id:sid()})});
            if (!r.ok) {
                throw new Error('HTTP ' + r.status);
            }
            var j = await r.json();
            var elapsed = Date.now()-t0;
            if (elapsed < MIN_REPLY_MS) await new Promise(function(res){setTimeout(res,MIN_REPLY_MS-elapsed);});
            var botText = (j&&j.response)?j.response:'Kh\u00f4ng c\u00f3 ph\u1ea3n h\u1ed3i.';
            var replies = (j&&j.quick_replies&&j.quick_replies.length)?j.quick_replies:null;
            var ui = (j&&j.ui)?j.ui:null;
            addMsg('bot', botText, true, {replies: replies, ui: ui});
            var cards = (j&&j.movie_cards&&j.movie_cards.length)?j.movie_cards:null;
            if (cards) appendMovieCards(cards);
            histAppend('bot', botText, cards, {replies: replies, ui: ui});
        } catch(e) {
            var elapsed2 = Date.now()-t0;
            if (elapsed2 < MIN_REPLY_MS) await new Promise(function(res){setTimeout(res,MIN_REPLY_MS-elapsed2);});
            addMsg('bot','Hệ thống tạm thời bận. Vui lòng thử lại.');
        } finally { setChatBusy(false); showSuggestions(); }
    }

    function sendText(q) { if(chatBusy||!q) return; addMsg('user',q); sendRequest(q); }

    async function send() {
        if (chatBusy) return;
        if (!i||!i.value.trim()) return;
        var q = i.value.trim(); i.value=''; hideSuggestions(); sendText(q);
    }

    async function doReset() {
        if (chatBusy) return;
        if (!confirm('Xóa toàn bộ lịch sử chat?')) return;
        histClear(); if(m) m.innerHTML=''; hideSuggestions();
        try { await fetch(RESET_API,{method:'POST',headers:{'Content-Type':'application/json'},credentials:'same-origin',body:JSON.stringify({session_id:sid()})}); } catch(e) {}
        var w=document.createElement('div'); w.textContent='Xin chào! Bạn có thể tìm phim, xem suất chiếu, kiểm tra ghế trống.';
        w.style.cssText='padding:8px;margin-bottom:8px;background:#eef5ff;';
        m.appendChild(w); showSuggestions();
    }

    if (m && m.children.length===0) {
        var _hist = histLoad();
        if (_hist && _hist.length>0) { restoreHistory(); }
        else {
            var w0=document.createElement('div'); w0.textContent='Xin chào! Bạn có thể tìm phim, xem suất chiếu, kiểm tra ghế trống.';
            w0.style.cssText='padding:8px;margin-bottom:8px;background:#eef5ff;'; m.appendChild(w0); showSuggestions();
        }
    }

    if (i) i.addEventListener('input', function(){ if(i.value.trim()){hideSuggestions();}else{showSuggestions();} });
    if (rb) rb.addEventListener('click', doReset);
    if (t) t.addEventListener('click', function(){
        if (!p) return;
        var opening = (p.style.display==='none'||p.style.display==='');
        p.style.display = opening ? 'block' : 'none';
        if (opening) {
            var hist = histLoad();
            if (hist&&hist.length>0) { if(m&&m.children.length===0) restoreHistory(); }
            else { showSuggestions(); }
        }
    });
    if (c) c.addEventListener('click', function(){ if(p) p.style.display='none'; });
    if (s) s.addEventListener('click', send);
    if (i) i.addEventListener('keydown', function(e){ if(e.key==='Enter'){e.preventDefault();send();} });
});
</script>
