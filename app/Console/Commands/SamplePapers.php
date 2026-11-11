<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\Author;
use App\Models\Keyword;
use App\Models\Paper;
use App\Models\Program;
use App\Services\PaperUpload;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Ten made-up papers (5 theses, 5 capstone projects) with short sample PDFs, for demos and testing.
 * Every PDF page says it is a sample, and --remove takes them all out again.
 */
class SamplePapers extends Command
{
    protected $signature = 'archiveit:sample-papers {--remove : Delete the sample papers, their PDFs, and author names and keywords only they used}';
    protected $description = 'Add (or remove) 5 sample theses and 5 sample capstone projects';

    public const MARKER = 'Sample manuscript for the ArchiveIT repository - made-up content, not a real study';

    private const PROGRAMS = [
        'IT' => 'Bachelor of Science in Information Technology',
        'ED' => 'Bachelor of Elementary Education',
        'BA' => 'Bachelor of Science in Business Administration',
        'HM' => 'Bachelor of Science in Hospitality Management',
    ];

    /** [type, year, program, title, authors, adviser, keywords, call number, printed copy, abstract, background, scope] */
    private const PAPERS = [
        ['capstone', 2025, 'IT', 'BarangayCare: A Web-Based Health Record System for Barangay Health Workers',
            ['Manalo, Kevin', 'Dizon, Patricia Mae', 'Lacson, Jerome'], 'Prof. Ramon Villanueva', 'health records, barangay, web application, Laravel', 'CP BSIT 2025-01', 'available',
            'Barangay health workers still record check-ups, immunizations and prenatal visits in notebooks, which makes monthly reports slow and records easy to lose. This capstone project developed BarangayCare, a web-based system where health workers register residents, record visits and print the monthly reports required by the municipal health office. The system was built with Laravel and MySQL and evaluated by 12 barangay health workers and 3 midwives using the ISO/IEC 25010 quality model. Respondents rated it very acceptable in functional suitability, usability and reliability, and report preparation time dropped from two days to under an hour.',
            'Barangay health stations are the first place many residents go for check-ups, vaccinations and prenatal care. In the partner barangay, two health workers serve thousands of residents and keep every record by hand.',
            'The system covers resident profiles, visit records, immunization schedules and printable reports. It does not include online consultations or medicine inventory.'],
        ['capstone', 2024, 'IT', 'LibTrack: A QR Code-Based Library Attendance and Book Borrowing System',
            ['Garcia, Mark Anthony', 'Lopez, Kristine Joy', 'Mendoza, Paolo'], 'Prof. Liza Salonga', 'QR code, library system, attendance monitoring, web application', 'CP BSIT 2024-01', 'borrowed',
            'The campus library recorded visitors in a logbook and borrowed books on cards, so monthly reports took a full day to prepare. LibTrack lets students log in to the library and borrow books by scanning the QR code on their school ID, while librarians see daily attendance, due dates and overdue books on one screen. The proponents followed the Agile model and evaluated the system with 30 students and 5 library staff. The overall rating was very acceptable, and the monthly attendance report now takes less than a minute.',
            'The campus library serves students from every program each semester. Visitors write their names in a logbook at the entrance, and each borrowed book is recorded on a card kept at the circulation desk.',
            'The system covers visitor log-in, borrowing, returns, due-date reminders and reports. It does not include online reservations or payment of fines.'],
        ['capstone', 2025, 'IT', 'AgriPresyo: A Mobile Price Monitoring App for Local Vegetable Farmers',
            ['Santos, Rhea', 'Cruz, Jan Michael'], 'Prof. Ramon Villanueva', 'mobile application, price monitoring, agriculture, Android', null, null,
            'Small vegetable farmers often sell their harvest to middlemen without knowing the current market price. AgriPresyo is an Android app that shows daily farm-gate and market prices of common vegetables, gathered from the municipal agriculture office and two public markets, and alerts farmers when a price rises above their target. The app was developed with Flutter and Firebase and tested by 25 farmers and 4 agriculture office staff. Farmers rated it very useful, and most said they would check prices before selling.',
            'Vegetable prices can change sharply within a week, depending on the weather and the supply coming from other provinces. Farmers who sell without knowing these changes often receive less than a fair price for their harvest.',
            'The app covers 15 common vegetables, price history charts and price alerts. It does not handle online selling or deliveries.'],
        ['capstone', 2023, 'IT', 'EnrollEase: An Online Enrollment and Sectioning System for Senior High School',
            ['Reyes, Angela', 'Bautista, Carlo', 'Tolentino, Mikaela'], 'Prof. Liza Salonga', 'online enrollment, sectioning, senior high school, web application', 'CP BSIT 2023-01', 'available',
            'Enrollment at the partner senior high school required students to queue for hours to submit requirements and get a section. EnrollEase lets students submit requirements, choose a strand and receive a section online, while the registrar reviews applications and balances class sizes automatically. The system was tested with 80 students and 6 school staff. Enrollment time dropped from three days to one, and users rated the system highly in usability and performance efficiency.',
            'Senior high school enrollment happens in the two weeks before classes start. During this period, the registrar of the partner school processes hundreds of applications on paper.',
            'The system covers online applications, requirement uploads, sectioning and class lists. It does not include tuition payments.'],
        ['capstone', 2024, 'HM', 'StayEasy: A Reservation and Front Desk Management System for Small Inns in Pampanga',
            ['Navarro, Bea', 'Gonzales, Earl'], 'Prof. Carmela Dantes', 'hotel reservation, front desk operations, hospitality, small inns', 'CP BSHM 2024-01', 'available',
            'Small inns in Pampanga take bookings by phone and keep room availability on paper, which leads to double bookings during the fiesta season. StayEasy combines online reservations with a simple front desk screen for check-in, check-out and housekeeping status. The project was designed with input from four inn owners and tested by 20 guests and 8 front desk staff. No double bookings occurred during the two-week trial, and staff found check-in faster than before.',
            'Small inns and transient houses make up much of the accommodation in the province, especially near churches and festival venues. Most are family-run and do not use any reservation software.',
            'The system covers reservations, room status, check-in and check-out and daily occupancy reports. Online payment is not included.'],
        ['thesis', 2024, 'ED', 'Reading Comprehension Levels of Grade 4 Pupils Using the Phil-IRI',
            ['Pineda, Maricel', 'Ocampo, Jessa'], 'Dr. Teresita Lim', 'reading comprehension, Phil-IRI, Grade 4, elementary education', 'TH BEED 2024-01', 'available',
            'This study determined the reading comprehension levels of Grade 4 pupils in two public elementary schools using the Philippine Informal Reading Inventory. A total of 96 pupils took the silent reading test in English and Filipino. Results showed that most pupils were at the instructional level in both languages, while one in five was at the frustration level in English. Pupils did better in literal questions than in inferential and critical questions. The study recommends daily guided reading sessions and remedial reading for pupils at the frustration level.',
            'Reading is the foundation of learning in every subject, and schools assess pupils\' reading levels at the start and end of each school year. Recent results show that many intermediate pupils still read below their grade level.',
            'The study covers Grade 4 pupils of two public schools in school year 2023-2024. It does not cover oral reading fluency.'],
        ['thesis', 2025, 'ED', 'Effectiveness of Game-Based Learning in Teaching Mathematics to Grade 3 Pupils',
            ['Soriano, Kristel', 'David, Arlene', 'Manansala, Joy'], 'Dr. Teresita Lim', 'game-based learning, mathematics, Grade 3, quasi-experimental', 'TH BEED 2025-01', 'borrowed',
            'This study tested whether game-based learning improves the mathematics performance of Grade 3 pupils. Using a quasi-experimental design, one class learned addition and subtraction of fractions through board and card games for six weeks while another class received regular lessons. Both groups took the same pretest and posttest. The game-based group improved significantly more than the comparison group, and pupils reported higher interest in mathematics. The study recommends using short learning games as part of daily lessons.',
            'Many pupils see mathematics as difficult and lose interest early in elementary school. Games give pupils a reason to practice the same skill many times while working with their classmates.',
            'The study covers two Grade 3 classes and one mathematics topic over six weeks.'],
        ['thesis', 2023, 'BA', 'Customer Satisfaction and Loyalty Among Milk Tea Shops in Sto. Tomas, Pampanga',
            ['Aquino, Ronald', 'Sison, Danica'], 'Prof. Edgar Mallari', 'customer satisfaction, customer loyalty, milk tea, small business', 'TH BSBA 2023-01', 'available',
            'Milk tea shops have multiplied in Sto. Tomas, making customer loyalty important for their survival. This study measured customer satisfaction with product quality, price, service and store ambiance, and its relationship with loyalty. A survey of 200 customers from eight milk tea shops was analyzed using descriptive statistics and Pearson correlation. Customers were most satisfied with product quality and least satisfied with price. Satisfaction had a strong positive relationship with loyalty. The study recommends loyalty cards and value-priced options.',
            'Milk tea shops now line the main roads of the municipality, and many of them opened within the last few years. With so many choices nearby, keeping regular customers has become a real challenge for shop owners.',
            'The study covers customers of eight milk tea shops in Sto. Tomas from January to March 2023.'],
        ['thesis', 2025, 'BA', 'Social Media Marketing Practices of Micro Enterprises in Pampanga',
            ['Mercado, Ivy', 'Castro, Neil', 'Ramos, Hannah'], 'Prof. Edgar Mallari', 'social media marketing, micro enterprises, Facebook, digital marketing', null, null,
            'This study described how micro enterprises in Pampanga use social media to promote their products and the challenges they face. Owners of 60 registered micro enterprises answered a survey, and ten were interviewed. Facebook pages and live selling were the most used practices, while paid advertisements were rarely used because of cost. Owners who posted at least three times a week reported more sales inquiries. Lack of time and photography skills were the main challenges. The study proposes a short training program on low-cost content creation.',
            'Micro enterprises make up most of the registered businesses in the province, yet many have little or no budget for advertising. Social media gives them a low-cost way to reach new customers.',
            'The study covers registered micro enterprises in three municipalities of Pampanga.'],
        ['thesis', 2024, 'HM', 'Food Safety Practices of Street Food Vendors in Selected Municipalities of Pampanga',
            ['Flores, Camille', 'Yap, Darren'], 'Prof. Carmela Dantes', 'food safety, street food, vendors, hygiene practices', 'TH BSHM 2024-01', 'missing',
            'Street food is popular and affordable, but unsafe handling can cause foodborne illness. This study assessed the food safety practices of 75 street food vendors in three municipalities using an observation checklist and a short interview. Most vendors cooked food properly and kept it covered, but hand washing, use of clean water and proper waste disposal were often lacking. Vendors with a food handler training certificate scored significantly higher. The study recommends regular free food safety seminars and hand washing stations near vending areas.',
            'Street food such as fish balls, barbecue and kwek-kwek is part of daily life for students and workers. Because it is prepared and sold outdoors, it is exposed to dust, flies and unclean water.',
            'The study covers ambulant and stall-based vendors in three municipalities during the morning and afternoon peak hours.'],
    ];

