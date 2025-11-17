<!-- resources/views/livewire/guru/interactive-question-manager.blade.php -->
<div> <!-- Root Element -->
    <!-- Debug Info -->
    <div class="alert alert-info">
        <strong>Debug Info:</strong><br>
        Selected Video ID: '{{ $selectedVideoId }}' (Tipe: {{ gettype($selectedVideoId) }})<br>
        Jumlah Video: {{ $videos->count() }}<br>
        Jumlah Pertanyaan: {{ $questions->count() }}
    </div>

    <!-- Pemilih Video -->
    <div class="card mb-4">
        <div class="card-body">
            <div class="mb-3">
                <label for="selectVideo" class="form-label">Pilih Video</label>
                <select
                    class="form-select"
                    id="selectVideo"
                    wire:change="selectVideo($event.target.value)"
                >
                    <option value="">-- Pilih Video --</option>
                    @foreach($videos as $video)
                        <option value="{{ $video->id }}">{{ $video->title }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <!-- Preview Video -->
    @if($selectedVideoId)
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h2 class="h5 mb-0">Preview Video</h2>
            <!-- Tautan Lihat Video Interaktif -->
            <a
                href="/video/{{ $selectedVideoId }}"
                target="_blank"
                class="btn btn-sm btn-outline-success"
                title="Lihat Video Interaktif"
            >
                ▶️ Lihat Video Interaktif
            </a>
        </div>
        <div class="card-body">
            @if($video = $videos->find($selectedVideoId))
                <video
                    class="w-100"
                    controls
                    poster=""
                >
                    <source src="{{ Storage::url($video->video_path) }}" type="video/mp4">
                    Browser kamu tidak mendukung elemen video.
                </video>
                <p class="mt-2"><strong>Judul:</strong> {{ $video->title }}</p>
                <p><strong>Path:</strong> {{ $video->video_path }}</p>
            @else
                <p class="text-muted">Video tidak ditemukan.</p>
            @endif
        </div>
    </div>
    @endif

    <!-- Form Tambah/Edit Pertanyaan -->
    @if($selectedVideoId)
    <div class="card mb-4">
        <div class="card-header">
            <h2 class="h5 mb-0">
                @if($questionId)
                    Edit Pertanyaan Interaktif
                @else
                    Tambah Pertanyaan Interaktif
                @endif
            </h2>
        </div>
        <div class="card-body">
            <form wire:submit.prevent="saveQuestion">
                <div class="mb-3">
                    <label for="question_text" class="form-label">Pertanyaan</label>
                    <textarea
                        class="form-control @error('question_text') is-invalid @enderror"
                        id="question_text"
                        wire:model="question_text"
                        rows="3"
                        placeholder="Tulis pertanyaan di sini..."
                    ></textarea>
                    @error('question_text')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="time_seconds" class="form-label">Waktu Muncul (detik)</label>
                    <input
                        type="number"
                        class="form-control @error('time_seconds') is-invalid @enderror"
                        id="time_seconds"
                        wire:model="time_seconds"
                        min="0"
                        placeholder="Contoh: 30"
                    >
                    @error('time_seconds')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label">Pilihan Jawaban</label>
                    @foreach($options as $index => $option)
                    <div class="input-group mb-2">
                        <span class="input-group-text">{{ chr(65 + $index) }}.</span>
                        <input
                            type="text"
                            class="form-control @error('options.'.$index) is-invalid @enderror"
                            wire:model="options.{{ $index }}"
                            placeholder="Pilihan {{ chr(65 + $index) }}"
                        >
                        @if(count($options) > 2)
                        <button
                            type="button"
                            class="btn btn-outline-danger"
                            wire:click="removeOption({{ $index }})"
                        >
                            Hapus
                        </button>
                        @endif
                    </div>
                    @error('options.'.$index)
                        <div class="invalid-feedback d-block">
                            {{ $message }}
                        </div>
                    @enderror
                    @endforeach
                    <button
                        type="button"
                        class="btn btn-sm btn-outline-secondary"
                        wire:click="addOption"
                    >
                        + Tambah Pilihan
                    </button>
                </div>

                <div class="mb-3">
                    <label for="correct_option_index" class="form-label">Jawaban Benar</label>
                    <select
                        class="form-select @error('correct_option_index') is-invalid @enderror"
                        id="correct_option_index"
                        wire:model="correct_option_index"
                    >
                        @foreach($options as $index => $option)
                            <option value="{{ $index }}">Pilihan {{ chr(65 + $index) }}: {{ Str::limit($option, 30) }}</option>
                        @endforeach
                    </select>
                    @error('correct_option_index')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                    @enderror
                </div>

                <button type="submit" class="btn btn-primary">
                    @if($questionId)
                        Update Pertanyaan
                    @else
                        Simpan Pertanyaan
                    @endif
                </button>

                @if($questionId)
                <button type="button" class="btn btn-secondary ms-2" wire:click="resetForm">Batal</button>
                @endif
            </form>

            @if (session()->has('message'))
                <div class="alert alert-success mt-3" role="alert">
                    {{ session('message') }}
                </div>
            @endif
        </div>
    </div>
    @endif

    <!-- Daftar Pertanyaan -->
    @if($selectedVideoId && $questions->count() > 0)
    <div class="card">
        <div class="card-header">
            <h2 class="h5 mb-0">Daftar Pertanyaan untuk "{{ $videos->find($selectedVideoId)?->title }}"</h2>
        </div>
        <div class="card-body">
            <ul class="list-group list-group-flush">
                @foreach($questions as $question)
                    <li class="list-group-item">
                        <div class="d-flex justify-content-between align-items-start">
                            <div class="flex-grow-1">
                                <h5 class="mb-1">{{ $question->question_text }}</h5>
                                <p class="mb-1 text-muted"><small>Waktu: {{ $question->time_seconds }} detik</small></p>
                                <div class="mt-2">
                                    <strong>Jawaban Benar:</strong>
                                    {{ $question->options[$question->correct_option_index] ?? 'Tidak valid' }}
                                </div>
                                <div class="mt-2">
                                    <strong>Pilihan:</strong><br>
                                    @foreach($question->options as $index => $option)
                                        <span class="badge bg-secondary me-1">{{ chr(65 + $index) }}. {{ $option }}</span>
                                    @endforeach
                                </div>
                            </div>
                            <!-- Tombol Aksi -->
                            <div class="ms-3">
                                <button
                                    class="btn btn-sm btn-outline-primary me-1"
                                    wire:click="editQuestion({{ $question->id }})"
                                >
                                    Edit
                                </button>
                                <button
                                    class="btn btn-sm btn-outline-danger"
                                    wire:click="deleteQuestion({{ $question->id }})"
                                    onclick="confirm('Apakah kamu yakin ingin menghapus pertanyaan ini?') || event.stopImmediatePropagation()"
                                >
                                    Hapus
                                </button>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
    @elseif($selectedVideoId)
        <div class="alert alert-info">
            Belum ada pertanyaan untuk video ini.
        </div>
    @endif
</div>