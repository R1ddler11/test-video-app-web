<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class Video extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'video_path',
    ];

    // Method untuk menyimpan file video ke storage
    public static function storeVideoFile(UploadedFile $file): string
    {
        // Simpan ke folder 'videos' di disk 'public'
        // Contoh path yang dikembalikan: 'videos/filename.mp4'
        return $file->store('videos', 'public');
    }

    // Relasi ke InteractiveQuestion (jika ada)
    public function interactiveQuestions()
    {
        return $this->hasMany(InteractiveQuestion::class);
    }
}