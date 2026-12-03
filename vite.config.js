import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                // Page-specific entries are loaded only by their own view.
                'resources/js/pages/enrollment/index.js',
                'resources/js/pages/assessments/index.js',
                'resources/js/pages/admin/dashboard.js',
                'resources/js/pages/attendance/take.js',
                'resources/js/pages/attendance/records-page.js',
                'resources/js/pages/analytics/absenteeism.js',
                'resources/js/pages/reports/cumulative.js',
                'resources/js/pages/reports/attendance.js',
                'resources/js/pages/reports/grades.js',
                'resources/js/pages/reports/enrollees.js',
                'resources/js/pages/least-learned/index.js',
                'resources/js/pages/llc/index.js',
                'resources/js/pages/oral-participation/index.js',
                'resources/js/pages/admin/enrollment-create.js',
                'resources/js/pages/admin/teachers-create.js',
                'resources/js/pages/teacher/dashboard.js',
                'resources/js/pages/admin/section-manage.js',
                'resources/js/pages/admin/schedules-index.js',
                'resources/js/pages/teacher/classes-view.js',
                'resources/js/pages/teacher/student-show.js',
                'resources/js/pages/admin/subjects-index.js',
            ],
            refresh: true,
        }),
    ],
});
