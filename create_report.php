<?php
require_once 'includes/db_connection.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

require_login();

// --- Detect if editing ---
$editing = false;
$edit_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$existing_report = null;
if ($edit_id > 0) {
    $existing_report = get_report($edit_id);
    if ($existing_report) {
        $editing = true;
        $report_data = json_decode($existing_report['report_data'], true);
        // Populate variables from existing report
        $title = $existing_report['title'] ?? '';
        $title_cn = $report_data['title_cn'] ?? '';
        $location = $report_data['location'] ?? '';
        $date = $report_data['date'] ?? '';
        $organizer = $report_data['organizer'] ?? [];
        $peringkat = $report_data['peringkat'] ?? '';
        $pencapaian = $report_data['pencapaian'] ?? '';
        $teacher_search = $report_data['teachers'] ?? [];
        $participants = $report_data['participants'] ?? [];
        $objektif = $report_data['objektif'] ?? [];
        $kandungan = $report_data['kandungan'] ?? [];
        $penambahbaikan = $report_data['penambahbaikan'] ?? [];
        $visibility = isset($existing_report['is_public']) && !$existing_report['is_public'] ? 'private' : 'public';
        $peserta_summary = $report_data['peserta_summary'] ?? [
            'melayu_l' => 0, 'melayu_p' => 0, 'cina_l' => 0, 'cina_p' => 0,
            'india_l' => 0, 'india_p' => 0, 'lain_l' => 0, 'lain_p' => 0
        ];
        $evidens_files = $report_data['evidens'] ?? [];
        $gambar_files = $report_data['gambar'] ?? [];
    }
}
// If not editing, set defaults
if (!$editing) {
    $title = $title_cn = $location = $date = '';
    $organizer = $peringkat = $pencapaian = $teacher_search = '';
    $participants = [];
    $objektif = $kandungan = $penambahbaikan = '';
    $visibility = 'public';
    $peserta_summary = [
        'melayu_l' => 0, 'melayu_p' => 0, 'cina_l' => 0, 'cina_p' => 0,
        'india_l' => 0, 'india_p' => 0, 'lain_l' => 0, 'lain_p' => 0
    ];
    $evidens_files = [];
    $gambar_files = [];
}

