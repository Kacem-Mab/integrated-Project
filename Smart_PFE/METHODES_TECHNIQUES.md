# 🔧 MÉTHODES TECHNIQUES DE CHAQUE MÉTIER

## 🔵 PARTIE 1: CRUDS DE BASE

### 📁 PROJECTS - CRUD

#### 1. Create Project
- **Route**: `/projects/new`
- **Méthode Controller**: `ProjectController::new()`
- **HTTP**: GET (afficher formulaire) + POST (sauvegarder)
- **Fichiers**: `ProjectController.php`, `ProjectType.php`, `new.html.twig`
- **Code**:
```php
#[Route('/new', name: 'project_new', methods: ['GET', 'POST'])]
public function new(Request $request, EntityManagerInterface $em): Response
{
    $project = new Project();
    $form = $this->createForm(ProjectType::class, $project);
    $form->handleRequest($request);
    
    if ($form->isSubmitted() && $form->isValid()) {
        $em->persist($project);
        $em->flush();
        return $this->redirectToRoute('project_index');
    }
    
    return $this->render('project/new.html.twig', ['form' => $form]);
}
```

#### 2. Read Projects (Liste)
- **Route**: `/projects`
- **Méthode Controller**: `ProjectController::index()`
- **HTTP**: GET
- **Fichiers**: `ProjectController.php`, `ProjectRepository.php`, `index.html.twig`
- **Code**:
```php
#[Route('/', name: 'project_index', methods: ['GET'])]
public function index(ProjectRepository $repo): Response
{
    $projects = $repo->findAll();
    return $this->render('project/index.html.twig', ['projects' => $projects]);
}
```

#### 3. Read Project (Détails)
- **Route**: `/projects/{id}`
- **Méthode Controller**: `ProjectController::show()`
- **HTTP**: GET
- **Fichiers**: `ProjectController.php`, `dashboard_show.html.twig`
- **Code**:
```php
#[Route('/{id}', name: 'project_show', methods: ['GET'])]
public function show(Project $project, CommentRepository $commentRepo): Response
{
    $comments = $commentRepo->findBy(['commentableId' => $project->getId()]);
    return $this->render('project/dashboard_show.html.twig', [
        'project' => $project,
        'comments' => $comments
    ]);
}
```

#### 4. Update Project
- **Route**: `/projects/{id}/edit`
- **Méthode Controller**: `ProjectController::edit()`
- **HTTP**: GET + POST
- **Fichiers**: `ProjectController.php`, `edit.html.twig`
- **Code**:
```php
#[Route('/{id}/edit', name: 'project_edit', methods: ['GET', 'POST'])]
public function edit(Request $request, Project $project, EntityManagerInterface $em): Response
{
    $form = $this->createForm(ProjectType::class, $project);
    $form->handleRequest($request);
    
    if ($form->isSubmitted() && $form->isValid()) {
        $em->flush();
        return $this->redirectToRoute('project_show', ['id' => $project->getId()]);
    }
    
    return $this->render('project/edit.html.twig', ['form' => $form, 'project' => $project]);
}
```

#### 5. Delete Project
- **Route**: `/projects/{id}`
- **Méthode Controller**: `ProjectController::delete()`
- **HTTP**: POST (avec CSRF token)
- **Fichiers**: `ProjectController.php`
- **Code**:
```php
#[Route('/{id}', name: 'project_delete', methods: ['POST'])]
public function delete(Request $request, Project $project, EntityManagerInterface $em): Response
{
    if ($this->isCsrfTokenValid('delete'.$project->getId(), $request->request->get('_token'))) {
        $em->remove($project);
        $em->flush();
    }
    
    return $this->redirectToRoute('project_index');
}
```

#### 6. Join Project
- **Route**: `/projects/join`
- **Méthode Controller**: `ProjectController::join()`
- **HTTP**: GET + POST
- **Fichiers**: `ProjectController.php`, `join.html.twig`
- **Code**:
```php
#[Route('/join', name: 'project_join', methods: ['GET', 'POST'])]
public function join(Request $request, ProjectRepository $repo): Response
{
    if ($request->isMethod('POST')) {
        $code = $request->request->get('join_code');
        $project = $repo->findOneBy(['joinCode' => $code]);
        
        if ($project) {
            // Ajouter l'utilisateur au projet
            return $this->redirectToRoute('project_show', ['id' => $project->getId()]);
        }
    }
    
    return $this->render('project/join.html.twig');
}
```

---

### 💬 COMMENTS - CRUD

