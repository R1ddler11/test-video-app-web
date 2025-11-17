<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\Video;
use Illuminate\Support\Facades\Log;

class InteractiveVideoPlayer extends Component
{
    public $videoId;
    public $video;
    public $questions = [];
    public $currentQuestion = null;
    public $userAnswer = null;
    public $feedback = '';
    public $showFeedback = false;
    public $isQuestionVisible = false;
    public $answeredQuestions = [];
    public $score = 0;
    public $totalQuestions = 0;
    public $quizCompleted = false;
    public $maxWatchedTime = 0;
    
    // Prevent duplicate question triggers
    private $lastTriggeredQuestionId = null;
    private $lastCheckTime = 0;

    public function mount($id)
    {
        $this->videoId = $id;
        $this->loadVideoAndQuestions();
        
        Log::info('🎬 Video Player Mounted', [
            'video_id' => $this->videoId,
            'total_questions' => $this->totalQuestions,
            'question_times' => $this->questions->pluck('time_seconds')->toArray()
        ]);
    }

    protected function loadVideoAndQuestions()
    {
        $this->video = Video::with('interactiveQuestions')->find($this->videoId);

        if (!$this->video) {
            abort(404, 'Video tidak ditemukan.');
        }

        // Keep as Collection for easy access in Blade
        $this->questions = $this->video->interactiveQuestions
            ->sortBy('time_seconds')
            ->values();

        $this->totalQuestions = $this->questions->count();
    }

    public function onVideoTimeUpdate($currentTime)
    {
        $currentTime = (float) $currentTime;
        
        // Update max watched time
        if ($currentTime > $this->maxWatchedTime) {
            $this->maxWatchedTime = $currentTime;
        }

        // Skip check if question is currently visible
        if ($this->isQuestionVisible) {
            return;
        }

        // Throttle checks (prevent too many calls)
        $now = microtime(true);
        if ($now - $this->lastCheckTime < 0.2) { // 200ms throttle
            return;
        }
        $this->lastCheckTime = $now;

        // Check for questions
        $this->checkForQuestions($currentTime);
    }

    protected function checkForQuestions($currentTime)
    {
        // Increased tolerance for better detection
        $tolerance = 1.0;
        
        foreach ($this->questions as $question) {
            // Skip if already answered
            if (in_array($question->id, $this->answeredQuestions)) {
                continue;
            }
            
            // Skip if this is the last triggered question
            if ($this->lastTriggeredQuestionId === $question->id) {
                continue;
            }
            
            $questionTime = (float) $question->time_seconds;
            $timeDiff = abs($currentTime - $questionTime);
            
            // Trigger if within tolerance and past the question time
            if ($currentTime >= $questionTime && $timeDiff <= $tolerance) {
                Log::info('✅ Question TRIGGERED', [
                    'question_id' => $question->id,
                    'question_time' => $questionTime,
                    'current_time' => $currentTime,
                    'time_diff' => $timeDiff,
                    'question_text' => substr($question->question_text, 0, 50)
                ]);
                
                $this->showQuestion($question);
                break; // Only show one question at a time
            } else {
                // Debug: Why question not triggered
                if ($currentTime >= $questionTime - 2 && $currentTime <= $questionTime + 2) {
                    Log::debug('⏱ Near question but not triggered', [
                        'question_id' => $question->id,
                        'question_time' => $questionTime,
                        'current_time' => $currentTime,
                        'time_diff' => $timeDiff,
                        'within_tolerance' => $timeDiff <= $tolerance,
                        'past_time' => $currentTime >= $questionTime
                    ]);
                }
            }
        }
    }

