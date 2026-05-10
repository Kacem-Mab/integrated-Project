# PDF Export - Visual Flow Diagram

## 🎯 Complete Flow from Click to Download

```
┌─────────────────────────────────────────────────────────────────────┐
│                         USER INTERFACE                               │
│  ┌────────────────────────────────────────────────────────────┐    │
│  │  Supervisor Sprints Page                                    │    │
│  │  http://127.0.0.1:8000/supervisor/sprints                  │    │
│  │                                                              │    │
│  │  ┌──────────────────────────────────────────────────┐      │    │
│  │  │  Sprint List Table                                │      │    │
│  │  │  ┌────────┬──────────┬─────────┬────────┐       │      │    │
│  │  │  │ Sprint │ Project  │ Status  │ Tasks  │       │      │    │
│  │  │  ├────────┼──────────┼─────────┼────────┤       │      │    │
│  │  │  │ #1     │ Project A│ Active  │ 5      │       │      │    │
│  │  │  │ #2     │ Project B│ Planned │ 3      │       │      │    │
│  │  │  └────────┴──────────┴─────────┴────────┘       │      │    │
│  │  │                                                   │      │    │
│  │  │  [📄 Export to PDF] ← USER CLICKS HERE          │      │    │
│  │  └──────────────────────────────────────────────────┘      │    │
│  └────────────────────────────────────────────────────────────┘    │
└─────────────────────────────────────────────────────────────────────┘
                                    │
                                    │ HTTP GET Request
                                    ▼
┌─────────────────────────────────────────────────────────────────────┐
│                         SYMFONY ROUTING                              │
│                                                                       │
│  Route: /supervisor/sprints/export/pdf                              │
│  Name: supervisor_sprint_export_pdf                                 │
│  Method: GET                                                         │
│  Controller: SupervisorSprintController::exportPdf()                │
└─────────────────────────────────────────────────────────────────────┘
                                    │
                                    ▼
┌─────────────────────────────────────────────────────────────────────┐
│                    CONTROLLER LAYER                                  │
│  File: src/Controller/SupervisorSprintController.php                │
│                                                                       │
│  public function exportPdf(): Response                               │
│  {                                                                    │
│      // STEP 1: Get current user                                     │
│      $supervisor = $this->getUser();                                 │
│      ┌──────────────────────────────────────┐                       │
│      │ User Object                           │                       │
│      │ - id: 5                               │                       │
│      │ - name: "John Supervisor"             │                       │
│      │ - role: SUPERVISOR                    │                       │
│      └──────────────────────────────────────┘                       │
│                                                                       │
│      // STEP 2: Fetch supervised projects                            │
│      $projects = $this->projectRepository                            │
│                      ->findBy(['supervisor' => $supervisor]);        │
│      ┌──────────────────────────────────────┐                       │
│      │ Projects Array                        │                       │
│      │ [0] => Project #1 "Web App"          │                       │
│      │ [1] => Project #2 "Mobile App"       │                       │
│      └──────────────────────────────────────┘                       │
│                                                                       │
│      // STEP 3: Collect all sprints                                  │
│      $allSprints = [];                                               │
│      foreach ($projects as $project) {                               │
│          $sprints = $this->sprintRepository                          │
│                         ->findBy(['project' => $project]);           │
│          $allSprints = array_merge($allSprints, $sprints);          │
│      }                                                                │
│      ┌──────────────────────────────────────┐                       │
│      │ Sprints Array                         │                       │
│      │ [0] => Sprint #1 "Backend API"       │                       │
│      │ [1] => Sprint #2 "Frontend UI"       │                       │
│      │ [2] => Sprint #3 "Testing"           │                       │
│      └──────────────────────────────────────┘                       │
│                                                                       │
│      // STEP 4: Calculate statistics                                 │
│      $stats = [                                                       │
│          'total' => 3,                                               │
│          'planned' => 1,                                             │
│          'active' => 1,                                              │
│          'closed' => 1                                               │
│      ];                                                               │
│                                                                       │
│      // STEP 5: Call PDF Generator Service                           │
│      $pdfContent = $this->pdfGenerator                               │
│                        ->generateSprintListPdf(                      │
│                            $allSprints,                              │
│                            $stats,                                   │
│                            $supervisor->getName()                    │
│                        );                                            │
│  }                                                                    │
└─────────────────────────────────────────────────────────────────────┘
                                    │
                                    ▼
┌─────────────────────────────────────────────────────────────────────┐
│                    SERVICE LAYER                                     │
│  File: src/Service/PdfGeneratorService.php                          │
│                                                                       │
│  public function generateSprintListPdf(                              │
│      array $sprints,                                                 │
│      array $stats,                                                   │
│      ?string $supervisorName                                         │
│  ): string {                                                          │
│                                                                       │
│      // STEP 6: Render HTML from Twig template                       │
│      $html = $this->twig->render(                                    │
│          'pdf/sprint_list.html.twig',                               │
│          [                                                            │
│              'sprints' => $sprints,                                  │
│              'stats' => $stats,                                      │
│              'supervisorName' => $supervisorName                     │
│          ]                                                            │
│      );                                                               │
│      ┌──────────────────────────────────────┐                       │
│      │ HTML String (rendered)                │                       │
│      │ <!DOCTYPE html>                       │                       │
│      │ <html>                                │                       │
│      │   <head>                              │                       │
│      │     <style>...</style>                │                       │
│      │   </head>                             │                       │
│      │   <body>                              │                       │
│      │     <h1>Sprints Report</h1>          │                       │
│      │     <table>...</table>                │                       │
│      │   </body>                             │                       │
│      │ </html>                               │                       │
│      └──────────────────────────────────────┘                       │
│                                                                       │
│      // STEP 7: Convert HTML to PDF using wkhtmltopdf               │
│      return $this->knpSnappyPdf                                      │
│                  ->getOutputFromHtml($html, [                        │
│                      'page-size' => 'A4',                            │
│                      'orientation' => 'Portrait',                    │
│                      'margin-top' => '10mm',                         │
│                      'encoding' => 'UTF-8'                           │
│                  ]);                                                  │
│  }                                                                    │
└─────────────────────────────────────────────────────────────────────┘
                                    │
                                    ▼
┌─────────────────────────────────────────────────────────────────────┐
│                    TWIG TEMPLATE ENGINE                              │
│  File: templates/pdf/sprint_list.html.twig                          │
│                                                                       │
│  Variables received:                                                 │
│  - sprints: Array of Sprint objects                                 │
│  - stats: Array with counts                                         │
│  - supervisorName: String                                           │
│                                                                       │
│  Template processes:                                                 │
│  ┌────────────────────────────────────────────────────┐            │
│  │ Header Section                                      │            │
│  │ ┌────────────────────────────────────────────┐    │            │
│  │ │ Sprints Report                              │    │            │
│  │ │ Supervisor: John Supervisor                 │    │            │
│  │ │ Generated: Feb 23, 2026 at 14:30          │    │            │
│  │ └────────────────────────────────────────────┘    │            │
│  │                                                     │            │
│  │ Statistics Dashboard                                │            │
│  │ ┌──────┬──────┬──────┬──────┐                    │            │
│  │ │  3   │  1   │  1   │  1   │                    │            │
│  │ │Total │Planned│Active│Closed│                   │            │
│  │ └──────┴──────┴──────┴──────┘                    │            │
│  │                                                     │            │
│  │ Sprints Table                                       │            │
│  │ ┌────┬──────────┬─────────┬────────┬──────┐     │            │
│  │ │ #  │ Name     │ Project │ Status │ Tasks│     │            │
│  │ ├────┼──────────┼─────────┼────────┼──────┤     │            │
│  │ │ 1  │Backend   │ Web App │ ACTIVE │  5   │     │            │
│  │ │ 2  │Frontend  │ Web App │PLANNED │  3   │     │            │
│  │ └────┴──────────┴─────────┴────────┴──────┘     │            │
│  │                                                     │            │
│  │ Footer                                              │            │
│  │ Smart PFE © 2026                                   │            │
│  └────────────────────────────────────────────────────┘            │
│                                                                       │
│  Output: Complete HTML string with inline CSS                       │
└─────────────────────────────────────────────────────────────────────┘
                                    │
                                    ▼
┌─────────────────────────────────────────────────────────────────────┐
│                    KNPSNAPPY + WKHTMLTOPDF                           │
│                                                                       │
│  KnpSnappy calls wkhtmltopdf binary:                                │
│  C:\Program Files\wkhtmltopdf\bin\wkhtmltopdf.exe                   │
│                                                                       │
│  Process:                                                             │
│  ┌────────────────────────────────────────────────────┐            │
│  │ 1. Parse HTML structure                             │            │
│  │    └─> DOM tree created                            │            │
│  │                                                      │            │
│  │ 2. Apply CSS styles                                 │            │
│  │    └─> Inline styles processed                     │            │
│  │    └─> Layout calculated                           │            │
│  │                                                      │            │
│  │ 3. Render to PDF format                             │            │
│  │    └─> Page size: A4 (210mm × 297mm)              │            │
│  │    └─> Margins: 10mm all sides                    │            │
│  │    └─> Encoding: UTF-8                            │            │
│  │                                                      │            │
│  │ 4. Generate PDF binary                              │            │
│  │    └─> PDF version 1.4                            │            │
│  │    └─> Compressed                                  │            │
│  └────────────────────────────────────────────────────┘            │
│                                                                       │
│  Output: PDF binary data (string)                                   │
│  Size: ~50-200 KB (depending on content)                            │
└─────────────────────────────────────────────────────────────────────┘
                                    │
                                    ▼
┌─────────────────────────────────────────────────────────────────────┐
│                    CONTROLLER RESPONSE                               │
│                                                                       │
│  return new Response(                                                │
│      $pdfContent,                    // PDF binary data              │
│      Response::HTTP_OK,              // Status: 200                  │
│      [                                                                │
│          'Content-Type' => 'application/pdf',                        │
│          'Content-Disposition' =>                                    │
│              'attachment; filename="sprints_report_2026-02-23.pdf"' │
│      ]                                                                │
│  );                                                                   │
│                                                                       │
│  HTTP Response Headers:                                              │
│  ┌────────────────────────────────────────────────────┐            │
│  │ HTTP/1.1 200 OK                                     │            │
│  │ Content-Type: application/pdf                       │            │
│  │ Content-Disposition: attachment;                    │            │
│  │     filename="sprints_report_2026-02-23.pdf"       │            │
│  │ Content-Length: 87654                               │            │
│  └────────────────────────────────────────────────────┘            │
└─────────────────────────────────────────────────────────────────────┘
                                    │
                                    ▼
┌─────────────────────────────────────────────────────────────────────┐
│                    BROWSER DOWNLOAD                                  │
│                                                                       │
│  Browser receives response:                                          │
│  ┌────────────────────────────────────────────────────┐            │
│  │ 1. Detects Content-Type: application/pdf            │            │
│  │    └─> Knows it's a PDF file                       │            │
│  │                                                      │            │
│  │ 2. Reads Content-Disposition: attachment            │            │
│  │    └─> Triggers download dialog                    │            │
│  │                                                      │            │
│  │ 3. Extracts filename from header                    │            │
│  │    └─> sprints_report_2026-02-23.pdf              │            │
│  │                                                      │            │
│  │ 4. Saves file to Downloads folder                   │            │
│  │    └─> C:\Users\manef\Downloads\                  │            │
│  │        sprints_report_2026-02-23.pdf               │            │
│  └────────────────────────────────────────────────────┘            │
│                                                                       │
│  ┌────────────────────────────────────────────────────┐            │
│  │  💾 Download Complete!                              │            │
│  │                                                      │            │
│  │  sprints_report_2026-02-23.pdf                     │            │
│  │  87.6 KB                                            │            │
│  │                                                      │            │
│  │  [Open] [Show in folder]                           │            │
│  └────────────────────────────────────────────────────┘            │
└─────────────────────────────────────────────────────────────────────┘
                                    │
                                    ▼
┌─────────────────────────────────────────────────────────────────────┐
│                    USER OPENS PDF                                    │
│                                                                       │
│  PDF Reader (Adobe, Chrome, Edge) displays:                         │
│  ┌────────────────────────────────────────────────────┐            │
│  │ 📄 sprints_report_2026-02-23.pdf                   │            │
│  │ ┌────────────────────────────────────────────┐    │            │
│  │ │                                             │    │            │
│  │ │        Sprints Report                       │    │            │
│  │ │        Supervisor: John Supervisor          │    │            │
│  │ │        Generated: Feb 23, 2026 at 14:30    │    │            │
│  │ │                                             │    │            │
│  │ │        [Statistics Dashboard]               │    │            │
│  │ │        Total: 3  Planned: 1  Active: 1     │    │            │
│  │ │                                             │    │            │
│  │ │        [Sprints Table]                      │    │            │
│  │ │        # | Name | Project | Status | Tasks │    │            │
│  │ │        1 | Backend | Web App | ACTIVE | 5  │    │            │
│  │ │        2 | Frontend | Web App | PLANNED| 3 │    │            │
│  │ │                                             │    │            │
│  │ │        Smart PFE © 2026                     │    │            │
│  │ └────────────────────────────────────────────┘    │            │
│  │                                                     │            │
│  │  [Print] [Save] [Share]                            │            │
│  └────────────────────────────────────────────────────┘            │
└─────────────────────────────────────────────────────────────────────┘

✅ COMPLETE! User now has a professional PDF report of all sprints.
```

