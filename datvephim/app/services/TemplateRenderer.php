<?php

declare(strict_types=1);

namespace App\Services;

final class TemplateRenderer
{
    public function render(string $templateFile, array $replace = []): string
    {
        $path = BASE_PATH . '/resources/views/site/' . $templateFile;
        if (!is_file($path)) {
            return 'Template not found';
        }

        $html = (string) file_get_contents($path);
        $html = $this->rewriteLinks($html);

        foreach ($replace as $needle => $content) {
            $html = str_replace($needle, $content, $html);
        }

        return $html;
    }

    private function rewriteLinks(string $html): string
    {
        $map = [
            'index.html' => url('/'),
            'movie-page-full.html' => url('/movie/5'),
            'book1.html' => url('/booking/step-1?movie_id=5'),
            'book2.html' => url('/booking/step-2'),
            'book3-buy.html' => url('/booking/step-3'),
            'book3-reserve.html' => url('/booking/step-3'),
            'login.html' => url('/?open_login=1'),
        ];

        foreach ($map as $from => $to) {
            $html = str_replace('href="' . $from . '"', 'href="' . htmlspecialchars($to, ENT_QUOTES, 'UTF-8') . '"', $html);
            $html = str_replace("href='" . $from . "'", "href='" . htmlspecialchars($to, ENT_QUOTES, 'UTF-8') . "'", $html);
            $html = str_replace("action='" . $from . "'", "action='" . htmlspecialchars($to, ENT_QUOTES, 'UTF-8') . "'", $html);
        }

        $html = preg_replace_callback(
            '/\b(href|src)=("|\')((?!https?:|\/\/|#|\/|mailto:|tel:)([^"\']+))\2/i',
            static function (array $m): string {
                $attr = $m[1];
                $quote = $m[2];
                $path = ltrim($m[3], './');
                return $attr . '=' . $quote . htmlspecialchars(url('/resources/views/site/' . $path), ENT_QUOTES, 'UTF-8') . $quote;
            },
            $html
        ) ?? $html;

        return $html;
    }

    public function replaceBetween(string $html, string $startMarker, string $endMarker, string $replacement): string
    {
        $startPos = strpos($html, $startMarker);
        if ($startPos === false) {
            return $html;
        }

        $endPos = strpos($html, $endMarker, $startPos + strlen($startMarker));
        if ($endPos === false) {
            return $html;
        }

        return substr($html, 0, $startPos)
            . $replacement
            . substr($html, $endPos);
    }

