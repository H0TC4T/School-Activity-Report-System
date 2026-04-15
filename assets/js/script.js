/**
 * Custom JavaScript for School Activity Report System
 */

// Student autofill functionality
function setupStudentAutofill() {
    if ($('#student_search').length) {
        $('#student_search').autocomplete({
            source: function(request, response) {
                $.ajax({
                    url: 'ajax/search_students.php',
                    dataType: 'json',
                    data: {
                        term: request.term
                    },
                    success: function(data) {
                        response(data);
                    }
                });
            },
            minLength: 2,
            select: function(event, ui) {
                $('#student_id').val(ui.item.id);
                $('#student_search').val(ui.item.label);
                $('#first_name').val(ui.item.first_name);
                $('#last_name').val(ui.item.last_name);
                $('#class').val(ui.item.class);
                return false;
            }
        }).autocomplete('instance')._renderItem = function(ul, item) {
            return $('<li>')
                .append('<div>' + item.label + ' <small class="text-muted">(' + item.class + ')</small></div>')
                .appendTo(ul);
        };
    }
}

// Excel Import Preview
function setupExcelImport() {
    $('#importForm').on('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        
        $.ajax({
            url: 'ajax/preview_excel_import.php',
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            beforeSend: function() {
                $('#previewData').html('<div class="text-center p-5"><div class="loading-spinner"></div><p class="mt-2">Processing file...</p></div>');
                $('#previewModal').modal('show');
            },
            success: function(response) {
                $('#previewData').html(response);
                $('#confirmImport').show();
            },
            error: function(xhr, status, error) {
                $('#previewData').html('<div class="alert alert-danger">' + error + '</div>');
                $('#confirmImport').hide();
            }
        });
    });
    
    $('#confirmImport').on('click', function() {
        $('#importForm').off('submit').submit();
    });
}

// Toggle report visibility (public/private)
function setupReportVisibility() {
    $('.toggle-visibility').on('click', function(e) {
        e.preventDefault();
        
        const reportId = $(this).data('id');
        const isPublic = $(this).data('public');
        const $icon = $(this).find('i');
        
        $.ajax({
            url: 'ajax/toggle_report_visibility.php',
            type: 'POST',
            data: {
                report_id: reportId,
                is_public: isPublic ? 0 : 1
            },
            success: function(response) {
                const data = JSON.parse(response);
                
                if (data.status === 'success') {
                    if (data.is_public) {
                        $icon.removeClass('fa-lock').addClass('fa-lock-open');
                        $icon.parent().attr('title', 'Make Private').tooltip('dispose').tooltip();
                        $icon.parent().data('public', 1);
                    } else {
                        $icon.removeClass('fa-lock-open').addClass('fa-lock');
                        $icon.parent().attr('title', 'Make Public').tooltip('dispose').tooltip();
                        $icon.parent().data('public', 0);
                    }
                }
            }
        });
    });
}

// Chart initialization for the dashboard
function initDashboardCharts() {
    // Activity Types Chart
    if ($('#activityTypesChart').length) {
        $.getJSON('ajax/chart_data.php?chart=activity_types', function(data) {
            const ctx = document.getElementById('activityTypesChart').getContext('2d');
            new Chart(ctx, {
                type: 'pie',
                data: {
                    labels: data.labels,
                    datasets: [{
                        data: data.values,
                        backgroundColor: [
                            '#4e73df',
                            '#1cc88a',
                            '#36b9cc',
                            '#f6c23e',
                            '#e74a3b'
                        ],
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });
        });
    }
    
    // Monthly Activities Chart
    if ($('#monthlyChart').length) {
        $.getJSON('ajax/chart_data.php?chart=monthly_activities', function(data) {
            const ctx = document.getElementById('monthlyChart').getContext('2d');
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: data.labels,
                    datasets: [{
                        label: 'Activities',
                        data: data.values,
                        backgroundColor: '#4e73df',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                precision: 0
                            }
                        }
                    }
                }
            });
        });
    }
}

