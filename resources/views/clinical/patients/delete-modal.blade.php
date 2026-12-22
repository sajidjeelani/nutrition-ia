<div class="modal fade" id="delete-patient-{{ $patient->public_id }}" tabindex="-1" data-patient-delete-modal
    aria-labelledby="delete-patient-title-{{ $patient->public_id }}" aria-describedby="delete-patient-description-{{ $patient->public_id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="post" action="{{ route('clinical.patients.destroy', ['locale' => app()->getLocale(), 'patient' => $patient]) }}">
            @csrf
            @method('DELETE')
            <div class="modal-header">
                <h2 class="modal-title h5" id="delete-patient-title-{{ $patient->public_id }}">{{ __('patient_deletion.title') }}</h2>
                <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="{{ __('patients.cancel') }}"></button>
            </div>
            <div class="modal-body">
                <p id="delete-patient-description-{{ $patient->public_id }}">{{ __('patient_deletion.description', ['name' => $patient->full_name]) }}</p>
                <label class="form-check">
                    <input class="form-check-input" type="checkbox" name="confirm_delete" value="1" required>
                    <span class="form-check-label">{{ __('patient_deletion.confirm') }}</span>
                </label>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">{{ __('patients.cancel') }}</button>
                <button class="btn btn-danger" type="submit">{{ __('patient_deletion.submit') }}</button>
            </div>
        </form>
    </div>
</div>
