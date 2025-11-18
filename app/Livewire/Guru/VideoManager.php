<?php

namespace App\Livewire\Guru;

use Livewire\Component;
use App\Models\Video;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class VideoManager extends Component
{
    // Hapus trait WithFileUploads karena kita tidak menggunakan wire:model untuk upload
    // use WithFileUploads;

    public $title = '';
    // Hapus properti videoFile karena kita tidak menyimpan file langsung di sini
    // public $videoFile = null;
    public $videos = [];

    // Status upload untuk simulasi
    public $uploading = false;
    public $uploadProgress = 0;

    // Properti untuk menyimpan path file sementara
    public $uploadedFilePath = '';

    public function mount()
    {
        $this->refreshVideos();
    }

    public function refreshVideos()
    {
        $this->videos = Video::all();
    }

    // Method untuk menyimpan video (dipanggil setelah file diupload via JS)
public function saveVideo()
{
    $this->resetErrorBag(); // Reset error sebelumnya

    $validated = $this->validate([
        'title' => 'required|string|max:255',
        'uploadedFilePath' => 'required|string', // Validasi path yang dikirim dari JS
    ]);

    // Buat record video baru
    Video::create([
        'title' => $validated['title'],
        'video_path' => $validated['uploadedFilePath'], // Gunakan path dari JS
    ]);

    // --- TAMBAHKAN INI ---
    // Reset form input setelah sukses disimpan
    $this->reset(['title', 'uploadedFilePath']); // Reset title dan path
    // ----------------------

    $this->refreshVideos();
    session()->flash('message', 'Video berhasil diunggah dan ditambahkan. (Refresh halaman jika ingin menambahkan video lagi)');
    $this->uploading = false; // Reset status upload
    $this->uploadProgress = 0; // Reset progress
}

    // Method untuk menghapus video
public function deleteVideo($id)
{
    $video = Video::find($id);

    if (!$video) {
        session()->flash('message', "Video dengan ID $id tidak ditemukan.");
        return;
    }

    $path = $video->video_path; // Contoh: 'videos/nama_file.mp4'

    if (!empty($path)) {
        // Gunakan disk 'public' secara eksplisit
        $disk = Storage::disk('public');

        // Cek apakah file ada di disk 'public'
        if ($disk->exists($path)) {
            // Hapus file dari disk 'public'
            $disk->delete($path);
            // Tidak perlu cek apakah delete berhasil, karena jika gagal, biasanya akan ada exception
        }
        // Jika file tidak ditemukan, kita tetap lanjutkan ke penghapusan database
    }

    // Hapus record dari database
    $video->delete();

    // Refresh daftar video
    $this->refreshVideos();

    // Set flash message
    session()->flash('message', "Video '{$video->title}' berhasil dihapus.");
}

    public function render()
    {
        return view('livewire.guru.video-manager', [
            'videos' => $this->videos,
        ]);
    }
}