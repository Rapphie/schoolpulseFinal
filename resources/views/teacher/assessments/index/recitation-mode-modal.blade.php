{{-- Extracted from resources/views/teacher/assessments/index.blade.php: Recitation Mode Modal. --}}
        <!-- Recitation Mode Modal -->
        <div class="modal fade" id="recitationModeModal" tabindex="-1" aria-labelledby="recitationModeModalLabel"
            aria-hidden="true" data-bs-backdrop="static">
            <div class="modal-dialog modal-xl modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header bg-primary text-white">
                        <div class="d-flex align-items-center w-100 justify-content-between">
                            <h5 class="modal-title mb-0" id="recitationModeModalLabel">
                                <i class="fas fa-chalkboard-teacher me-2"></i> Recitation Mode
                            </h5>
                            <div class="d-flex gap-3 align-items-center">
                                <div class="d-flex align-items-center">
                                    <label for="recitationQuarter" class="me-2 fw-bold text-white-50">Quarter:</label>
                                    <select id="recitationQuarter" class="form-select form-select-sm text-dark"
                                        style="width: 120px;">
                                        @for ($q = 1; $q <= 4; $q++)
                                            <option value="{{ $q }}">Quarter {{ $q }}</option>
                                        @endfor
                                    </select>
                                </div>
                                <div class="d-flex align-items-center">
                                    <label for="recitationMaxScore" class="me-2 fw-bold text-white-50">Activity Max:</label>
                                    <input type="number" id="recitationMaxScore"
                                        class="form-control form-control-sm text-center fw-bold" value="10"
                                        min="1" max="100" style="width: 70px;">
                                </div>
                            </div>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                                aria-label="Close"></button>
                        </div>
                    </div>
                    <div class="modal-body bg-light">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover" id="recitationTable">
                                <thead class="table-light">
                                    <tr>
                                        <th>Student Name</th>
                                        <th class="text-center" style="width: 200px;">Score</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($studentsData as $studentData)
                                        <tr class="student-card-wrapper"
                                            data-student-id="{{ $studentData['student']->id }}">
                                            <td class="align-middle fw-bold">
                                                {{ $studentData['student']->last_name }},
                                                {{ $studentData['student']->first_name }}
                                            </td>
                                            <td class="align-middle text-center">
                                                <div class="input-group justify-content-center"
                                                    style="max-width: 160px; margin: 0 auto;">
                                                    <button class="btn btn-outline-danger minus-btn" type="button">
                                                        <i class="fas fa-minus"></i>
                                                    </button>
                                                    <input type="number"
                                                        class="form-control text-center recitation-score-input fw-bold"
                                                        data-student-id="{{ $studentData['student']->id }}" value="0"
                                                        min="0">
                                                    <button class="btn btn-outline-success plus-btn" type="button">
                                                        <i class="fas fa-plus"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <div>
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="resetRecitation">
                                <i class="fas fa-undo me-1"></i> Reset All
                            </button>
                            <button type="button" class="btn btn-outline-info btn-sm ms-2" id="fillPerfectRecitation">
                                <i class="fas fa-star me-1"></i> All Perfect
                            </button>
                        </div>
                        <div>
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            <button type="button" class="btn btn-primary" id="applyRecitationScores">
                                <i class="fas fa-check-circle me-2"></i> Apply & Save
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