// --- FORM HANDLING LOGIC ---
$errors = [];
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Collect main fields
    $title = isset($_POST['title']) ? trim($_POST['title']) : '';
    $title_cn = isset($_POST['title_cn']) ? trim($_POST['title_cn']) : '';
    $location = isset($_POST['location']) ? trim($_POST['location']) : '';
    $date = isset($_POST['date']) ? trim($_POST['date']) : '';
    $organizer = isset($_POST['organizer']) ? $_POST['organizer'] : [];
    $peringkat = isset($_POST['peringkat']) ? $_POST['peringkat'] : '';
    $pencapaian = isset($_POST['pencapaian']) ? $_POST['pencapaian'] : '';
    $teacher_search = isset($_POST['teacher_search']) ? $_POST['teacher_search'] : [];
    $visibility = isset($_POST['visibility']) && $_POST['visibility'] === 'private' ? 0 : 1;

    // Participants
    $participants = [];
    if (isset($_POST['student_name'])) {
        $count = count($_POST['student_name']);
        for ($i = 0; $i < $count; $i++) {
            if (trim($_POST['student_name'][$i]) !== '') {
                $participants[] = [
                    'name' => $_POST['student_name'][$i],
                    'name_cn' => $_POST['student_name_cn'][$i] ?? '',
                    'class' => $_POST['student_class'][$i] ?? '',
                    'no' => $_POST['student_no'][$i] ?? '',
                    'gender' => $_POST['student_gender'][$i] ?? '',
                    'race' => $_POST['student_race'][$i] ?? '',
                    'religion' => $_POST['student_religion'][$i] ?? '',
                    'achievement' => $_POST['student_achievement'][$i] ?? ''
                ];
            }
        }
    }

    // Objectives, Content, Improvements
    $objektif = isset($_POST['objektif']) ? array_filter($_POST['objektif'], fn($v) => trim($v) !== '') : [];
    $kandungan = isset($_POST['kandungan']) ? array_filter($_POST['kandungan'], fn($v) => trim($v) !== '') : [];
    $penambahbaikan = isset($_POST['penambahbaikan']) ? array_filter($_POST['penambahbaikan'], fn($v) => trim($v) !== '') : [];

    // Peserta summary
    $peserta_summary = [
        'melayu_l' => $_POST['melayu_l'] ?? 0,
        'melayu_p' => $_POST['melayu_p'] ?? 0,
        'cina_l' => $_POST['cina_l'] ?? 0,
        'cina_p' => $_POST['cina_p'] ?? 0,
        'india_l' => $_POST['india_l'] ?? 0,
        'india_p' => $_POST['india_p'] ?? 0,
        'lain_l' => $_POST['lain_l'] ?? 0,
        'lain_p' => $_POST['lain_p'] ?? 0
    ];

    // --- FILE UPLOADS ---
    $upload_dir = 'uploads/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    // Keep old files if editing
    $evidens_files = $editing ? ($evidens_files ?? []) : [];
    $gambar_files = $editing ? ($gambar_files ?? []) : [];
    // Evidens
    if (isset($_FILES['evidens']) && is_array($_FILES['evidens']['name'])) {
        foreach ($_FILES['evidens']['name'] as $idx => $name) {
            if ($_FILES['evidens']['error'][$idx] === UPLOAD_ERR_OK && $_FILES['evidens']['size'][$idx] > 0) {
                $ext = pathinfo($name, PATHINFO_EXTENSION);
                $new_name = 'evidens_' . time() . '_' . uniqid() . '.' . $ext;
                $target = $upload_dir . $new_name;
                if (move_uploaded_file($_FILES['evidens']['tmp_name'][$idx], $target)) {
                    $evidens_files[] = $target;
                }
            }
        }
    }
    // Gambar
    if (isset($_FILES['gambar']) && is_array($_FILES['gambar']['name'])) {
        foreach ($_FILES['gambar']['name'] as $idx => $name) {
            if ($_FILES['gambar']['error'][$idx] === UPLOAD_ERR_OK && $_FILES['gambar']['size'][$idx] > 0) {
                $ext = pathinfo($name, PATHINFO_EXTENSION);
                $new_name = 'gambar_' . time() . '_' . uniqid() . '.' . $ext;
                $target = $upload_dir . $new_name;
                if (move_uploaded_file($_FILES['gambar']['tmp_name'][$idx], $target)) {
                    $gambar_files[] = $target;
                }
            }
        }
    }

    // --- BUILD REPORT DATA ---
    $report_data = [
        'title_cn' => $title_cn,
        'location' => $location,
        'date' => $date,
        'organizer' => $organizer,
        'peringkat' => $peringkat,
        'pencapaian' => $pencapaian,
        'teachers' => $teacher_search,
        'participants' => $participants,
        'peserta_summary' => $peserta_summary,
        'objektif' => $objektif,
        'kandungan' => $kandungan,
        'penambahbaikan' => $penambahbaikan,
        'evidens' => $evidens_files,
        'gambar' => $gambar_files
    ];

    $created_by = get_current_user_id();
    if ($editing) {
        // Update existing report
        $result = update_report($edit_id, $title, '', $created_by, json_encode($report_data, JSON_UNESCAPED_UNICODE), $visibility);
        if ($result) {
            $success_message = 'Laporan berjaya dikemaskini!';
            header('Location: reports.php?success=1');
            exit;
        } else {
            $errors[] = 'Gagal mengemaskini laporan. Sila cuba lagi.';
        }
    } else {
        // Create new report
        $report_id = create_report($title, '', $created_by, json_encode($report_data, JSON_UNESCAPED_UNICODE), $visibility);
        if ($report_id) {
            $success_message = 'Laporan berjaya dihantar!';
            header('Location: reports.php?success=1');
            exit;
        } else {
            $errors[] = 'Gagal menyimpan laporan. Sila cuba lagi.';
        }
    }
}

$page_title = 'Create Report';
include 'includes/header.php';

// Demo variables for structure (replace with your PHP logic as needed)
// $title = $title_cn = $location = $date = '';
// $organizer = $peringkat = $pencapaian = $teacher_search = '';
// $participants = [];
// $objektif = $kandungan = $penambahbaikan = '';
// $visibility = 'public';

