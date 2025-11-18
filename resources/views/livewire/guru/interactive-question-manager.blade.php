<div class="container mx-auto p-4 max-w-7xl">
    {{-- Tombol Kembali --}}
    <a href="/guru/video-manager">
    <button class="bg-green-600 text-white p-2 rounded mb-3 font-bold hover:bg-green-700">
    Kembali
    </button>
    </a>
    <!-- Pemilih Video -->
    <div class="bg-white shadow-md rounded-lg p-6 mb-6">
        <div class="mb-4">
            <label for="selectVideo" class="block text-sm font-medium text-gray-700 mb-2">Pilih Video</label>
            <select
                class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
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

    <!-- Preview Video -->
    @if($selectedVideoId)
    <div class="bg-white shadow-md rounded-lg p-6 mb-6">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-lg font-semibold">Preview Video</h2>
            <!-- Tautan Lihat Video Interaktif -->
            <a
                href="/video/{{ $selectedVideoId }}"
                target="_blank"
                class="text-sm bg-green-600 font-bold hover:bg-green-700 text-white py-1 px-3 rounded-md transition-colors duration-200"
                title="Lihat Video Interaktif"
            >
                ▶️ Lihat Video Interaktif
            </a>
        </div>
        <div class="card-body">
            @if($video = $videos->find($selectedVideoId))
                <video
                    class="w-full rounded-md"
                    controls
                    poster=""
                >
                    <source src="{{ Storage::url($video->video_path) }}" type="video/mp4">
                    Browser kamu tidak mendukung elemen video.
                </video>
                <p class="mt-4 text-gray-700"><strong class="font-medium">Judul:</strong> {{ $video->title }}</p>
            @else
                <p class="text-gray-500">Video tidak ditemukan.</p>
            @endif
        </div>
    </div>
    @endif

    <!-- Form Tambah/Edit Pertanyaan -->
    @if($selectedVideoId)
    <div class="bg-white shadow-md rounded-lg p-6 mb-6">
        <div class="mb-4">
            <h2 class="text-lg font-semibold mb-0">
                @if($questionId)
                    Edit Pertanyaan Interaktif
                @else
                    Tambah Pertanyaan Interaktif
                @endif
            </h2>
        </div>
        <div class="card-body">
            <form wire:submit.prevent="saveQuestion">
                <div class="mb-4">
                    <label for="question_text" class="block text-sm font-medium text-gray-700 mb-1">Pertanyaan</label>
                    <textarea
                        class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 @error('question_text') border-red-500 @enderror"
                        id="question_text"
                        wire:model="question_text"
                        rows="3"
                        placeholder="Tulis pertanyaan di sini..."
                    ></textarea>
                    @error('question_text')
                        <div class="text-red-500 text-xs mt-1">
                            {{ $message }}
                        </div>
                    @enderror
                </div>

                <div class="mb-4">
                    <label for="time_seconds" class="block text-sm font-medium text-gray-700 mb-1">Waktu Muncul (detik)</label>
                    <input
                        type="number"
                        class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 @error('time_seconds') border-red-500 @enderror"
                        id="time_seconds"
                        wire:model="time_seconds"
                        min="0"
                        placeholder="Contoh: 30"
                    >
                    @error('time_seconds')
                        <div class="text-red-500 text-xs mt-1">
                            {{ $message }}
                        </div>
                    @enderror
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Pilihan Jawaban</label>
                    @foreach($options as $index => $option)
                    <div class="flex items-center mb-2">
                        <span class="inline-block w-8 text-gray-700 font-medium">{{ chr(65 + $index) }}.</span>
                        <input
                            type="text"
                            class="flex-grow px-3 py-2 border border-gray-300 rounded-l-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 @error('options.'.$index) border-red-500 @enderror"
                            wire:model="options.{{ $index }}"
                            placeholder="Pilihan {{ chr(65 + $index) }}"
                        >
                        @if(count($options) > 2)
                        <button
                            type="button"
                            class="bg-red-600 hover:bg-red-700 text-white py-2 px-3 rounded-r-md transition-colors duration-200"
                            wire:click="removeOption({{ $index }})"
                        >
                            Hapus
                        </button>
                        @endif
                    </div>
                    @error('options.'.$index)
                        <div class="text-red-500 text-xs ml-8 mt-1"> <!-- ml-8 untuk offset sesuai label A. -->
                            {{ $message }}
                        </div>
                    @enderror
                    @endforeach
                    <button
                        type="button"
                        class="mt-2 text-sm bg-gray-200 hover:bg-gray-300 text-gray-800 py-1 px-2 rounded-md transition-colors duration-200"
                        wire:click="addOption"
                    >
                        + Tambah Pilihan
                    </button>
                </div>

                <div class="mb-4">
                    <label for="correct_option_index" class="block text-sm font-medium text-gray-700 mb-1">Jawaban Benar</label>
                    <select
                        class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 @error('correct_option_index') border-red-500 @enderror"
                        id="correct_option_index"
                        wire:model="correct_option_index"
                    >
                        @foreach($options as $index => $option)
                            <option value="{{ $index }}">Pilihan {{ chr(65 + $index) }}: {{ Str::limit($option, 30) }}</option>
                        @endforeach
                    </select>
                    @error('correct_option_index')
                        <div class="text-red-500 text-xs mt-1">
                            {{ $message }}
                        </div>
                    @enderror
                </div>

                <div class="flex space-x-2">
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-opacity-50">
                        @if($questionId)
                            Update Pertanyaan
                        @else
                            Simpan Pertanyaan
                        @endif
                    </button>

                    @if($questionId)
                    <button type="button" class="bg-gray-600 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-opacity-50" wire:click="resetForm">
                        Batal
                    </button>
                    @endif
                </div>
            </form>

            @if (session()->has('message'))
                <div class="mt-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                    {{ session('message') }}
                </div>
            @endif
        </div>
    </div>
    @endif

    <!-- Daftar Pertanyaan -->
    @if($selectedVideoId && $questions->count() > 0)
    <div class="bg-white shadow-md rounded-lg p-6">
        <div class="mb-4">
            <h2 class="text-lg font-semibold mb-0">Daftar Pertanyaan untuk "<span class="font-medium">{{ $videos->find($selectedVideoId)?->title }}</span>"</h2>
        </div>
        <div class="card-body">
            <ul class="divide-y divide-gray-200">
                @foreach($questions as $question)
                    <li class="py-4">
                        <div class="flex justify-between">
                            <div class="flex-grow">
                                <h5 class="text-base font-medium text-gray-900">{{ $question->question_text }}</h5>
                                <p class="text-sm text-gray-500">Waktu: {{ $question->time_seconds }} detik</p>
                                <div class="mt-2">
                                    <strong class="text-sm text-gray-700">Jawaban Benar:</strong>
                                    <span class="text-sm text-gray-900">{{ $question->options[$question->correct_option_index] ?? 'Tidak valid' }}</span>
                                </div>
                                <div class="mt-2">
                                    <strong class="text-sm text-gray-700">Pilihan:</strong>
                                    <div class="flex flex-wrap gap-2 mt-1">
                                        @foreach($question->options as $index => $option)
                                            <span class="inline-block bg-gray-200 text-gray-800 text-xs font-semibold px-2.5 py-0.5 rounded">
                                                {{ chr(65 + $index) }}. {{ $option }}
                                            </span>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                            <!-- Tombol Aksi -->
                            <div class="flex space-x-2 ml-4">
                                <button
                                    class="text-blue-600 hover:text-blue-900 text-sm font-medium"
                                    wire:click="editQuestion({{ $question->id }})"
                                >
                                    Edit
                                </button>
                                <button
                                    class="text-red-600 hover:text-red-900 text-sm font-medium"
                                    wire:click="deleteQuestion({{ $question->id }})"
                                    onclick="return confirm('Apakah kamu yakin ingin menghapus pertanyaan ini?')"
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
        <div class="bg-blue-50 border border-blue-200 text-blue-700 px-4 py-3 rounded">
            Belum ada pertanyaan untuk video ini.
        </div>
    @endif
</div>