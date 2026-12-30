<?php
// includes/SchedulePdf.php
// Professional PDF Generator for SRIFI School Schedules using TCPDF

require_once __DIR__ . '/tcpdf/tcpdf.php';

class SchedulePdf extends TCPDF {
    protected string $docTitle = 'EMPLOI DU TEMPS';
    protected string $docSubtitle = '';
    protected array $metadata = [];
    protected string $langCode = 'fr';
    protected array $schoolInfo = [];
    protected bool $printAuto = false;
    protected array $tr = []; // Translation strings

    // Palette of professional, high-contrast pastel colors for subjects
    protected array $subjectPalette = [
        ['bg' => [238, 242, 255], 'border' => [199, 210, 254], 'text' => [30, 58, 138]],   // Indigo
        ['bg' => [236, 253, 245], 'border' => [167, 243, 208], 'text' => [6, 78, 59]],     // Emerald
        ['bg' => [254, 243, 199], 'border' => [253, 230, 138], 'text' => [120, 53, 15]],   // Amber
        ['bg' => [254, 242, 242], 'border' => [254, 202, 202], 'text' => [153, 27, 27]],   // Rose
        ['bg' => [243, 232, 255], 'border' => [221, 214, 254], 'text' => [91, 33, 182]],   // Purple
        ['bg' => [240, 253, 250], 'border' => [153, 246, 228], 'text' => [17, 94, 89]],    // Teal
        ['bg' => [255, 247, 237], 'border' => [254, 215, 170], 'text' => [154, 52, 18]],   // Orange
        ['bg' => [241, 245, 249], 'border' => [203, 213, 225], 'text' => [30, 41, 59]],    // Slate
    ];

    public function __construct(string $lang = 'fr', bool $autoPrint = false) {
        // Landscape A4, millimeters, UTF-8
        parent::__construct('L', 'mm', 'A4', true, 'UTF-8', false);

        $this->langCode = ($lang === 'ar') ? 'ar' : 'fr';
        $this->printAuto = $autoPrint;

        // Load translation strings for this language
        $this->loadTranslations();

        // Fetch School Info
        $this->loadSchoolInfo();

        // PDF Metadata
        $this->SetCreator('SRIFI School Management');
        $this->SetAuthor($this->schoolInfo['name'] ?? 'École SRIFI');
        $this->SetTitle($this->docTitle);

        // Document Setup
        $this->SetMargins(12, 40, 12);
        $this->SetHeaderMargin(8);
        $this->SetFooterMargin(10);
        $this->SetAutoPageBreak(true, 18);
        $this->setImageScale(PDF_IMAGE_SCALE_RATIO);

        // Language & Font
        $this->setupLanguage();

        // Auto print JavaScript if requested
        if ($this->printAuto) {
            $this->IncludeJS("print(true);");
        }
    }

    // -------------------------------------------------------
    //  Load translation strings based on current language
    // -------------------------------------------------------
    protected function loadTranslations(): void {
        $langFile = __DIR__ . '/../lang/pdf_' . $this->langCode . '.php';
        if (file_exists($langFile)) {
            $this->tr = require $langFile;
        } else {
            // Fallback: inline French defaults
            $this->tr = [
                'col_day'       => 'Jour',
                'col_time'      => 'Horaire',
                'col_subject'   => 'Matière',
                'col_module'    => 'Module',
                'col_teacher'   => 'Professeur',
                'col_room'      => 'Salle',
                'col_group'     => 'Groupe / Classe',
                'day_lundi'     => 'Lundi',
                'day_mardi'     => 'Mardi',
                'day_mercredi'  => 'Mercredi',
                'day_jeudi'     => 'Jeudi',
                'day_vendredi'  => 'Vendredi',
                'day_samedi'    => 'Samedi',
                'no_sessions'   => 'Aucune séance programmée',
                'empty_notice'  => 'Aucun emploi du temps disponible.',
                'empty_help'    => 'Veuillez vérifier les critères sélectionnés.',
                'not_assigned'  => 'Non assigné',
                'not_defined'   => 'Non défini',
                'sessions_count'=> 'séance(s)',
                'footer_system' => 'Système de Gestion des Emplois du Temps',
                'footer_page'   => 'Page ',
                'footer_of'     => ' / ',
                'header_edited_on' => 'Édité le : ',
                'header_tel'    => 'Tél : ',
                'prefix_teacher'=> 'Pr. ',
                'meta_semester_all' => 'Tous',
            ];
        }
    }

