<?php

namespace App\Models;

use Database\Factories\QuestionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Question extends Model
{
    /** @use HasFactory<QuestionFactory> */
    use HasFactory;

    /** @var array<string, mixed> */
    protected $attributes = [
        'type' => 'mcq',
        'position' => 0,
    ];

    /** @var list<string> */
    protected $fillable = [
        'cbt_id',
        'question',
        'image_path',
        'type',
        'mark',
        'position',
        'explanation',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mark' => 'decimal:2',
            'position' => 'integer',
        ];
    }

    /**
     * @return HasMany<Option, $this>
     */
    public function options(): HasMany
    {
        return $this->hasMany(Option::class)->orderBy('position')->orderBy('id');
    }

    /**
     * @return HasOne<Option, $this>
     */
    public function correctOption(): HasOne
    {
        return $this->hasOne(Option::class)->where('is_correct', true);
    }

    /**
     * @return BelongsTo<Cbt, $this>
     */
    public function cbt(): BelongsTo
    {
        return $this->belongsTo(Cbt::class);
    }
}
