{{--
    CKEditor 4.11.4 (bản full, cùng bản admin cũ volam/admin/libs/ckeditor), tự host trong public/vendor/ckeditor/4.11.4.
    Dùng chung cho form bài viết và content block:
        @include('admin.partials.ckeditor', ['id' => 'content', 'height' => 480, 'postStyles' => true])
    - postStyles: vùng soạn thảo dùng cùng kiểu chữ + độ rộng cột với trang tin tức (soạn sao hiện vậy).
    - Nút "AI soạn lại" (plugin public/js/ckeditor/airewrite) gọi route admin.posts.ai-rewrite.
    - Ảnh (tab "Tải lên" của hộp thoại Ảnh, dán/kéo thả ảnh) upload lên CDN qua route admin.posts.upload-image.
    Lấy instance từ JS: CKEDITOR.instances[id].
--}}
@php
    $id = $id ?? 'content';
    $height = $height ?? 400;
    $postStyles = $postStyles ?? false;
    $aiModes = array_map(fn ($mode) => $mode['label'], \App\Services\AnthropicService::REWRITE_MODES);
@endphp

@once
    <style>
        /* Nút AI soạn lại: hiện chữ cạnh icon (giống nút Source) cho dễ thấy. */
        .cke_button__airewrite_label { display: inline; font-weight: 600; color: #4338ca; }
        /* Tailwind forms của admin đặt appearance:none cho radio/checkbox, reset của CKEditor lại xoá viền/nền
           => ô chọn trong các hộp thoại CKEditor bị vô hình. Trả lại ô chọn mặc định của trình duyệt. */
        .cke_dialog input[type=radio],
        .cke_dialog input[type=checkbox] { appearance: auto; -webkit-appearance: auto; }
    </style>
    <script src="{{ asset('vendor/ckeditor/4.11.4/ckeditor.js') }}"></script>
    <script>
        CKEDITOR.plugins.addExternal('airewrite', '{{ asset('js/ckeditor/airewrite') }}/',
            'plugin.js?v={{ @filemtime(public_path('js/ckeditor/airewrite/plugin.js')) }}');

        // Bảng mới mặc định rộng 100% cột (mặc định gốc của CKEditor là 500px, tràn trên mobile).
        CKEDITOR.on('dialogDefinition', function (evt) {
            if (evt.data.name === 'table') {
                evt.data.definition.getContents('info').get('txtWidth')['default'] = '100%';
            }
        });
    </script>
@endonce

<script>
    (function () {
        var csrfToken = document.querySelector('meta[name=csrf-token]').content;

        CKEDITOR.replace(@json($id), {
            language: 'vi',
            height: {{ (int) $height }},
            extraPlugins: 'airewrite',
            // flash/forms: không dùng trong bài viết; scayt/wsc: dịch vụ kiểm tra chính tả bên ngoài (gửi nội dung
            // ra ngoài, bản miễn phí đã ngừng); smiley: ảnh mặt cười trỏ về domain admin nên hiện lỗi trên website.
            removePlugins: 'flash,forms,scayt,wsc,smiley',
            // Tắt lọc nội dung (ACF) để giữ nguyên HTML các bài cũ soạn bằng CKEditor 5 (figure, class, oembed...).
            allowedContent: true,
            // Không đổi chữ tiếng Việt có dấu thành entity (&agrave;, &ecirc;...) khi lưu.
            entities: false,

            filebrowserImageUploadUrl: @json(route('admin.posts.upload-image')),
            imageUploadUrl: @json(route('admin.posts.upload-image')),
            fileTools_requestHeaders: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },

            aiRewrite: {
                url: @json(route('admin.posts.ai-rewrite')),
                csrfToken: csrfToken,
                modes: @json($aiModes)
            },

            @if ($postStyles)
            contentsCss: [
                '{{ asset('css/ckeditor5-content-43.3.1.css') }}',
                '{{ asset('css/post-content-editor.css') }}?v={{ @filemtime(public_path('css/post-content-editor.css')) }}'
            ],
            bodyClass: 'ck-content post-content',
            @endif

            on: {
                pluginsLoaded: function (evt) {
                    // Ảnh chèn qua hộp thoại có style="width:..;height:.." cố định: trên mobile max-width:100% thu
                    // nhỏ chiều rộng nhưng giữ chiều cao => ảnh bị méo. Còn width thì bỏ height để ảnh tự giữ tỉ lệ.
                    evt.editor.dataProcessor.htmlFilter.addRules({
                        elements: {
                            img: function (el) {
                                var styles = CKEDITOR.tools.parseCssText(el.attributes.style || '', true);
                                if (styles.width && styles.height) {
                                    delete styles.height;
                                    el.attributes.style = CKEDITOR.tools.writeCssText(styles);
                                }
                            }
                        }
                    });
                }
            }
        });
    })();
</script>
