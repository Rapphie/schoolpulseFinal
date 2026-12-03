<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LLC extends Model
{
    /** @use HasFactory<\Database\Factories\LLCFactory> */
    use HasFactory;

    protected $table = 'llc';

    protected $fillable = [
        'subject_id',
        'section_id',
        'teacher_id',
        'school_year_id',
        'quarter',
        'exam_title',
        'total_students',
        'total_items',
    ];

    protected $casts = [
        'subject_id' => 'integer',
        'section_id' => 'integer',
        'teacher_id' => 'integer',
        'school_year_id' => 'integer',
        'quarter' => 'integer',
        'total_students' => 'integer',
        'total_items' => 'integer',
    ];

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class);
    }

    public function llcItems(): HasMany
    {
        return $this->hasMany(LLCItem::class, 'llc_id');
    }
}
