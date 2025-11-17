<div>
    <!-- Pesan Sukses -->
    @if (session()->has('message'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('message') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <h1 class="h2 mb-4">Admin Panel - Video Manager</h1>

    <!-- Form untuk menambah video baru -->
    <div class="card mb-4">
        <div class="card-header">
            <h2 class="h5 mb-0">Tambah Video Baru</h2>
        </div>
        <div class="card-body">
            <!-- Form Standard -->
            <form id="uploadFormStandard">
                <div class="mb-3">
                    <label for="title" class="form-label">Judul Video</label>
                    <input
                        type="text"
                        class="form-control @error('title') is-invalid @enderror"
                        id="title"
                        wire:model="title"
                        placeholder="Masukkan judul video"
                        required
                    >
                    @error('title')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="videoFile" class="form-label">File Video (MP4, MOV, AVI, MKV max 50MB)</label>
                    <input
                        type="file"
                        class="form-control @error('videoFile') is-invalid @enderror"
                        id="videoFile"
                        accept="video/*"
                        required
                    >
                    <!-- Error untuk file akan ditangani oleh JS -->
                    <div id="fileError" class="invalid-feedback" style="display: none;"></div>
                </div>

                <!-- Status Upload (Simulasi) -->
                @if($uploading)
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <small class="text-muted">Mengupload...</small>
                            <small class="text-muted">{{ $uploadProgress }}%</small>
                        </div>
                        <div class="progress">
                            <div class="progress-bar progress-bar-striped progress-bar-animated bg-info" role="progressbar" style="width: {{ $uploadProgress }}%"></div>
                        </div>
                    </div>
                @endif

                <!-- Tombol Submit -->
                @if($uploading)
                    <button type="button" class="btn btn-primary w-100 mb-2" disabled>
                        <span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
                        Mengupload...
                    </button>
                @else
                    <button type="button" class="btn btn-primary w-100 mb-2" id="uploadButton">
                        <i class="fas fa-cloud-upload-alt me-2"></i> Unggah Video
                    </button>
                @endif

                <!-- Tombol Edit Pertanyaan -->
                <a
                    href="/guru/interactive-question-manager"
                    class="btn btn-sm btn-outline-info w-100"
                    title="Edit Pertanyaan Video Interaktif"
                >
                    📝 Edit Pertanyaan Video Interaktif
                </a>

            </form>
        </div>
    </div>

    <!-- Daftar Video -->
    <div class="card">
        <div class="card-header">
            <h2 class="h5 mb-0">Daftar Video</h2>
        </div>
        <div class="card-body">
            @if ($videos->count() > 0)
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th scope="col">#</th>
                                <th scope="col">Judul</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($videos as $index => $video)
                                <tr>
                                    <th scope="row">{{ $index + 1 }}</th>
                                    <td>
                                        <div>
                                            <strong>{{ $video->title }}</strong>
                                        </div>
                                        <small class="text-muted">
                                            <a href="{{ Storage::url($video->video_path) }}" target="_blank" class="text-decoration-none">
                                                Lihat File ({{ $video->video_path }})
                                            </a>
                                        </small>
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <button
                                                wire:click="deleteVideo({{ $video->id }})"
                                                wire:confirm="Apakah kamu yakin ingin menghapus video ini?"
                                                class="btn btn-sm btn-outline-danger"
                                                title="Hapus Video"
                                            >
                                                ❌ Hapus
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-muted text-center mb-0">Belum ada video.</p>
            @endif
        </div>
    </div>

    <script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('uploadFormStandard');
    const uploadButton = document.getElementById('uploadButton');
    const fileInput = document.getElementById('videoFile');
    const titleInput = document.getElementById('title');
    const fileErrorDiv = document.getElementById('fileError');

    uploadButton.addEventListener('click', function (e) {
        e.preventDefault(); // Cegah submit default

        const title = titleInput.value.trim();
        const file = fileInput.files[0];

        // Reset error
        fileErrorDiv.style.display = 'none';
        fileErrorDiv.textContent = '';

        if (!title) {
            alert('Silakan masukkan judul video.');
            return;
        }

        if (!file) {
            alert('Silakan pilih file video untuk diunggah.');
            return;
        }

        // Cek ukuran file di sisi klien (opsional)
        const maxSizeInBytes = 51200 * 1024; // 50MB
        if (file.size > maxSizeInBytes) {
            alert('File terlalu besar. Maksimal 50MB.');
            return;
        }

        // Set status uploading di PHP dan refresh UI
        @this.uploading = true;
        @this.uploadProgress = 0;
        @this.$refresh();

        // Buat FormData untuk upload file
        const formData = new FormData();
        formData.append('file', file);

        // Buat XMLHttpRequest
        const xhr = new XMLHttpRequest();

        // Event listener untuk progress upload
        xhr.upload.addEventListener('progress', function(e) {
            if (e.lengthComputable) {
                const percentComplete = (e.loaded / e.total) * 100;
                @this.uploadProgress = Math.round(percentComplete);
                @this.$refresh();
                console.log('Progress Upload:', percentComplete + '%');
            }
        });

        // Event listener untuk saat request selesai
        xhr.addEventListener('load', function() {
            if (xhr.status === 200) {
                try {
                    const response = JSON.parse(xhr.responseText);
                    const filePath = response.path;

                    console.log('Upload berhasil, path:', filePath);

                    // Simpan path ke properti Livewire
                    @this.uploadedFilePath = filePath;

                    // Panggil method Livewire untuk menyimpan ke DB
                    @this.call('saveVideo');

                    // Reset status upload
                    @this.uploading = false;
                    @this.uploadProgress = 0;
                    @this.$refresh();

                } catch (e) {
                    console.error('Error parsing response:', e);
                    alert('Terjadi kesalahan saat memproses file.');
                    @this.uploading = false;
                    @this.uploadProgress = 0;
                    @this.$refresh();
                }
            } else {
                console.error('Upload gagal:', xhr.status, xhr.statusText);
                alert('Upload gagal: ' + xhr.status + ' - ' + xhr.statusText);
                @this.uploading = false;
                @this.uploadProgress = 0;
                @this.$refresh();
            }
        });

        // Event listener untuk error jaringan
        xhr.addEventListener('error', function() {
            console.error('Terjadi kesalahan jaringan.');
            alert('Upload gagal: Kesalahan jaringan.');
            @this.uploading = false;
            @this.uploadProgress = 0;
            @this.$refresh();
        });

        // Event listener untuk timeout (opsional)
        xhr.addEventListener('timeout', function() {
            console.error('Request timeout.');
            alert('Upload gagal: Request timeout.');
            @this.uploading = false;
            @this.uploadProgress = 0;
            @this.$refresh();
        });

        // Konfigurasi dan kirim request
        xhr.open('POST', '/api/upload-video'); // <-- Pastikan URL ini benar sesuai route di web.php

        // Ambil CSRF token dari meta tag
        const csrfToken = document.querySelector('meta[name="csrf-token"]');
        if (csrfToken) {
            xhr.setRequestHeader('X-CSRF-TOKEN', csrfToken.getAttribute('content'));
        } else {
            console.error('CSRF token tidak ditemukan.');
            alert('Upload gagal: CSRF token tidak ditemukan.');
            @this.uploading = false;
            @this.uploadProgress = 0;
            @this.$refresh();
            return;
        }

        // Kirim request
        xhr.send(formData);
    });

});
</script>

</div>