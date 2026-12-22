<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/** Read-only presentation data; no booking rules or persistence. */
class AppointmentPreview
{
    public static function records(): array
    {
        return collect(config('appointment-preview.records'))->sortBy(fn ($record) => $record['date'].'T'.$record['time'])->values()->all();
    }

    public static function patient(string $id): array
    {
        return collect(config('patient-preview.patients'))->firstWhere('id', $id) ?? [];
    }

    public static function today(): string
    {
        return CarbonImmutable::today('Europe/Paris')->toDateString();
    }

    public static function url(array $record): string
    {
        return route('preview.appointments.show', ['locale' => app()->getLocale(), 'fixture' => $record['id']]);
    }

    public static function clientRecords(): array
    {
        return array_map(function ($record) {
            $patient = self::patient($record['patient_id']);
            return $record + ['name' => $patient['first_name'].' '.$patient['last_name'], 'url' => self::url($record)];
        }, self::records());
    }
}