// Filter activities based on selected criteria
function setupActivityFilters() {
    $('#filterActivitiesForm').on('submit', function(e) {
        e.preventDefault();
        
        const formData = $(this).serialize();
        
        $.ajax({
            url: 'ajax/filter_activities.php',
            type: 'POST',
            data: formData,
            beforeSend: function() {
                $('#activitiesTable').html('<tr><td colspan="6" class="text-center"><div class="loading-spinner"></div><p class="mt-2">Loading activities...</p></td></tr>');
            },
            success: function(response) {
                $('#activitiesContainer').html(response);
                // Reinitialize DataTables
                $('.datatable').DataTable();
            }
        });
    });
}

// PDF Export Preview
function setupPdfExport() {
    $('.export-pdf-btn').on('click', function(e) {
        e.preventDefault();
        
        const reportId = $(this).data('id');
        
        $.ajax({
            url: 'ajax/preview_pdf_export.php',
            type: 'POST',
            data: {
                report_id: reportId
            },
            beforeSend: function() {
                $('#pdfPreviewContent').html('<div class="text-center p-5"><div class="loading-spinner"></div><p class="mt-2">Generating preview...</p></div>');
                $('#pdfPreviewModal').modal('show');
            },
            success: function(response) {
                $('#pdfPreviewContent').html(response);
            }
        });
    });
    
    $('#confirmExportPdf').on('click', function() {
        const reportId = $(this).data('id');
        window.location.href = 'export_pdf.php?id=' + reportId;
    });
}

// Live update for JUMLAH BESAR
function updateJumlahBesar() {
    let total = 0;
    $('.jumlah-peserta-input').each(function() {
        const val = parseInt($(this).val(), 10);
        if (!isNaN(val)) total += val;
    });
    $('#jumlah-besar').text(total);
}
$(document).on('input', '.jumlah-peserta-input', updateJumlahBesar);
$(document).ready(updateJumlahBesar);

