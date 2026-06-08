@extends('layouts.app')

@section('title', 'Edit Shift')
@section('header_note', 'Perbarui jam kerja dan batas waktu presensi shift.')
@section('header_actions')
    <a href="{{ route('admin.shift.index') }}" class="btn-soft">Kembali</a>
@endsection

@section('content')
<div class="mx-auto max-w-3xl">
    <div class="panel p-6">

        @if($errors->any())
            <div class="app-alert error mb-4">{{ $errors->first() }}</div>
        @endif

        <form action="{{ route('admin.shift.update', $shift->id) }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label class="app-label">Nama Shift</label>
                <input type="text" name="nama_shift" value="{{ old('nama_shift', $shift->nama_shift) }}" class="app-input" required>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="app-label">Jam Masuk</label>
                    <div class="time-picker js-time-picker" data-placeholder="Pilih jam masuk">
                        <input type="hidden" name="jam_masuk" id="jam_masuk" value="{{ old('jam_masuk', \Illuminate\Support\Str::of($shift->jam_masuk)->substr(0,5)) }}">
                        <button type="button" class="time-picker-trigger js-time-picker-trigger">
                            <span class="time-picker-label js-time-picker-label">{{ old('jam_masuk', \Illuminate\Support\Str::of($shift->jam_masuk)->substr(0,5)) ?: 'Pilih jam masuk' }}</span>
                        </button>
                        <div class="time-picker-popover js-time-picker-popover" hidden>
                            <div class="time-picker-head">
                                <div class="time-picker-current js-time-picker-hour">--</div>
                                <div class="time-picker-current js-time-picker-minute">--</div>
                            </div>
                            <div class="time-picker-columns">
                                <div class="time-picker-list js-time-picker-hours"></div>
                                <div class="time-picker-list js-time-picker-minutes"></div>
                            </div>
                            <div class="time-picker-footer">
                                <button type="button" class="time-picker-done js-time-picker-done">Selesai</button>
                            </div>
                        </div>
                    </div>
                </div>
                <div>
                    <label class="app-label">Jam Keluar</label>
                    <div class="time-picker js-time-picker" data-placeholder="Pilih jam keluar">
                        <input type="hidden" name="jam_keluar" id="jam_keluar" value="{{ old('jam_keluar', \Illuminate\Support\Str::of($shift->jam_keluar)->substr(0,5)) }}">
                        <button type="button" class="time-picker-trigger js-time-picker-trigger">
                            <span class="time-picker-label js-time-picker-label">{{ old('jam_keluar', \Illuminate\Support\Str::of($shift->jam_keluar)->substr(0,5)) ?: 'Pilih jam keluar' }}</span>
                        </button>
                        <div class="time-picker-popover js-time-picker-popover" hidden>
                            <div class="time-picker-head">
                                <div class="time-picker-current js-time-picker-hour">--</div>
                                <div class="time-picker-current js-time-picker-minute">--</div>
                            </div>
                            <div class="time-picker-columns">
                                <div class="time-picker-list js-time-picker-hours"></div>
                                <div class="time-picker-list js-time-picker-minutes"></div>
                            </div>
                            <div class="time-picker-footer">
                                <button type="button" class="time-picker-done js-time-picker-done">Selesai</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="app-label">Batas Awal Masuk</label>
                    <div class="time-picker js-time-picker" data-placeholder="Pilih batas awal masuk">
                        <input type="hidden" name="batas_masuk_awal" id="batas_masuk_awal" value="{{ old('batas_masuk_awal', \Illuminate\Support\Str::of($shift->batas_masuk_awal ?: $shift->jam_masuk)->substr(0,5)) }}">
                        <button type="button" class="time-picker-trigger js-time-picker-trigger">
                            <span class="time-picker-label js-time-picker-label">{{ old('batas_masuk_awal', \Illuminate\Support\Str::of($shift->batas_masuk_awal ?: $shift->jam_masuk)->substr(0,5)) ?: 'Pilih batas awal masuk' }}</span>
                        </button>
                        <div class="time-picker-popover js-time-picker-popover" hidden>
                            <div class="time-picker-head">
                                <div class="time-picker-current js-time-picker-hour">--</div>
                                <div class="time-picker-current js-time-picker-minute">--</div>
                            </div>
                            <div class="time-picker-columns">
                                <div class="time-picker-list js-time-picker-hours"></div>
                                <div class="time-picker-list js-time-picker-minutes"></div>
                            </div>
                            <div class="time-picker-footer">
                                <button type="button" class="time-picker-done js-time-picker-done">Selesai</button>
                            </div>
                        </div>
                    </div>
                </div>
                <div>
                    <label class="app-label">Batas Akhir Masuk</label>
                    <div class="time-picker js-time-picker" data-placeholder="Pilih batas akhir masuk">
                        <input type="hidden" name="batas_masuk_akhir" id="batas_masuk_akhir" value="{{ old('batas_masuk_akhir', \Illuminate\Support\Str::of($shift->batas_masuk_akhir ?: $shift->jam_masuk)->substr(0,5)) }}">
                        <button type="button" class="time-picker-trigger js-time-picker-trigger">
                            <span class="time-picker-label js-time-picker-label">{{ old('batas_masuk_akhir', \Illuminate\Support\Str::of($shift->batas_masuk_akhir ?: $shift->jam_masuk)->substr(0,5)) ?: 'Pilih batas akhir masuk' }}</span>
                        </button>
                        <div class="time-picker-popover js-time-picker-popover" hidden>
                            <div class="time-picker-head">
                                <div class="time-picker-current js-time-picker-hour">--</div>
                                <div class="time-picker-current js-time-picker-minute">--</div>
                            </div>
                            <div class="time-picker-columns">
                                <div class="time-picker-list js-time-picker-hours"></div>
                                <div class="time-picker-list js-time-picker-minutes"></div>
                            </div>
                            <div class="time-picker-footer">
                                <button type="button" class="time-picker-done js-time-picker-done">Selesai</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="app-label">Batas Awal Keluar</label>
                    <div class="time-picker js-time-picker" data-placeholder="Pilih batas awal keluar">
                        <input type="hidden" name="batas_keluar_awal" id="batas_keluar_awal" value="{{ old('batas_keluar_awal', \Illuminate\Support\Str::of($shift->batas_keluar_awal ?: $shift->jam_keluar)->substr(0,5)) }}">
                        <button type="button" class="time-picker-trigger js-time-picker-trigger">
                            <span class="time-picker-label js-time-picker-label">{{ old('batas_keluar_awal', \Illuminate\Support\Str::of($shift->batas_keluar_awal ?: $shift->jam_keluar)->substr(0,5)) ?: 'Pilih batas awal keluar' }}</span>
                        </button>
                        <div class="time-picker-popover js-time-picker-popover" hidden>
                            <div class="time-picker-head">
                                <div class="time-picker-current js-time-picker-hour">--</div>
                                <div class="time-picker-current js-time-picker-minute">--</div>
                            </div>
                            <div class="time-picker-columns">
                                <div class="time-picker-list js-time-picker-hours"></div>
                                <div class="time-picker-list js-time-picker-minutes"></div>
                            </div>
                            <div class="time-picker-footer">
                                <button type="button" class="time-picker-done js-time-picker-done">Selesai</button>
                            </div>
                        </div>
                    </div>
                </div>
                <div>
                    <label class="app-label">Batas Akhir Keluar</label>
                    <div class="time-picker js-time-picker" data-placeholder="Pilih batas akhir keluar">
                        <input type="hidden" name="batas_keluar_akhir" id="batas_keluar_akhir" value="{{ old('batas_keluar_akhir', \Illuminate\Support\Str::of($shift->batas_keluar_akhir ?: $shift->jam_keluar)->substr(0,5)) }}">
                        <button type="button" class="time-picker-trigger js-time-picker-trigger">
                            <span class="time-picker-label js-time-picker-label">{{ old('batas_keluar_akhir', \Illuminate\Support\Str::of($shift->batas_keluar_akhir ?: $shift->jam_keluar)->substr(0,5)) ?: 'Pilih batas akhir keluar' }}</span>
                        </button>
                        <div class="time-picker-popover js-time-picker-popover" hidden>
                            <div class="time-picker-head">
                                <div class="time-picker-current js-time-picker-hour">--</div>
                                <div class="time-picker-current js-time-picker-minute">--</div>
                            </div>
                            <div class="time-picker-columns">
                                <div class="time-picker-list js-time-picker-hours"></div>
                                <div class="time-picker-list js-time-picker-minutes"></div>
                            </div>
                            <div class="time-picker-footer">
                                <button type="button" class="time-picker-done js-time-picker-done">Selesai</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex gap-2 pt-1">
                <button type="submit" class="btn-main">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
