const pageData = JSON.parse(document.getElementById('teachers-create-page-data')?.textContent || '{}');

document.addEventListener('DOMContentLoaded', () => {
    const sectionContainer = document.getElementById('sectionAssignments');
    const addSectionButton = document.getElementById('addSectionButton');
    const template = document.getElementById('sectionSelectTemplate');
    const sectionsByGrade = pageData.sectionsByGrade;

    if (!sectionContainer || !addSectionButton || !template) {
        return;
    }

    const updateRemoveButtons = () => {
        const groups = sectionContainer.querySelectorAll('.section-assignment');
        groups.forEach((group, index) => {
            const removeButton = group.querySelector('.remove-section');
            if (!removeButton) {
                return;
            }
            removeButton.classList.toggle('d-none', groups.length === 1);
        });
    };

    const getSectionsForGrade = (gradeId) => {
        return sectionsByGrade[gradeId] || [];
    };

    const showMenu = (group) => {
        const menu = group.querySelector('.section-menu');
        if (!menu) return;
        menu.classList.add('show');
    };

    const hideMenu = (group) => {
        const menu = group.querySelector('.section-menu');
        if (!menu) return;
        menu.classList.remove('show');
    };

    const renderMenu = (group, items, query = '') => {
        const menu = group.querySelector('.section-menu');
        if (!menu) return;

        const q = (query || '').trim().toLowerCase();
        const filtered = q ?
            items.filter(s => String(s.name).toLowerCase().includes(q)) :
            items;

        menu.innerHTML = '';

        if (!filtered.length) {
            const empty = document.createElement('div');
            empty.className = 'dropdown-item text-muted';
            empty.textContent = items.length ? 'No matches' : 'Select a grade first';
            menu.appendChild(empty);
            return;
        }

        filtered.forEach(s => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'dropdown-item';
            btn.textContent = s.name;
            btn.dataset.id = s.id;
            btn.dataset.name = s.name;
            menu.appendChild(btn);
        });
    };

    addSectionButton.addEventListener('click', () => {
        const clone = template.content.cloneNode(true);
        sectionContainer.appendChild(clone);
        const newGroup = sectionContainer.lastElementChild;
        if (newGroup) {
            const gradeSelect = newGroup.querySelector('.grade-select');
            const items = gradeSelect && gradeSelect.value ? getSectionsForGrade(gradeSelect
                .value) : [];
            renderMenu(newGroup, items);
        }
        updateRemoveButtons();
    });

    // When grade changes, filter the section select in the same row
    sectionContainer.addEventListener('change', (event) => {
        const gradeSelect = event.target.closest('.grade-select');
        if (gradeSelect) {
            const group = gradeSelect.closest('.section-assignment');
            const sectionInput = group.querySelector('.section-input');
            const sectionHidden = group.querySelector('.section-id');

            if (sectionInput) sectionInput.value = '';
            if (sectionHidden) sectionHidden.value = '';

            const items = gradeSelect.value ? getSectionsForGrade(gradeSelect.value) : [];
            renderMenu(group, items, sectionInput ? sectionInput.value : '');
            showMenu(group);
        }
    });

    sectionContainer.addEventListener('focusin', (event) => {
        const sectionInput = event.target.closest('.section-input');
        if (!sectionInput) return;
        const group = sectionInput.closest('.section-assignment');
        const gradeSelect = group.querySelector('.grade-select');
        const items = gradeSelect && gradeSelect.value ? getSectionsForGrade(gradeSelect.value) :
    [];
        renderMenu(group, items, sectionInput.value);
        showMenu(group);
    });

    sectionContainer.addEventListener('input', (event) => {
        const sectionInput = event.target.closest('.section-input');
        if (!sectionInput) return;
        const group = sectionInput.closest('.section-assignment');
        const sectionHidden = group.querySelector('.section-id');
        if (sectionHidden) sectionHidden.value = '';

        const gradeSelect = group.querySelector('.grade-select');
        const items = gradeSelect && gradeSelect.value ? getSectionsForGrade(gradeSelect.value) :
    [];
        renderMenu(group, items, sectionInput.value);
        showMenu(group);
    });

    sectionContainer.addEventListener('click', (event) => {
        const item = event.target.closest('.section-menu .dropdown-item');
        if (!item) return;
        const group = item.closest('.section-assignment');
        const sectionInput = group.querySelector('.section-input');
        const sectionHidden = group.querySelector('.section-id');

        const id = item.dataset.id || '';
        const name = item.dataset.name || item.textContent || '';
        if (sectionInput) sectionInput.value = name;
        if (sectionHidden) sectionHidden.value = id;
        hideMenu(group);
    });

    // Initialize rows: for each existing row set section options according to selected grade
    sectionContainer.querySelectorAll('.section-assignment').forEach(group => {
        const gradeSelect = group.querySelector('.grade-select');
        const sectionHidden = group.querySelector('.section-id');
        const preSelectedId = sectionHidden ? (sectionHidden.value || null) : null;

        const items = gradeSelect && gradeSelect.value ? getSectionsForGrade(gradeSelect.value) :
    [];
        renderMenu(group, items);

        if (preSelectedId && items.length) {
            const selected = items.find(s => String(s.id) === String(preSelectedId));
            const sectionInput = group.querySelector('.section-input');
            if (selected && sectionInput) {
                sectionInput.value = selected.name;
            }
        }
    });

    sectionContainer.addEventListener('click', (event) => {
        const removeButton = event.target.closest('.remove-section');
        if (removeButton) {
            const group = removeButton.closest('.section-assignment');
            if (group) {
                group.remove();
                updateRemoveButtons();
            }
            return;
        }
    });

    document.addEventListener('click', (event) => {
        if (!sectionContainer.contains(event.target)) {
            sectionContainer.querySelectorAll('.section-assignment').forEach(hideMenu);
            return;
        }

        const clickedGroup = event.target.closest('.section-assignment');
        sectionContainer.querySelectorAll('.section-assignment').forEach(group => {
            if (group !== clickedGroup) {
                hideMenu(group);
            }
        });
    });

    updateRemoveButtons();
});
