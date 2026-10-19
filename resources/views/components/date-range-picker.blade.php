@props([
    'from',               // Carbon — ngày bắt đầu đang chọn
    'to',                 // Carbon — ngày kết thúc đang chọn
    'max' => null,        // Carbon — ngày muộn nhất được chọn (mặc định: hôm nay giờ VN)
    'maxDays' => null,    // int — số ngày tối đa của một khoảng (null = không giới hạn)
    'nameFrom' => 'from',
    'nameTo' => 'to',
])

{{--
    Bộ chọn khoảng ngày: preset bên trái, 2 lịch tháng bên phải, Áp dụng → gán
    vào 2 input ẩn (Y-m-d) và submit form chứa nó. Ngày sau `max` bị khoá; khi
    đã chọn ngày đầu, ngày vượt `maxDays` cũng bị khoá.
--}}

@php
    $max = ($max ?? \Carbon\CarbonImmutable::now('Asia/Ho_Chi_Minh'))->toImmutable()->startOfDay();
    $lastMonth = $max->subMonthNoOverflow();
    $presets = [
        ['label' => 'Hôm nay',     'from' => $max,                   'to' => $max],
        ['label' => 'Hôm qua',     'from' => $max->subDay(),         'to' => $max->subDay()],
        ['label' => '7 ngày qua',  'from' => $max->subDays(6),       'to' => $max],
        ['label' => '30 ngày qua', 'from' => $max->subDays(29),      'to' => $max],
        ['label' => 'Tháng này',   'from' => $max->startOfMonth(),   'to' => $max],
        ['label' => 'Tháng trước', 'from' => $lastMonth->startOfMonth(), 'to' => $lastMonth->endOfMonth()->startOfDay()],
        ['label' => '90 ngày qua', 'from' => $max->subDays(89),      'to' => $max],
    ];
    $config = [
        'from' => $from->format('Y-m-d'),
        'to' => $to->format('Y-m-d'),
        'max' => $max->format('Y-m-d'),
        'maxDays' => $maxDays,
        'presets' => array_map(fn ($p) => ['label' => $p['label'], 'from' => $p['from']->format('Y-m-d'), 'to' => $p['to']->format('Y-m-d')], $presets),
    ];
@endphp

