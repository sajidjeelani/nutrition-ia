import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/patient-engagement.css', 'resources/css/voice-note.css', 'resources/js/voice-note.js', 'resources/css/app.css', 'resources/css/help.css', 'resources/css/marketing.css', 'resources/css/patients.css', 'resources/css/consultations.css', 'resources/css/appointments.css', 'resources/js/app.js', 'resources/css/poc-voice-patient.css', 'resources/js/poc-voice-patient.js'],
            refresh: true,
        }),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