    // Translation helper
    protected function t(string $key, string $fallback = ''): string {
        return $this->tr[$key] ?? $fallback;
    }

    protected function loadSchoolInfo(): void {
        global $db;
        $info = [
            'name'         => 'École SRIFI',
            'name_ar'      => 'مدرسة سريفي',
            'address'      => 'Jorf El Melha, Maroc',
            'address_ar'   => 'جرف الملحة، المغرب',
            'phone'        => '+212 522 34 56 78',
            'email'        => 'contact@ecole-srifi.ma',
            'logo'         => '',
            'academic_year'=> '2025-2026',
        ];

        try {
            if (isset($db)) {
                $stmt = $db->query("SELECT * FROM settings WHERE id = 1 LIMIT 1");
                $data = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($data) {
                    $info['name']          = $data['school_name']       ?: $info['name'];
                    $info['name_ar']       = $data['school_name_ar']    ?? $info['name_ar'];
                    $info['address']       = $data['school_address']    ?: $info['address'];
                    $info['address_ar']    = $data['school_address_ar'] ?? $info['address_ar'];
                    $info['phone']         = $data['school_phone']      ?: $info['phone'];
                    $info['email']         = $data['school_email']      ?: $info['email'];
                    $info['academic_year'] = $data['academic_year']     ?: $info['academic_year'];
                    $info['logo']          = $data['school_logo']       ?: '';
                }
            }
        } catch (Exception $e) {
            // fallback defaults
        }

        $this->schoolInfo = $info;
    }

    public function setupLanguage(): void {
        $this->SetFont('dejavusans', '', 9);
        if ($this->langCode === 'ar') {
            $this->setRTL(true);
            $this->docTitle = $this->t('pdf_title_group', 'جدول الحصص الأسبوعي');
        } else {
            $this->setRTL(false);
            $this->docTitle = $this->t('pdf_title_group', 'EMPLOI DU TEMPS');
        }
    }

    public function setScheduleDetails(string $title, string $subtitle = '', array $meta = []): void {
        $this->docTitle    = $title;
        $this->docSubtitle = $subtitle;
        $this->metadata    = $meta;
        $this->SetTitle($title);
    }