<div x-data="dateRangePicker(@js($config))" class="relative w-full sm:w-auto" @keydown.escape.window="close()" @click.outside="close()">
    <input type="hidden" name="{{ $nameFrom }}" :value="from" value="{{ $config['from'] }}">
    <input type="hidden" name="{{ $nameTo }}" :value="to" value="{{ $config['to'] }}">

    {{-- Nút mở --}}
    <button type="button" @click="toggle()"
            class="inline-flex w-full sm:w-auto items-center justify-between sm:justify-start gap-2 rounded-lg border bg-white px-3 py-2 text-sm text-gray-700 shadow-sm transition hover:border-gray-400"
            :class="open ? 'border-emerald-500 ring-2 ring-emerald-100' : 'border-gray-300'">
        <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
        </svg>
        <span x-text="buttonLabel()">{{ $from->format('d/m/Y') }} – {{ $to->format('d/m/Y') }}</span>
        <svg class="w-4 h-4 text-gray-400 transition" :class="open && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
        </svg>
    </button>

    {{-- Popover --}}
    <div x-show="open" x-cloak x-transition.opacity.duration.100ms
         class="absolute left-0 top-full z-50 mt-2 w-[calc(100vw-2rem)] max-w-[780px] rounded-xl border border-gray-200 bg-white shadow-xl">
        <div class="flex flex-col md:flex-row">
            {{-- Preset --}}
            <div class="flex gap-1 overflow-x-auto border-b border-gray-100 p-2 md:block md:w-52 md:shrink-0 md:space-y-1 md:border-b-0 md:border-r">
                <template x-for="p in presets" :key="p.label">
                    <button type="button" @click="pickPreset(p)"
                            class="flex w-full shrink-0 items-center justify-between gap-2 whitespace-nowrap rounded-lg px-3 py-2 text-left transition"
                            :class="isPreset(p) ? 'bg-emerald-50 text-emerald-700' : 'text-gray-700 hover:bg-gray-50'">
                        <span>
                            <span class="block text-sm font-medium" x-text="p.label"></span>
                            <span class="block text-xs" :class="isPreset(p) ? 'text-emerald-600' : 'text-gray-400'" x-text="presetRange(p)"></span>
                        </span>
                        <svg x-show="isPreset(p)" class="hidden w-4 h-4 shrink-0 md:block" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                        </svg>
                    </button>
                </template>
            </div>

            {{-- Ô nhập + lịch --}}
            <div class="min-w-0 flex-1 p-4">
                <div class="mb-4 flex items-center gap-2">
                    <input type="text" x-model="startText" @focus="focus = 'start'" @change="typed('start')" @keydown.enter.prevent="typed('start')"
                           placeholder="dd/mm/yyyy" inputmode="numeric"
                           class="w-full min-w-0 rounded-lg text-sm shadow-sm"
                           :class="focus === 'start' ? 'border-emerald-500 ring-2 ring-emerald-100 focus:border-emerald-500 focus:ring-emerald-100' : 'border-gray-300 focus:border-emerald-500 focus:ring-emerald-100'">
                    <svg class="w-4 h-4 shrink-0 text-gray-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                    </svg>
                    <input type="text" x-model="endText" @focus="focus = 'end'" @change="typed('end')" @keydown.enter.prevent="typed('end')"
                           placeholder="dd/mm/yyyy" inputmode="numeric"
                           class="w-full min-w-0 rounded-lg text-sm shadow-sm"
                           :class="focus === 'end' ? 'border-emerald-500 ring-2 ring-emerald-100 focus:border-emerald-500 focus:ring-emerald-100' : 'border-gray-300 focus:border-emerald-500 focus:ring-emerald-100'">
                </div>

                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    <template x-for="(month, mi) in months()" :key="month.key">
                        <div :class="mi === 1 && 'hidden md:block'">
                            <div class="mb-2 flex items-center justify-between text-gray-400">
                                <div class="flex w-14">
                                    <template x-if="mi === 0">
                                        <span class="flex">
                                            <button type="button" @click="shift(-12)" class="rounded p-1 hover:bg-gray-100 hover:text-gray-700" title="Năm trước">«</button>
                                            <button type="button" @click="shift(-1)" class="rounded p-1 hover:bg-gray-100 hover:text-gray-700" title="Tháng trước">‹</button>
                                        </span>
                                    </template>
                                </div>
                                <span class="text-sm font-semibold text-gray-800" x-text="month.label"></span>
                                <div class="flex w-14 justify-end">
                                    <template x-if="mi === 1 || window.innerWidth < 768">
                                        <span class="flex">
                                            <button type="button" @click="shift(1)" class="rounded p-1 hover:bg-gray-100 hover:text-gray-700" title="Tháng sau">›</button>
                                            <button type="button" @click="shift(12)" class="rounded p-1 hover:bg-gray-100 hover:text-gray-700" title="Năm sau">»</button>
                                        </span>
                                    </template>
                                </div>
                            </div>
                            <div class="grid grid-cols-7 text-center text-xs text-gray-400">
                                <template x-for="w in ['T2','T3','T4','T5','T6','T7','CN']" :key="w"><div class="py-1.5" x-text="w"></div></template>
                            </div>
                            <div class="grid grid-cols-7 gap-y-1 text-center text-sm" @mouseleave="hover = null">
                                <template x-for="cell in month.cells" :key="cell.date">
                                    <div class="flex justify-center" :class="cellBand(cell)">
                                        <button type="button" @click="pick(cell)" @mouseenter="hover = cell.date"
                                                :disabled="isDisabled(cell)"
                                                class="h-9 w-9 rounded-lg transition"
                                                :class="cellClass(cell)"
                                                x-text="cell.day"></button>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        {{-- Chân --}}
        <div class="flex items-center justify-between gap-3 border-t border-gray-100 px-4 py-3">
            <span class="text-xs text-gray-500" x-text="footerText()"></span>
            <div class="flex gap-2">
                <button type="button" @click="close()" class="btn btn-secondary">Đóng</button>
                <button type="button" @click="apply()" :disabled="!draftStart" class="btn btn-success">Áp dụng</button>
            </div>
        </div>
    </div>
