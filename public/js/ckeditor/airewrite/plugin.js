/**
 * Plugin CKEditor 4 "airewrite": nút "AI soạn lại" trên thanh công cụ.
 *
 * Mở hộp thoại chọn kiểu soạn lại + yêu cầu thêm, gửi HTML (phần đang bôi đen, hoặc toàn bộ nội dung)
 * lên endpoint admin.posts.ai-rewrite (Claude), rồi thay nội dung cũ bằng bản AI trả về.
 * Thay xong vẫn hoàn tác được bằng Ctrl+Z / nút Undo.
 *
 * Bài dài được chia theo khối HTML thành nhiều phần (mỗi phần ~CHUNK_LIMIT ký tự) gửi song song: gửi cả bài
 * một lần thì AI viết 2-3 phút, quá thời gian chờ của nginx/PHP-FPM (502) và vượt max_tokens.
 * Ảnh/video/iframe không gửi cho AI, giữ nguyên tại chỗ. Mọi phần xong mới thay nội dung; một phần lỗi => giữ bài cũ.
 *
 * Cấu hình: config.aiRewrite = { url, csrfToken, modes: { key: 'Nhãn hiển thị', ... } }
 * (modes lấy từ AnthropicService::REWRITE_MODES).
 */
(function () {
    var CHUNK_LIMIT = 4000;      // ký tự HTML mỗi phần gửi cho AI (~20-40 giây/phần)
    var SINGLE_LIMIT = 8000;     // một khối không chia nhỏ được (bảng, đoạn văn liền) dài hơn mức này thì giữ nguyên
    var CONCURRENCY = 3;         // số phần gửi cùng lúc
    // Khối không có chữ để soạn lại: giữ nguyên, không gửi cho AI.
    var KEEP_TAGS = { IMG: 1, IFRAME: 1, VIDEO: 1, AUDIO: 1, OBJECT: 1, EMBED: 1, OEMBED: 1, HR: 1, SCRIPT: 1, STYLE: 1 };
    // Khối không chia nhỏ: dài quá SINGLE_LIMIT thì giữ nguyên. Bảng dài được chia theo dòng (<tr>),
    // danh sách theo mục (<li>) — AI phải trả về đúng loại thẻ đó (kiểm tra ở STRICT_TAGS).
    var NO_SPLIT_TAGS = { PRE: 1 };
    var STRICT_TAGS = { tr: 'bảng', td: 'bảng', th: 'bảng', li: 'danh sách' };
    var MEDIA_RE = /<(img|iframe|video|audio|object|embed|oembed|figure|table|hr)\b/i;

    function firstTag(html) {
        var m = html.replace(/^(\s|<!--[\s\S]*?-->)+/, '').match(/^<([a-z0-9]+)/i);
        return m ? m[1].toLowerCase() : '';
    }

    // Có chữ thật (bỏ thẻ HTML và khoảng trắng/&nbsp;) thì mới đáng gửi cho AI.
    function hasText(html) {
        return (html || '').replace(/<[^>]*>/g, '').replace(/&nbsp;|\s/g, '') !== '';
    }

    function errorMessage(status, data) {
        if (status === 419) return 'Phiên đăng nhập đã hết hạn. Hãy copy nội dung đang soạn ra ngoài rồi tải lại trang.';
        if (status === 429) return 'Gọi AI quá nhiều lần, chờ khoảng 1 phút rồi thử lại.';
        // nginx chuyển trang lỗi 502/504 về Laravel bằng GET nên data.message là "GET method is not supported" — bỏ qua.
        if (status === 502 || status === 504) {
            return 'Máy chủ ngắt yêu cầu vì AI xử lý quá lâu (HTTP ' + status + '). Hãy bôi đen từng phần ngắn hơn rồi soạn lại.';
        }
        return (data && data.message) || ('Lỗi máy chủ (HTTP ' + status + ').');
    }

    function serialize(node) {
        if (node.nodeType === 1) return node.outerHTML;
        if (node.nodeType === 3) {
            var wrap = node.ownerDocument.createElement('div');
            wrap.appendChild(node.cloneNode());
            return wrap.innerHTML; // text đã escape &, <, >
        }
        if (node.nodeType === 8) return '<!--' + node.data + '-->';
        return '';
    }

    // Thẻ mở của một phần tử, vd '<div class="x">' (lấy từ bản sao không có con).
    function openTag(el) {
        var html = el.cloneNode(false).outerHTML;
        return html.slice(0, html.length - ('</' + el.localName + '>').length);
    }

    /**
     * Chia HTML thành các phần theo thứ tự: { html, send } — send=true là phần gửi cho AI (<= CHUNK_LIMIT ký tự,
     * gộp nhiều khối liền nhau), send=false là phần giữ nguyên (ảnh, thẻ mở/đóng của khối lớn bị chia bên trong...).
     * Ghép html (hoặc kết quả AI) của mọi phần theo thứ tự sẽ ra lại toàn bài.
     */
    function splitHtml(html) {
        if (html.length <= CHUNK_LIMIT) return { parts: [{ html: html, send: true }], skipped: 0 };

        var body = new DOMParser().parseFromString('<!DOCTYPE html><body>' + html, 'text/html').body;
        var segments = [], skipped = 0;

        (function collect(nodes) {
            for (var i = 0; i < nodes.length; i++) {
                var node = nodes[i], piece = serialize(node), tag = node.nodeType === 1 ? node.tagName : '';

                if (KEEP_TAGS[tag]) {
                    segments.push({ html: piece, kind: 'keep' });
                } else if (!hasText(piece)) {
                    // Khoảng trắng, <p>&nbsp;</p>: đi kèm phần đang gom; khối chỉ có ảnh/bảng rỗng thì giữ nguyên.
                    segments.push({ html: piece, kind: MEDIA_RE.test(piece) ? 'keep' : 'blank' });
                } else if (piece.length <= CHUNK_LIMIT) {
                    segments.push({ html: piece, kind: 'text' });
                } else if (NO_SPLIT_TAGS[tag] || node.nodeType !== 1 || node.childNodes.length < 2) {
                    if (piece.length <= SINGLE_LIMIT) {
                        segments.push({ html: piece, kind: 'text', alone: true });
                    } else {
                        segments.push({ html: piece, kind: 'keep' });
                        skipped++;
                    }
                } else {
                    // Khối lớn (div bọc cả bài, danh sách dài, đoạn văn nhiều dòng...): chia các con bên trong.
                    segments.push({ html: openTag(node), kind: 'keep' });
                    collect(node.childNodes);
                    segments.push({ html: '</' + node.localName + '>', kind: 'keep' });
                }
            }
        })(body.childNodes);

        var parts = [], current = null;
        segments.forEach(function (seg) {
            if (seg.kind === 'blank') {
                if (current) current.html += seg.html;
                else parts.push({ html: seg.html, send: false });
            } else if (seg.kind === 'keep') {
                current = null;
                parts.push({ html: seg.html, send: false });
            } else if (current && !seg.alone && current.html.length + seg.html.length <= CHUNK_LIMIT) {
                current.html += seg.html;
            } else {
                current = { html: seg.html, send: true };
                parts.push(current);
                if (seg.alone) current = null;
            }
        });

        return { parts: parts, skipped: skipped };
    }

    function callApi(cfg, payload) {
        return fetch(cfg.url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': cfg.csrfToken
            },
            body: JSON.stringify(payload)
        }).then(function (res) {
            return res.json().catch(function () { return {}; }).then(function (data) {
                if (!res.ok) throw new Error(errorMessage(res.status, data));
                if (!data.content) throw new Error('AI trả về nội dung rỗng.');
                return data.content;
            });
        });
    }

    // Gửi các phần cần soạn lại, tối đa CONCURRENCY phần cùng lúc; một phần lỗi thì dừng gửi tiếp và báo lỗi.
    function rewriteParts(cfg, parts, base, onProgress) {
        var queue = parts.filter(function (p) { return p.send; });
        var total = queue.length, next = 0, running = 0, done = 0, failed = false;

        return new Promise(function (resolve, reject) {
            function launch() {
                if (failed) return;
                if (next >= total) {
                    if (running === 0) resolve();
                    return;
                }
                var part = queue[next++];
                running++;
                callApi(cfg, {
                    content: part.html,
                    mode: base.mode,
                    instruction: base.instruction,
                    // Bài bị chia nhiều phần: mỗi phần là đoạn trích, AI không được thêm mở bài/kết bài.
                    fragment: base.fragment || parts.length > 1
                }).then(function (html) {
                    // Phần là các dòng bảng / mục danh sách mà AI trả về thẻ khác => ghép vào sẽ vỡ bảng/danh sách.
                    var wrapper = firstTag(part.html);
                    if (STRICT_TAGS[wrapper] && firstTag(html) !== wrapper) {
                        throw new Error('AI trả về sai cấu trúc ' + STRICT_TAGS[wrapper] + ', hãy thử lại.');
                    }
                    part.result = html;
                }).then(function () {
                    running--;
                    // Đã có phần lỗi: bỏ qua các phần về sau, không ghi đè thông báo lỗi bằng tiến độ.
                    if (failed) return;
                    onProgress(++done, total);
                    launch();
                }, function (err) {
                    if (failed) return;
                    failed = true;
                    reject(err);
                });
            }

            for (var i = 0; i < Math.min(CONCURRENCY, total); i++) launch();
        });
    }

    function rewrite(editor, payload, ranges) {
        var cfg = editor.config.aiRewrite || {};
        var split = splitHtml(payload.content);
        var total = split.parts.filter(function (p) { return p.send; }).length;
        var waitText = total > 1
            ? 'AI đang soạn lại nội dung (bài dài, chia ' + total + ' phần)...'
            : 'AI đang soạn lại nội dung, chờ chút...';
        var notification = editor.showNotification(waitText, 'progress', 0);

        // Khoá editor trong lúc chờ: nội dung không đổi thì vùng bôi đen đã lưu vẫn đúng chỗ để chèn lại.
        editor.setReadOnly(true);

        Promise.resolve()
            .then(function () {
                if (!total) throw new Error('Không có đoạn chữ nào soạn lại được (ảnh và khối quá dài được giữ nguyên).');
                return rewriteParts(cfg, split.parts, payload, function (done, count) {
                    if (count > 1) {
                        notification.update({ message: 'AI đang soạn lại nội dung: xong ' + done + '/' + count + ' phần...', progress: done / count });
                    }
                });
            })
            .then(function () {
                var html = split.parts.map(function (p) { return p.send ? p.result : p.html; }).join('');

                editor.setReadOnly(false);

                if (ranges) {
                    // Chỉ chèn được khi đang ở chế độ soạn thảo (không phải Source).
                    if (editor.mode !== 'wysiwyg') {
                        throw new Error('Editor đang ở chế độ Source nên không chèn được phần đã soạn lại. Hãy tắt Source rồi thử lại.');
                    }
                    editor.focus();
                    editor.getSelection().selectRanges(ranges);
                    editor.insertHtml(html); // thay đúng phần đã bôi đen, có điểm hoàn tác
                } else {
                    editor.setData(html); // setData tự lưu điểm hoàn tác trước và sau khi thay
                }

                notification.update({
                    type: 'success',
                    message: 'AI đã soạn lại xong'
                        + (split.skipped ? ' (giữ nguyên ' + split.skipped + ' khối quá dài)' : '')
                        + '. Hãy đọc lại trước khi lưu; bấm Ctrl+Z (Hoàn tác) nếu muốn quay về bản cũ.',
                    important: true,
                    duration: 10000
                });
            })
            .catch(function (err) {
                editor.setReadOnly(false);
                notification.update({
                    type: 'warning',
                    message: (err instanceof TypeError ? 'Không kết nối được máy chủ, hãy thử lại.' : err.message)
                        + ' Nội dung chưa bị thay đổi.',
                    important: true
                });
            });
    }

    CKEDITOR.plugins.add('airewrite', {
        requires: 'dialog,notification',

        init: function (editor) {
            var modes = (editor.config.aiRewrite || {}).modes || {};
            var modeItems = Object.keys(modes).map(function (key) { return [modes[key], key]; });

            editor.addCommand('aiRewrite', new CKEDITOR.dialogCommand('aiRewrite'));
            editor.ui.addButton('AiRewrite', {
                label: 'AI soạn lại',
                command: 'aiRewrite',
                toolbar: 'mode,20', // ngay sau nút Source
                icon: this.path + 'icons/airewrite.svg'
            });

            CKEDITOR.dialog.add('aiRewrite', function () {
                return {
                    title: 'AI soạn lại nội dung',
                    minWidth: 460,
                    minHeight: 220,
                    contents: [{
                        id: 'main',
                        elements: [
                            {
                                type: 'radio',
                                id: 'scope',
                                label: 'Phạm vi',
                                items: [['Phần đang bôi đen', 'selection'], ['Toàn bộ nội dung', 'all']],
                                'default': 'selection'
                            },
                            {
                                type: 'select',
                                id: 'mode',
                                label: 'Kiểu soạn lại',
                                items: modeItems,
                                'default': modeItems.length ? modeItems[0][1] : '',
                                inputStyle: 'width:100%'
                            },
                            {
                                type: 'textarea',
                                id: 'instruction',
                                label: 'Yêu cầu thêm cho AI (không bắt buộc)',
                                rows: 3
                            },
                            {
                                type: 'html',
                                html: '<div style="color:#6b7280;white-space:normal;line-height:1.5">'
                                    + 'AI giữ nguyên ảnh, bảng, liên kết, con số, ngày giờ, phần thưởng. '
                                    + 'Có thể hoàn tác bằng Ctrl+Z nếu không ưng.</div>'
                            }
                        ]
                    }],

                    onLoad: function () {
                        this.getContentElement('main', 'instruction').getInputElement()
                            .setAttribute('placeholder', 'VD: giọng văn kiếm hiệp hào hùng, nhấn mạnh phần thưởng đua top');
                    },

                    // Lấy phần bôi đen ngay khi mở hộp thoại (lúc này vùng chọn của editor đang được giữ lại).
                    onShow: function () {
                        var selection = editor.getSelection();
                        var html = selection ? editor.getSelectedHtml(true) : '';
                        var hasSelection = hasText(html);

                        this.aiSelectedHtml = hasSelection ? html : '';
                        this.aiRanges = hasSelection
                            ? selection.getRanges().map(function (range) { return range.clone(); })
                            : null;

                        var scope = this.getContentElement('main', 'scope');
                        scope.getElement()[hasSelection ? 'show' : 'hide']();
                        scope.setValue(hasSelection ? 'selection' : 'all');
                    },

                    onOk: function () {
                        var useSelection = this.getValueOf('main', 'scope') === 'selection' && !!this.aiSelectedHtml;
                        var content = useSelection ? this.aiSelectedHtml : editor.getData();

                        if (!hasText(content)) {
                            alert('Editor chưa có nội dung để soạn lại.');
                            return false;
                        }

                        rewrite(editor, {
                            content: content,
                            mode: this.getValueOf('main', 'mode'),
                            instruction: this.getValueOf('main', 'instruction'),
                            fragment: useSelection
                        }, useSelection ? this.aiRanges : null);
                    }
                };
            });
        }
    });
})();