    protected function showQuestion($question)
    {
        // Prevent showing if already visible
        if ($this->isQuestionVisible) {
            Log::warning('⚠️ Attempted to show question while one is already visible');
            return;
        }

        $this->currentQuestion = $question;
        $this->lastTriggeredQuestionId = $question->id;
        $this->userAnswer = null;
        $this->feedback = '';
        $this->showFeedback = false;
        $this->isQuestionVisible = true;

        Log::info('🎯 Showing Question Modal', [
            'question_id' => $question->id,
            'question_text' => $question->question_text,
            'time' => $question->time_seconds
        ]);

        // Pause video at question time
        $this->dispatch('pause-video');
        $this->dispatch('seek-to-time', time: $question->time_seconds);
    }

    public function selectAnswer($index)
    {
        if (!$this->currentQuestion || $this->showFeedback) {
            Log::warning('⚠️ Invalid answer attempt', [
                'has_question' => !is_null($this->currentQuestion),
                'feedback_shown' => $this->showFeedback
            ]);
            return;
        }

        $this->userAnswer = (int) $index;
        $correctIndex = (int) ($this->currentQuestion->correct_option_index ?? 0);
        $isCorrect = ($this->userAnswer === $correctIndex);

        Log::info('💡 Answer Selected', [
            'question_id' => $this->currentQuestion->id,
            'user_answer' => $this->userAnswer,
            'correct_answer' => $correctIndex,
            'is_correct' => $isCorrect
        ]);

        // Generate feedback
        if ($isCorrect) {
            $this->feedback = '✅ Jawabanmu benar!';
            $this->score++;
        } else {
            $options = is_array($this->currentQuestion->options) 
                ? $this->currentQuestion->options 
                : json_decode($this->currentQuestion->options, true);
            
            $correctOption = $options[$correctIndex] ?? 'Unknown';
            $this->feedback = "❌ Jawabanmu salah. Jawaban yang benar: $correctOption";
        }

        $this->showFeedback = true;

        // Mark as answered
        if (!in_array($this->currentQuestion->id, $this->answeredQuestions)) {
            $this->answeredQuestions[] = $this->currentQuestion->id;
        }

        Log::info('📊 Progress Update', [
            'score' => $this->score,
            'answered' => count($this->answeredQuestions),
            'total' => $this->totalQuestions
        ]);
    }

    public function hideQuestion()
    {
        if (!$this->currentQuestion) {
            return;
        }

        Log::info('▶ Hiding Question, Resuming Video', [
            'question_id' => $this->currentQuestion->id
        ]);

        // Update max watched to just past question
        $questionTime = $this->currentQuestion->time_seconds;
        if ($questionTime + 1 > $this->maxWatchedTime) {
            $this->maxWatchedTime = $questionTime + 1;
            $this->dispatch('update-max-time', time: $this->maxWatchedTime);
        }

        // Reset question state
        $this->isQuestionVisible = false;
        $this->currentQuestion = null;
        $this->userAnswer = null;
        $this->feedback = '';
        $this->showFeedback = false;
        
        // Allow next question to be triggered
        $this->lastTriggeredQuestionId = null;

        // Resume video
        $this->dispatch('play-video');
    }

    public function resetQuiz()
    {
        Log::info('🔄 Quiz Reset');

        $this->answeredQuestions = [];
        $this->score = 0;
        $this->quizCompleted = false;
        $this->currentQuestion = null;
        $this->lastTriggeredQuestionId = null;
        $this->userAnswer = null;
        $this->feedback = '';
        $this->showFeedback = false;
        $this->isQuestionVisible = false;
        $this->maxWatchedTime = 0;
        $this->lastCheckTime = 0;

        $this->dispatch('reset-video');
    }

    public function onVideoEnded()
    {
        Log::info('🏁 Video Ended', [
            'answered' => count($this->answeredQuestions),
            'total' => $this->totalQuestions,
            'score' => $this->score
        ]);

        // Show completion only if all questions answered
        if (count($this->answeredQuestions) >= $this->totalQuestions) {
            $this->quizCompleted = true;
        } else {
            Log::warning('⚠️ Video ended but not all questions answered');
        }
    }

    public function render()
    {
        return view('livewire.interactive-video-player');
    }
}