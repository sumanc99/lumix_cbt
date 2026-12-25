<?php

namespace App\Enums;

enum AssessmentCategory: string
{
    case Test = 'test';
    case Examination = 'examination';

    public function label(): string
    {
        return match ($this) {
            self::Test => 'Test',
            self::Examination => 'Examination',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Test => 'info',
            self::Examination => 'primary',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