(() => {
    const pickerFields = document.querySelectorAll('.js-time-picker');
    const jamMasuk = document.getElementById('jam_masuk');
    const jamKeluar = document.getElementById('jam_keluar');
    const batasMasukAwal = document.getElementById('batas_masuk_awal');
    const batasMasukAkhir = document.getElementById('batas_masuk_akhir');
    const batasKeluarAwal = document.getElementById('batas_keluar_awal');
    const batasKeluarAkhir = document.getElementById('batas_keluar_akhir');

    const hourOptions = Array.from({ length: 24 }, (_, hour) => String(hour).padStart(2, '0'));
    const minuteOptions = Array.from({ length: 60 }, (_, minute) => String(minute).padStart(2, '0'));

    function closeAllPickers(exceptPicker = null) {
        pickerFields.forEach((picker) => {
            if (picker === exceptPicker) return;
            picker.classList.remove('is-open');
            const popover = picker.querySelector('.js-time-picker-popover');
            if (popover) popover.hidden = true;
        });
    }

    function scrollSelectedIntoView(container, selectedButton) {
        if (!container || !selectedButton) return;
        const top = selectedButton.offsetTop - (container.clientHeight / 2) + (selectedButton.clientHeight / 2);
        container.scrollTop = Math.max(top, 0);
    }

    pickerFields.forEach((picker) => {
        const hiddenInput = picker.querySelector('input[type="hidden"]');
        const trigger = picker.querySelector('.js-time-picker-trigger');
        const label = picker.querySelector('.js-time-picker-label');
        const popover = picker.querySelector('.js-time-picker-popover');
        const hourDisplay = picker.querySelector('.js-time-picker-hour');
        const minuteDisplay = picker.querySelector('.js-time-picker-minute');
        const hourList = picker.querySelector('.js-time-picker-hours');
        const minuteList = picker.querySelector('.js-time-picker-minutes');
        const doneButton = picker.querySelector('.js-time-picker-done');
        const placeholder = picker.dataset.placeholder || 'Pilih waktu';

        let selectedHour = '00';
        let selectedMinute = '00';

        function parseValue() {
            const [hour = '00', minute = '00'] = (hiddenInput?.value || '').split(':');
            selectedHour = hourOptions.includes(hour) ? hour : '00';
            selectedMinute = minuteOptions.includes(minute) ? minute : '00';
        }

        function updateDisplay() {
            const hasValue = Boolean(hiddenInput?.value);
            if (label) {
                label.textContent = hasValue ? hiddenInput.value : placeholder;
                label.classList.toggle('time-picker-placeholder', !hasValue);
            }
            if (hourDisplay) hourDisplay.textContent = selectedHour;
            if (minuteDisplay) minuteDisplay.textContent = selectedMinute;

            hourList?.querySelectorAll('.time-picker-option').forEach((button) => {
                button.classList.toggle('is-selected', button.dataset.value === selectedHour);
            });
            minuteList?.querySelectorAll('.time-picker-option').forEach((button) => {
                button.classList.toggle('is-selected', button.dataset.value === selectedMinute);
            });
        }

        function commitValue() {
            if (!hiddenInput) return;
            hiddenInput.value = `${selectedHour}:${selectedMinute}`;
            hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));
            updateDisplay();
        }

        function buildOptions(listElement, values, type) {
            if (!listElement) return;
            listElement.innerHTML = values.map((value) => `
                <button type="button" class="time-picker-option" data-type="${type}" data-value="${value}">${value}</button>
            `).join('');
        }

        buildOptions(hourList, hourOptions, 'hour');
        buildOptions(minuteList, minuteOptions, 'minute');

        picker.addEventListener('click', (event) => {
            const option = event.target.closest('.time-picker-option');
            if (option) {
                if (option.dataset.type === 'hour') selectedHour = option.dataset.value;
                if (option.dataset.type === 'minute') selectedMinute = option.dataset.value;
                commitValue();
                return;
            }

            if (event.target.closest('.js-time-picker-done')) {
                closeAllPickers();
            }
        });

        trigger?.addEventListener('click', () => {
            const willOpen = popover?.hidden ?? true;
            closeAllPickers(willOpen ? picker : null);
            if (!popover) return;
            picker.classList.toggle('is-open', willOpen);
            popover.hidden = !willOpen;
            parseValue();
            updateDisplay();

            if (willOpen) {
                requestAnimationFrame(() => {
                    scrollSelectedIntoView(hourList, hourList?.querySelector(`[data-value="${selectedHour}"]`));
                    scrollSelectedIntoView(minuteList, minuteList?.querySelector(`[data-value="${selectedMinute}"]`));
                });
            }
        });

        doneButton?.addEventListener('click', () => closeAllPickers());

        parseValue();
        updateDisplay();
    });

    document.addEventListener('click', (event) => {
        if (!event.target.closest('.js-time-picker')) {
            closeAllPickers();
        }
    });

    function addHour(time, hourOffset) {
        if (!time) return '';
        const [h, m] = time.split(':').map(Number);
        const dt = new Date(2000, 0, 1, h, m, 0);
        dt.setHours(dt.getHours() + hourOffset);
        const hh = String(dt.getHours()).padStart(2, '0');
        const mm = String(dt.getMinutes()).padStart(2, '0');
        return `${hh}:${mm}`;
    }

    function syncDefaultBatas() {
        if (jamMasuk?.value) {
            if (!batasMasukAwal?.value) batasMasukAwal.value = addHour(jamMasuk.value, -1);
            if (!batasMasukAkhir?.value) batasMasukAkhir.value = addHour(jamMasuk.value, 1);
        }

        if (jamKeluar?.value) {
            if (!batasKeluarAwal?.value) batasKeluarAwal.value = jamKeluar.value;
            if (!batasKeluarAkhir?.value) batasKeluarAkhir.value = addHour(jamKeluar.value, 1);
        }
    }

    jamMasuk?.addEventListener('change', syncDefaultBatas);
    jamKeluar?.addEventListener('change', syncDefaultBatas);
})();
</script>
@endsection
