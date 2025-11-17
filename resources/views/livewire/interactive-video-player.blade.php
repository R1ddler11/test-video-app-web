<div x-data="videoPlayer()" x-init="init()">
    <div class="container mt-4">
        <h1 class="h3 mb-4">{{ $video->title ?? 'Memuat Video...' }}</h1>

        <div class="row">
            <div class="col-md-8">
                <!-- Video Element -->
                <div class="video-wrapper">
                    <video 
                        x-ref="video"
                        style="width: 100%; background: #000; border-radius: 8px;"
                        preload="metadata"
                        @timeupdate="onTimeUpdate"
                        @loadedmetadata="onLoaded"
                        @ended="onEnded"
                    >
                        <source src="{{ Storage::url($video->video_path) }}" type="video/mp4">
                        Browser Anda tidak mendukung video HTML5.
                    </video>
                </div>

                <!-- Control Buttons -->
                <div class="card mt-3">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div class="btn-group">
                                <button @click="play()" class="btn btn-success text-white btn-lg">
                                    ▶ Play
                                </button>
                                <button @click="pause()" class="btn btn-warning text-white btn-lg">
                                    ⏸ Pause
                                </button>
                                <button @click="showRestartConfirm = true" class="btn btn-secondary text-white btn-lg">
                                    🔄 Ulang
                                </button>
                            </div>
                            
                            <div class="text-muted">
                                <strong x-text="timeDisplay"></strong>
                            </div>
                            
                            <div class="d-flex align-items-center">
                                <span class="me-2">🔊</span>
                                <input 
                                    type="range" 
                                    class="form-range" 
                                    min="0" 
                                    max="100" 
                                    x-model="volume"
                                    @input="changeVolume()"
                                    style="width: 100px;">
                            </div>
                        </div>

                        <!-- Progress Bar -->
                        <div>
                            <div class="progress" style="height: 10px;">
                                <div 
                                    class="progress-bar bg-success" 
                                    :style="'width: ' + watchedPercent + '%'">
                                </div>
                            </div>
                            <small class="text-muted">
                                <span x-text="Math.round(watchedPercent)"></span>% ditonton
                            </small>
                        </div>
                    </div>
                </div>

                <div class="alert alert-info mt-3">
                    <strong>📌 Petunjuk:</strong> Video akan berhenti otomatis saat ada pertanyaan. Jawab pertanyaan untuk melanjutkan.
                </div>
            </div>

            <div class="col-md-4">
                <!-- Score Card -->
                <div class="card mb-3">
                    <div class="card-body text-center">
                        <h6 class="card-subtitle mb-2 text-muted">🎯 Skor</h6>
                        <div class="display-4 text-primary fw-bold">
                            {{ $score }} / {{ $totalQuestions }}
                        </div>
                    </div>
                </div>

                <!-- Question List -->
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">📋 Daftar Pertanyaan</h5>
                    </div>
                    <div class="card-body">
                        @foreach($questions as $q)
                            <div class="d-flex justify-content-between align-items-start p-2 mb-2 border rounded">
                                <div class="flex-grow-1">
                                    <span class="badge bg-primary">{{ $q->time_seconds }}s</span>
                                    <div class="small mt-1">{{ Str::limit($q->question_text, 40) }}</div>
                                </div>
                                <div>
                                    @if(in_array($q->id, $answeredQuestions))
                                        <span class="badge bg-success">✓</span>
                                    @else
                                        <span class="badge bg-secondary">•</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Question Modal -->
    @if($isQuestionVisible && $currentQuestion)
        <div class="modal-backdrop fade show"></div>
        <div class="modal fade show d-block" style="z-index: 9999;">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title">⏸ Pertanyaan</h5>
                    </div>
                    <div class="modal-body p-4">
                        <h4 class="mb-4">{{ $currentQuestion->question_text }}</h4>
                        
                        <div class="d-grid gap-3">
                            @php
                                $options = is_array($currentQuestion->options) 
                                    ? $currentQuestion->options 
                                    : json_decode($currentQuestion->options ?? '[]', true);
                            @endphp
                            
                            @foreach($options as $index => $option)
                                <button
                                    wire:click="selectAnswer({{ $index }})"
                                    class="btn btn-lg text-start {{ $showFeedback ? ($index === $currentQuestion->correct_option_index ? 'btn-success' : ($index === $userAnswer ? 'btn-danger' : 'btn-outline-secondary')) : 'btn-outline-primary' }}"
                                    @if($showFeedback) disabled @endif
                                >
                                    <strong>{{ chr(65 + $index) }}.</strong> {{ $option }}
                                </button>
                            @endforeach
                        </div>

                        @if($showFeedback)
                            <div class="alert {{ $userAnswer === $currentQuestion->correct_option_index ? 'alert-success' : 'alert-danger' }} mt-4 text-center">
                                <strong>{{ $feedback }}</strong>
                            </div>
                            <div class="text-center mt-3">
                                <button wire:click="hideQuestion" class="btn btn-primary btn-lg px-5">
                                    ▶ Lanjutkan Video
                                </button>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Restart Confirmation Modal -->
    <template x-if="showRestartConfirm">
        <div>
            <div class="modal-backdrop fade show" style="z-index: 10000;"></div>
            <div class="modal fade show d-block" style="z-index: 10001;">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header bg-warning text-dark">
                            <h5 class="modal-title">🔄 Konfirmasi Ulang</h5>
                        </div>
                        <div class="modal-body text-center">
                            <p class="lead">Yakin ingin mengulang video?</p>
                            <p>Semua progress akan hilang.</p>
                        </div>
                        <div class="modal-footer justify-content-center">
                            <button @click="showRestartConfirm = false" class="btn btn-secondary btn-lg">
                                Batal
                            </button>
                            <button @click="confirmRestart()" class="btn btn-danger btn-lg">
                                Ya, Ulang
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </template>

    <!-- Completion Modal -->
    @if($quizCompleted)
        <div class="modal-backdrop fade show"></div>
        <div class="modal fade show d-block" style="z-index: 10000;">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-body text-center p-5">
                        <h2 class="mb-3">🎉 Selamat!</h2>
                        <p class="lead">Semua pertanyaan telah terjawab</p>
                        <div class="display-1 text-primary my-4 fw-bold">
                            {{ $score }} / {{ $totalQuestions }}
                        </div>
                        <div class="d-flex gap-3 justify-content-center mt-4">
                            <button wire:click="resetQuiz" class="btn btn-success btn-lg">
                                🔄 Main Ulang
                            </button>
                            <button wire:click="$set('quizCompleted', false)" class="btn btn-secondary btn-lg">
                                ✓ Selesai
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <script>
        function videoPlayer() {
            return {
                currentTime: 0,
                duration: 0,
                watchedPercent: 0,
                volume: 100,
                maxWatched: {{ $maxWatchedTime ?? 0 }},
                showRestartConfirm: false, // Tambahkan ini

                get timeDisplay() {
                    return this.formatTime(this.currentTime) + ' / ' + this.formatTime(this.duration);
                },

                init() {
                    console.log('Alpine video player initialized');
                    const video = this.$refs.video;

                    // Update waktu dan progress setiap 300ms
                    setInterval(() => {
                        if (video && !isNaN(video.duration)) {
                            this.currentTime = video.currentTime;
                            this.duration = video.duration;

                            if (this.currentTime > this.maxWatched) {
                                this.maxWatched = this.currentTime;
                            }

                            this.watchedPercent = (this.maxWatched / this.duration) * 100;
                        }
                    }, 300);

                    // Setup listener untuk event dari Livewire
                    this.setupLivewireListeners();
                },

                setupLivewireListeners() {
                    // Tangani event untuk menjeda video
                    Livewire.on('pause-video', () => {
                        console.log('Alpine: Pause video requested by Livewire');
                        const video = this.$refs.video;
                        if (video) {
                            video.pause();
                        }
                    });

                    // Tangani event untuk melanjutkan video
                    Livewire.on('play-video', () => {
                        console.log('Alpine: Play video requested by Livewire');
                        const video = this.$refs.video;
                        if (video) {
                            video.play().catch(err => {
                                console.error('Play after resume error:', err);
                                // Jika autoplay diblokir, mungkin perlu interaksi user
                            });
                        }
                    });

                    // Tangani event untuk reset video
                    Livewire.on('reset-video-done', () => {
                        console.log('Alpine: Reset video done, setting time to 0');
                        const video = this.$refs.video;
                        if (video) {
                            video.currentTime = 0;
                            // Jangan otomatis play di sini, karena sudah dihandle di restart()
                        }
                    });
                },

                play() {
                    console.log('Play');
                    const video = this.$refs.video;
                    if (video) {
                        video.play().catch(err => {
                            console.error('Play error:', err);
                            alert('Gagal play: ' + err.message);
                        });
                    }
                },

                pause() {
                    console.log('Pause');
                    const video = this.$refs.video;
                    if (video) video.pause();
                },

                // Ganti fungsi restart dengan hanya menampilkan modal
                restart() {
                    // Hapus konfirmasi dari sini
                    // if (confirm('Yakin ingin mengulang?')) { ... }
                    // Ganti dengan menampilkan modal konfirmasi
                    this.showRestartConfirm = true;
                    // Jeda video saat modal muncul
                    this.pause();
                },

                // Tambahkan fungsi baru untuk konfirmasi
                confirmRestart() {
                    const video = this.$refs.video; // Ambil referensi video
                    if (video) {
                        video.currentTime = 0; // Reset waktu ke awal
                        video.pause(); // Jeda dulu
                        // Panggil resetQuiz dari Livewire
                        @this.call('resetQuiz');
                        // Perilaku play otomatis setelah reset sekarang ditangani oleh event listener 'reset-video-done'
                    }
                    // Sembunyikan modal
                    this.showRestartConfirm = false;
                },

                changeVolume() {
                    const video = this.$refs.video;
                    if (video) {
                        video.volume = this.volume / 100;
                    }
                },

                onTimeUpdate() {
                    const video = this.$refs.video;
                    if (video && !video.paused) {
                        @this.call('onVideoTimeUpdate', video.currentTime);
                    }
                },

                onLoaded() {
                    console.log('Video loaded');
                },

                onEnded() {
                    console.log('Video ended');
                    @this.call('onVideoEnded');
                },

                formatTime(sec) {
                    if (isNaN(sec)) return '00:00';
                    const m = Math.floor(sec / 60);
                    const s = Math.floor(sec % 60);
                    return m.toString().padStart(2, '0') + ':' + s.toString().padStart(2, '0');
                }
            }
        }
    </script>

    @push('styles')
    <style>
        .video-wrapper {
            background: #000;
            border-radius: 8px;
            overflow: hidden;
        }
    </style>
    @endpush
</div>