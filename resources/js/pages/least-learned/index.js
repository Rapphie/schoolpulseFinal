import '../../lib/chart';

const pageData = JSON.parse(document.getElementById('least-learned-page-data')?.textContent || '{}');

document.addEventListener('DOMContentLoaded', function() {
    // DOM Elements
    const setupCard = document.getElementById('setupCard');
    const spreadsheetCard = document.getElementById('spreadsheetCard');
    const resultsCard = document.getElementById('resultsCard');

    const gradeLevelSelect = document.getElementById('grade_level_id');
    const sectionSelect = document.getElementById('section_id');
    const subjectSelect = document.getElementById('subject_id');
    const totalStudentsInput = document.getElementById('totalStudents');
    const totalItemsInput = document.getElementById('totalItems');
    const examTitleInput = document.getElementById('examTitle');
    const quarterSelect = document.getElementById('quarter');

    const categoryNameInput = document.getElementById('categoryName');
    const itemStartInput = document.getElementById('itemStart');
    const itemEndInput = document.getElementById('itemEnd');
    const addCategoryBtn = document.getElementById('addCategoryBtn');
    const categoriesContainer = document.getElementById('categoriesContainer');
    const noCategoriesMsg = document.getElementById('noCategoriesMsg');
    const generateSpreadsheetBtn = document.getElementById('generateSpreadsheetBtn');

    const spreadsheetHead = document.getElementById('spreadsheetHead');
    const spreadsheetBody = document.getElementById('spreadsheetBody');
    const spreadsheetFoot = document.getElementById('spreadsheetFoot');
    const backToSetupBtn = document.getElementById('backToSetupBtn');
    const clearAllBtn = document.getElementById('clearAllBtn');

    const sectionsEndpoint = pageData.sectionsEndpoint;
    const subjectsEndpointTemplate = pageData.subjectsEndpointTemplate;

    let categories = [];
    let itemData = {}; // { itemNumber: wrongCount }
    let chartInstance = null;

    // Grade level change - load sections
    gradeLevelSelect.addEventListener('change', function() {
        const gradeId = this.value;
        sectionSelect.innerHTML = '<option value="">Loading...</option>';
        sectionSelect.disabled = true;
        subjectSelect.innerHTML = '<option value="">Select section first</option>';
        subjectSelect.disabled = true;

        if (!gradeId) {
            sectionSelect.innerHTML = '<option value="">Select grade first</option>';
            return;
        }

        fetch(`${sectionsEndpoint}?grade_level=${gradeId}`)
            .then(r => r.json())
            .then(data => {
                const classes = data.allClasses || [];
                const uniqueSections = [];
                const seen = new Set();

                classes.forEach(cls => {
                    const section = cls.section;
                    if (section && !seen.has(section.id)) {
                        seen.add(section.id);
                        uniqueSections.push(section);
                    }
                });

                if (uniqueSections.length === 0) {
                    sectionSelect.innerHTML = '<option value="">No sections found</option>';
                    return;
                }

                sectionSelect.innerHTML = '<option value="">Select section</option>';
                uniqueSections.forEach(section => {
                    const opt = document.createElement('option');
                    opt.value = section.id;
                    opt.textContent = section.name;
                    sectionSelect.appendChild(opt);
                });
                sectionSelect.disabled = false;
            })
            .catch(() => {
                sectionSelect.innerHTML = '<option value="">Error loading sections</option>';
            });
    });

    // Section change - load subjects
    sectionSelect.addEventListener('change', function() {
        const sectionId = this.value;
        subjectSelect.innerHTML = '<option value="">Loading...</option>';
        subjectSelect.disabled = true;

        if (!sectionId) {
            subjectSelect.innerHTML = '<option value="">Select section first</option>';
            return;
        }

        const url = subjectsEndpointTemplate.replace('__SECTION__', sectionId);
        fetch(url)
            .then(r => r.json())
            .then(subjects => {
                if (!Array.isArray(subjects) || subjects.length === 0) {
                    subjectSelect.innerHTML = '<option value="">No subjects found</option>';
                    return;
                }

                subjectSelect.innerHTML = '<option value="">Select subject</option>';
                subjects.forEach(subject => {
                    const opt = document.createElement('option');
                    opt.value = subject.id;
                    opt.textContent = subject.name;
                    subjectSelect.appendChild(opt);
                });
                subjectSelect.disabled = false;
            })
            .catch(() => {
                subjectSelect.innerHTML = '<option value="">Error loading subjects</option>';
            });
    });

    // Add category
    addCategoryBtn.addEventListener('click', function() {
        const name = categoryNameInput.value.trim();
        const start = parseInt(itemStartInput.value) || 0;
        const end = parseInt(itemEndInput.value) || 0;
        const totalItems = parseInt(totalItemsInput.value) || 0;

        if (!name) {
            alert('Please enter a category name.');
            return;
        }
        if (start < 1 || end < start) {
            alert('Please enter a valid item range.');
            return;
        }
        if (end > totalItems) {
            alert(`Item range exceeds total items (${totalItems}).`);
            return;
        }

        // Check overlap
        const overlaps = categories.some(cat =>
            (start >= cat.start && start <= cat.end) ||
            (end >= cat.start && end <= cat.end) ||
            (cat.start >= start && cat.start <= end)
        );

        if (overlaps) {
            alert('Item range overlaps with an existing category.');
            return;
        }

        categories.push({
            name,
            start,
            end
        });
        renderCategories();

        categoryNameInput.value = '';
        itemStartInput.value = '';
        itemEndInput.value = '';
        categoryNameInput.focus();
    });

    function renderCategories() {
        if (categories.length === 0) {
            categoriesContainer.innerHTML =
                '<p class="text-muted small mb-0" id="noCategoriesMsg"><i data-feather="info" class="me-1"></i>No categories added yet.</p>';
            generateSpreadsheetBtn.disabled = true;
            feather.replace();
            return;
        }

        const totalItems = parseInt(totalItemsInput.value) || 0;
        let coveredItems = 0;
        categories.forEach(cat => {
            coveredItems += (cat.end - cat.start + 1);
        });

        let html = '<div class="d-flex flex-wrap">';
        categories.forEach((cat, idx) => {
            html += `
                <div class="category-tag">
                    <span class="tag-name">${cat.name}</span>
                    <span class="tag-range">Items ${cat.start}-${cat.end}</span>
                    <button type="button" class="tag-remove" data-idx="${idx}">&times;</button>
                </div>`;
        });
        html += '</div>';

        if (coveredItems < totalItems) {
            html +=
                `<p class="text-warning small mt-2 mb-0"><i data-feather="alert-circle" class="me-1"></i>${totalItems - coveredItems} items not yet mapped to categories.</p>`;
        } else if (coveredItems === totalItems) {
            html +=
                `<p class="text-success small mt-2 mb-0"><i data-feather="check-circle" class="me-1"></i>All ${totalItems} items are mapped to categories.</p>`;
        }

        categoriesContainer.innerHTML = html;
        feather.replace();

        // Enable generate button if all items are covered
        generateSpreadsheetBtn.disabled = coveredItems !== totalItems ||
            !gradeLevelSelect.value ||
            !sectionSelect.value ||
            !subjectSelect.value;

        // Remove category
        categoriesContainer.querySelectorAll('.tag-remove').forEach(btn => {
            btn.addEventListener('click', function() {
                categories.splice(parseInt(this.dataset.idx), 1);
                renderCategories();
            });
        });
    }

    // Check form validity
    function checkFormValidity() {
        const totalItems = parseInt(totalItemsInput.value) || 0;
        let coveredItems = 0;
        categories.forEach(cat => {
            coveredItems += (cat.end - cat.start + 1);
        });

        generateSpreadsheetBtn.disabled = coveredItems !== totalItems ||
            !gradeLevelSelect.value ||
            !sectionSelect.value ||
            !subjectSelect.value;
    }

    gradeLevelSelect.addEventListener('change', checkFormValidity);
    sectionSelect.addEventListener('change', checkFormValidity);
    subjectSelect.addEventListener('change', checkFormValidity);
    totalItemsInput.addEventListener('change', function() {
        // Reset categories if total items change
        categories = [];
        renderCategories();
    });

    // Generate spreadsheet
    generateSpreadsheetBtn.addEventListener('click', function() {
        const totalItems = parseInt(totalItemsInput.value) || 0;
        const totalStudents = parseInt(totalStudentsInput.value) || 1;

        // Initialize item data
        itemData = {};
        for (let i = 1; i <= totalItems; i++) {
            itemData[i] = 0;
        }

        // Sort categories by start
        categories.sort((a, b) => a.start - b.start);

        // Build header row (vertical layout: Item # | Category | Students Wrong | Mastery Rate)
        let headerHtml = `<tr>
            <th style="min-width: 80px;">Item #</th>
            <th style="min-width: 180px;">Competency/Category</th>
            <th style="min-width: 140px;">Students Wrong</th>
            <th style="min-width: 120px;">Mastery Rate</th>
        </tr>`;
        spreadsheetHead.innerHTML = headerHtml;

        // Build body rows - one row per item (vertical layout)
        let bodyHtml = '';
        for (let i = 1; i <= totalItems; i++) {
            const category = getCategoryForItem(i);
            bodyHtml += `
                <tr data-item-row="${i}">
                    <td class="item-number-cell">Item ${i}</td>
                    <td class="category-cell">${category}</td>
                    <td class="input-cell">
                        <input type="number" class="item-input" data-item="${i}"
                               min="0" max="${totalStudents}" value="0"
                               tabindex="${i}" placeholder="0">
                    </td>
                    <td class="mastery-cell mastery-high" data-mastery-item="${i}">100%</td>
                </tr>`;
        }
        spreadsheetBody.innerHTML = bodyHtml;

        // Footer - category summary rows
        let footHtml = '';
        categories.forEach(cat => {
            footHtml += `
                <tr class="category-summary-row">
                    <td class="summary-label" colspan="2">
                        <strong>${cat.name}</strong>
                        <span class="text-white-50 ms-2">(Items ${cat.start}-${cat.end})</span>
                    </td>
                    <td>—</td>
                    <td class="mastery-cell mastery-high" data-category-mastery="${cat.name}">100%</td>
                </tr>`;
        });
        // Overall summary row
        footHtml += `
            <tr style="background: #343a40;">
                <td colspan="2" style="background: #343a40; color: #fff; font-weight: 700;">OVERALL MASTERY</td>
                <td style="background: #343a40; color: #fff;">—</td>
                <td class="mastery-cell" id="overallMasteryCell" style="background: #343a40; color: #fff; font-weight: 700;">100%</td>
            </tr>`;
        spreadsheetFoot.innerHTML = footHtml;

        // Show spreadsheet, hide setup
        setupCard.style.display = 'none';
        spreadsheetCard.style.display = 'block';
        resultsCard.style.display = 'block';

        // Add input listeners
        spreadsheetBody.querySelectorAll('.item-input').forEach(input => {
            input.addEventListener('input', handleInputChange);
            input.addEventListener('change', handleInputChange);
        });

        updateAnalysis();
        feather.replace();
    });

    function handleInputChange(e) {
        const input = e.target;
        const itemNum = parseInt(input.dataset.item);
        let value = parseInt(input.value) || 0;
        const maxStudents = parseInt(totalStudentsInput.value) || 1;

        // Clamp value
        if (value < 0) value = 0;
        if (value > maxStudents) value = maxStudents;
        input.value = value;

        itemData[itemNum] = value;
        updateAnalysis();
    }

    function updateAnalysis() {
        const totalStudents = parseInt(totalStudentsInput.value) || 1;
        const totalItems = parseInt(totalItemsInput.value) || 1;

        let totalCorrect = 0;
        let masteredCount = 0;
        let leastLearnedItems = [];

        // Update individual item mastery
        Object.entries(itemData).forEach(([item, wrongCount]) => {
            const itemNum = parseInt(item);
            const correct = totalStudents - wrongCount;
            const mastery = (correct / totalStudents) * 100;
            totalCorrect += correct;

            const cell = document.querySelector(`[data-mastery-item="${itemNum}"]`);
            if (cell) {
                cell.textContent = mastery.toFixed(0) + '%';
                cell.className = 'mastery-cell ';
                if (mastery >= 75) {
                    cell.classList.add('mastery-high');
                    masteredCount++;
                } else if (mastery >= 50) {
                    cell.classList.add('mastery-medium');
                    leastLearnedItems.push({
                        item: itemNum,
                        mastery,
                        category: getCategoryForItem(itemNum)
                    });
                } else {
                    cell.classList.add('mastery-low');
                    leastLearnedItems.push({
                        item: itemNum,
                        mastery,
                        category: getCategoryForItem(itemNum)
                    });
                }
            }
        });

        // Update category mastery
        const categoryMastery = {};
        categories.forEach(cat => {
            let catCorrect = 0;
            let catItems = 0;
            for (let i = cat.start; i <= cat.end; i++) {
                catCorrect += totalStudents - (itemData[i] || 0);
                catItems++;
            }
            const mastery = (catCorrect / (catItems * totalStudents)) * 100;
            categoryMastery[cat.name] = mastery;

            const cell = document.querySelector(`[data-category-mastery="${cat.name}"]`);
            if (cell) {
                cell.textContent = mastery.toFixed(1) + '%';
                cell.className = 'mastery-cell ';
                if (mastery >= 75) {
                    cell.classList.add('mastery-high');
                } else if (mastery >= 50) {
                    cell.classList.add('mastery-medium');
                } else {
                    cell.classList.add('mastery-low');
                }
            }
        });

        // Update overall mastery cell in footer
        const overallMasteryCell = document.getElementById('overallMasteryCell');
        if (overallMasteryCell) {
            overallMasteryCell.textContent = overallMastery.toFixed(1) + '%';
        }

        // Update stats
        const overallMastery = (totalCorrect / (totalStudents * totalItems)) * 100;
        document.getElementById('statTotalItems').textContent = totalItems;
        document.getElementById('statMasteredItems').textContent = masteredCount;
        document.getElementById('statLeastLearned').textContent = totalItems - masteredCount;
        document.getElementById('statOverallMastery').textContent = overallMastery.toFixed(1) + '%';

        // Update least learned list
        const leastLearnedList = document.getElementById('leastLearnedList');
        leastLearnedItems.sort((a, b) => a.mastery - b.mastery);

        if (leastLearnedItems.length === 0) {
            leastLearnedList.innerHTML =
                '<p class="text-success"><i data-feather="check-circle" class="me-1"></i>Great! All items have ≥75% mastery.</p>';
        } else {
            let html = '';
            leastLearnedItems.slice(0, 10).forEach(item => {
                html += `
                    <div class="least-learned-item">
                        <div class="item-info">
                            <strong>Item ${item.item}</strong>
                            <span class="text-muted">(${item.category})</span>
                        </div>
                        <span class="item-mastery">${item.mastery.toFixed(0)}% mastery</span>
                    </div>`;
            });
            if (leastLearnedItems.length > 10) {
                html +=
                    `<p class="text-muted small">+ ${leastLearnedItems.length - 10} more items below 75%</p>`;
            }
            leastLearnedList.innerHTML = html;
        }

        // Update chart
        updateChart(categoryMastery);
        feather.replace();
    }

    function getCategoryForItem(itemNum) {
        for (const cat of categories) {
            if (itemNum >= cat.start && itemNum <= cat.end) {
                return cat.name;
            }
        }
        return 'Unknown';
    }

    function updateChart(categoryMastery) {
        const ctx = document.getElementById('categoryChart');
        const labels = Object.keys(categoryMastery);
        const data = Object.values(categoryMastery).map(v => v.toFixed(1));
        const colors = data.map(v => parseFloat(v) >= 75 ? 'rgba(28, 200, 138, 0.8)' :
            parseFloat(v) >= 50 ? 'rgba(246, 194, 62, 0.8)' : 'rgba(231, 74, 59, 0.8)');

        if (chartInstance) {
            chartInstance.destroy();
        }

        chartInstance = new Chart(ctx.getContext('2d'), {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    label: 'Mastery Rate (%)',
                    data,
                    backgroundColor: colors,
                    borderColor: colors.map(c => c.replace('0.8', '1')),
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        ticks: {
                            callback: v => v + '%'
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: ctx => `${ctx.raw}% mastery`
                        }
                    }
                }
            }
        });
    }

    // Back to setup
    backToSetupBtn.addEventListener('click', function() {
        setupCard.style.display = 'block';
        spreadsheetCard.style.display = 'none';
        resultsCard.style.display = 'none';
    });

    // Clear all
    clearAllBtn.addEventListener('click', function() {
        if (confirm('Clear all entered data?')) {
            const totalItems = parseInt(totalItemsInput.value) || 0;
            for (let i = 1; i <= totalItems; i++) {
                itemData[i] = 0;
            }
            spreadsheetBody.querySelectorAll('.item-input').forEach(input => {
                input.value = 0;
            });
            updateAnalysis();
        }
    });

    // Save form
    document.getElementById('saveAnalysisForm').addEventListener('submit', function(e) {
        // Populate hidden fields
        document.getElementById('hiddenQuarter').value = quarterSelect.value;
        document.getElementById('hiddenGradeLevel').value = gradeLevelSelect.value;
        document.getElementById('hiddenSection').value = sectionSelect.value;
        document.getElementById('hiddenSubject').value = subjectSelect.value;
        document.getElementById('hiddenTotalStudents').value = totalStudentsInput.value;
        document.getElementById('hiddenTotalItems').value = totalItemsInput.value;
        document.getElementById('hiddenExamTitle').value = examTitleInput.value;

        // Build categories payload
        const payload = categories.map(cat => {
            const items = {};
            for (let i = cat.start; i <= cat.end; i++) {
                items[i] = itemData[i] || 0;
            }
            return {
                name: cat.name,
                start: cat.start,
                end: cat.end,
                items
            };
        });

        document.getElementById('hiddenCategoriesPayload').value = JSON.stringify(payload);
    });

    // Initialize feather icons
    if (window.feather) {
        feather.replace();
    }
});