    // -------------------------------------------------------
    //  Custom Header — fully bilingual with RTL awareness
    // -------------------------------------------------------
    public function Header() {
        $this->SetAutoPageBreak(false, 0);

        $pageWidth = $this->getPageWidth();
        $isAr      = ($this->langCode === 'ar');

        // Top Accent Bar (Brand Blue & Gold accent)
        $this->SetFillColor(30, 58, 138);
        $this->Rect(0, 0, $pageWidth, 5, 'F');
        $this->SetFillColor(217, 119, 6);
        $this->Rect(0, 5, $pageWidth, 1.5, 'F');

        $yPos = 10;

        // ── School Logo ──────────────────────────────────────
        $logoPath = '';
        if (!empty($this->schoolInfo['logo'])) {
            $candidate = BASE_PATH . '/' . ltrim($this->schoolInfo['logo'], '/');
            if (file_exists($candidate)) $logoPath = $candidate;
        }
        if (!$logoPath) {
            $fallback = BASE_PATH . '/assets/images/logo.jpg';
            if (file_exists($fallback)) $logoPath = $fallback;
        }

        $logoWidth  = 22;
        $logoHeight = 22;
        // In RTL: logo goes to the right side; in LTR: left side
        $logoX = $isAr ? ($pageWidth - 12 - $logoWidth) : 12;

        if ($logoPath && file_exists($logoPath)) {
            $this->Image($logoPath, $logoX, $yPos, $logoWidth, $logoHeight, '', '', '', false, 300, '', false, false, 0);
        } else {
            $this->SetFillColor(238, 242, 255);
            $this->SetDrawColor(199, 210, 254);
            $this->RoundedRect($logoX, $yPos, $logoWidth, $logoHeight, 3, '1111', 'DF');
            $this->SetFont('dejavusans', 'B', 12);
            $this->SetTextColor(30, 58, 138);
            $this->SetXY($logoX, $yPos + 5);
            $this->Cell($logoWidth, 12, 'SRIFI', 0, 0, 'C');
        }

        // ── School Info (left in LTR, right in RTL) ──────────
        // In RTL mode: info block sits to the left of the logo
        $infoX     = $isAr ? 12 : 38;
        $infoWidth = 85;

        // Display school name in the current language
        $schoolName    = ($isAr && !empty($this->schoolInfo['name_ar']))
                            ? $this->schoolInfo['name_ar']
                            : $this->schoolInfo['name'];
        $schoolAddress = ($isAr && !empty($this->schoolInfo['address_ar']))
                            ? $this->schoolInfo['address_ar']
                            : $this->schoolInfo['address'];

        $this->SetXY($infoX, $yPos + 1);
        $this->SetFont('dejavusans', 'B', 12);
        $this->SetTextColor(30, 58, 138);
        $this->Cell($infoWidth, 5, $schoolName, 0, 1, $isAr ? 'R' : 'L');

        $this->SetFont('dejavusans', '', 7.5);
        $this->SetTextColor(100, 116, 139);
        $this->SetX($infoX);
        $this->Cell($infoWidth, 4, $schoolAddress, 0, 1, $isAr ? 'R' : 'L');
        $this->SetX($infoX);
        $telLabel = $this->t('header_tel', 'Tél : ');
        $this->Cell($infoWidth, 4, $telLabel . $this->schoolInfo['phone'] . ' | ' . $this->schoolInfo['email'], 0, 1, $isAr ? 'R' : 'L');

        // ── Document Title — center banner ────────────────────
        $titleBoxWidth = 85;
        $titleBoxX     = ($pageWidth - $titleBoxWidth) / 2;
        $this->SetXY($titleBoxX, $yPos);
        $this->SetFillColor(248, 250, 252);
        $this->SetDrawColor(226, 232, 240);
        $this->RoundedRect($titleBoxX, $yPos, $titleBoxWidth, 22, 2.5, '1111', 'DF');

        $this->SetFont('dejavusans', 'B', 13);
        $this->SetTextColor(30, 58, 138);
        $this->SetXY($titleBoxX, $yPos + 2.5);
        $this->Cell($titleBoxWidth, 6, $this->docTitle, 0, 1, 'C');

        if (!empty($this->docSubtitle)) {
            $this->SetFont('dejavusans', 'B', 9.5);
            $this->SetTextColor(217, 119, 6);
            $this->SetX($titleBoxX);
            $this->Cell($titleBoxWidth, 5, $this->docSubtitle, 0, 1, 'C');
        }

        // Generation date inside title box
        $this->SetFont('dejavusans', '', 7);
        $this->SetTextColor(148, 163, 184);
        $this->SetX($titleBoxX);
        $dateLabel = $this->t('header_edited_on', 'Édité le : ') . date('d/m/Y H:i');
        $this->Cell($titleBoxWidth, 4.5, $dateLabel, 0, 1, 'C');

        // ── Metadata block (opposite side from logo) ──────────
        // LTR: right side; RTL: left side (after the logo zone)
        $metaX     = $isAr ? 38 : ($pageWidth - 85);
        $metaWidth = 73;
        $this->SetXY($metaX, $yPos + 1);

        if (!empty($this->metadata)) {
            foreach ($this->metadata as $label => $val) {
                $this->SetX($metaX);
                $this->SetFont('dejavusans', 'B', 7.8);
                $this->SetTextColor(71, 85, 105);
                $this->Cell(28, 4.2, $label . ' :', 0, 0, $isAr ? 'R' : 'L');
                $this->SetFont('dejavusans', '', 7.8);
                $this->SetTextColor(15, 23, 42);
                $this->Cell($metaWidth - 28, 4.2, (string)$val, 0, 1, $isAr ? 'R' : 'L');
            }
        }

        // Divider line
        $this->SetDrawColor(226, 232, 240);
        $this->SetLineWidth(0.3);
        $this->Line(12, 35, $pageWidth - 12, 35);

        // RTL language label watermark (small top-right stamp)
        if ($isAr) {
            $this->SetFont('dejavusans', 'I', 6.5);
            $this->SetTextColor(203, 213, 225);
            $this->SetXY(12, 6.5);
            $this->Cell(40, 4, 'وثيقة بالعربية — RTL', 0, 0, 'R');
        }

        $this->SetTextColor(15, 23, 42);
        $this->SetAutoPageBreak(true, 18);
    }

