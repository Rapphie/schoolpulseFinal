{{-- Extracted from resources/views/teacher/students/show.blade.php: Enrollment History. --}}
                <!-- Enrollment History -->
                <div class="card mb-3">
                    <div class="card-header">
                        <h6 class="mb-0">
                            <i data-feather="book-open" class="icon-sm me-2"></i>
                            Enrollment History
                        </h6>
                    </div>
                    <div class="card-body p-0">
                        @if ($student->enrollments->isEmpty())
                            <div class="text-center py-4">
                                <i data-feather="clipboard" class="text-muted mb-2"
                                    style="width: 32px; height: 32px;"></i>
                                <p class="text-muted mb-0">No enrollment history available.</p>
                            </div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>School Year</th>
                                            <th>Grade & Section</th>
                                            <th>Enrollment Date</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($student->enrollments as $enrollment)
                                            <tr>
                                                <td>
                                                    <strong>{{ $enrollment->schoolYear->name ?? 'N/A' }}</strong>
                                                </td>
                                                <td>
                                                    @if ($enrollment->class && $enrollment->class->section)
                                                        {{ $enrollment->class->section->gradeLevel->name ?? '' }} -
                                                        {{ $enrollment->class->section->name }}
                                                    @else
                                                        <span class="text-muted">N/A</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    {{ $enrollment->enrollment_date ? $enrollment->enrollment_date->format('M d, Y') : 'N/A' }}
                                                </td>
                                                <td>
                                                    @php
                                                        $enrollStatusColors = [
                                                            'enrolled' => 'bg-success',
                                                            'transferee' => 'bg-info',
                                                            'dropped' => 'bg-danger',
                                                        ];
                                                        $enrollStatusColor =
                                                            $enrollStatusColors[$enrollment->status] ?? 'bg-secondary';
                                                    @endphp
                                                    <span class="badge {{ $enrollStatusColor }}">
                                                        {{ ucfirst($enrollment->status ?? 'enrolled') }}
                                                    </span>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>