#### 7. Create Comment
- **Route**: `/comment/new/{type}/{id}`
- **Méthode Controller**: `CommentController::newForElement()`
- **HTTP**: GET + POST
- **Fichiers**: `CommentController.php`, `CommentType.php`, `new_for_element.html.twig`
- **Code**:
```php
#[Route('/new/{type}/{id}', name: 'comment_new_for_element', methods: ['GET', 'POST'])]
public function newForElement(string $type, int $id, Request $request, EntityManagerInterface $em): Response
{
    $comment = new Comment();
    $comment->setCommentableTypeValue($type);
    $comment->setCommentableId($id);
    
    $form = $this->createForm(CommentType::class, $comment);
    $form->handleRequest($request);
    
    if ($form->isSubmitted() && $form->isValid()) {
        // Analyse de sentiment avec Gemini AI
        $sentiment = $this->analyzeSentiment($comment->getContent());
        $comment->setSentiment($sentiment);
        
        $em->persist($comment);
        $em->flush();
        
        return $this->redirectToRoute('comment_by_element', ['type' => $type, 'id' => $id]);
    }
    
    return $this->render('comment/new_for_element.html.twig', [
        'form' => $form,
        'type' => $type,
        'elementId' => $id
    ]);
}
```

#### 8. Read Comments (Liste)
- **Route**: `/comments`
- **Méthode Controller**: `CommentController::index()`
- **HTTP**: GET
- **Code**:
```php
#[Route('/', name: 'comment_index', methods: ['GET'])]
public function index(CommentRepository $repo): Response
{
    $comments = $repo->findAll();
    return $this->render('comment/index.html.twig', ['comments' => $comments]);
}
```

#### 9. Read Comments by Element
- **Route**: `/comment/by/{type}/{id}`
- **Méthode Controller**: `CommentController::byElement()`
- **HTTP**: GET
- **Code**:
```php
#[Route('/by/{type}/{id}', name: 'comment_by_element', methods: ['GET'])]
public function byElement(string $type, int $id, CommentRepository $repo): Response
{
    $comments = $repo->findBy([
        'commentableTypeValue' => $type,
        'commentableId' => $id
    ]);
    
    return $this->render('comment/by_element.html.twig', [
        'comments' => $comments,
        'type' => $type,
        'elementId' => $id
    ]);
}
```

#### 10. Update Comment
- **Route**: `/comment/{id}/edit`
- **Méthode Controller**: `CommentController::edit()`
- **HTTP**: GET + POST
- **Code**:
```php
#[Route('/{id}/edit', name: 'comment_edit', methods: ['GET', 'POST'])]
public function edit(Request $request, Comment $comment, EntityManagerInterface $em): Response
{
    $form = $this->createForm(CommentType::class, $comment);
    $form->handleRequest($request);
    
    if ($form->isSubmitted() && $form->isValid()) {
        $em->flush();
        return $this->redirectToRoute('comment_show', ['id' => $comment->getId()]);
    }
    
    return $this->render('comment/edit.html.twig', ['form' => $form, 'comment' => $comment]);
}
```

#### 11. Delete Comment
- **Route**: `/comment/{id}`
- **Méthode Controller**: `CommentController::delete()`
- **HTTP**: POST
- **Code**:
```php
#[Route('/{id}', name: 'comment_delete', methods: ['POST'])]
public function delete(Request $request, Comment $comment, EntityManagerInterface $em): Response
{
    if ($this->isCsrfTokenValid('delete'.$comment->getId(), $request->request->get('_token'))) {
        $em->remove($comment);
        $em->flush();
    }
    
    return $this->redirectToRoute('comment_index');
}
```

#### 12. Reply to Comment
- **Route**: `/comment/{id}/reply`
- **Méthode Controller**: `CommentController::reply()`
- **HTTP**: GET + POST
- **Code**:
```php
#[Route('/{id}/reply', name: 'comment_reply', methods: ['GET', 'POST'])]
public function reply(Comment $parentComment, Request $request, EntityManagerInterface $em): Response
{
    $reply = new Comment();
    $reply->setParent($parentComment);
    $reply->setCommentableTypeValue($parentComment->getCommentableTypeValue());
    $reply->setCommentableId($parentComment->getCommentableId());
    
    $form = $this->createForm(CommentType::class, $reply);
    $form->handleRequest($request);
    
    if ($form->isSubmitted() && $form->isValid()) {
        $em->persist($reply);
        $em->flush();
        
        return $this->redirectToRoute('comment_by_element', [
            'type' => $reply->getCommentableTypeValue(),
            'id' => $reply->getCommentableId()
        ]);
    }
    
    return $this->render('comment/reply.html.twig', [
        'form' => $form,
        'parentComment' => $parentComment
    ]);
}
```

