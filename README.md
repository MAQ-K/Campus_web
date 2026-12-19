# campus-web

Course deliverables for the Campus Web Engineering project. The website itself is in `site/` (start with `site/README.md`).

| File | What it is |
|---|---|
| Phase1_Report.pdf | Use case diagram, 2 described use cases (add a lecture with a file, sign in), initial ERD (7 core tables), sequence diagram (adding a lecture with a file, from the button to the saved row) |
| Phase2_Report.pdf | Final ERD (17 tables, read from the live database), class diagram, site map, each with notes |
| Team_Guide.pdf | Who owns which page, the big picture, a sheet for every page, 25 questions the instructor may ask, the requirements checklist, the 104 automated tests, the plan before the discussion |
| Team_Quick_Guide.pdf | **Start here.** Everything the team needs for the discussion, short and simple |
| Team_Study_Pack.pdf | Only for going deeper: all the team's study pages in one PDF: training plan, glossary, the journey of one request, a walkthrough of the real code for every part of the site, the build history, the question bank, the cheat sheet. The same pages (plus an interactive quiz) are in `site/explanations/` |
| campus-site.zip | A clean copy of `site/` to hand in (no `.env`, no uploaded files, no logs) |
| diagrams/ | Each diagram as PDF, SVG and PNG. Editable Mermaid sources are in `diagrams/source/*.mmd` (paste into https://mermaid.live or into draw.io: Arrange > Insert > Advanced > Mermaid) |
| report-sources/ | The HTML and CSS the PDFs are made from, and the two build scripts |
| old-full-campus/ | The earlier versions, kept only for reference |

## Rebuilding after a change

Run these from this folder. They need XAMPP's PHP and Microsoft Edge (already on Windows); MySQL must be running for the diagrams, because the final ERD is read from the `campus_web` database.

```
C:\xampp\php\php.exe report-sources\build-diagrams.php   (the 6 diagrams: svg, png, pdf, mmd)
C:\xampp\php\php.exe report-sources\build-reports.php    (the 3 PDFs from report-sources/*.html, and Team_Study_Pack.pdf)
```

To change the words of a report, edit `report-sources/phase1.html`, `phase2.html` or `guide.html`, then run the second command. The team is written as M1 to M6 on the covers (the `Team members:` line) and in the table at the top of `guide.html`; put real names there if you want them.

Campus (c) 2026 MA.ALQERSH (owner), see the LICENSE of the Campus project.
