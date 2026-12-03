{{-- Teacher class view partial: modals/enroll-student. Included from teacher/classes/view.blade.php. --}}
    <!-- Enroll New Student Modal -->
    <div class="modal fade" id="enrollStudentModal" tabindex="-1" aria-labelledby="enrollStudentModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="enrollStudentModalLabel">Enroll New Student in
                        {{ $class->section->name }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('teacher.enrollment.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="class_id" value="{{ $class->id }}">
                    <div class="modal-body">
                        @if (session('error'))
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                {{ session('error') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert"
                                    aria-label="Close"></button>
                            </div>
                        @endif

                        @if ($errors->any())
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <ul class="mb-0">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"
                                    aria-label="Close"></button>
                            </div>
                        @endif
                        <h6 class="mb-3 border-bottom pb-2">Student Information</h6>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="lrn" class="form-label">LRN</label>
                                <input type="text" class="form-control" id="lrn" name="lrn"
                                    value="{{ old('lrn') }}">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="first_name" class="form-label">First Name <span
                                        class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="first_name" name="first_name"
                                    value="{{ old('first_name') }}" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="last_name" class="form-label">Last Name <span
                                        class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="last_name" name="last_name"
                                    value="{{ old('last_name') }}" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="gender" class="form-label">Gender <span
                                        class="text-danger">*</span></label>
                                <select class="form-select" id="gender" name="gender" required>
                                    <option value="male">Male</option>
                                    <option value="female">Female</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="birthdate" class="form-label">Birthdate <span
                                        class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="birthdate" name="birthdate"
                                    value="{{ old('birthdate') }}" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="address" class="form-label">Address</label>
                            <textarea class="form-control" id="address" name="address" rows="2">{{ old('address') }}</textarea>
                        </div>

                        <h6 class="mt-4 mb-3 border-bottom pb-2">Additional Information (For Analytics)</h6>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="distance_km" class="form-label">Distance from School (km)</label>
                                <input type="number" step="0.01" min="0" class="form-control"
                                    id="distance_km" name="distance_km" value="{{ old('distance_km') }}"
                                    placeholder="e.g., 2.5">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="transportation" class="form-label">Mode of Transportation</label>
                                <select class="form-select" id="transportation" name="transportation">
                                    <option value="" {{ old('transportation') == '' ? 'selected' : '' }}>-- Select
                                        --</option>
                                    <option value="Walk" {{ old('transportation') == 'Walk' ? 'selected' : '' }}>Walk
                                    </option>
                                    <option value="Bicycle" {{ old('transportation') == 'Bicycle' ? 'selected' : '' }}>
                                        Bicycle</option>
                                    <option value="Motorcycle"
                                        {{ old('transportation') == 'Motorcycle' ? 'selected' : '' }}>Motorcycle</option>
                                    <option value="Tricycle" {{ old('transportation') == 'Tricycle' ? 'selected' : '' }}>
                                        Tricycle</option>
                                    <option value="Jeepney" {{ old('transportation') == 'Jeepney' ? 'selected' : '' }}>
                                        Jeepney</option>
                                    <option value="Bus" {{ old('transportation') == 'Bus' ? 'selected' : '' }}>Bus
                                    </option>
                                    <option value="Private Vehicle"
                                        {{ old('transportation') == 'Private Vehicle' ? 'selected' : '' }}>Private Vehicle
                                    </option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="family_income" class="form-label">Socioeconomic Status</label>
                                <select class="form-select" id="family_income" name="family_income">
                                    <option value="" {{ old('family_income') == '' ? 'selected' : '' }}>-- Select --
                                    </option>
                                    <option value="Low" {{ old('family_income') == 'Low' ? 'selected' : '' }}>Low
                                    </option>
                                    <option value="Medium" {{ old('family_income') == 'Medium' ? 'selected' : '' }}>Medium
                                    </option>
                                    <option value="High" {{ old('family_income') == 'High' ? 'selected' : '' }}>High
                                    </option>
                                </select>
                            </div>
                        </div>

                        <h6 class="mt-4 mb-3 border-bottom pb-2">Guardian Information</h6>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="guardian_first_name" class="form-label">First Name <span
                                        class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="guardian_first_name"
                                    name="guardian_first_name" value="{{ old('guardian_first_name') }}" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="guardian_last_name" class="form-label">Last Name <span
                                        class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="guardian_last_name"
                                    name="guardian_last_name" value="{{ old('guardian_last_name') }}" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="guardian_email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="guardian_email" name="guardian_email"
                                    value="{{ old('guardian_email') }}">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="guardian_phone" class="form-label">Phone</label>
                                <input type="text" class="form-control" id="guardian_phone" name="guardian_phone"
                                    value="{{ old('guardian_phone') }}">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="guardian_relationship" class="form-label">Relationship to Student <span
                                    class="text-danger">*</span></label>
                            <select class="form-select" id="guardian_relationship" name="guardian_relationship" required>
                                <option value="parent">Parent</option>
                                <option value="sibling">Sibling</option>
                                <option value="relative">Relative</option>
                                <option value="guardian">Guardian</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Enroll Student</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

