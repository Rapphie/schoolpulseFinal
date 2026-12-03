{{-- Absenteeism analytics partial: modals/interventions. --}}
    <!-- Flag Intervention Modal -->
    <div class="modal fade" id="flagInterventionModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-light">
                    <h5 class="modal-title">
                        <i class="fas fa-flag text-warning me-2"></i>Flag High-Risk Student
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-1">
                        <strong id="flagStudentName"></strong>
                        <span class="badge bg-danger ms-2" id="flagRiskLabel"></span>
                        <span class="text-muted small" id="flagForecastPct"></span>
                    </p>
                    <div class="mb-2 mt-3">
                        <label for="flagRemarks" class="form-label">Remarks <span class="text-muted small">(optional)</span></label>
                        <textarea id="flagRemarks" class="form-control" rows="3"
                            placeholder="Describe the intervention or concern..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-warning" id="submitFlagBtn">
                        <i class="fas fa-flag me-1"></i>Flag for Intervention
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Mend Intervention Modal -->
    <div class="modal fade" id="mendInterventionModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-light">
                    <h5 class="modal-title">
                        <i class="fas fa-check-circle text-success me-2"></i>Mark as Mended
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Confirm that this student's intervention has been resolved.</p>
                    <div class="mb-2">
                        <label for="mendRemarks" class="form-label">Additional Remarks <span class="text-muted small">(optional)</span></label>
                        <textarea id="mendRemarks" class="form-control" rows="3"
                            placeholder="Describe the outcome of the intervention..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-success" id="submitMendBtn">
                        <i class="fas fa-check me-1"></i>Mark as Mended
                    </button>
                </div>
            </div>
        </div>
    </div>