// Initialize all components when document is ready
$(document).ready(function() {
    // Initialize the autocomplete
    setupStudentAutofill();
    
    // Setup Excel import functionality
    setupExcelImport();
    
    // Setup report visibility toggling
    setupReportVisibility();
    
    // Initialize dashboard charts
    initDashboardCharts();
    
    // Setup activity filters
    setupActivityFilters();
    
    // Setup PDF export preview
    setupPdfExport();
    
    // Handle confirmation dialogs
    $('[data-confirm]').on('click', function(e) {
        if (!confirm($(this).data('confirm'))) {
            e.preventDefault();
        }
    });
    
    // Handle form validations
    $('form.needs-validation').on('submit', function(e) {
        if (!this.checkValidity()) {
            e.preventDefault();
            e.stopPropagation();
        }
        
        $(this).addClass('was-validated');
    });

    // Dynamic add/remove for Objektif, Kandungan, Penambahbaikan
    function addField(sectionId, name, placeholder) {
        const container = document.getElementById(sectionId);
        const wrapper = document.createElement('div');
        wrapper.style.display = 'flex';
        wrapper.style.alignItems = 'center';
        wrapper.style.gap = '0.5em';
        wrapper.style.marginBottom = '0.5em';
        const textarea = document.createElement('textarea');
        textarea.className = 'create-report-textarea';
        textarea.name = name + '[]';
        textarea.placeholder = placeholder || '';
        textarea.style.flex = '1';
        const removeBtn = document.createElement('button');
        removeBtn.type = 'button';
        removeBtn.className = 'btn btn-danger';
        removeBtn.innerHTML = '<i class="fas fa-trash"></i>';
        removeBtn.onclick = function() {
            wrapper.remove();
        };
        wrapper.appendChild(textarea);
        wrapper.appendChild(removeBtn);
        container.appendChild(wrapper);
    }
    // Objektif
    $('#add-objektif').on('click', function() {
        addField('objektif-fields', 'objektif', '');
    });
    // Kandungan
    $('#add-kandungan').on('click', function() {
        addField('kandungan-fields', 'kandungan', '');
    });
    // Penambahbaikan
    $('#add-penambahbaikan').on('click', function() {
        addField('penambahbaikan-fields', 'penambahbaikan', '');
    });

    // Participant table dynamic add/remove (ID-based)
    const $participantTable = $('#participant-table');
    const $participantTbody = $participantTable.find('tbody');
    const $addParticipantBtn = $('#add-participant-row');

    function getParticipantRowTemplate(rowNum) {
        return `<tr>
            <td>${rowNum}</td>
            <td style="display:flex;align-items:center;gap:0.25em;">
              <input type="text" class="create-report-input" name="student_name[]">
              <button class="btn btn-outline-secondary search-student" type="button" tabindex="-1"><i class="fas fa-search"></i></button>
            </td>
            <td><input type="text" class="create-report-input" name="student_name_cn[]"></td>
            <td><input type="text" class="create-report-input" name="student_class[]"></td>
            <td style="display:flex;align-items:center;gap:0.25em;">
              <input type="text" class="create-report-input" name="student_no[]">
              <button class="btn btn-outline-secondary search-no" type="button" tabindex="-1"><i class="fas fa-search"></i></button>
            </td>
            <td>
              <select class="create-report-select" name="student_gender[]">
                <option>P</option>
                <option>L</option>
              </select>
            </td>
            <td>
              <select class="create-report-select" name="student_race[]">
                <option>Pilih</option>
                <option>Melayu</option>
                <option>Cina</option>
                <option>India</option>
                <option>Lain-lain</option>
              </select>
            </td>
            <td>
              <select class="create-report-select" name="student_religion[]">
                <option>Pilih</option>
                <option>Islam</option>
                <option>Buddha</option>
                <option>Hindu</option>
                <option>Kristian</option>
                <option>Lain-lain</option>
              </select>
            </td>
            <td><input type="text" class="create-report-input" name="student_achievement[]"></td>
            <td><button class="btn btn-danger delete-row" type="button"><i class="fas fa-trash"></i></button></td>
        </tr>`;
    }

    $addParticipantBtn.on('click', function() {
        const rowCount = $participantTbody.find('tr').length + 1;
        $participantTbody.append(getParticipantRowTemplate(rowCount));
        updateParticipantRowNumbers();
    });

    $participantTbody.on('click', '.delete-row', function() {
        $(this).closest('tr').remove();
        updateParticipantRowNumbers();
    });

    function updateParticipantRowNumbers() {
        $participantTbody.find('tr').each(function(i) {
            $(this).find('td:first').text(i + 1);
        });
    }

    // Enable search button beside each Nama Pelajar field to trigger autocomplete
    $participantTbody.on('click', '.search-student', function() {
        // More robust selector: find the input in the same cell
        const $input = $(this).closest('td').find('input[name="student_name[]"]');
        console.log('Search button clicked for input:', $input.get(0));
        $input.focus();
        // Always trigger autocomplete search with current value or a space
        if ($input.autocomplete) {
            $input.autocomplete('search', $input.val() || ' ');
        }
    });

    // Helper to initialize autocomplete for a given input
    function initStudentAutocomplete($input) {
        $input.autocomplete({
            source: function(request, response) {
                $.ajax({
                    url: 'ajax/search_students.php',
                    dataType: 'json',
                    data: { term: request.term },
                    success: function(data) {
                        response(data.map(function(item) {
                            return {
                                label: item.first_name + ' ' + item.last_name + ' (' + item.class + ', ' + item.student_id + ')',
                                value: item.first_name + ' ' + item.last_name,
                                student: item
                            };
                        }));
                    }
                });
            },
            minLength: 0,
            select: function(event, ui) {
                $input.val(ui.item.value);
                var $row = $input.closest('tr');
                $row.find('input[name="student_class[]"]').val(ui.item.student.class);
                $row.find('input[name="student_no[]"]').val(ui.item.student.student_id);
                // Ensure gender, race, and religion are set case-insensitively and trimmed
                var gender = (ui.item.student.gender || '').toUpperCase().trim();
                var race = (ui.item.student.race || '').trim();
                var religion = (ui.item.student.religion || '').trim();
                $row.find('select[name="student_gender[]"]').val(gender);
                $row.find('select[name="student_race[]"]').val(race);
                $row.find('select[name="student_religion[]"]').val(religion);
                $row.find('input[name="student_name_cn[]"]').val(ui.item.student.chinese_name || '');
                return false;
            }
        });
    }

    // Initialize autocomplete for all current and future student_name fields
    function initAllStudentAutocompletes() {
        $participantTbody.find('input[name="student_name[]"]').each(function() {
            if (!$(this).data('ui-autocomplete')) {
                initStudentAutocomplete($(this));
            }
        });
    }
    // Initial call
    initAllStudentAutocompletes();
    // Re-init after adding a row
    $addParticipantBtn.on('click', function() {
        setTimeout(initAllStudentAutocompletes, 100); // Wait for DOM update
    });
}); 

