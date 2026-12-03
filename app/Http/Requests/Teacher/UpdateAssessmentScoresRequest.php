<?php

namespace App\Http\Requests\Teacher;

use App\Models\Assessment;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAssessmentScoresRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasRole('teacher');
    }

    public function rules(): array
    {
        $assessment = $this->route('assessment');
        $maxScore = $assessment instanceof Assessment ? $assessment->max_score : null;

        return [
            'scores' => ['required', 'array'],
            'scores.*.student_id' => ['required', 'integer', 'exists:students,id'],
            'scores.*.score' => $maxScore === null
                ? ['nullable', 'numeric', 'min:0']
                : ['nullable', 'numeric', 'min:0', 'max:'.$maxScore],
            'scores.*.remarks' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        $assessment = $this->route('assessment');
        $maxScore = $assessment instanceof Assessment ? $assessment->max_score : null;

        return [
            'scores.*.score.max' => 'The score for a student cannot exceed the maximum score of '.$maxScore.'.',
        ];
    }
}
