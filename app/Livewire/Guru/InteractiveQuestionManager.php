<?php

namespace App\Livewire\Guru;

use Livewire\Component;
use App\Models\Video;
use App\Models\InteractiveQuestion;

class InteractiveQuestionManager extends Component
{
    public $selectedVideoId = null;
    public $questionId = null;
    public $question_text = '';
    public $time_seconds = 0;
    public $options = ['', ''];
    public $correct_option_index = 0;
    public $videos;
    public $questions;

    public function mount()
    {
        $this->videos = Video::all();
        $this->questions = collect();
    }

    // Ganti updatedSelectedVideoId dengan method biasa
    public function selectVideo($id)
    {
        $this->selectedVideoId = $id;
        $this->loadQuestions();
        $this->resetForm();
    }

    public function loadQuestions()
    {
        if ($this->selectedVideoId) {
            $this->questions = InteractiveQuestion::where('video_id', (int)$this->selectedVideoId)->get();
        } else {
            $this->questions = collect();
        }
    }

    // ... (sisanya method seperti editQuestion, deleteQuestion, addOption, removeOption, saveQuestion, resetForm tetap sama) ...

    // Contoh method saveQuestion (pastikan tidak bergantung pada $selectedVideoId yang kosong)
    public function saveQuestion()
    {
        $validated = $this->validate([
            'selectedVideoId' => 'required|exists:videos,id', // Validasi tetap perlu
            'question_text' => 'required|string|max:1000',
            'time_seconds' => 'required|integer|min:0',
            'options' => 'required|array|min:2',
            'options.*' => 'required|string|max:255',
            'correct_option_index' => 'required|integer|min:0|lt:'.count($this->options),
        ], [
            'selectedVideoId.required' => 'Silakan pilih video terlebih dahulu.',
            'selectedVideoId.exists' => 'Video yang dipilih tidak valid.',
            'options.min' => 'Minimal harus ada 2 pilihan jawaban.',
            'correct_option_index.lt' => 'Indeks jawaban benar tidak valid untuk jumlah pilihan saat ini.',
        ]);

        if ($this->questionId) {
            $question = InteractiveQuestion::findOrFail($this->questionId);
            $question->update([
                'video_id' => $this->selectedVideoId, // Gunakan nilai yang sudah diset
                'question_text' => $validated['question_text'],
                'time_seconds' => $validated['time_seconds'],
                'options' => $validated['options'],
                'correct_option_index' => $validated['correct_option_index'],
            ]);
            session()->flash('message', 'Pertanyaan berhasil diperbarui.');
        } else {
            InteractiveQuestion::create([
                'video_id' => $this->selectedVideoId, // Gunakan nilai yang sudah diset
                'question_text' => $validated['question_text'],
                'time_seconds' => $validated['time_seconds'],
                'options' => $validated['options'],
                'correct_option_index' => $validated['correct_option_index'],
            ]);
            session()->flash('message', 'Pertanyaan berhasil ditambahkan.');
        }

        $this->resetForm();
        $this->loadQuestions();
    }

    public function resetForm()
    {
        $this->reset(['questionId', 'question_text', 'time_seconds', 'options', 'correct_option_index']);
        $this->options = ['', ''];
    }

    // ... (tambahkan method editQuestion, deleteQuestion di sini jika belum) ...

    public function editQuestion($id)
    {
        $question = InteractiveQuestion::findOrFail($id);
        $this->questionId = $question->id;
        $this->question_text = $question->question_text;
        $this->time_seconds = $question->time_seconds;
        $this->options = $question->options;
        $this->correct_option_index = $question->correct_option_index;

        while (count($this->options) < 2) {
            $this->options[] = '';
        }
    }

    public function deleteQuestion($id)
    {
        InteractiveQuestion::destroy($id);
        $this->loadQuestions();
        session()->flash('message', 'Pertanyaan berhasil dihapus.');
    }

        public function addOption()
    {
        $this->options[] = '';
    }

    public function removeOption($index)
{
    if (count($this->options) > 2) {
        unset($this->options[$index]);
        $this->options = array_values($this->options); // Re-index array

        // Jika indeks yang dihapus adalah jawaban benar atau sebelumnya,
        // sesuaikan indeks jawaban benar
        if ($this->correct_option_index > $index) {
            $this->correct_option_index--;
        } elseif ($this->correct_option_index == $index) {
             // Jika jawaban benar dihapus, atur ke indeks 0 atau pilih indeks lain
             $this->correct_option_index = max(0, count($this->options) - 1);
        }
    }
}

    public function render()
    {
        return view('livewire.guru.interactive-question-manager');
    }
}