    public function handle(): int
    {
        return $this->option('remove') ? $this->remove() : $this->add();
    }

    private function add(): int
    {
        $programs = Program::all()->keyBy(fn ($p) => Str::slug($p->name)); // matched by name, whatever slug the program has
        $disk = config('archiveit.pdf_disk');
        $rows = [];
        foreach (self::PAPERS as $i => [$type, $year, $prog, $title, $authors, $adviser, $keywords, $call, $copy, $abstract, $background, $scope]) {
            $label = $type === 'thesis' ? 'Thesis' : 'Capstone project';
            if (Paper::where('title_key', Paper::titleKey($title))->exists()) {
                $rows[] = [$label, $title, 'Already there'];
                continue;
            }
            $degree = self::PROGRAMS[$prog];
            $file = tempnam(sys_get_temp_dir(), 'sample');
            file_put_contents($file, $this->manuscript($type, $year, $degree, $title, $authors, $adviser, $keywords, $abstract, $background, $scope));
            $attrs = [
                'type' => $type, 'year' => $year, 'title' => $title, 'title_key' => Paper::titleKey($title),
                'program_id' => $programs->get(Str::slug($degree))?->id, 'adviser' => $adviser, 'abstract' => $abstract,
                'call_number' => $call, 'copy_status' => $copy,
                'published' => true, 'status' => 'published', 'published_at' => now()->subDays(30 - 3 * $i),
            ];
            $attrs = array_merge($attrs, PaperUpload::attrs(new UploadedFile($file, Str::slug($title) . '.pdf', 'application/pdf', null, true), null, $attrs));
            @unlink($file);
            try {
                $paper = DB::transaction(function () use ($attrs, $authors) {
                    $paper = Paper::create($attrs);
                    $paper->syncAuthors(implode("\n", $authors));
                    $paper->pickKeywords(); // like any paper; the typed list only goes into the sample manuscript

                    return $paper;
                });
            } catch (\Throwable $e) {
                Storage::disk($disk)->delete($attrs['pdf_path']); // no orphan PDF left in storage
                throw $e;
            }
            // No overlap check: these short samples share their title-page and methodology wording,
            // so they would flag each other as copies, which real manuscripts would not.
            AuditLog::record('paper.created', $paper, "{$title} (sample paper)");
            $rows[] = [$label, $title, 'Added'];
        }
        $this->table(['Type', 'Title', 'Result'], $rows);

        return self::SUCCESS;
    }