    // -------------------------------------------------------
    //  Custom Footer — bilingual
    // -------------------------------------------------------
    public function Footer() {
        $this->SetY(-13);
        $pageWidth = $this->getPageWidth();
        $isAr      = ($this->langCode === 'ar');

        $this->SetDrawColor(226, 232, 240);
        $this->SetLineWidth(0.3);
        $this->Line(12, $this->GetY(), $pageWidth - 12, $this->GetY());

        $this->SetFont('dejavusans', '', 7.5);
        $this->SetTextColor(148, 163, 184);

        $schoolName = ($isAr && !empty($this->schoolInfo['name_ar']))
                        ? $this->schoolInfo['name_ar']
                        : $this->schoolInfo['name'];

        $leftText  = $schoolName . ' • ' . $this->t('footer_system', 'Système de Gestion');
        $pageText  = $this->t('footer_page', 'Page ')
                     . $this->getAliasNumPage()
                     . $this->t('footer_of', ' / ')
                     . $this->getAliasNbPages();

        if ($isAr) {
            $this->Cell(130, 8, $leftText, 0, 0, 'R');
            $this->Cell($pageWidth - 24 - 130, 8, $pageText, 0, 0, 'L');
        } else {
            $this->Cell(130, 8, $leftText, 0, 0, 'L');
            $this->Cell($pageWidth - 24 - 130, 8, $pageText, 0, 0, 'R');
        }
    }

    // Color mapper for subject backgrounds
    public function getSubjectColor(string $subjectName): array {
        $hash = abs(crc32($subjectName));
        $idx  = $hash % count($this->subjectPalette);
        return $this->subjectPalette[$idx];
    }

    // -------------------------------------------------------
    //  Day name map helper (uses translation strings)
    // -------------------------------------------------------
    protected function getDayNames(): array {
        return [
            'Lundi'    => $this->t('day_lundi',    'Lundi'),
            'Mardi'    => $this->t('day_mardi',    'Mardi'),
            'Mercredi' => $this->t('day_mercredi', 'Mercredi'),
            'Jeudi'    => $this->t('day_jeudi',    'Jeudi'),
            'Vendredi' => $this->t('day_vendredi', 'Vendredi'),
            'Samedi'   => $this->t('day_samedi',   'Samedi'),
        ];
    }