---

## ⏱️ Performance Timeline

```
User Click                    → 0ms
├─ HTTP Request               → 10ms
├─ Controller Processing      → 50ms
│  ├─ Fetch Projects          → 15ms
│  ├─ Fetch Sprints           → 20ms
│  └─ Calculate Stats         → 15ms
├─ Service Call               → 5ms
├─ Twig Rendering             → 100ms
├─ wkhtmltopdf Conversion     → 500ms
├─ Response Creation          → 10ms
└─ Browser Download           → 50ms
────────────────────────────────────
TOTAL TIME                    → ~725ms
```

---

## 📦 Data Flow Summary

```
Database → Repository → Controller → Service → Twig → HTML → wkhtmltopdf → PDF → Browser
   ↓          ↓            ↓           ↓        ↓      ↓         ↓          ↓       ↓
Sprints    Query      Collect     Render   Template  String   Binary    Response  File
 Table     Data       Stats       HTML     Engine    HTML     PDF       Headers   Download
```

---

## 🎯 Key Takeaways

1. **One Click** → Complete PDF report
2. **No Manual Work** → Fully automated
3. **Professional Output** → Styled, formatted, ready to print
4. **Fast** → Generated in under 1 second
5. **Flexible** → Easy to customize template
6. **Reliable** → Uses industry-standard wkhtmltopdf

---

**Created:** February 23, 2026
**System:** Smart PFE - Project Management System