    private function remove(): int
    {
        $keys = array_map(fn ($p) => Paper::titleKey($p[3]), self::PAPERS);
        $papers = Paper::whereIn('title_key', $keys)->whereNull('submitted_by')->get(); // never a student's own submission
        $ids = $papers->modelKeys();
        $onlyThese = fn (string $model) => $model::whereHas('papers', fn ($q) => $q->whereIn('papers.id', $ids))
            ->whereDoesntHave('papers', fn ($q) => $q->whereNotIn('papers.id', $ids))->pluck('id');
        $authors = $onlyThese(Author::class);   // worked out before the papers (and their links) are gone
        $keywords = $onlyThese(Keyword::class);
        $disk = Storage::disk(config('archiveit.pdf_disk'));
        foreach ($papers as $paper) {
            if ($paper->pdf_path) {
                $disk->delete($paper->pdf_path);
            }
            AuditLog::record('paper.deleted', $paper, "{$paper->title} (sample paper)");
            $paper->delete();
        }
        Author::whereIn('id', $authors)->delete();
        Keyword::whereIn('id', $keywords)->delete();
        $n = $papers->count();
        $this->info("Removed {$n} sample " . Str::plural('paper', $n) . ", plus {$authors->count()} author names and {$keywords->count()} keywords no other paper uses.");

        return self::SUCCESS;
    }

