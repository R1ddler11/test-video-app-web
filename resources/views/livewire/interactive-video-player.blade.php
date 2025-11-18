<div x-data="videoPlayer()" x-init="init()">
    <div class="container mx-auto p-4 max-w-7xl">
        <h1 class="text-2xl font-bold mb-6">{{ $video->title ?? 'Memuat Video...' }}</h1>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2">
                <!-- Video Element -->
                <div class="relative bg-black rounded-lg overflow-hidden shadow-lg">
                    <video
                        x-ref="video"
                        class="w-full aspect-video bg-black"
                        preload="metadata"
                        @timeupdate="onTimeUpdate"
                        @loadedmetadata="onLoaded"
                        @ended="onEnded"
                    >
                        <source src="{{ Storage::url($video->video_path) }}" type="video/mp4">
                        Browser kamu tidak mendukung video HTML5.
                    </video>
                </div>

                <!-- Control Buttons -->
                <div class="bg-white shadow-md rounded-lg p-4 mt-4">
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                        <!-- Tombol Kontrol -->
                        <div class="flex space-x-2">
                            <button @click="play()" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded-md transition-colors duration-200">
                                ▶ Play
                            </button>
                            <button @click="pause()" class="bg-yellow-500 hover:bg-yellow-600 text-white font-bold py-2 px-4 rounded-md transition-colors duration-200">
                                ⏸ Pause
                            </button>
                            <button @click="showRestartConfirm = true" class="bg-gray-600 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded-md transition-colors duration-200">
                                🔄 Ulang
                            </button>
                        </div>

                        <!-- Display Waktu -->
                        <div class="text-gray-700 font-mono">
                            <strong x-text="timeDisplay"></strong>
                        </div>

                        <!-- Kontrol Volume -->
                        <div class="flex items-center space-x-2">
                            <span class="text-gray-700">🔊</span>
                            <input
                                type="range"
                                class="w-24 accent-blue-600"
                                min="0"
                                max="100"
                                x-model="volume"
                                @input="changeVolume()"
                            >
                        </div>
                    </div>

                    <!-- Progress Bar -->
                    <div class="mt-4">
                        <div class="w-full bg-gray-200 rounded-full h-1.5">
                            <div
                                class="bg-green-600 h-1.5 rounded-full"
                                :style="{ width: watchedPercent + '%' }"
                            ></div>
                        </div>
                        <small class="text-gray-500 mt-1 block">
                            <span x-text="Math.round(watchedPercent)"></span>% ditonton
                        </small>
                    </div>
                </div>

                <div class="bg-blue-50 border border-blue-200 text-blue-700 px-4 py-3 rounded-lg mt-4">
                    <strong class="font-medium">📌 Petunjuk:</strong> Video akan berhenti otomatis saat ada pertanyaan. Jawab pertanyaan untuk melanjutkan.
                </div>
            </div>

            <div class="lg:col-span-1">
                <!-- Score Card -->
                <div class="bg-white shadow-md rounded-lg p-4 mb-6">
                    <h6 class="text-sm font-semibold text-gray-500 mb-1">🎯 Skor</h6>
                    <div class="text-4xl font-bold text-blue-600">
                        {{ $score }} / {{ $totalQuestions }}
                    </div>
                </div>

                <!-- Question List -->
                <div class="bg-white shadow-md rounded-lg overflow-hidden">
                    <div class="bg-blue-600 text-white p-3">
                        <h5 class="text-lg font-semibold mb-0">📋 Daftar Pertanyaan</h5>
                    </div>
                    <div class="p-3">
                        @forelse($questions as $q)
                            <div class="flex justify-between items-start p-2 mb-2 border border-gray-200 rounded">
                                <div class="flex-grow">
                                    <span class="inline-block bg-blue-100 text-blue-800 text-xs font-semibold px-2.5 py-0.5 rounded">
                                        {{ $q->time_seconds }}s
                                    </span>
                                    <div class="text-sm text-gray-600 mt-1">{{ Str::limit($q->question_text, 40) }}</div>
                                </div>
                                <div>
                                    @if(in_array($q->id, $answeredQuestions))
                                        <span class="inline-block bg-green-100 text-green-800 text-xs font-semibold px-2 py-1 rounded-full">
                                            ✓
                                        </span>
                                    @else
                                        <span class="inline-block bg-gray-100 text-gray-800 text-xs font-semibold px-2 py-1 rounded-full">
                                            •
                                        </span>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="text-gray-500 text-sm">Tidak ada pertanyaan untuk video ini.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Question Modal -->
    @if($isQuestionVisible && $currentQuestion)
        <!-- Backdrop -->
        <div class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4"></div>
        <!-- Modal -->
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="bg-white rounded-xl shadow-xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">
                <div class="bg-blue-600 text-white p-4 rounded-t-xl">
                    <h5 class="text-xl font-bold mb-0">⏸ Pertanyaan</h5>
                </div>
                <div class="p-6">
                    <h4 class="text-lg font-semibold mb-4">{{ $currentQuestion->question_text }}</h4>

                    <div class="space-y-3">
                        @php
                            $options = is_array($currentQuestion->options)
                                ? $currentQuestion->options
                                : json_decode($currentQuestion->options ?? '[]', true);
                        @endphp

                        @foreach($options as $index => $option)
                            <button
                                wire:click="selectAnswer({{ $index }})"
                                class="w-full text-left p-3 border rounded-lg transition-colors duration-200 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-opacity-50
                                       @if($showFeedback)
                                           @if($index === $currentQuestion->correct_option_index)
                                               bg-green-100 border-green-500 text-green-800
                                           @elseif($index === $userAnswer && $index !== $currentQuestion->correct_option_index)
                                               bg-red-100 border-red-500 text-red-800
                                           @else
                                               bg-gray-100 border-gray-300 text-gray-800
                                           @endif
                                       @else
                                           bg-gray-50 hover:bg-gray-100 border-gray-300 text-gray-800
                                       @endif"
                                @if($showFeedback) disabled @endif
                            >
                                <strong>{{ chr(65 + $index) }}.</strong> {{ $option }}
                            </button>
                        @endforeach
                    </div>

                    @if($showFeedback)
                        <div class="mt-4 p-4 rounded-lg text-center font-semibold
                                    @if($userAnswer === $currentQuestion->correct_option_index)
                                        bg-green-100 text-green-800
                                    @else
                                        bg-red-100 text-red-800
                                    @endif"
                        >
                            <strong>{{ $feedback }}</strong>
                        </div>
                        <div class="mt-4 text-center">
                            <button
                                wire:click="hideQuestion"
                                class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-6 rounded-md transition-colors duration-200"
                            >
                                ▶ Lanjutkan Video
                            </button>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <!-- Restart Confirmation Modal -->
    <template x-if="showRestartConfirm">
        <div>
            <!-- Backdrop -->
            <div class="fixed inset-0 bg-black bg-opacity-50 z-[60]"></div>
            <!-- Modal -->
            <div class="fixed inset-0 z-[61] flex items-center justify-center p-4">
                <div class="bg-white rounded-xl shadow-xl w-full max-w-md">
                    <div class="bg-yellow-500 text-white p-4 rounded-t-xl">
                        <h5 class="text-lg font-bold mb-0">🔄 Konfirmasi Ulang</h5>
                    </div>
                    <div class="p-6">
                        <p class="text-lg text-center mb-4">Yakin ingin mengulang video?</p>
                        <p class="text-center text-gray-600 mb-6">Semua progress akan hilang.</p>
                        <div class="flex justify-center space-x-4">
                            <button @click="showRestartConfirm = false" class="bg-gray-500 hover:bg-gray-600 text-white font-bold py-2 px-6 rounded-md transition-colors duration-200">
                                Batal
                            </button>
                            <button @click="confirmRestart()" class="bg-red-600 hover:bg-red-700 text-white font-bold py-2 px-6 rounded-md transition-colors duration-200">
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
        <!-- Backdrop -->
        <div class="fixed inset-0 bg-black bg-opacity-50 z-[70] flex items-center justify-center p-4"></div>
        <!-- Modal -->
        <div class="fixed inset-0 z-[71] flex items-center justify-center p-4">
            <div class="bg-white rounded-xl shadow-xl w-full max-w-md p-8 text-center">
                <h2 class="text-3xl font-bold text-green-600 mb-2">🎉 Selamat!</h2>
                <p class="text-lg text-gray-700 mb-6">Semua pertanyaan telah terjawab</p>
                <div class="text-6xl font-bold text-blue-600 my-6">
                    {{ $score }} / {{ $totalQuestions }}
                </div>
                <div class="flex justify-center gap-4">
                    <button
                        wire:click="resetQuiz"
                        class="bg-green-600 hover:bg-green-700 text-white font-bold py-3 px-6 rounded-lg transition-colors duration-200"
                    >
                        🔄 Main Ulang
                    </button>
                    <button
                        wire:click="$set('quizCompleted', false)"
                        class="bg-gray-600 hover:bg-gray-700 text-white font-bold py-3 px-6 rounded-lg transition-colors duration-200"
                    >
                        ✓ Selesai
                    </button>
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

    <style>
        /* Jika kamu ingin menyesuaikan gaya video player lebih lanjut */
        .aspect-video {
            aspect-ratio: 16 / 9; /* Atur rasio aspek video */
        }
    </style>
</div>