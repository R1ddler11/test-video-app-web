<div class="container mx-auto p-4 max-w-7xl">
    <!-- Notification Popup -->
    @if (session()->has('message'))
        <div id="successNotification" class="fixed top-4 right-4 bg-green-500 text-white px-6 py-4 rounded-lg shadow-lg flex items-center gap-3 z-50 animate-fade-in">
            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
            <span>{{ session('message') }}</span>
            <button type="button" onclick="document.getElementById('successNotification').remove()" class="ml-2 text-green-100 hover:text-white">
                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/>
                </svg>
            </button>
        </div>
        <script>
            setTimeout(() => {
                const notif = document.getElementById('successNotification');
                if (notif) notif.remove();
            }, 5000);
        </script>
    @endif

    <h1 class="text-2xl font-bold mb-6">Admin Panel - Video Manager</h1>

    <!-- Form untuk menambah video baru -->
    <div class="bg-white shadow-md rounded-lg p-6 mb-6">
        <div class="mb-4">
            <h2 class="text-lg font-semibold mb-0">Tambah Video Baru</h2>
        </div>
        <div class="card-body">
            <!-- Form Standard -->
            <form id="uploadFormStandard">
                <div class="mb-4">
                    <label for="title" class="block text-sm font-medium text-gray-700 mb-1">Judul Video</label>
                    <input
                        type="text"
                        class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500 @error('title') border-red-500 @enderror"
                        id="title"
                        wire:model="title"
                        placeholder="Masukkan judul video"
                        required
                    >
                    @error('title')
                        <div class="text-red-500 text-xs mt-1">
                            {{ $message }}
                        </div>
                    @enderror
                </div>

                <div class="mb-4">
                    <label for="videoFile" class="block text-sm font-medium text-gray-700 mb-1">File Video (MP4, MOV, AVI, MKV max 50MB)</label>
                    <input
                        type="file"
                        class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500 @error('videoFile') border-red-500 @enderror"
                        id="videoFile"
                        accept="video/mp4,video/quicktime,video/x-msvideo,video/x-matroska"
                        required
                    >
                    <div id="fileError" class="text-red-500 text-xs mt-1 hidden"></div>
                </div>

                <!-- Status Upload -->
                @if($uploading)
                    <div class="mb-4">
                        <div class="flex justify-between items-center mb-1">
                            <small class="text-gray-600">Mengupload...</small>
                            <small class="text-gray-600">{{ $uploadProgress }}%</small>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-2.5">
                            <div class="bg-blue-600 h-2.5 rounded-full transition-all duration-300" style="width: {{ $uploadProgress }}%"></div>
                        </div>
                    </div>
                @endif

                <!-- Tombol Submit -->
                @if($uploading)
                    <button type="button" class="w-full bg-blue-400 text-white font-bold py-2 px-4 rounded focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-opacity-50 cursor-not-allowed" disabled>
                        <span class="flex items-center justify-center">
                            <svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                            </svg>
                            Mengupload...
                        </span>
                    </button>
                @else
                    <button type="button" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-opacity-50" id="uploadButton">
                        <span class="flex items-center justify-center">
                            📤 Unggah Video
                        </span>
                    </button>
                @endif

                <a
                    href="/guru/interactive-question-manager"
                    class="w-full block bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-opacity-50 text-center mt-2"
                    title="Edit Pertanyaan Video Interaktif"
                >
                    📝 Edit Pertanyaan Video Interaktif
                </a>
            </form>
        </div>
    </div>

    <!-- Daftar Video -->
    <div class="bg-white shadow-md rounded-lg p-6 mb-6">
        <div class="mb-4">
            <h2 class="text-lg font-semibold mb-0">Daftar Video</h2>
        </div>
        <div class="card-body">
            @if ($videos->count() > 0)
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">#</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Judul</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach ($videos as $index => $video)
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $index + 1 }}</td>
                                    <td class="px-6 py-4">
                                        <div class="text-sm font-medium text-gray-900">{{ $video->title }}</div>
                                        <div class="text-sm text-gray-500">
                                            <a href="{{ Storage::url($video->video_path) }}" target="_blank" class="text-blue-600 hover:text-blue-900">
                                                Lihat preview video yang anda unggah
                                            </a>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        <div class="flex">
                                            <button
                                                wire:click="deleteVideo({{ $video->id }})"
                                                wire:confirm="Apakah kamu yakin ingin menghapus video ini?"
                                                class="text-white font-bold hover:bg-red-800 p-2 rounded bg-red-600"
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
                <p class="text-gray-600 text-center mb-0">Belum ada video.</p>
            @endif
        </div>
    </div>

    <div class="h-4"></div>