---

### 📄 DOCUMENTS - CRUD

#### 13. Create Document (Upload)
- **Route**: `/documents/new`
- **Méthode Controller**: `DocumentController::new()`
- **HTTP**: GET + POST
- **Service**: `FileUploadService`
- **Code**:
```php
#[Route('/new', name: 'document_new', methods: ['GET', 'POST'])]
public function new(Request $request, EntityManagerInterface $em, FileUploadService $fileUpload): Response
{
    $document = new Document();
    $form = $this->createForm(DocumentType::class, $document);
    $form->handleRequest($request);
    
    if ($form->isSubmitted() && $form->isValid()) {
        $file = $form->get('file')->getData();
        
        if ($file) {
            $fileName = $fileUpload->upload($file);
            $document->setFilePath($fileName);
        }
        
        $em->persist($document);
        $em->flush();
        
        return $this->redirectToRoute('document_index');
    }
    
    return $this->render('document/new.html.twig', ['form' => $form]);
}
```

#### 14. Read Documents (Liste)
- **Route**: `/documents`
- **Méthode Controller**: `DocumentController::index()`
- **HTTP**: GET
- **Code**:
```php
#[Route('/', name: 'document_index', methods: ['GET'])]
public function index(DocumentRepository $repo): Response
{
    $documents = $repo->findAll();
    return $this->render('document/index.html.twig', ['documents' => $documents]);
}
```

#### 15. Download Document
- **Route**: `/documents/{id}/download`
- **Méthode Controller**: `DocumentController::download()`
- **HTTP**: GET
- **Code**:
```php
#[Route('/{id}/download', name: 'document_download', methods: ['GET'])]
public function download(Document $document): Response
{
    $filePath = $this->getParameter('uploads_directory') . '/' . $document->getFilePath();
    
    return $this->file($filePath, $document->getOriginalName());
}
```

#### 16. Delete Document
- **Route**: `/documents/{id}`
- **Méthode Controller**: `DocumentController::delete()`
- **HTTP**: POST
- **Code**:
```php
#[Route('/{id}', name: 'document_delete', methods: ['POST'])]
public function delete(Request $request, Document $document, EntityManagerInterface $em): Response
{
    if ($this->isCsrfTokenValid('delete'.$document->getId(), $request->request->get('_token'))) {
        // Supprimer le fichier physique
        $filePath = $this->getParameter('uploads_directory') . '/' . $document->getFilePath();
        if (file_exists($filePath)) {
            unlink($filePath);
        }
        
        $em->remove($document);
        $em->flush();
    }
    
    return $this->redirectToRoute('document_index');
}
```

---

## 🟢 PARTIE 2: BUNDLES & APIS

### 📦 BUNDLES

#### 17. Dompdf Bundle (Export PDF)
- **Installation**: `composer require dompdf/dompdf`
- **Service**: `PdfGeneratorService`
- **Méthode**:
```php
class PdfGeneratorService
{
    public function generateProjectPdf(Project $project): string
    {
        $dompdf = new Dompdf();
        $html = $this->twig->render('pdf/project.html.twig', ['project' => $project]);
        
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        
        return $dompdf->output();
    }
}
```
- **Route Controller**:
```php
#[Route('/{id}/pdf', name: 'project_export_pdf', methods: ['GET'])]
public function exportPdf(Project $project, PdfGeneratorService $pdfService): Response
{
    $pdfContent = $pdfService->generateProjectPdf($project);
    
    return new Response($pdfContent, 200, [
        'Content-Type' => 'application/pdf',
        'Content-Disposition' => 'attachment; filename="project_'.$project->getId().'.pdf"'
    ]);
}
```

#### 18. Symfony Mailer
- **Installation**: Intégré Symfony
- **Config**: `.env` → `MAILER_DSN=gmail://user:pass@default`
- **Service**: `EmailService`
- **Méthode**:
```php
class EmailService
{
    public function sendNotification(string $to, string $subject, string $body): void
    {
        $email = (new Email())
            ->from('noreply@smartpfe.com')
            ->to($to)
            ->subject($subject)
            ->html($body);
        
        $this->mailer->send($email);
    }
}
```

#### 19. Symfony Cache
- **Installation**: Intégré Symfony
- **Config**: `config/packages/cache.yaml`
- **Méthode**:
```php
#[Route('/{id}/ai-suggestions', name: 'project_ai_suggestions', methods: ['GET'])]
public function aiSuggestions(Project $project, CacheInterface $cache): JsonResponse
{
    $cacheKey = 'ai_suggestions_project_' . $project->getId();
    
    $suggestions = $cache->get($cacheKey, function() use ($project) {
        // Appel API Gemini
        return $this->callGeminiApi($project);
    });
    
    return $this->json(['success' => true, 'suggestions' => $suggestions]);
}
```

