<?php

use Illuminate\Support\Facades\Route;
use App\Livewire\TestComponent;
use App\Livewire\TestSimple;
use App\Livewire\InteractiveVideoPlayer;
use App\Livewire\Guru\VideoManager;
use App\Livewire\Guru\InteractiveQuestionManager;
use App\Http\Controllers\YourExistingController;
use App\Http\Controllers\Api\VideoUploadController; 

Route::get('/test-livewire', TestComponent::class)->name('test.livewire');
Route::get('/guru/video-manager', VideoManager::class)->name('guru.video.manager');
Route::post('/upload-video', [VideoUploadController::class, 'upload'])->name('api.upload.video');
Route::get('/video/{id}', InteractiveVideoPlayer::class)->name('interactive.video');
Route::post('/api/upload-video', [VideoUploadController::class, 'upload'])->name('api.upload.video');
Route::get('/guru/interactive-question-manager', InteractiveQuestionManager::class)->name('guru.interactive.question.manager');