</div>


<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('uploadFormStandard');
    const uploadButton = document.getElementById('uploadButton');
    const fileInput = document.getElementById('videoFile');
    const titleInput = document.getElementById('title');
    const fileErrorDiv = document.getElementById('fileError');

    const allowedMimeTypes = ['video/mp4', 'video/quicktime', 'video/x-msvideo', 'video/x-matroska'];
    const allowedExtensions = ['mp4', 'mov', 'avi', 'mkv'];

    function showNotification(message, type = 'error') {
        const notifClass = type === 'error' ? 'bg-red-500' : 'bg-green-500';
        const icon = type === 'error' ? '❌' : '✅';
        
        const notification = document.createElement('div');
        notification.className = `fixed top-4 right-4 ${notifClass} text-white px-6 py-4 rounded-lg shadow-lg flex items-center gap-3 z-50 animate-fade-in`;
        notification.innerHTML = `
            <span>${icon} ${message}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-opacity-75 hover:text-opacity-100">
                ✕
            </button>
        `;
        
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.remove();
        }, 5000);
    }

    function getFileExtension(filename) {
        return filename.split('.').pop().toLowerCase();
    }

    uploadButton.addEventListener('click', function (e) {
        e.preventDefault();

        const title = titleInput.value.trim();
        const file = fileInput.files[0];

        fileErrorDiv.classList.add('hidden');
        fileErrorDiv.textContent = '';

        if (!title) {
            showNotification('Silakan masukkan judul video.', 'error');
            return;
        }

        if (!file) {
            showNotification('Silakan pilih file video untuk diunggah.', 'error');
            return;
        }

        // Validasi tipe file
        const fileExtension = getFileExtension(file.name);
        if (!allowedExtensions.includes(fileExtension) && !allowedMimeTypes.includes(file.type)) {
            showNotification(`Format file tidak didukung. Gunakan: MP4, MOV, AVI, atau MKV.`, 'error');
            fileErrorDiv.textContent = 'Format file tidak didukung. Gunakan: MP4, MOV, AVI, atau MKV.';
            fileErrorDiv.classList.remove('hidden');
            return;
        }

        // Cek ukuran file
        const maxSizeInBytes = 51200 * 1024; // 50MB
        if (file.size > maxSizeInBytes) {
            showNotification('File terlalu besar. Maksimal 50MB.', 'error');
            return;
        }

        @this.uploading = true;
        @this.uploadProgress = 0;
        @this.$refresh();

        const formData = new FormData();
        formData.append('file', file);

        const xhr = new XMLHttpRequest();

        xhr.upload.addEventListener('progress', function(e) {
            if (e.lengthComputable) {
                const percentComplete = (e.loaded / e.total) * 100;
                @this.uploadProgress = Math.round(percentComplete);
                @this.$refresh();
            }
        });

        xhr.addEventListener('load', function() {
            if (xhr.status === 200) {
                try {
                    const response = JSON.parse(xhr.responseText);
                    const filePath = response.path;

                    @this.uploadedFilePath = filePath;
                    @this.call('saveVideo');

                    // Reset form inputs
                    titleInput.value = '';
                    fileInput.value = '';

                    @this.uploading = false;
                    @this.uploadProgress = 0;
                    @this.$refresh();

                } catch (e) {
                    showNotification('Terjadi kesalahan saat memproses file.', 'error');
                    @this.uploading = false;
                    @this.uploadProgress = 0;
                    @this.$refresh();
                }
            } else {
                showNotification(`Upload gagal: ${xhr.status} - ${xhr.statusText}`, 'error');
                @this.uploading = false;
                @this.uploadProgress = 0;
                @this.$refresh();
            }
        });

        xhr.addEventListener('error', function() {
            showNotification('Upload gagal: Kesalahan jaringan.', 'error');
            @this.uploading = false;
            @this.uploadProgress = 0;
            @this.$refresh();
        });

        xhr.addEventListener('timeout', function() {
            showNotification('Upload gagal: Request timeout.', 'error');
            @this.uploading = false;
            @this.uploadProgress = 0;
            @this.$refresh();
        });

        xhr.open('POST', '/api/upload-video');

        const csrfToken = document.querySelector('meta[name="csrf-token"]');
        if (csrfToken) {
            xhr.setRequestHeader('X-CSRF-TOKEN', csrfToken.getAttribute('content'));
        } else {
            showNotification('Upload gagal: CSRF token tidak ditemukan.', 'error');
            @this.uploading = false;
            @this.uploadProgress = 0;
            @this.$refresh();
            return;
        }

        xhr.send(formData);
    });

});
</script>