#### 20. Symfony Security
- **Installation**: Intégré Symfony
- **Config**: `config/packages/security.yaml`
- **Méthode**: Annotations sur les controllers
```php
#[IsGranted('ROLE_STUDENT')]
class ProjectController extends AbstractController
{
    // Seuls les étudiants peuvent accéder
}
```

#### 21. Symfony Form
- **Installation**: Intégré Symfony
- **Méthode**: Classes Form
```php
class ProjectType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class)
            ->add('description', TextareaType::class)
            ->add('projectType', EnumType::class, ['class' => ProjectTypeEnum::class])
            ->add('status', EnumType::class, ['class' => ProjectStatus::class]);
    }
}
```

#### 22. Doctrine ORM
- **Installation**: Intégré Symfony
- **Méthode**: Entités + Repositories
```php
#[ORM\Entity(repositoryClass: ProjectRepository::class)]
class Project
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;
    
    #[ORM\Column(length: 255)]
    private ?string $title = null;
}
```

---

### 🤖 APIS & IA

#### 23. Google Gemini AI (Suggestions)
- **API**: `https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent`
- **Clé**: `.env` → `GEMINI_API_KEY=AIzaSy...`
- **Méthode**:
```php
private function callGeminiApi(Project $project): string
{
    $apiKey = $this->getParameter('gemini_api_key');
    $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent?key={$apiKey}";
    
    $prompt = "Analyze this project and give suggestions: " . $project->getTitle();
    
    $data = [
        'contents' => [
            ['parts' => [['text' => $prompt]]]
        ]
    ];
    
    $response = $this->httpClient->request('POST', $url, ['json' => $data]);
    $result = $response->toArray();
    
    return $result['candidates'][0]['content']['parts'][0]['text'];
}
```

#### 24. Google Gemini AI (Sentiment)
- **Même API que #23**
- **Méthode**:
```php
private function analyzeSentiment(string $text): string
{
    $prompt = "Analyze sentiment (positive/negative/neutral): " . $text;
    
    // Appel API Gemini
    $response = $this->callGeminiApi($prompt);
    
    // Parse response
    if (str_contains(strtolower($response), 'positive')) return 'positive';
    if (str_contains(strtolower($response), 'negative')) return 'negative';
    return 'neutral';
}
```

#### 25. Akismet API (Anti-Spam)
- **API**: `https://rest.akismet.com/1.1/comment-check`
- **Clé**: `.env` → `AKISMET_API_KEY=...`
- **Service**: `AkismetService`
- **Méthode**:
```php
class AkismetService
{
    public function checkSpam(string $content, string $authorEmail): bool
    {
        $url = "https://{$this->apiKey}.rest.akismet.com/1.1/comment-check";
        
        $data = [
            'blog' => 'https://smartpfe.com',
            'comment_content' => $content,
            'comment_author_email' => $authorEmail
        ];
        
        $response = $this->httpClient->request('POST', $url, ['body' => $data]);
        
        return $response->getContent() === 'true';
    }
}
```

#### 26. URL Verification
- **Méthode**: Regex + DNS check
- **Code**:
```php
private function verifyUrl(?string $url): ?string
{
    if (!$url) return null;
    
    // Vérifier format URL
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return '⚠️ Invalid URL format';
    }
    
    // Vérifier domaine existe
    $host = parse_url($url, PHP_URL_HOST);
    if (!checkdnsrr($host, 'A')) {
        return '⚠️ Domain does not exist';
    }
    
    return '✅ URL verified';
}
```

---

## 🟡 PARTIE 3: LES 3 NOUVEAUX

#### 27. Export Excel/CSV
- **Route**: `/projects/export`, `/comments/export`, `/documents/export`
- **Service**: `ExcelExportService`
- **Méthode**:
```php
class ExcelExportService
{
    public function exportProjects(array $projects): Response
    {
        $filename = 'projects_export_' . date('Ymd_His') . '.csv';
        $handle = fopen('php://temp', 'r+');
        
        // Headers
        fputcsv($handle, ['ID', 'Title', 'Description', 'Status', 'Created At']);
        
        // Data
        foreach ($projects as $project) {
            fputcsv($handle, [
                $project->getId(),
                $project->getTitle(),
                $project->getDescription(),
                $project->getStatus()->value,
                $project->getCreatedAt()->format('Y-m-d H:i:s')
            ]);
        }
        
        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);
        
        return new Response($content, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\""
        ]);
    }
}
```
- **Controller**:
```php
#[Route('/export', name: 'project_export', methods: ['GET'])]
public function export(ProjectRepository $repo, ExcelExportService $excelService): Response
{
    $projects = $repo->findAll();
    return $excelService->exportProjects($projects);
}
```

