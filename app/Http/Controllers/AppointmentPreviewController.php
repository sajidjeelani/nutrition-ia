<?php

namespace App\Http\Controllers;

use App\Support\AppointmentPreview;
use Illuminate\Http\Request;

class AppointmentPreviewController extends Controller
{
    public function index()
    {
        return view('pages.appointments.index');
    }

    public function create(Request $request)
    {
        $selected = $request->query('patient', '');
        abort_unless(is_string($selected) && ($selected === '' || AppointmentPreview::patient($selected)), 404);
        $date = $request->query('date', config('appointment-preview.initial_date'));
        $time = $request->query('time', '09:00');
        abort_unless(is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date) && strtotime($date) && date('Y-m-d', strtotime($date)) === $date, 404);
        abort_unless(is_string($time) && preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $time), 404);
        return view('pages.appointments.form', ['mode' => 'create', 'appointment' => null, 'selected' => $selected, 'date' => $date, 'time' => $time]);
    }

    public function page(string $locale, string $fixture)
    {
        $appointment = collect(AppointmentPreview::records())->firstWhere('id', $fixture);
        abort_unless($appointment, 404);
        $patient = AppointmentPreview::patient($appointment['patient_id']);
        if (request()->routeIs('preview.appointments.edit')) {
            return view('pages.appointments.form', ['mode' => 'edit', 'appointment' => $appointment, 'selected' => $patient['id'], 'date' => $appointment['date'], 'time' => $appointment['time']]);
        }
        return view('pages.appointments.show', compact('appointment', 'patient'));
    }
}