    public function injectSiteLoginOverlay(string $html, array $options = []): string
    {
        if (strpos($html, 'SITE_THEME_ASSET_BASE') === false) {
            $headClose = stripos($html, '<head');
            if ($headClose !== false) {
                $gt = strpos($html, '>', $headClose);
                if ($gt !== false) {
                    $base = json_encode(rtrim(url('/resources/views/site'), '/'));
                    $snippet = '<script>window.SITE_THEME_ASSET_BASE=' . $base . ';</script>';
                    $html = substr($html, 0, $gt + 1) . $snippet . substr($html, $gt + 1);
                }
            }
        }

        $returnOnError = (string) ($options['return_on_error'] ?? url('/?open_login=1'));
        $siteError = (string) ($options['site_error'] ?? '');
        $openLogin = !empty($options['open_login']);
        $openRegister = !empty($options['open_register']);
        $authUserName = trim((string) ($options['auth_user_name'] ?? ''));
        $signInButton = '<a href="#" class="btn btn--sign login-window">Sign in</a>';
        if ($authUserName !== '') {
            $signedLabel = htmlspecialchars(mb_strtoupper($authUserName), ENT_QUOTES, 'UTF-8');
            $logoutAction = htmlspecialchars(url('/logout'), ENT_QUOTES, 'UTF-8');
            $authMenu = '<ul class="auth__function">'
                . '<li><a href="javascript:void(0)" class="auth__function-item">Profile</a></li>'
                . '<li><form method="post" action="' . $logoutAction . '" style="margin:0;"><button type="submit" class="auth__function-item" style="background:transparent;border:0;padding:0;text-align:left;width:100%;cursor:pointer;">Logout</button></form></li>'
                . '</ul>';
            $signedInButton = '<div class="auth auth--home">'
                . '<div class="auth__show"><span class="auth__image"><img alt="" src="' . htmlspecialchars(url('/resources/views/site/images/client-photo/auth.png'), ENT_QUOTES, 'UTF-8') . '"></span></div>'
                . '<a href="#" class="btn btn--sign btn--singin">' . $signedLabel . '</a>'
                . $authMenu
                . '</div>';
            $html = preg_replace(
                '~<a href="#" class="btn btn--sign btn--singin">\s*.*?\s*</a>~s',
                '<a href="#" class="btn btn--sign btn--singin">' . $signedLabel . '</a>',
                $html
            ) ?? $html;
            $html = preg_replace(
                '~<ul class="auth__function">.*?</ul>~s',
                $authMenu,
                $html
            ) ?? $html;
            $html = str_replace(
                '<a href="#" class="btn btn--sign login-window">Sign in</a>',
                $signedInButton,
                $html
            );
        } else {
            $html = preg_replace(
                '~<div class="auth auth--home">.*?</div>\s*</div>~s',
                $signInButton,
                $html,
                1
            ) ?? $html;
            $html = preg_replace(
                '~<a href="#" class="btn btn--sign btn--singin">\s*.*?\s*</a>~s',
                $signInButton,
                $html
            ) ?? $html;
            $html = preg_replace(
                '~<ul class="auth__function">.*?</ul>~s',
                '',
                $html
            ) ?? $html;
        }

        $actionLogin = htmlspecialchars(url('/login'), ENT_QUOTES, 'UTF-8');
        $actionRegister = htmlspecialchars(url('/register'), ENT_QUOTES, 'UTF-8');
        $returnUrl = htmlspecialchars($returnOnError, ENT_QUOTES, 'UTF-8');
        $errorBlock = $siteError !== ''
            ? '<p class="inv-em alert alert-danger" style="margin-top:14px;margin-bottom:0;">'
            . '<span class="icon-warning"></span>'
            . htmlspecialchars($siteError, ENT_QUOTES, 'UTF-8')
            . ' <a class="close" data-dismiss="alert" href="#" aria-hidden="true"></a></p>'
            : '';

        $newForm = '<form id="login-form" class="login" method="post" action="' . $actionLogin . '" novalidate>'
            . '<input type="hidden" name="return_url" value="' . $returnUrl . '">'
            . '<p class="login__title">sign in <br><span class="login-edition">welcome to A.Movie</span></p>'
            . '<div class="social social--colored">'
            . '<a href="#" class="social__variant fa fa-facebook"></a>'
            . '<a href="#" class="social__variant fa fa-twitter"></a>'
            . '<a href="#" class="social__variant fa fa-tumblr"></a>'
            . '</div>'
            . '<p class="login__tracker">or</p>'
            . '<div class="field-wrap">'
            . '<input type="text" name="identity" placeholder="Email / phone / username" class="login__input" autocomplete="username" required>'
            . '<input type="password" name="password" placeholder="Password" class="login__input" autocomplete="current-password" required>'
            . '<input type="checkbox" id="login-informed" class="login__check styled">'
            . '<label for="login-informed" class="login__check-info">remember me</label>'
            . '</div>'
            . '<div class="login__control">'
            . '<button type="submit" class="btn btn-md btn--warning btn--wider">sign in</button>'
            . '<a href="#" class="login__tracker form__tracker">Forgot password?</a>'
            . '<a href="#" class="login__tracker form__tracker" id="link-to-register">Chua co tai khoan? Dang ky</a>'
            . '</div>'
            . $errorBlock
            . '</form>'
            . '<form id="register-form" class="login" method="post" action="' . $actionRegister . '" novalidate style="display:none;">'
            . '<input type="hidden" name="return_url" value="' . $returnUrl . '">'
            . '<p class="login__title">sign up <br><span class="login-edition">create your account</span></p>'
            . '<div class="social social--colored">'
            . '<a href="#" class="social__variant fa fa-facebook"></a>'
            . '<a href="#" class="social__variant fa fa-twitter"></a>'
            . '<a href="#" class="social__variant fa fa-tumblr"></a>'
            . '</div>'
            . '<p class="login__tracker">or</p>'
            . '<div class="field-wrap">'
            . '<input type="text" name="name" placeholder="Ho ten" class="login__input" autocomplete="name" required>'
            . '<input type="email" name="email" placeholder="Email" class="login__input" autocomplete="email" required>'
            . '<input type="text" name="username" placeholder="Ten dang nhap (tuy chon)" class="login__input" autocomplete="username">'
            . '<input type="text" name="phone" placeholder="So dien thoai (tuy chon)" class="login__input" autocomplete="tel">'
            . '<input type="password" name="password" placeholder="Mat khau" class="login__input" autocomplete="new-password" required>'
            . '<input type="password" name="password_confirmation" placeholder="Nhap lai mat khau" class="login__input" autocomplete="new-password" required>'
            . '</div>'
            . '<div class="login__control">'
            . '<button type="submit" class="btn btn-md btn--warning btn--wider">sign up</button>'
            . '<a href="#" class="login__tracker form__tracker" id="link-to-login">Da co tai khoan? Dang nhap</a>'
            . '</div>'
            . $errorBlock
            . '</form>';

        $pattern = '#<form\s+id="login-form"\s+class="login"\s+method=\'get\'\s+novalidate=\'\'>.*?</form>#s';
        $html = preg_replace($pattern, $newForm, $html, 1) ?? $html;

        $ol = $openLogin ? 'true' : 'false';
        $or = $openRegister ? 'true' : 'false';
        $chatApi = json_encode(url('/api/chat'));
        $chatWidget = '<style id="chatbot-typing-css">@keyframes chatbot-typing-bounce{0%,80%,100%{opacity:.35;transform:translateY(0);}40%{opacity:1;transform:translateY(-4px);}}'
            . '.chatbot-typing-dot{display:inline-block;width:7px;height:7px;border-radius:50%;background:#666;animation:chatbot-typing-bounce 1.15s infinite ease-in-out;vertical-align:middle}'
            . '.chatbot-typing-dot:nth-child(2){animation-delay:.18s}.chatbot-typing-dot:nth-child(3){animation-delay:.36s}'
            . '#chatbot-suggestions{display:none;flex-wrap:wrap;gap:6px;padding:6px 8px 4px;border-top:1px solid #f0f0f0;background:#fff;min-height:40px;}'
            . '.chatbot-chip{display:inline-block;padding:5px 10px;border-radius:16px;border:1px solid #f5c518;background:#fffbea;color:#6b4f00;font-size:11px;font-weight:600;cursor:pointer;white-space:nowrap;transition:background .15s,transform .1s;line-height:1.4;}'
            . '.chatbot-chip:hover{background:#f5c518;color:#1a1200;transform:translateY(-1px);}'
            . '.chatbot-movie-row{width:100%;}'
            . '.chatbot-movie-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;}'
            . '.chatbot-movie-grid--single{display:block;}'
            . '.chatbot-movie-card{background:#fff;border-radius:14px;overflow:hidden;box-shadow:0 6px 18px rgba(0,0,0,.12);border:1px solid rgba(0,0,0,.06);transition:transform .15s ease,box-shadow .15s ease;}'
            . '.chatbot-movie-card:hover{transform:translateY(-2px);box-shadow:0 10px 24px rgba(0,0,0,.16);}'
            . '.chatbot-movie-card--hero{display:flex;flex-direction:column;border:1px solid #e8e8e8;border-radius:16px;box-shadow:0 6px 20px rgba(0,0,0,.1);overflow:hidden;}'
            . '.chatbot-movie-card--hero:hover{transform:translateY(-1px);box-shadow:0 10px 26px rgba(0,0,0,.12);}'
            . '.chatbot-movie-hero-top{display:flex;flex-direction:row;align-items:stretch;gap:12px;padding:12px 12px 8px;min-width:0;}'
            . '.chatbot-movie-hero-main{flex:1;min-width:0;display:flex;flex-direction:column;gap:6px;justify-content:flex-start;}'
            . '.chatbot-movie-card--hero .chatbot-movie-poster-wrap{position:relative;flex:0 0 38%;width:38%;max-width:128px;min-width:96px;height:auto;min-height:148px;border-radius:12px;overflow:hidden;background:linear-gradient(140deg,#ff6b35 0%,#f7931e 40%,#9b59b6 100%);}'
            . '.chatbot-movie-card--hero .chatbot-movie-poster-wrap img{width:100%;height:100%;min-height:148px;object-fit:cover;display:block;}'
            . '.chatbot-movie-card--hero .chatbot-movie-badge{font-size:8px;padding:4px 6px;left:4px;right:4px;bottom:4px;}'
            . '.chatbot-movie-card--hero .chatbot-movie-title{font-size:14px;line-height:1.35;-webkit-line-clamp:4;max-height:none;}'
            . '.chatbot-movie-highlight{display:block;word-break:break-word;overflow-wrap:anywhere;font-size:13px;font-weight:800;color:#e73c2c;line-height:1.4;margin-top:2px;}'
            . '.chatbot-movie-highlight small{display:inline;font-weight:600;font-size:11px;color:#999;text-decoration:line-through;margin-left:6px;}'
            . '.chatbot-movie-hero-main .chatbot-movie-meta{margin-top:0;font-size:11px;color:#555;line-height:1.45;word-break:break-word;}'
            . '.chatbot-movie-stars-wrap{display:flex;flex-direction:column;align-items:flex-start;gap:5px;width:100%;min-width:0;margin-top:4px;}'
            . '.chatbot-movie-card--hero .chatbot-movie-stars{font-size:13px;line-height:1.2;letter-spacing:2px;white-space:nowrap;}'
            . '.chatbot-movie-card--hero .chatbot-movie-review-hint{font-size:10px;color:#888;font-weight:500;line-height:1.35;margin:0;max-width:100%;word-break:break-word;}'
            . '.chatbot-movie-hero-main .chatbot-movie-stars{margin-top:0;}'
            . '.chatbot-movie-review-hint{font-size:10px;color:#888;margin-left:6px;font-weight:500;}'
            . '.chatbot-movie-poster-wrap{position:relative;height:118px;background:linear-gradient(140deg,#ff6b35 0%,#f7931e 40%,#9b59b6 100%);}'
            . '.chatbot-movie-poster-wrap img{width:100%;height:100%;object-fit:cover;display:block;}'
            . '.chatbot-movie-badge{position:absolute;bottom:6px;left:6px;right:6px;font-size:9px;font-weight:800;line-height:1.2;padding:5px 8px;border-radius:8px;background:linear-gradient(90deg,#e74c3c,#f39c12);color:#fff;text-align:center;box-shadow:0 2px 8px rgba(0,0,0,.22);}'
            . '.chatbot-movie-body{padding:8px 9px 10px;}'
            . '.chatbot-movie-title{font-weight:800;font-size:12px;line-height:1.25;color:#1a1a1a;max-height:2.55em;overflow:hidden;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;}'
            . '.chatbot-movie-meta{font-size:10px;color:#555;margin-top:4px;line-height:1.35;}'
            . '.chatbot-movie-stars{font-size:11px;color:#f5c518;letter-spacing:0;margin-top:4px;line-height:1.3;}'
            . '.chatbot-movie-actions{display:flex;flex-direction:column;gap:5px;margin-top:8px;}'
            . '.chatbot-movie-actions--hero{flex-direction:row;padding:0 12px 12px;margin-top:0;gap:8px;}'
            . '.chatbot-movie-actions--hero .chatbot-movie-btn{flex:1;padding:10px 8px;font-size:12px;border-radius:12px;}'
            . '.chatbot-movie-btn{display:block;text-align:center;padding:6px 8px;border-radius:10px;font-size:11px;font-weight:700;text-decoration:none;box-sizing:border-box;}'
            . '.chatbot-movie-btn--primary{background:linear-gradient(180deg,#ff9a56,#ff6b35);color:#fff;box-shadow:0 2px 8px rgba(255,107,53,.35);}'
            . '.chatbot-movie-btn--secondary{background:#fff;color:#444;border:1px solid #ddd;}'
            . '@media(max-width:300px){.chatbot-movie-grid{grid-template-columns:1fr;}}'
            . '@media(max-width:320px){.chatbot-movie-hero-top{flex-direction:column;align-items:stretch;}.chatbot-movie-card--hero .chatbot-movie-poster-wrap{max-width:none;width:100%;flex:none;min-height:180px;}}</style>'
            . '<div id="chatbot-float" style="position:fixed;right:18px;bottom:110px;z-index:10020;">'
            . '<button id="chatbot-toggle" type="button" style="width:54px;height:54px;border-radius:50%;border:0;background:#f5c518;color:#222;font-weight:700;box-shadow:0 4px 12px rgba(0,0,0,.25);">AI</button>'
            . '</div>'
            . '<div id="chatbot-panel" style="display:none;position:fixed;right:18px;bottom:175px;width:340px;max-width:92vw;height:440px;background:#fff;border:1px solid #ddd;z-index:10021;box-shadow:0 8px 24px rgba(0,0,0,.2);">'
            . '<div style="padding:10px 12px;background:#2f2a2e;color:#fff;font-weight:700;display:flex;align-items:center;">🎬 <span style="margin-left:6px;flex:1;">AI Tư vấn đặt vé</span>'
            . '<button id="chatbot-reset" type="button" title="Xóa lịch sử chat" style="border:0;background:transparent;color:#ccc;font-size:14px;line-height:1;padding:0 5px;cursor:pointer;opacity:.8;" onmouseover="this.style.opacity=1" onmouseout="this.style.opacity=.8">🔄</button>'
            . '<button id="chatbot-close" type="button" title="Thu gọn" style="border:0;background:transparent;color:#ccc;font-size:18px;line-height:1;padding:0 3px;cursor:pointer;opacity:.8;" onmouseover="this.style.opacity=1" onmouseout="this.style.opacity=.8">−</button>'
            . '</div>'
            . '<div id="chatbot-messages" style="height:268px;overflow:auto;padding:10px;font-size:13px;line-height:1.45;background:#fafafa;"></div>'
            . '<div id="chatbot-suggestions"></div>'
            . '<div style="padding:8px;border-top:1px solid #eee;background:#fff;">'
            . '<input id="chatbot-input" type="text" placeholder="Tim phim, suat chieu..." style="width:74%;height:34px;padding:0 8px;border:1px solid #ccc;">'
            . '<button id="chatbot-send" type="button" style="width:24%;height:34px;border:0;background:#f5c518;">Gui</button>'
            . '</div></div>';
        $script = '<script>document.addEventListener("DOMContentLoaded",function(){'
            . 'var lr=document.getElementById("link-to-register"),ll=document.getElementById("link-to-login");'
            . 'var lf=document.getElementById("login-form"),rf=document.getElementById("register-form");'
            . 'function showReg(){if(lf)lf.style.display="none";if(rf)rf.style.display="";}'
            . 'function showLog(){if(rf)rf.style.display="none";if(lf)lf.style.display="";}'
            . 'if(lr)lr.addEventListener("click",function(e){e.preventDefault();showReg();});'
            . 'if(ll)ll.addEventListener("click",function(e){e.preventDefault();showLog();});'
            . 'document.addEventListener("click",function(e){var t=e.target;var trigger=t&&t.closest?t.closest(".auth__show, .btn--singin"):null;'
            . 'if(trigger){e.preventDefault();var auth=trigger.closest(".auth");if(!auth)return;var menu=auth.querySelector(".auth__function");if(menu)menu.classList.toggle("open-function");return;}'
            . 'var inMenu=t&&t.closest?t.closest(".auth__function"):null;if(!inMenu){var all=document.querySelectorAll(".auth__function.open-function");for(var ai=0;ai<all.length;ai++){all[ai].classList.remove("open-function");}}});'
            . 'if((' . $ol . '||' . $or . ')){var o=document.querySelector(".overlay.overlay-hugeinc");'
            . 'if(o){o.classList.remove("close");o.classList.add("open");}'
            . 'if(' . $or . '&&lf&&rf){lf.style.display="none";rf.style.display="";}}'
            . 'var p=document.getElementById("chatbot-panel"),t=document.getElementById("chatbot-toggle"),c=document.getElementById("chatbot-close"),rb=document.getElementById("chatbot-reset"),s=document.getElementById("chatbot-send"),i=document.getElementById("chatbot-input"),m=document.getElementById("chatbot-messages"),sg=document.getElementById("chatbot-suggestions");'
            . 'var chatBusy=false,typingRow=null,_restoringHistory=false;'
            . 'var HIST_KEY="chatbot_hist_"+sid();'
            . 'function histLoad(){try{var d=localStorage.getItem(HIST_KEY);return d?JSON.parse(d):[];}catch(e){return [];}}'
            . 'function histSave(arr){try{localStorage.setItem(HIST_KEY,JSON.stringify(arr.slice(-30)));}catch(e){}}'
            . 'function histClear(){try{localStorage.removeItem(HIST_KEY);}catch(e){}}'
            . 'function histAppend(role,text,cards){var arr=histLoad();arr.push({role:role,text:text,cards:cards||null,ts:Date.now()});histSave(arr);}' 
            . 'var CHIPS=["Phim hành động hay tuần này","Phim tình cảm Hàn Quốc","Phim hoạt hình hay nhất tháng này","Phim đang chiếu hôm nay","Tư vấn phim cho gia đình cuối tuần","Phim kinh dị đặc sắc","Phim Mỹ bom tấn tháng này","Suất chiếu tối nay tại rạp CGV"];'
            . 'function showSuggestions(){if(!sg||chatBusy)return;var pool=CHIPS.slice();for(var ri=pool.length-1;ri>0;ri--){var rj=Math.floor(Math.random()*(ri+1));var rt=pool[ri];pool[ri]=pool[rj];pool[rj]=rt;}var picks=pool.slice(0,5);sg.innerHTML="";picks.forEach(function(q){var b=document.createElement("button");b.type="button";b.className="chatbot-chip";b.textContent=q;b.addEventListener("click",function(){if(chatBusy)return;if(i){i.value=q;i.focus();}hideSuggestions();});sg.appendChild(b);});sg.style.display="flex";}'
            . 'function hideSuggestions(){if(sg)sg.style.display="none";}'
            . 'function removeTypingIndicator(){if(typingRow&&typingRow.parentNode){typingRow.parentNode.removeChild(typingRow);}typingRow=null;}'
            . 'function showTypingIndicator(){if(!m)return;removeTypingIndicator();typingRow=document.createElement("div");typingRow.id="chatbot-typing-row";typingRow.style.marginBottom="10px";typingRow.style.textAlign="left";'
            . 'var bubble=document.createElement("div");bubble.style.display="inline-block";bubble.style.background="#e8e8e8";bubble.style.borderRadius="14px";bubble.style.padding="12px 16px";bubble.style.boxShadow="0 1px 2px rgba(0,0,0,.06)";'
            . 'for(var di=0;di<3;di++){var dot=document.createElement("span");dot.className="chatbot-typing-dot";if(di<2)dot.style.marginRight="5px";bubble.appendChild(dot);}'
            . 'typingRow.appendChild(bubble);var hint=document.createElement("div");hint.textContent="Đang soạn tin nhắn...";hint.style.fontSize="11px";hint.style.color="#888";hint.style.marginTop="5px";hint.style.paddingLeft="4px";typingRow.appendChild(hint);'
            . 'm.appendChild(typingRow);m.scrollTop=m.scrollHeight;}'
            . 'function setChatBusy(on){chatBusy=!!on;if(on){showTypingIndicator();}else{removeTypingIndicator();}'
            . 'if(i){i.disabled=chatBusy;i.style.opacity=chatBusy?"0.55":"1";i.style.cursor=chatBusy?"not-allowed":"text";}'
            . 'if(s){s.disabled=chatBusy;s.style.opacity=chatBusy?"0.55":"1";s.style.cursor=chatBusy?"not-allowed":"pointer";if(chatBusy){if(s.dataset._lbl===undefined)s.dataset._lbl=s.textContent;s.textContent="...";}else if(s.dataset._lbl!==undefined)s.textContent=s.dataset._lbl;}'
            . 'if(m){m.style.pointerEvents=chatBusy?"none":"auto";}}'
            . 'if(m&&m.children.length===0){var _hist=histLoad();if(_hist&&_hist.length>0){restoreHistory();}else{var w=document.createElement("div");w.textContent="Xin chao! Ban co the tim phim, xem suat chieu, kiem tra ghe trong.";w.style.padding="8px";w.style.marginBottom="8px";w.style.background="#eef5ff";m.appendChild(w);showSuggestions();}}'
            . 'function esc(s){return String(s).replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;").replace(/"/g,"&quot;");}'
            . 'function fmtBot(text){var h=esc(text).replace(/\\n/g,"<br>");h=h.replace(/((?:https?:\\/\\/|\\/)[^\\s<]+)/g,function(u){var href=u;if(u.charAt(0)==="/"){href=location.origin+u;}return "<a href=\\""+href+"\\" target=\\"_blank\\" style=\\"color:#1a73e8;text-decoration:underline;word-break:break-all;\\">"+u+"</a>";});return h;}'
            . 'function sendText(q){if(chatBusy||!q)return;addMsg("user",q);sendRequest(q);}'
            . 'function addDateChips(container,text){var ds=(text.match(/\\b\\d{4}-\\d{2}-\\d{2}\\b/g)||[]);if(ds.length===0)return;var unique=[];for(var k=0;k<ds.length;k++){if(unique.indexOf(ds[k])===-1){unique.push(ds[k]);}}if(unique.length===0)return;var wrap=document.createElement("div");wrap.style.marginTop="8px";for(var x=0;x<unique.length;x++){var b=document.createElement("button");b.type="button";b.textContent=unique[x];b.style.marginRight="6px";b.style.marginBottom="6px";b.style.border="1px solid #e0c46a";b.style.background="#fff7da";b.style.padding="4px 8px";b.style.borderRadius="14px";(function(v){b.addEventListener("click",function(){if(chatBusy)return;sendText(v);});})(unique[x]);wrap.appendChild(b);}container.appendChild(wrap);}'
            . 'function addMsg(role,text,_skipSave){if(!m)return;var d=document.createElement("div");d.style.marginBottom="8px";d.style.padding="8px";d.style.borderRadius="6px";d.style.whiteSpace="pre-line";if(role==="user"){d.style.background="#fff3cd";d.style.textAlign="right";d.textContent=text;}else{d.style.background="#f1f1f1";d.innerHTML=fmtBot(text);addDateChips(d,text);}m.appendChild(d);m.scrollTop=m.scrollHeight;if(!_skipSave&&!_restoringHistory){histAppend(role,text,null);}}'
            . 'function appendMovieCards(cards){if(!m||!cards||!cards.length)return;var row=document.createElement("div");row.className="chatbot-movie-row";if(cards.length===1){row.classList.add("chatbot-movie-row--single");}'
            . 'var grid=document.createElement("div");grid.className=cards.length===1?"chatbot-movie-grid chatbot-movie-grid--single":"chatbot-movie-grid";'
            . 'if(cards.length===1){var c=cards[0];var card=document.createElement("div");card.className="chatbot-movie-card chatbot-movie-card--hero";var top=document.createElement("div");top.className="chatbot-movie-hero-top";'
            . 'var pw=document.createElement("div");pw.className="chatbot-movie-poster-wrap";var im=document.createElement("img");im.alt="";im.onerror=function(){this.style.display="none";};if(c.poster_url){im.src=c.poster_url;}else{im.style.display="none";}pw.appendChild(im);'
            . 'if(c.badge){var bd=document.createElement("span");bd.className="chatbot-movie-badge";bd.textContent=c.badge;pw.appendChild(bd);}'
            . 'var main=document.createElement("div");main.className="chatbot-movie-hero-main";var tt=document.createElement("div");tt.className="chatbot-movie-title";tt.textContent=c.title||"";'
            . 'var hl=document.createElement("div");hl.className="chatbot-movie-highlight";var dura=c.duration?(c.duration+" phút · Ưu đãi đặt online"):"Ưu đãi đặt vé online";hl.appendChild(document.createTextNode(dura));'
            . 'if(c.release_date){var sm=document.createElement("small");sm.textContent=" KC "+c.release_date;hl.appendChild(sm);}'
            . 'var meta=document.createElement("div");meta.className="chatbot-movie-meta";var mp=[];if(c.genre)mp.push(c.genre);mp.push("Đặt vé online — chọn ghế ngay");meta.textContent=mp.join(" · ");'
            . 'var sw=document.createElement("div");sw.className="chatbot-movie-stars-wrap";var st=document.createElement("div");st.className="chatbot-movie-stars";st.textContent=new Array(6).join("★");var rh=document.createElement("div");rh.className="chatbot-movie-review-hint";rh.textContent="Kết quả khớp tìm kiếm";sw.appendChild(st);sw.appendChild(rh);'
            . 'main.appendChild(tt);main.appendChild(hl);main.appendChild(meta);main.appendChild(sw);top.appendChild(pw);top.appendChild(main);var act=document.createElement("div");act.className="chatbot-movie-actions chatbot-movie-actions--hero";'
            . 'var b1=document.createElement("a");b1.className="chatbot-movie-btn chatbot-movie-btn--primary";b1.href=c.booking_url||"#";b1.textContent="Đặt vé ngay";var b2=document.createElement("a");b2.className="chatbot-movie-btn chatbot-movie-btn--secondary";b2.href=c.detail_url||"#";b2.textContent="Xem chi tiết";'
            . 'act.appendChild(b1);act.appendChild(b2);card.appendChild(top);card.appendChild(act);grid.appendChild(card);}'
            . 'else{for(var ci=0;ci<cards.length;ci++){var c2=cards[ci];var card2=document.createElement("div");card2.className="chatbot-movie-card";var pw2=document.createElement("div");pw2.className="chatbot-movie-poster-wrap";var im2=document.createElement("img");im2.alt="";im2.onerror=function(){this.style.display="none";};if(c2.poster_url){im2.src=c2.poster_url;}else{im2.style.display="none";}pw2.appendChild(im2);'
            . 'if(c2.badge){var bd2=document.createElement("span");bd2.className="chatbot-movie-badge";bd2.textContent=c2.badge;pw2.appendChild(bd2);}'
            . 'var body=document.createElement("div");body.className="chatbot-movie-body";var tt2=document.createElement("div");tt2.className="chatbot-movie-title";tt2.textContent=c2.title||"";var meta2=document.createElement("div");meta2.className="chatbot-movie-meta";'
            . 'var mparts2=[];if(c2.genre)mparts2.push(c2.genre);if(c2.duration)mparts2.push(c2.duration+" phút");if(c2.release_date)mparts2.push(c2.release_date);meta2.textContent=mparts2.join(" · ");'
            . 'var st2=document.createElement("div");st2.className="chatbot-movie-stars";var n2=4+(ci%2);st2.textContent=new Array(n2+1).join("★")+new Array(6-n2).join("☆");'
            . 'var act2=document.createElement("div");act2.className="chatbot-movie-actions";var b1b=document.createElement("a");b1b.className="chatbot-movie-btn chatbot-movie-btn--primary";b1b.href=c2.booking_url||"#";b1b.textContent="Đặt vé";'
            . 'var b2b=document.createElement("a");b2b.className="chatbot-movie-btn chatbot-movie-btn--secondary";b2b.href=c2.detail_url||"#";b2b.textContent="Chi tiết";act2.appendChild(b1b);act2.appendChild(b2b);'
            . 'body.appendChild(tt2);body.appendChild(meta2);body.appendChild(st2);body.appendChild(act2);card2.appendChild(pw2);card2.appendChild(body);grid.appendChild(card2);}}'
            . 'row.appendChild(grid);m.appendChild(row);m.scrollTop=m.scrollHeight;}'
            . 'function restoreHistory(){var arr=histLoad();if(!arr||!arr.length)return;_restoringHistory=true;arr.forEach(function(entry){addMsg(entry.role,entry.text,true);if(entry.cards&&entry.cards.length){appendMovieCards(entry.cards);}});_restoringHistory=false;}'
            . 'function sid(){var k="chatbot_session_id";var v=localStorage.getItem(k);if(!v){v="s"+Math.random().toString(36).slice(2)+Date.now();localStorage.setItem(k,v);}return v;}'
            . 'var MIN_REPLY_MS=700;'
            . 'async function sendRequest(q){setChatBusy(true);hideSuggestions();var t0=Date.now();try{var r=await fetch(' . $chatApi . ',{method:"POST",headers:{"Content-Type":"application/json"},credentials:"same-origin",body:JSON.stringify({message:q,session_id:sid()})});var j=await r.json();var elapsed=Date.now()-t0;if(elapsed<MIN_REPLY_MS){await new Promise(function(res){setTimeout(res,MIN_REPLY_MS-elapsed);});}var botText=(j&&j.response)?j.response:"Khong co phan hoi.";addMsg("bot",botText,true);var cards=(j&&j.movie_cards&&j.movie_cards.length)?j.movie_cards:null;if(cards){appendMovieCards(cards);}histAppend("bot",botText,cards);}catch(e){var elapsed2=Date.now()-t0;if(elapsed2<MIN_REPLY_MS){await new Promise(function(res){setTimeout(res,MIN_REPLY_MS-elapsed2);});}addMsg("bot","He thong tam thoi ban. Vui long thu lai.");}finally{setChatBusy(false);showSuggestions();}}'
            . 'var chatResetApi=' . json_encode(url('/api/chat/reset')) . ';'
            . 'async function doReset(){if(chatBusy)return;if(!confirm("Xóa toàn bộ lịch sử chat?"))return;histClear();if(m){m.innerHTML="";}hideSuggestions();try{await fetch(chatResetApi,{method:"POST",headers:{"Content-Type":"application/json"},credentials:"same-origin",body:JSON.stringify({session_id:sid()})});}catch(e){}var w=document.createElement("div");w.textContent="Xin chao! Ban co the tim phim, xem suat chieu, kiem tra ghe trong.";w.style.padding="8px";w.style.marginBottom="8px";w.style.background="#eef5ff";m.appendChild(w);showSuggestions();}'
            . 'async function send(){if(chatBusy)return;if(!i||!i.value.trim())return;var q=i.value.trim();i.value="";hideSuggestions();sendText(q);}'
            . 'if(i)i.addEventListener("input",function(){if(i.value.trim()){hideSuggestions();}else{showSuggestions();}});'
            . 'if(rb)rb.addEventListener("click",doReset);'
            . 'if(t)t.addEventListener("click",function(){if(p){var opening=(p.style.display==="none"||p.style.display==="");p.style.display=opening?"block":"none";if(opening){var hist=histLoad();if(hist&&hist.length>0){if(m&&m.children.length===0){restoreHistory();}}else{showSuggestions();}}}});'
            . 'if(c)c.addEventListener("click",function(){if(p)p.style.display="none";});'
            . 'if(s)s.addEventListener("click",send);'
            . 'if(i)i.addEventListener("keydown",function(e){if(e.key==="Enter"){e.preventDefault();send();}});'
            . '});</script>';
        if (strpos($html, 'id="chatbot-float"') === false) {
            $html = preg_replace('#</body>#i', $chatWidget . $script . "\n</body>", $html, 1) ?? $html;
        } else {
            $html = preg_replace('#</body>#i', $script . "\n</body>", $html, 1) ?? $html;
        }

        return $html;
    }
}