</div>

@once
    <script>
        window.dateRangePicker = function (cfg) {
            const DAY = 86400000;
            const parse = s => { const [y, m, d] = s.split('-').map(Number); return new Date(Date.UTC(y, m - 1, d)); };
            const iso = d => d.toISOString().slice(0, 10);
            const addDays = (s, n) => iso(new Date(parse(s).getTime() + n * DAY));
            const vn = s => s ? s.split('-').reverse().join('/') : '';
            const span = (a, b) => Math.round((parse(b) - parse(a)) / DAY) + 1;

            return {
                open: false,
                from: cfg.from, to: cfg.to, max: cfg.max, maxDays: cfg.maxDays, presets: cfg.presets,
                draftStart: cfg.from, draftEnd: cfg.to,
                startText: vn(cfg.from), endText: vn(cfg.to),
                focus: 'start', hover: null,
                view: cfg.to.slice(0, 7), // 'YYYY-MM' của lịch bên trái

                init() { this.showMonthOf(this.to); },
                toggle() { this.open ? this.close() : this.show(); },
                show() {
                    this.draftStart = this.from; this.draftEnd = this.to;
                    this.syncText(); this.focus = 'start';
                    this.showMonthOf(this.to);
                    this.open = true;
                },
                close() { this.open = false; this.hover = null; },
                apply() {
                    if (!this.draftStart) return;
                    this.from = this.draftStart;
                    this.to = this.draftEnd || this.draftStart;
                    this.open = false;
                    this.$nextTick(() => this.$root.closest('form')?.requestSubmit());
                },

                // Lịch phải hiển thị tháng của `date`, lịch trái là tháng trước đó (mobile chỉ có lịch trái).
                showMonthOf(date) {
                    const d = parse(date);
                    if (window.innerWidth >= 768) d.setUTCMonth(d.getUTCMonth() - 1, 1);
                    this.view = iso(d).slice(0, 7);
                },
                shift(n) {
                    const d = parse(this.view + '-01');
                    d.setUTCMonth(d.getUTCMonth() + n, 1);
                    this.view = iso(d).slice(0, 7);
                },
                months() {
                    return [0, 1].map(offset => {
                        const first = parse(this.view + '-01');
                        first.setUTCMonth(first.getUTCMonth() + offset, 1);
                        const y = first.getUTCFullYear(), m = first.getUTCMonth();
                        const lead = (first.getUTCDay() + 6) % 7; // thứ Hai đầu tuần
                        const inMonth = new Date(Date.UTC(y, m + 1, 0)).getUTCDate();
                        const total = Math.ceil((lead + inMonth) / 7) * 7;
                        const start = iso(new Date(first.getTime() - lead * DAY));
                        const cells = [];
                        for (let i = 0; i < total; i++) {
                            const date = addDays(start, i);
                            cells.push({ date, day: Number(date.slice(8)), outside: Number(date.slice(5, 7)) !== m + 1 });
                        }
                        return { key: iso(first).slice(0, 7), label: `Th ${m + 1} ${y}`, cells };
                    });
                },

                // Đang chọn ngày cuối thì khoá ngày vượt quá maxDays tính từ ngày đầu.
                isDisabled(cell) {
                    if (cell.outside || cell.date > this.max) return true;
                    // Ngày trước ngày đầu vẫn bấm được (để chọn lại ngày đầu).
                    return !!(this.maxDays && this.draftStart && !this.draftEnd && cell.date > addDays(this.draftStart, this.maxDays - 1));
                },
                rangeEnd() {
                    if (this.draftEnd) return this.draftEnd;
                    if (this.draftStart && this.hover && this.hover >= this.draftStart) return this.hover;
                    return null;
                },
                inRange(date) {
                    const end = this.rangeEnd();
                    return this.draftStart && end && date >= this.draftStart && date <= end;
                },
                cellBand(cell) {
                    if (cell.outside || !this.inRange(cell.date)) return '';
                    const end = this.rangeEnd();
                    if (this.draftStart === end) return '';
                    if (cell.date === this.draftStart) return 'bg-gradient-to-r from-transparent from-50% to-emerald-50 to-50%';
                    if (cell.date === end) return 'bg-gradient-to-l from-transparent from-50% to-emerald-50 to-50%';
                    return 'bg-emerald-50';
                },
                cellClass(cell) {
                    if (cell.outside) return 'text-gray-300 cursor-default';
                    if (this.isDisabled(cell)) return 'text-gray-300 cursor-not-allowed';
                    if (cell.date === this.draftStart || cell.date === this.rangeEnd()) return 'bg-emerald-600 text-white font-semibold hover:bg-emerald-700';
                    if (this.inRange(cell.date)) return 'text-emerald-800 hover:bg-emerald-100';
                    return 'text-gray-800 hover:bg-gray-100';
                },

                // Bấm lần 1 = ngày đầu, lần 2 = ngày cuối (bấm ngày sớm hơn ngày đầu thì chọn lại ngày đầu).
                pick(cell) {
                    if (this.isDisabled(cell)) return;
                    if (this.focus === 'end' && this.draftStart && cell.date >= this.draftStart) {
                        this.draftEnd = cell.date;
                        this.focus = 'start';
                    } else {
                        this.draftStart = cell.date;
                        this.draftEnd = null;
                        this.focus = 'end';
                    }
                    this.syncText();
                },
                pickPreset(p) {
                    this.draftStart = p.from; this.draftEnd = p.to;
                    this.focus = 'start';
                    this.syncText(); this.showMonthOf(p.to);
                },
                isPreset(p) { return this.draftStart === p.from && this.draftEnd === p.to; },
                presetRange(p) { return p.from === p.to ? vn(p.from) : `${vn(p.from)} – ${vn(p.to)}`; },

                // Nhập tay dd/mm/yyyy (chấp nhận cả d/m/yyyy, dấu - hoặc .)
                typed(which) {
                    const text = which === 'start' ? this.startText : this.endText;
                    const m = text.trim().match(/^(\d{1,2})[\/.-](\d{1,2})[\/.-](\d{4})$/);
                    let date = null;
                    if (m) {
                        const d = new Date(Date.UTC(+m[3], +m[2] - 1, +m[1]));
                        if (d.getUTCDate() === +m[1] && d.getUTCMonth() === +m[2] - 1) date = iso(d);
                    }
                    if (!date || date > this.max) { this.syncText(); return; }

                    if (which === 'start') {
                        this.draftStart = date;
                        if (this.draftEnd && (this.draftEnd < date || (this.maxDays && span(date, this.draftEnd) > this.maxDays))) this.draftEnd = null;
                    } else {
                        if (!this.draftStart || date < this.draftStart) { this.draftStart = date; this.draftEnd = date; }
                        else if (this.maxDays && span(this.draftStart, date) > this.maxDays) { this.syncText(); return; }
                        else this.draftEnd = date;
                    }
                    this.syncText(); this.showMonthOf(this.draftEnd || this.draftStart);
                },
                syncText() { this.startText = vn(this.draftStart); this.endText = vn(this.draftEnd); },

                buttonLabel() { return this.from === this.to ? vn(this.from) : `${vn(this.from)} – ${vn(this.to)}`; },
                footerText() {
                    if (!this.draftStart) return 'Chọn ngày bắt đầu';
                    if (!this.draftEnd) return 'Chọn ngày kết thúc' + (this.maxDays ? ` (tối đa ${this.maxDays} ngày)` : '');
                    return `${span(this.draftStart, this.draftEnd)} ngày`;
                },
            };
        };
    </script>
@endonce