    // -------------------------------------------------------
    //  Build a single day's rows for the schedule table
    // -------------------------------------------------------
    protected function buildDayRows(
        string $dayKey,
        array  $sessions,
        array  $colWidths,
        bool   $isAr,
        string $tableType = 'group'
    ): string {
        $html      = '';
        $dayNames  = $this->getDayNames();
        $dayTitle  = $dayNames[$dayKey] ?? $dayKey;
        $sessionCount = count($sessions);
        $center    = 'center';
        $align     = $isAr ? 'right' : 'left';

        if ($sessionCount === 0) {
            $html .= '<tr style="font-size: 8pt; background-color: #fafafa;">';
            $html .= '<td width="' . $colWidths['day'] . '%" style="border: 1px solid #e2e8f0; font-weight: bold; text-align: ' . $center . '; color: #475569; background-color: #f1f5f9;">' . $dayTitle . '</td>';
            $spanCols  = (count($colWidths) - 1);
            $spanWidth = 100 - $colWidths['day'];
            $html .= '<td width="' . $spanWidth . '%" colspan="' . $spanCols . '" style="border: 1px solid #e2e8f0; text-align: ' . $center . '; color: #94a3b8; font-style: italic; padding: 4px;">';
            $html .= $this->t('no_sessions', 'Aucune séance programmée');
            $html .= '</td>';
            $html .= '</tr>';
            return $html;
        }

        foreach ($sessions as $i => $s) {
            $startTime   = substr($s['start_time'] ?? '', 0, 5);
            $endTime     = substr($s['end_time']   ?? '', 0, 5);
            $subjectName = $s['subject_name'] ?? $this->t('not_defined', 'Non défini');
            $moduleName  = $s['module_name']  ?? ($s['module_code'] ?? '-');
            $sessionType = strtoupper($s['session_type'] ?? 'cours');

            $teacherRaw  = trim(($s['first_name'] ?? '') . ' ' . ($s['last_name'] ?? ''));
            $teacherName = empty($teacherRaw)
                ? $this->t('not_assigned', 'Non assigné')
                : $this->t('prefix_teacher', 'Pr. ') . $teacherRaw;

            $className   = $s['class_name'] ?? $this->t('not_assigned', 'Non assigné');
            $roomName    = $s['room_name']  ?? '-';

            $color       = $this->getSubjectColor($subjectName);
            $bgColor     = 'rgb(' . implode(',', $color['bg'])   . ')';
            $textColor   = 'rgb(' . implode(',', $color['text']) . ')';
            $rowBg       = ($i % 2 === 0) ? '#ffffff' : '#f8fafc';

            $html .= '<tr style="font-size: 8pt; background-color: ' . $rowBg . ';">';

            // Day cell (rowspan, only on first session of day)
            if ($i === 0) {
                $html .= '<td width="' . $colWidths['day'] . '%" rowspan="' . $sessionCount . '" style="border: 1px solid #cbd5e1; font-weight: bold; text-align: ' . $center . '; color: #1e3a8a; background-color: #f1f5f9; vertical-align: middle;">';
                $html .= $dayTitle . '<br><span style="font-size: 7pt; color: #64748b; font-weight: normal;">(' . $sessionCount . ' ' . $this->t('sessions_count', 'séance(s)') . ')</span>';
                $html .= '</td>';
            }

            // Time
            $html .= '<td width="' . $colWidths['time'] . '%" style="border: 1px solid #cbd5e1; text-align: ' . $center . '; font-weight: bold; color: #334155;">';
            $html .= $startTime . ' — ' . $endTime;
            if (!empty($sessionType) && $sessionType !== 'COURS') {
                $html .= '<br><span style="font-size: 6.8pt; color: #64748b;">[' . $sessionType . ']</span>';
            }
            $html .= '</td>';

            // Group column (teacher schedule only)
            if ($tableType === 'teacher' && isset($colWidths['group'])) {
                $html .= '<td width="' . $colWidths['group'] . '%" style="border: 1px solid #cbd5e1; text-align: ' . $align . '; color: #0f172a; font-weight: bold; background-color: #f8fafc;">';
                $html .= htmlspecialchars($className);
                $html .= '</td>';
            }

            // Subject
            $html .= '<td width="' . $colWidths['subject'] . '%" style="border: 1px solid #cbd5e1; text-align: ' . $align . '; background-color: ' . $bgColor . '; color: ' . $textColor . '; font-weight: bold; padding: 5px;">';
            $html .= htmlspecialchars($subjectName);
            $html .= '</td>';

            // Module
            $html .= '<td width="' . $colWidths['module'] . '%" style="border: 1px solid #cbd5e1; text-align: ' . $align . '; color: #475569;">';
            $html .= htmlspecialchars($moduleName);
            $html .= '</td>';

            // Teacher (group/student schedule)
            if ($tableType !== 'teacher' && isset($colWidths['teacher'])) {
                $html .= '<td width="' . $colWidths['teacher'] . '%" style="border: 1px solid #cbd5e1; text-align: ' . $align . '; color: #1e293b; font-weight: 500;">';
                $html .= htmlspecialchars($teacherName);
                $html .= '</td>';
            }

            // General schedule: teacher column
            if ($tableType === 'general' && isset($colWidths['teacher'])) {
                $html .= '<td width="' . $colWidths['teacher'] . '%" style="border: 1px solid #cbd5e1; text-align: ' . $align . '; color: #1e293b; font-weight: 500;">';
                $html .= htmlspecialchars($teacherName);
                $html .= '</td>';
            }

            // Room
            $html .= '<td width="' . $colWidths['room'] . '%" style="border: 1px solid #cbd5e1; text-align: ' . $center . '; color: #0f172a; font-weight: bold; background-color: #f8fafc;">';
            $html .= htmlspecialchars($roomName);
            $html .= '</td>';

            $html .= '</tr>';
        }

        return $html;
    }

