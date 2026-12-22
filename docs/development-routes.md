# Development route inventory

Generated from the route collection. Every listed route is blocked outside local/testing by the central DevelopmentSurface guard (and the global security middleware); production requests receive 404 before the controller. Existing narrower local guards remain. SEVE_DEVELOPMENT_ROUTES=false can additionally disable these surfaces locally. UI kit is guarded as well.

All preview/poc fixtures are fictional; the development patient material routes can access stored records only under the existing authenticated practitioner/practice/clinical boundaries and are not a patient authentication substitute. No development link sender is enabled in production.

| Method | URI | Name |
|---|---|---|
| GET,HEAD | /{locale}/development/patients/{patient}/documents/{document} | clinical.documents.patient |
| GET,HEAD | /{locale}/development/patients/{patient}/plans/{plan} | clinical.engagement.show |
| POST | /{locale}/development/patients/{patient}/plans/{plan} | clinical.engagement.save |
| POST | /{locale}/previews/patient-language/generate | preview.health-literacy.generate |
| GET,HEAD | /{locale}/poc/voice-patient-extraction | poc.voice-patient.index |
| GET,HEAD | /{locale}/poc/voice-patient-extraction/lab | poc.voice-patient.lab |
| POST | /{locale}/poc/voice-patient-extraction/analyze | poc.voice-patient.analyze |
| POST | /{locale}/poc/voice-patient-extraction/process | poc.voice-patient.process |
| GET,HEAD | /{locale}/ui-kit | ui-kit |
| GET,HEAD | /{locale}/previews/public | preview.public |
| GET,HEAD | /{locale}/previews/nutritionist | preview.nutritionist |
| GET,HEAD | /{locale}/previews/nutritionist/appointments | preview.appointments.index |
| GET,HEAD | /{locale}/previews/nutritionist/appointments/create | preview.appointments.create |
| GET,HEAD | /{locale}/previews/nutritionist/appointments/{fixture}/edit | preview.appointments.edit |
| GET,HEAD | /{locale}/previews/nutritionist/appointments/{fixture} | preview.appointments.show |
| POST | /{locale}/previews/nutritionist/consultations/{fixture}/clinical-documents | preview.consultations.clinical-documents |
| POST | /{locale}/previews/nutritionist/consultations/{fixture}/nutrition-plan | preview.consultations.nutrition-plan |
| POST | /{locale}/previews/nutritionist/consultations/{fixture}/nutrition-plan/meal | preview.consultations.nutrition-meal |
| GET,HEAD | /{locale}/previews/nutritionist/consultations | preview.consultations.index |
| GET,HEAD | /{locale}/previews/nutritionist/consultations/create | preview.consultations.create |
| POST | /{locale}/previews/nutritionist/consultations/{fixture}/analyze | preview.consultations.analyze |
| POST | /{locale}/previews/nutritionist/consultations/{fixture}/document | preview.consultations.document |
| GET,HEAD | /{locale}/previews/nutritionist/consultations/{fixture}/workspace | preview.consultations.workspace |
| GET,HEAD | /{locale}/previews/nutritionist/consultations/{fixture}/review | preview.consultations.review |
| GET,HEAD | /{locale}/previews/nutritionist/consultations/{fixture} | preview.consultations.show |
| GET,HEAD | /{locale}/previews/nutritionist/patients | preview.patients.index |
| GET,HEAD | /{locale}/previews/nutritionist/patients/create | preview.patients.create |
| GET,HEAD | /{locale}/previews/nutritionist/patients/{patient}/edit | preview.patients.edit |
| GET,HEAD | /{locale}/previews/nutritionist/patients/{patient} | preview.patients.show |
| GET,HEAD | /{locale}/previews/patient/plan | preview.patient.plan |
| GET,HEAD | /{locale}/previews/patient | preview.patient |
| GET,HEAD | /{locale}/previews/super-admin | preview.super-admin |
