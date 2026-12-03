@extends('base')
@section('content')
    @push('styles')
        <style>
            body {
                font-family: Arial, sans-serif;
                background-color: #f8f9fa;
            }

            .jumbotron {
                background-color: #e9ecef;
                padding: 3rem 2rem;
                margin-bottom: 2rem;
                border-radius: .3rem;
            }

            .jumbotron h1 {
                color: #007bff;
                /* Bootstrap's primary blue */
            } 

            /* --- General Card Styling --- */
            .card {
                margin-bottom: 1.5rem;
                box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, .075);
            }

            .card-header {
                color: white;
                font-weight: bold;
            }

            /* --- New Tracker-Specific CSS --- */

            /* Style for sections to give them some visual separation */
            section {
                padding: 2rem 0;
            }

            section:not(:last-of-type) {
                border-bottom: 1px solid #dee2e6;
                /* Light gray line between sections */
            }

            /* Item input specific styles */
            .item-input-group {
                display: flex;
                align-items: center;
                margin-bottom: 10px;
            }

            .item-input-group label {
                flex: 0 0 80px;
                /* Fixed width for 'Item X' label */
                margin-right: 10px;
                font-weight: bold;
            }

            .item-input-group .form-control {
                flex: 1;
                /* Input takes remaining space */
                max-width: 100px;
                /* Max width for the number input */
                text-align: center;
            }

            /* List for insights */
            .list-group-item-danger {
                font-weight: bold;
                background-color: #f8d7da;
                /* Lighter red for background */
                color: #721c24;
                /* Darker red for text */
            }

            .list-group-item-success {
                font-weight: bold;
                background-color: #d4edda;
                color: #155724;
            }

            /* Small adjustments for form elements */
            .form-label {
                font-weight: 500;
            }

            /* Ensure canvas for chart scales correctly */
            canvas {
                max-width: 100%;
                height: auto;
            }

            /* Category list styling */
            #categoriesListItems .list-group-item {
                transition: all 0.2s ease-in-out;
                background-color: #f8f9fa;
            }

            #categoriesListItems .list-group-item:hover {
                background-color: #e9ecef;
            }

            .delete-category {
                margin-left: 10px;
            }
        </style>
    @endpush
    <section id="tracker-section">
        <h2 class="mb-4">Least Learned Competency</h2>
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">Define Exam Structure</div>
            <div class="card-body">
                <form id="examStructureForm">
                    <h5 class="mb-3">1. Basic Exam Details</h5>
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label for="quarter" class="form-label">Quarter:</label>
                            <select name="quarter" id="quarter" class="form-select">
                                <option value="1">First Quarter</option>
                                <option value="2">Second Quarter</option>
                                <option value="3">Third Quarter</option>
                                <option value="4">Fourth Quarter</option>
                            </select>
                        </div>
                        {{-- **NEW: Grade Level Dropdown** --}}
                        <div class="col-md-4">
                            <label for="grade_level_id" class="form-label">Grade Level:</label>
                            <select name="grade_level_id" id="grade_level_id" class="form-select" required>
                                <option value="">Select a Grade Level</option>
                                @foreach ($gradeLevels as $level)
                                    <option value="{{ $level->id }}">{{ $level->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label for="subject_id" class="form-label">Subject:</label>
                            <select name="subject_id" id="subject_id" class="form-select" required disabled>
                                <option value="">Select a grade level first</option>
                            </select>
                        </div>
                    </div>

                    <div class="row mb-4">
                        <div class="col-md-6">
                            <label for="studentCount" class="form-label">Total Students Examined:</label>
                            <input type="number" class="form-control" id="studentCount" min="1" value="30"
                                required>
                        </div>
                        <div class="col-md-6">
                            <label for="totalItems" class="form-label">Total Number of Items in Exam:</label>
                            <input type="number" class="form-control" id="totalItems" min="1" value="20"
                                required>
                        </div>
                    </div>

                    <hr class="my-4">

                    <h5 class="mb-3">2. Define Competency Categories & Item Mapping</h5>
                    <div class="alert alert-info alert-dismissible fade show" id="noCategoriesMessage">
                        No categories added yet. Use the form below to add categories.
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <div id="categoriesList" class="mb-3">
                        <ul class="list-group" id="categoriesListItems">
                            <!-- Categories will be listed here -->
                        </ul>
                    </div>

                    <div class="card mb-3">
                        <div class="card-header">Add Category</div>
                        <div class="card-body">
                            <div class="row g-3 align-items-end">
                                <div class="col-md-5">
                                    <label for="categoryName" class="form-label">Category Name:</label>
                                    <input type="text" class="form-control" id="categoryName"
                                        placeholder="e.g., Vocabulary">
                                </div>
                                <div class="col-md-3">
                                    <label for="itemStart" class="form-label">Start Item #:</label>
                                    <input type="number" class="form-control" id="itemStart" min="1"
                                        placeholder="e.g., 1">
                                </div>
                                <div class="col-md-3">
                                    <label for="itemEnd" class="form-label">End Item #:</label>
                                    <input type="number" class="form-control" id="itemEnd" min="1"
                                        placeholder="e.g., 5">
                                </div>
                                <div class="col-md-1">
                                    <button type="button" id="addCategoryBtn" class="btn btn-primary"><i
                                            data-feather="plus"></i></button>
                                </div>
                            </div>
                            <div id="categoryInputErrorContainer"></div>
                        </div>
                    </div>
                    <input type="hidden" id="categoriesMapping" value="">
                    <small class="form-text text-muted mt-2">
                        Ensure all items from 1 to the total number of items are covered, and item ranges do not
                        overlap.
                        The "Start Item Input" button will become active once all items are mapped.
                    </small>
                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary btn-lg" id="startItemInputBtn" disabled>Proceed to
                            Item Input <i class="bi bi-arrow-right-circle-fill"></i></button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card mb-4" id="categoryInputCard" style="display: none;">
            <div class="card-header bg-info text-white">
                Entering Data for: <span id="currentCategoryTitle"></span> (<span id="currentItemRange"></span>)
            </div>
            <div class="card-body">
                <p class="mb-3">Enter the **number of students who got each item wrong** (max: <span
                        id="maxStudentsAllowed"></span> students).</p>
                <div id="itemInputsContainer" class="row">
                </div>
                <div class="d-flex justify-content-between mt-3">
                    <button class="btn btn-secondary" id="prevCategoryBtn" style="display: none;">Previous
                        Category</button>
                    <button class="btn btn-info" id="nextCategoryBtn">Next Category</button>
                    <button class="btn btn-primary" id="analyzeItemsButton" style="display: none;">Analyze
                        Performance</button>
                </div>
            </div>
        </div>

        <div class="card mb-4" id="analysisReportCard" style="display: none;">
            <div class="card-header bg-primary text-white">Analysis Report: Least Learned Categories</div>
            <div class="card-body">
                <h5 class="mb-3">Performance by Category (<span id="reportExamName"></span>)</h5>
                <canvas id="categoryChart"></canvas>
                <h5 class="mt-4 mb-3">Actionable Insights (Categories with > 50% of Students Wrong)</h5>
                <ul id="leastLearnedCategoriesList" class="list-group">
                </ul>
            </div>
        </div>
    </section>
    @push('scripts')
        @vite('resources/js/pages/llc/index.js')
    @endpush
@endsection
