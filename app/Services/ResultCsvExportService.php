<?php

namespace App\Services;

use App\Models\Result;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResultCsvExportService
{
    /** @var list<string> */
    public const HEADERS = [
        'Admission Number',
        'Student Name',
        'Session',
        'Term',
        'Class',
        'Class Arm',
        'Subject',
        'Category',
        'Assessment Type',
        'Assessment Title',
        'Score',
        'Total Marks',
        'Percentage (%)',
        'Correct',
        'Wrong',
        'Unanswered',
        'Finalized At',
    ];

    /**
     * Build CSV content for a query or collection of results.
     *
     * @param  Builder<Result>|Collection<int, Result>  $results
     */
    public function toCsv(Builder|Collection $results): string
    {
        $handle = fopen('php://temp', 'r+');

        fputcsv($handle, self::HEADERS);

        $rows = $this->resolveCollection($results);

        foreach ($rows as $result) {
            fputcsv($handle, $this->mapRow($result));
        }

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    /**
     * Stream a CSV download for a query or collection of results.
     *
     * @param  Builder<Result>|Collection<int, Result>  $results
     */
    public function streamDownload(Builder|Collection $results, string $filename = 'cbt-results.csv'): StreamedResponse
    {
        $rows = $this->resolveCollection($results);

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, self::HEADERS);

            foreach ($rows as $result) {
                fputcsv($handle, $this->mapRow($result));
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @param  Builder<Result>|Collection<int, Result>  $results
     * @return Collection<int, Result>
     */
    protected function resolveCollection(Builder|Collection $results): Collection
    {
        $relations = [
            'student',
            'classArm.schoolClass',
            'cbt.academicSession',
            'cbt.term',
            'cbt.schoolClass',
            'cbt.subject',
            'cbt.assessmentType',
        ];

        if ($results instanceof Builder) {
            return (clone $results)->with($relations)->get();
        }

        return $results->loadMissing($relations);
    }

    /**
     * @return list<int|float|string>
     */
    protected function mapRow(Result $result): array
    {
        $cbt = $result->cbt;

        return [
            $result->student?->admission_number ?? '',
            $result->student?->fullname ?? '',
            $cbt?->academicSession?->name ?? '',
            $cbt?->term?->name ?? '',
            $cbt?->schoolClass?->name ?? '',
            $result->classArm?->full_name ?? '',
            $cbt?->subject?->name ?? '',
            $cbt?->assessmentType?->category?->label() ?? '',
            $cbt?->assessmentType?->name ?? '',
            $cbt?->title ?? '',
            (string) $result->score,
            (string) $result->total_marks,
            (string) $result->percentage,
            $result->correct_answers,
            $result->wrong_answers,
            $result->unanswered,
            $result->finalized_at?->toDateTimeString() ?? '',
        ];
    }
}
