<?php
// build-reports.php turns the three report pages (phase1.html, phase2.html, guide.html) and the team's study pack
// (site/explanations/study-pack.html) into PDF files, with
// Microsoft Edge's "print to PDF". Run build-diagrams.php first: the reports show the diagrams from diagrams/.
//
//     C:\xampp\php\php.exe report-sources\build-reports.php
//
// Page sizes come from common.css: A4 for text, A3 landscape for the big diagrams ("@page wide").

$here = str_replace('\\', '/', __DIR__);
$root = dirname($here);
$reports = ['phase1.html' => 'Phase1_Report.pdf', 'phase2.html' => 'Phase2_Report.pdf', 'guide.html' => 'Team_Guide.pdf',
            // The team's study pages (site/explanations/), all on one page, as one printable PDF.
            '../site/explanations/quick-guide.html' => 'Team_Quick_Guide.pdf',
            '../site/explanations/study-pack.html' => 'Team_Study_Pack.pdf'];

$edge = array_values(array_filter(['C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',
                                   'C:/Program Files/Microsoft/Edge/Application/msedge.exe'], 'is_file'))[0] ?? null;
if (!$edge) {
    exit("Microsoft Edge was not found.\n");
}
$profile = str_replace('\\', '/', sys_get_temp_dir()) . '/campus-reports';

foreach ($reports as $page => $pdf) {
    @unlink("$root/$pdf");
    shell_exec("\"$edge\" --headless=new --disable-gpu --user-data-dir=\"$profile\" --allow-file-access-from-files "
        . "--virtual-time-budget=5000 --no-pdf-header-footer --print-to-pdf=\"$root/$pdf\" \"file:///$here/$page\" 2>NUL");
    echo is_file("$root/$pdf") ? sprintf("%-18s %4d KB\n", $pdf, filesize("$root/$pdf") / 1024) : "$pdf FAILED\n";
}