    /** A short manuscript: title page, abstract, chapter 1, methodology, references. Every page footer says it is a sample. */
    private function manuscript(string $type, int $year, string $degree, string $title, array $authors, string $adviser, string $keywords, string $abstract, string $background, string $scope): string
    {
        $l = fn (string $s) => iconv('UTF-8', 'windows-1252//TRANSLIT', $s); // the built-in PDF fonts use Windows-1252
        $pdf = new class('P', 'mm', 'Letter') extends \FPDF {
            public string $label = '';

            function Footer()
            {
                $this->SetY(-14);
                $this->SetFont('Times', 'I', 8);
                $this->SetTextColor(120, 120, 120);
                $this->Cell(0, 6, $this->label . '   |   Page ' . $this->PageNo(), 0, 0, 'C');
                $this->SetTextColor(0, 0, 0);
            }
        };
        $pdf->label = $l(self::MARKER);
        $pdf->SetMargins(30, 25, 25);
        $pdf->SetAutoPageBreak(true, 22);
        $pdf->SetTitle($l($title));
        $pdf->SetAuthor($l(implode('; ', $authors)));
        $heading = function (string $t) use ($pdf, $l) { $pdf->Ln(3); $pdf->SetFont('Times', 'B', 13); $pdf->Cell(0, 8, $l($t), 0, 1, 'C'); $pdf->Ln(2); };
        $sub = function (string $t) use ($pdf, $l) { $pdf->Ln(2); $pdf->SetFont('Times', 'B', 12); $pdf->Cell(0, 7, $l($t), 0, 1); };
        // First-line indent made of no-break spaces (\xA0), which justified text does not stretch the way it stretches normal spaces.
        $para = function (string $t) use ($pdf, $l) { $pdf->SetFont('Times', '', 12); $pdf->MultiCell(0, 6.5, str_repeat("\xA0", 8) . $l($t), 0, 'J'); $pdf->Ln(2); };

        // Title page
        $pdf->AddPage();
        $pdf->Ln(30);
        $pdf->SetFont('Times', 'B', 16);
        $pdf->MultiCell(0, 9, $l(mb_strtoupper($title)), 0, 'C');
        $pdf->Ln(25);
        $pdf->SetFont('Times', '', 12);
        $kind = $type === 'thesis' ? 'A Thesis' : 'A Capstone Project';
        $pdf->MultiCell(0, 6.5, $l("{$kind}\nPresented to the Faculty of\n" . config('archiveit.campus') . "\n\nIn Partial Fulfillment\nof the Requirements for the Degree\n{$degree}"), 0, 'C');
        $pdf->Ln(18);
        $pdf->SetFont('Times', 'B', 12);
        $pdf->Cell(0, 6, 'By', 0, 1, 'C');
        $pdf->SetFont('Times', '', 12);
        foreach ($authors as $a) {
            [$last, $first] = Paper::nameParts($a);
            $pdf->Cell(0, 6.5, $l("{$first} {$last}"), 0, 1, 'C');
        }
        $pdf->Ln(12);
        $pdf->Cell(0, 6.5, $l("Adviser: {$adviser}"), 0, 1, 'C');
        $pdf->Ln(6);
        $pdf->Cell(0, 6.5, (string) $year, 0, 1, 'C');

        // Abstract
        $pdf->AddPage();
        $heading('ABSTRACT');
        $para($abstract);
        $pdf->SetFont('Times', 'B', 12);
        $pdf->Write(6.5, 'Keywords: ');
        $pdf->SetFont('Times', 'I', 12);
        $pdf->Write(6.5, $l($keywords));

        // Chapter 1
        $pdf->AddPage();
        $heading('CHAPTER 1');
        $heading('THE PROBLEM AND ITS BACKGROUND');
        $sub('Background of the Study');
        $para($background);
        $sub('Scope and Limitations');
        $para($scope);

        // Methodology
        $pdf->AddPage();
        $heading('CHAPTER 3');
        $heading($type === 'thesis' ? 'RESEARCH METHODOLOGY' : 'METHODOLOGY');
        $para($type === 'thesis'
            ? 'The study used a descriptive and correlational approach. Data were gathered with a validated instrument and analyzed using frequency, percentage, weighted mean and the appropriate statistical test at the 0.05 level of significance.'
            : 'The proponents followed an iterative development model, showing a working version to the users after each cycle. The finished system was evaluated with a questionnaire based on the ISO/IEC 25010 software quality model, rated on a five-point scale.');

        // References
        $pdf->AddPage();
        $heading('REFERENCES');
        $pdf->SetFont('Times', '', 12);
        $refs = $type === 'thesis'
            ? ['Creswell, J. W., & Creswell, J. D. (2018). Research design: Qualitative, quantitative, and mixed methods approaches (5th ed.). SAGE Publications.',
                'Department of Education. (2019). Policy guidelines on the K to 12 basic education program (DepEd Order No. 21, s. 2019).']
            : ['International Organization for Standardization. (2011). Systems and software engineering: Systems and software quality requirements and evaluation (SQuaRE) - System and software quality models (ISO/IEC 25010:2011).',
                'Sommerville, I. (2016). Software engineering (10th ed.). Pearson.'];
        foreach ($refs as $r) {
            $pdf->MultiCell(0, 6.5, $l($r), 0, 'L');
            $pdf->Ln(2);
        }

        return $pdf->Output('S');
    }
}
