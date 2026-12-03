{{-- Extracted from resources/views/teacher/assessments/index.blade.php: Configure Weights Modal. --}}
        <!-- Configure Weights Modal -->
        <div class="modal fade" id="configureWeightsModal" tabindex="-1" aria-labelledby="configureWeightsModalLabel"
            aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form id="configureWeightsForm">
                        @csrf
                        <div class="modal-header bg-primary text-white">
                            <h5 class="modal-title" id="configureWeightsModalLabel">
                                <i class="fas fa-balance-scale me-2"></i> Configure Assessment Weights
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"
                                aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="alert alert-info py-2 px-3 small">
                                <strong>Note:</strong> Modifying these weights will apply ONLY to this specific class and
                                subject for the current school year. All grades will be recalculated upon save.
                            </div>

                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" id="useDefaultWeights"
                                    {{ !$assessmentTypePercentages['is_custom'] ? 'checked' : '' }}>
                                <label class="form-check-label fw-bold" for="useDefaultWeights">Use Grade Level Default
                                    Weights</label>
                            </div>

                            <div id="customWeightsContainer"
                                class="{{ !$assessmentTypePercentages['is_custom'] ? 'opacity-50' : '' }}"
                                style="transition: opacity 0.3s;">
                                <div class="mb-3">
                                    <label for="wwWeight" class="form-label">Written Works (%)</label>
                                    <input type="number" class="form-control weight-input" id="wwWeight"
                                        name="written_works" value="{{ $assessmentTypePercentages['written_works'] }}"
                                        min="0" max="100"
                                        {{ !$assessmentTypePercentages['is_custom'] ? 'readonly' : '' }} required>
                                </div>
                                <div class="mb-3">
                                    <label for="ptWeight" class="form-label">Performance Tasks (%)</label>
                                    <input type="number" class="form-control weight-input" id="ptWeight"
                                        name="performance_tasks"
                                        value="{{ $assessmentTypePercentages['performance_tasks'] }}" min="0"
                                        max="100" {{ !$assessmentTypePercentages['is_custom'] ? 'readonly' : '' }}
                                        required>
                                </div>
                                <div class="mb-3">
                                    <label for="qaWeight" class="form-label">Quarterly Assessment (%)</label>
                                    <input type="number" class="form-control weight-input" id="qaWeight"
                                        name="quarterly_assessments"
                                        value="{{ $assessmentTypePercentages['quarterly_assessments'] }}" min="0"
                                        max="100" {{ !$assessmentTypePercentages['is_custom'] ? 'readonly' : '' }}
                                        required>
                                </div>

                                <div class="d-flex justify-content-between align-items-center mt-4">
                                    <span class="fw-bold fs-5">Total:</span>
                                    <span class="fw-bold fs-5"
                                        id="totalWeightDisplay">{{ collect($assessmentTypePercentages)->except('is_custom')->sum() }}%</span>
                                </div>
                                <div class="text-danger small mt-1 d-none" id="weightErrorText">Total weight must be
                                    exactly 100%.</div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary" id="saveWeightsBtn">Save &
                                Recalculate</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