#### 28. Timeline/Historique
- **Route**: `/projects/{id}/timeline`
- **Service**: `ActivityLogService`
- **Méthode Service**:
```php
class ActivityLogService
{
    public function logActivity(string $entityType, int $entityId, string $action, string $description): void
    {
        $log = new ActivityLog();
        $log->setEntityType($entityType);
        $log->setEntityId($entityId);
        $log->setAction($action);
        $log->setDescription($description);
        $log->setUser($this->security->getUser());
        $log->setCreatedAt(new \DateTime());
        
        $this->em->persist($log);
        $this->em->flush();
    }
    
    public function getTimeline(string $entityType, int $entityId): array
    {
        return $this->activityLogRepo->findBy(
            ['entityType' => $entityType, 'entityId' => $entityId],
            ['createdAt' => 'DESC']
        );
    }
}
```
- **Controller**:
```php
#[Route('/{id}/timeline', name: 'project_timeline', methods: ['GET'])]
public function timeline(Project $project, ActivityLogService $activityLog): JsonResponse
{
    $timeline = $activityLog->getTimeline('project', $project->getId());
    
    $data = array_map(function($log) {
        return [
            'title' => $log->getAction(),
            'description' => $log->getDescription(),
            'user' => $log->getUser()->getName(),
            'date' => $log->getCreatedAt(),
            'icon' => $this->getIconForAction($log->getAction()),
            'color' => $this->getColorForAction($log->getAction())
        ];
    }, $timeline);
    
    return $this->json(['success' => true, 'timeline' => $data]);
}
```

#### 29. Voice Comments (Speech-to-Text)
- **Fichier**: `public/js/voice-recorder.js`
- **Technologie**: Web Speech API (JavaScript)
- **Méthode JavaScript**:
```javascript
class VoiceRecorder {
    initSpeechRecognition() {
        const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
        this.recognition = new SpeechRecognition();
        this.recognition.continuous = true;
        this.recognition.interimResults = true;
        this.recognition.lang = 'en-US'; // ou 'fr-FR', 'ar-SA'
    }
    
    startTranscription(onResult, onEnd) {
        let finalTranscript = '';
        
        this.recognition.onresult = (event) => {
            let interimTranscript = '';
            
            for (let i = event.resultIndex; i < event.results.length; i++) {
                const transcript = event.results[i][0].transcript;
                if (event.results[i].isFinal) {
                    finalTranscript += transcript + ' ';
                } else {
                    interimTranscript += transcript;
                }
            }
            
            if (onResult) onResult(finalTranscript, interimTranscript);
        };
        
        this.recognition.onend = () => {
            if (onEnd) onEnd(finalTranscript);
        };
        
        this.recognition.start();
        return true;
    }
    
    stopTranscription() {
        if (this.recognition) {
            this.recognition.stop();
        }
    }
    
    setLanguage(lang) {
        if (this.recognition) {
            this.recognition.lang = lang;
        }
    }
}
```
- **Intégration Template**:
```javascript
function toggleVoiceRecording() {
    const contentField = document.getElementById('comment_content');
    
    if (!isRecording) {
        window.voiceRecorder.startTranscription(
            (final, interim) => {
                contentField.value = final + interim;
            },
            (final) => {
                contentField.value = final;
            }
        );
        isRecording = true;
    } else {
        window.voiceRecorder.stopTranscription();
        isRecording = false;
    }
}
```

---

## 📊 RÉSUMÉ DES MÉTHODES HTTP

| Métier | Route | HTTP | Controller Method |
|--------|-------|------|-------------------|
| Create Project | `/projects/new` | GET, POST | `new()` |
| List Projects | `/projects` | GET | `index()` |
| Show Project | `/projects/{id}` | GET | `show()` |
| Edit Project | `/projects/{id}/edit` | GET, POST | `edit()` |
| Delete Project | `/projects/{id}` | POST | `delete()` |
| Join Project | `/projects/join` | GET, POST | `join()` |
| Export PDF | `/projects/{id}/pdf` | GET | `exportPdf()` |
| Export Excel | `/projects/export` | GET | `export()` |
| Timeline | `/projects/{id}/timeline` | GET | `timeline()` |
| AI Suggestions | `/projects/{id}/ai-suggestions` | GET | `aiSuggestions()` |

**Total: 29 métiers avec leurs méthodes techniques complètes! 🚀**
