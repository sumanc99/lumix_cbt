<?php

namespace App\Models;

use Database\Factories\OptionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Option extends Model
{
    /** @use HasFactory<OptionFactory> */
    use HasFactory;

    /** @var array<string, mixed> */
    protected $attributes = [
        'is_correct' => false,
        'position' => 0,
    ];

    /** @var list<string> */
    protected $fillable = [
        'question_id',
        'option_text',
        'image_path',
        'is_correct',
        'position',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_correct' => 'boolean',
            'position' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Question, $this>
     */
    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }
}