    // -------------------------------------------------------
    //  Generic table renderer
    // -------------------------------------------------------
    protected function renderTable(array $groupedSessions, array $colWidths, array $headers, string $tableType): void {
        $isAr   = ($this->langCode === 'ar');
        $center = 'center';

        $html  = '<table cellpadding="5" cellspacing="0" style="width: 100%; border-collapse: collapse; font-family: dejavusans;">';
        $html .= '<thead>';
        $html .= '<tr style="background-color: #1e3a8a; color: #ffffff; font-weight: bold; text-align: center; font-size: 8.5pt;">';

        // In RTL we want to render columns right-to-left visually.
        // TCPDF handles this automatically when RTL is on via writeHTML,
        // so we keep the same column order but set text-align appropriately.
        foreach ($headers as $key => $label) {
            $w = $colWidths[$key] ?? 10;
            $html .= '<th width="' . $w . '%" style="border: 1px solid #1e3a8a; padding: 6px;">' . $label . '</th>';
        }

        $html .= '</tr>';
        $html .= '</thead>';
        $html .= '<tbody>';

        $dayOrder = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'];
        foreach ($dayOrder as $dayKey) {
            $sessions = $groupedSessions[$dayKey] ?? [];
            $html .= $this->buildDayRows($dayKey, $sessions, $colWidths, $isAr, $tableType);
        }

        $html .= '</tbody>';
        $html .= '</table>';

        $this->writeHTML($html, true, false, true, false, '');
    }

    // -------------------------------------------------------
    //  Render Group / Class Schedule Table
    // -------------------------------------------------------
    public function renderGroupSchedule(array $groupedSessions): void {
        $isAr    = ($this->langCode === 'ar');
        $headers = [
            'day'     => $this->t('col_day',     'Jour'),
            'time'    => $this->t('col_time',    'Horaire'),
            'subject' => $this->t('col_subject', 'Matière'),
            'module'  => $this->t('col_module',  'Module'),
            'teacher' => $this->t('col_teacher', 'Professeur'),
            'room'    => $this->t('col_room',    'Salle'),
        ];
        $colWidths = [
            'day' => 13, 'time' => 15, 'subject' => 24,
            'module' => 16, 'teacher' => 20, 'room' => 12,
        ];
        $this->renderTable($groupedSessions, $colWidths, $headers, 'group');
    }