?>
<div class="create-report-card">
  <div class="create-report-title" style="text-align:center;">LAPORAN PERTANDINGAN / AKTIVITI / PROGRAM SEKOLAH 2025</div>
  <div class="create-report-title-sub" style="text-align:center;">2025年比赛/活动/课程报表</div>
  <form method="POST" enctype="multipart/form-data">
    <!-- Error and Success Messages -->
    <?php if (!empty($errors)): ?>
      <div class="alert alert-danger" role="alert">
        <h6><i class="fas fa-exclamation-triangle"></i> Ralat:</h6>
        <ul class="mb-0">
          <?php foreach ($errors as $error): ?>
            <li><?php echo htmlspecialchars($error); ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>
    
    <?php if (!empty($success_message)): ?>
      <div class="alert alert-success" role="alert">
        <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success_message); ?>
      </div>
    <?php endif; ?>
    
    <!-- Main Info Section -->
    <div class="create-report-section">
      <label class="create-report-label">TAJUK PROGRAM / PERTANDINGAN</label>
      <input type="text" class="create-report-input" name="title" value="<?php echo htmlspecialchars($title); ?>">
      <label class="create-report-label-bilingual">赛事 / 活动</label>
      <input type="text" class="create-report-input" name="title_cn" value="<?php echo htmlspecialchars($title_cn); ?>">
      <label class="create-report-label">TEMPAT</label>
      <input type="text" class="create-report-input" name="location" value="<?php echo htmlspecialchars($location); ?>">
      <label class="create-report-label">TARIKH</label>
      <input type="date" class="create-report-input" name="date" value="<?php echo htmlspecialchars($date); ?>">
    </div>
    <div class="create-report-section">
      <label class="create-report-label">ANJURAN</label>
      <div class="create-report-checkbox-group" style="display:flex;gap:2em;flex-wrap:wrap;">
        <label><input type="checkbox" name="organizer[]" value="PPD"> PPD</label>
        <label><input type="checkbox" name="organizer[]" value="JPN"> JPN</label>
        <label><input type="checkbox" name="organizer[]" value="KPM"> KPM</label>
        <label><input type="checkbox" name="organizer[]" value="Lain-lain"> Lain-lain</label>
      </div>
    </div>
    <div class="create-report-section">
      <div style="font-weight:bold;">PERINGKAT</div>
      <div class="create-report-radio-group peringkat-radio-group" style="display:flex;gap:2em;flex-wrap:wrap;">
        <label><input type="radio" name="peringkat" value="SEKOLAH"> SEKOLAH</label>
        <label><input type="radio" name="peringkat" value="ZON/DAERAH"> ZON/DAERAH</label>
        <label><input type="radio" name="peringkat" value="NEGERI"> NEGERI</label>
        <label><input type="radio" name="peringkat" value="KEBANGSAAN"> KEBANGSAAN</label>
        <label><input type="radio" name="peringkat" value="ANTARABANGSA"> ANTARABANGSA</label>
      </div>
    </div>
    <div class="create-report-section">
      <div style="font-weight:bold;">PENCAPAIAN</div>
      <div class="create-report-radio-group pencapaian-radio-group" style="display:flex;gap:2em;flex-wrap:nowrap;">
        <label><input type="radio" name="pencapaian" value="JOHAN"> JOHAN</label>
        <label><input type="radio" name="pencapaian" value="NAIB JOHAN"> NAIB JOHAN</label>
        <label><input type="radio" name="pencapaian" value="TEMPAT KETIGA"> TEMPAT KETIGA</label>
        <label><input type="radio" name="pencapaian" value="TEMPAT KEEMPAT"> TEMPAT KEEMPAT</label>
        <label><input type="radio" name="pencapaian" value="TEMPAT KELIMA"> TEMPAT KELIMA</label>
        <label><input type="radio" name="pencapaian" value="Lain-lain"> Lain-lain</label>
      </div>
    </div>
    <div class="create-report-section">
      <label class="create-report-label">NAMA GURU DIBIMBING</label>
      <div id="teacher-fields">
        <div class="teacher-field-row" style="display:flex;align-items:center;gap:0.5em;margin-bottom:0.5em;">
          <input type="text" class="create-report-input teacher-autocomplete" name="teacher_search[]" placeholder="Search for teachers..." style="flex:1;">
          <button class="btn btn-outline-secondary browse-teacher" type="button" tabindex="-1"><i class="fas fa-users"></i> Browse All</button>
          <button class="btn btn-outline-secondary add-teacher" type="button" tabindex="-1"><i class="fas fa-plus"></i></button>
        </div>
      </div>
      <small>Start typing to search for teachers, or click "Browse All" to see all available teachers. You can add multiple teachers.</small>
    </div>
    <!-- Teacher Browse Modal -->
    <div class="modal fade" id="teacherBrowseModal" tabindex="-1" aria-labelledby="teacherBrowseModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-lg">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="teacherBrowseModalLabel">Browse All Teachers</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <input type="text" id="teacher-modal-search" class="form-control mb-3" placeholder="Search teachers by name, email, or subject...">
            <div id="teacher-modal-list" style="max-height:350px;overflow-y:auto;"></div>
          </div>
        </div>
      </div>
    </div>
    <!-- Participant Summary Section (Image 3) -->
    <div class="create-report-section" style="background:#fff7fa;border-radius:10px;padding:1.5em;margin:2em 0;box-shadow:0 2px 8px rgba(200,180,220,0.08);">
      <div style="font-weight:bold;font-size:1.1em;">Peserta :</div>
      <table class="create-report-table" style="margin-bottom:1em;">
        <thead>
          <tr>
            <th rowspan="2">Jumlah Pelajar yang terlibat</th>
            <th colspan="2">Melayu</th>
            <th colspan="2">Cina</th>
            <th colspan="2">India</th>
            <th colspan="2">Lain-lain</th>
            <th rowspan="2" style="text-align:center;">JUMLAH BESAR : <b>( <span id="jumlah-besar">0</span> )</b></th>
          </tr>
          <tr>
            <th>L</th><th>P</th>
            <th>L</th><th>P</th>
            <th>L</th><th>P</th>
            <th>L</th><th>P</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td></td>
            <td><input type="number" class="create-report-input jumlah-peserta-input" name="melayu_l" value="0"></td>
            <td><input type="number" class="create-report-input jumlah-peserta-input" name="melayu_p" value="0"></td>
            <td><input type="number" class="create-report-input jumlah-peserta-input" name="cina_l" value="0"></td>
            <td><input type="number" class="create-report-input jumlah-peserta-input" name="cina_p" value="0"></td>
            <td><input type="number" class="create-report-input jumlah-peserta-input" name="india_l" value="0"></td>
            <td><input type="number" class="create-report-input jumlah-peserta-input" name="india_p" value="0"></td>
            <td><input type="number" class="create-report-input jumlah-peserta-input" name="lain_l" value="0"></td>
            <td><input type="number" class="create-report-input jumlah-peserta-input" name="lain_p" value="0"></td>
            <td></td>
          </tr>
        </tbody>
      </table>
    </div>
    <!-- Participants Table Section (Image 2) -->
    <div class="create-report-section">
      <div class="create-report-label" style="font-weight:bold;text-align:center;font-size:1.1em;">Senarai Nama Pelajar yang terlibat 参赛者名单</div>
      <table class="create-report-table" id="participant-table">
        <thead>
          <tr>
            <th>Bil.</th>
            <th>Nama Pelajar</th>
            <th>中文名字</th>
            <th>Kelas</th>
            <th>No. Sek</th>
            <th>J</th>
            <th>Bangsa</th>
            <th>Agama</th>
            <th>
              <div class="pencapaian-header">
                <span class="pencapaian-header-main">Pencapaian (奖项)</span>
                <span class="pencapaian-header-note">*Sila nyatakan<br>Pencapaian jika ada</span>
              </div>
            </th>
            <th>Padam</th>
          </tr>
        </thead>
        <tbody>
          <?php for ($i = 0; $i < 12; $i++): ?>
          <tr>
            <td><?php echo $i+1; ?></td>
            <td style="display:flex;align-items:center;gap:0.25em;">
              <input type="text" class="create-report-input" name="student_name[]">
              <button class="btn btn-outline-secondary search-student" type="button" tabindex="-1"><i class="fas fa-search"></i></button>
            </td>
            <td><input type="text" class="create-report-input" name="student_name_cn[]"></td>
            <td><input type="text" class="create-report-input" name="student_class[]"></td>
            <td style="display:flex;align-items:center;gap:0.25em;">
              <input type="text" class="create-report-input" name="student_no[]">
              <button class="btn btn-outline-secondary" type="button" tabindex="-1"><i class="fas fa-search"></i></button>
            </td>
            <td>
              <select class="create-report-select" name="student_gender[]">
                <option value="">Pilih</option>
                <option value="L">Lelaki</option>
                <option value="P">Perempuan</option>
              </select>
            </td>
            <td>
              <select class="create-report-select" name="student_race[]">
                <option value="">Pilih</option>
                <option value="Melayu">Melayu</option>
                <option value="Cina">Cina</option>
                <option value="India">India</option>
                <option value="Lain-lain">Lain-lain</option>
              </select>
            </td>
            <td>
              <select class="create-report-select" name="student_religion[]">
                <option value="">Pilih</option>
                <option value="Islam">Islam</option>
                <option value="Buddha">Buddha</option>
                <option value="Hindu">Hindu</option>
                <option value="Kristian">Kristian</option>
                <option value="Lain-lain">Lain-lain</option>
              </select>
            </td>
            <td><input type="text" class="create-report-input" name="student_achievement[]"></td>
            <td><button class="btn btn-danger" type="button"><i class="fas fa-trash"></i></button></td>
          </tr>
          <?php endfor; ?>
        </tbody>
      </table>
      <button class="btn btn-outline-secondary" type="button" id="add-participant-row"><i class="fas fa-plus"></i> Tambah Pelajar</button>
    </div>
    <!-- Objectives, Content, Improvements Section (Image 3) -->
    <div class="create-report-section">
      <label class="create-report-label">Objektif :</label>
      <div id="objektif-fields">
        <textarea class="create-report-textarea" name="objektif[]"></textarea>
      </div>
      <button class="btn btn-outline-secondary" type="button" id="add-objektif"><i class="fas fa-plus"></i> Tambah Objektif</button>
    </div>
    <div class="create-report-section">
      <label class="create-report-label">Kandungan (Aktiviti yg dilakukan) :</label>
      <div id="kandungan-fields">
        <textarea class="create-report-textarea" name="kandungan[]"></textarea>
      </div>
      <button class="btn btn-outline-secondary" type="button" id="add-kandungan"><i class="fas fa-plus"></i> Tambah Kandungan</button>
    </div>
    <div class="create-report-section">
      <label class="create-report-label">Penambahbaikan / Tindakan Susulan :</label>
      <div id="penambahbaikan-fields">
        <textarea class="create-report-textarea" name="penambahbaikan[]"></textarea>
      </div>
      <button class="btn btn-outline-secondary" type="button" id="add-penambahbaikan"><i class="fas fa-plus"></i> Tambah Penambahbaikan</button>
    </div>
    <!-- File Uploads & Visibility (Image 4) -->
    <div class="create-report-section" style="background:#f7faff;border-radius:10px;padding:1.5em;margin:2em 0;box-shadow:0 2px 8px rgba(180,200,220,0.08);">
      <label class="create-report-label">Evidens Pencapaian: sijil atau pingat</label>
      <input type="file" name="evidens[]" multiple class="create-report-input">
      <div class="create-report-file-desc">Upload gambar sijil atau pingat sebagai bukti pencapaian</div>
    </div>
    <div class="create-report-section" style="background:#f7faff;border-radius:10px;padding:1.5em;margin:2em 0;box-shadow:0 2px 8px rgba(180,200,220,0.08);">
      <label class="create-report-label">Gambar (sekurang-kurangnya 8 gambar)</label>
      <input type="file" name="gambar[]" multiple class="create-report-input">
      <div class="create-report-file-desc">Pilih sehingga 8 gambar untuk aktiviti</div>
    </div>
    <div class="create-report-section" style="background:#f7faff;border-radius:10px;padding:1.5em;margin:2em 0;box-shadow:0 2px 8px rgba(180,200,220,0.08);">
      <label class="create-report-label">Visibility Settings</label>
      <div class="create-report-radio-group visibility-radio-group" style="display:flex;gap:2em;flex-wrap:wrap;">
        <label><input type="radio" name="visibility" value="public" checked> Public - All teachers can see this activity</label>
        <label><input type="radio" name="visibility" value="private"> Private - Only you and administrators can see this activity</label>
      </div>
      <small>Note: Super administrators can always see all activities regardless of this setting.</small>
    </div>
    <!-- Action Buttons -->
    <div class="create-report-actions" style="display:flex;gap:1em;justify-content:flex-start;margin-top:2em;">
      <button class="btn btn-secondary" type="button">Simpan sebagai Draf</button>
      <button class="btn btn-primary" type="submit"><?php echo isset($editing) && $editing ? 'Simpan Edit' : 'Hantar Laporan'; ?></button>
      <?php if (isset($editing) && $editing): ?>
        <a href="reports.php" class="btn btn-outline-secondary">Kembali</a>
      <?php endif; ?>
    </div>
  </form>
</div>
<?php include 'includes/footer.php'; ?>
