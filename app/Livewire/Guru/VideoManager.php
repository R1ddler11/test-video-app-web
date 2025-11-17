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

        // Validasi title dan path file
        $validated = $this->validate([
            'title' => 'required|string|max:255',
            'uploadedFilePath' => 'required|string', // Validasi path yang dikirim dari JS
        ]);

        // Buat record video baru
        Video::create([
            'title' => $validated['title'],
            'video_path' => $validated['uploadedFilePath'], // Gunakan path dari JS
        ]);

        // Reset form
        $this->reset(['title', 'uploadedFilePath']); // Reset title dan path
        $this->refreshVideos();
        session()->flash('message', 'Video berhasil diunggah dan ditambahkan.');
    }

    // Method untuk menghapus video
    public function deleteVideo($id)
    {
        $video = Video::findOrFail($id);

        if (Storage::exists($video->video_path)) {
            Storage::delete($video->video_path);
        }

        $video->delete();
        $this->refreshVideos();
        session()->flash('message', 'Video berhasil dihapus.');
    }

    public function render()
    {
        return view('livewire.guru.video-manager', [
            'videos' => $this->videos,
        ]);
    }
}