// Global debug handler for search-student button
$(document).on('click', '.search-student', function() {
    console.log('Global handler: search-student button clicked');
}); 

// === Dynamic Multiple Teacher Fields & Browse Modal ===
$(document).ready(function() {
    // Helper: initialize autocomplete for a teacher input
    function initTeacherAutocomplete($input) {
        $input.autocomplete({
            source: function(request, response) {
                $.ajax({
                    url: 'ajax/search_teachers.php',
                    dataType: 'json',
                    data: { term: request.term },
                    success: function(data) {
                        response(data.map(function(item) {
                            return {
                                label: item.name,
                                value: item.name,
                                teacher: item
                            };
                        }));
                    }
                });
            },
            minLength: 0,
            select: function(event, ui) {
                $input.val(ui.item.value);
                return false;
            }
        });
    }
    // Initialize all teacher autocompletes
    function initAllTeacherAutocompletes() {
        $('#teacher-fields .teacher-autocomplete').each(function() {
            if (!$(this).data('ui-autocomplete')) {
                initTeacherAutocomplete($(this));
            }
        });
    }
    initAllTeacherAutocompletes();

    // Add teacher field
    $('#teacher-fields').on('click', '.add-teacher', function() {
        var $row = $(this).closest('.teacher-field-row');
        var $clone = $row.clone();
        $clone.find('input').val('');
        $clone.find('.add-teacher').removeClass('add-teacher').addClass('remove-teacher').html('<i class="fas fa-trash"></i>');
        $('#teacher-fields').append($clone);
        initAllTeacherAutocompletes();
    });
    // Remove teacher field
    $('#teacher-fields').on('click', '.remove-teacher', function() {
        $(this).closest('.teacher-field-row').remove();
    });

    // Browse All Teachers modal logic
    let $currentTeacherInput = null;
    $('#teacher-fields').on('click', '.browse-teacher', function() {
        $currentTeacherInput = $(this).siblings('input');
        $('#teacher-modal-search').val('');
        $('#teacher-modal-list').html('<div class="text-center">Loading...</div>');
        $('#teacherBrowseModal').modal('show');
        loadTeacherModalList('');
    });
    $('#teacher-modal-search').on('input', function() {
        loadTeacherModalList($(this).val());
    });
    function loadTeacherModalList(term) {
        $.ajax({
            url: 'ajax/search_teachers.php',
            dataType: 'json',
            data: { term: term },
            success: function(data) {
                if (!data.length) {
                    $('#teacher-modal-list').html('<div class="text-center text-muted">No teachers found.</div>');
                    return;
                }
                let html = '<ul class="list-group">';
                data.forEach(function(item) {
                    html += '<li class="list-group-item teacher-modal-item" style="cursor:pointer;" data-name="' + item.name.replace(/"/g,'&quot;') + '">' +
                        '<b>' + item.name + '</b></li>';
                });
                html += '</ul>';
                $('#teacher-modal-list').html(html);
            }
        });
    }
    // Select teacher from modal
    $('#teacher-modal-list').on('click', '.teacher-modal-item', function() {
        if ($currentTeacherInput) {
            $currentTeacherInput.val($(this).data('name'));
        }
        $('#teacherBrowseModal').modal('hide');
    });
}); 