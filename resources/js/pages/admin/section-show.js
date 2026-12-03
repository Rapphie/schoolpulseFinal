// Admin section view: student table, import-class-record modal, and select2.
//
// Page state is rendered by the Blade view as a JSON blob
// (#section-show-page-data); no Blade expressions live in this module.

const pageData = JSON.parse(document.getElementById('section-show-page-data')?.textContent || '{}');

$(document).ready(function() {
    $('.select2').select2({
        placeholder: 'Select a student',
        allowClear: true,
        width: '100%'
    });
});

let extractedClassRecordData = {}; // To store data after initial upload

document.getElementById('importClassRecordForm').addEventListener('submit', function(e) {
    e.preventDefault();

    let formData = new FormData(this);

    fetch(pageData.classRecordUploadUrl, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            extractedClassRecordData = data; // Store the data

            // Display Header Data
            let headerHtml = '<table class="table table-bordered table-sm"><tbody>';
            for (const key in data.headerData) {
                headerHtml +=
                    `<tr><th>${key.replace(/_/g, ' ').toUpperCase()}</th><td>${data.headerData[key]}</td></tr>`;
            }
            headerHtml += '</tbody></table>';
            document.getElementById('headerDataTable').innerHTML = headerHtml;

            // Display Male Students
            let maleStudentsHtml =
                '<table class="table table-bordered table-sm"><thead><tr><th>LRN</th><th>Last Name</th><th>First Name</th></tr></thead><tbody>';
            data.maleStudents.forEach(student => {
                maleStudentsHtml +=
                    `<tr><td>${student.lrn}</td><td>${student.last_name}</td><td>${student.first_name}</td></tr>`;
            });
            maleStudentsHtml += '</tbody></table>';
            document.getElementById('maleStudentsTable').innerHTML = maleStudentsHtml;

            // Display Female Students
            let femaleStudentsHtml =
                '<table class="table table-bordered table-sm"><thead><tr><th>LRN</th><th>Last Name</th><th>First Name</th></tr></thead><tbody>';
            data.femaleStudents.forEach(student => {
                femaleStudentsHtml +=
                    `<tr><tr><td>${student.lrn}</td><td>${student.last_name}</td><td>${student.first_name}</td></tr>`;
            });
            femaleStudentsHtml += '</tbody></table>';
            document.getElementById('femaleStudentsTable').innerHTML = femaleStudentsHtml;


            document.getElementById('importResults').style.display = 'block';
            document.getElementById('saveClassRecordButton').style.display =
                'block'; // Show save button
            document.getElementById('uploadFileButton').style.display = 'none'; // Hide review button
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred during import. Error: ' + error.message);
        });
});

// Event listener for the new "Save Class Record" button
document.getElementById('saveClassRecordButton').addEventListener('click', function() {
    if (Object.keys(extractedClassRecordData).length === 0) {
        alert('No data to save. Please upload a file first.');
        return;
    }

    fetch(pageData.classRecordSaveUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ ...extractedClassRecordData, section_id: pageData.sectionId })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Class record saved successfully!');
                // Optionally close modal or refresh page
                $('#importClassRecordModal').modal('hide');
                location.reload(); // Reload the page to show updated student list
            } else {
                alert('Failed to save class record: ' + (data.message || 'Unknown error.'));
            }
        })
        .catch(error => {
            console.error('Error saving class record:', error);
            alert('An error occurred while saving the class record. Error: ' + error.message);
        });
});