    // -------------------------------------------------------
    //  Render Teacher Schedule Table
    // -------------------------------------------------------
    public function renderTeacherSchedule(array $groupedSessions): void {
        $headers = [
            'day'     => $this->t('col_day',     'Jour'),
            'time'    => $this->t('col_time',    'Horaire'),
            'group'   => $this->t('col_group',   'Groupe / Classe'),
            'subject' => $this->t('col_subject', 'Matière'),
            'module'  => $this->t('col_module',  'Module'),
            'room'    => $this->t('col_room',    'Salle'),
        ];
        $colWidths = [
            'day' => 13, 'time' => 15, 'group' => 18,
            'subject' => 24, 'module' => 16, 'room' => 14,
        ];
        $this->renderTable($groupedSessions, $colWidths, $headers, 'teacher');
    }

    // -------------------------------------------------------
    //  Render Student Individual Schedule Table
    // -------------------------------------------------------
    public function renderStudentSchedule(array $groupedSessions): void {
        $headers = [
            'day'     => $this->t('col_day',     'Jour'),
            'time'    => $this->t('col_time',    'Horaire'),
            'subject' => $this->t('col_subject', 'Matière'),
            'module'  => $this->t('col_module',  'Module'),
            'teacher' => $this->t('col_teacher', 'Professeur'),
            'room'    => $this->t('col_room',    'Salle'),
        ];
        $colWidths = [
            'day' => 13, 'time' => 15, 'subject' => 24,
            'module' => 16, 'teacher' => 20, 'room' => 12,
        ];
        $this->renderTable($groupedSessions, $colWidths, $headers, 'student');
    }

    // -------------------------------------------------------
    //  Render General School Schedule Table
    // -------------------------------------------------------
    public function renderGeneralSchedule(array $groupedSessions): void {
        $headers = [
            'day'     => $this->t('col_day',     'Jour'),
            'time'    => $this->t('col_time',    'Horaire'),
            'group'   => $this->t('col_group',   'Groupe'),
            'subject' => $this->t('col_subject', 'Matière'),
            'module'  => $this->t('col_module',  'Module'),
            'teacher' => $this->t('col_teacher', 'Professeur'),
            'room'    => $this->t('col_room',    'Salle'),
        ];
        $colWidths = [
            'day' => 12, 'time' => 14, 'group' => 16,
            'subject' => 20, 'module' => 13, 'teacher' => 14, 'room' => 11,
        ];
        $this->renderTable($groupedSessions, $colWidths, $headers, 'general');
    }

    // -------------------------------------------------------
    //  Notice when no sessions are found
    // -------------------------------------------------------
    public function renderEmptyNotice(string $message = ''): void {
        if (empty($message)) {
            $message = $this->t('empty_notice', 'Aucun emploi du temps disponible pour cette sélection.');
        }

        $this->Ln(15);
        $this->SetFillColor(254, 242, 242);
        $this->SetDrawColor(254, 202, 202);
        $this->SetTextColor(153, 27, 27);
        $this->SetFont('dejavusans', 'B', 11);

        $width = $this->getPageWidth() - 24;
        $this->RoundedRect(12, $this->GetY(), $width, 24, 3, '1111', 'DF');
        $this->SetXY(12, $this->GetY() + 6);
        $this->Cell($width, 6, $message, 0, 1, 'C');

        $this->SetFont('dejavusans', '', 8.5);
        $this->SetTextColor(185, 28, 28);
        $help = $this->t('empty_help', 'Veuillez vérifier les critères sélectionnés.');
        $this->Cell($width, 6, $help, 0, 1, 'C');
    }

    // -------------------------------------------------------
    //  Output helper with header cleanup
    // -------------------------------------------------------
    public function outputSchedule(string $filename = 'emploi_du_temps.pdf', string $dest = 'I'): void {
        if (ob_get_length()) {
            ob_end_clean();
        }
        $this->Output($filename, $dest);
        exit;
    }
}