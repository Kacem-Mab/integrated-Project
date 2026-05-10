<?php
// Test du système de matching IA

require __DIR__.'/vendor/autoload.php';

use Symfony\Component\HttpClient\HttpClient;

$apiKey = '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';
$model = 'sentence-transformers/all-MiniLM-L6-v2';

echo "🧪 Test du Système de Matching IA\n";
echo "==================================\n\n";

// Test 1: Vérifier la connexion API
echo "Test 1: Connexion à l'API Hugging Face...\n";
$client = HttpClient::create();

try {
    $response = $client->request('POST', 
        "https://api-inference.huggingface.co/models/$model",
        [
            'headers' => [
                'Authorization' => 'Bearer ' . $apiKey,
                'Content-Type' => 'application/json',
            ],
            'json' => [
                'inputs' => [
                    'source_sentence' => 'Développeur PHP Symfony avec 2 ans d\'expérience',
                    'sentences' => ['Stage développement web PHP Symfony MySQL']
                ]
            ],
            'timeout' => 30,
        ]
    );
    
    $data = $response->toArray();
    $score = isset($data[0]) ? round($data[0] * 100, 2) : 0;
    
    echo "✅ API fonctionne!\n";
    echo "   Score de similarité: {$score}%\n\n";
    
} catch (\Exception $e) {
    echo "❌ Erreur API: " . $e->getMessage() . "\n";
    echo "   Note: Le modèle peut prendre 20-30 secondes à se charger la première fois.\n\n";
}

// Test 2: Exemples de matching
echo "Test 2: Exemples de Matching\n";
echo "-----------------------------\n\n";

$examples = [
    [
        'cv' => 'Étudiant en informatique, compétences: PHP, Symfony, JavaScript, MySQL, Git',
        'offer' => 'Stage développement web - PHP, Symfony, MySQL requis',
        'expected' => 'Excellent Match'
    ],
    [
        'cv' => 'Étudiant en design, compétences: Photoshop, Illustrator, UI/UX',
        'offer' => 'Stage développement web - PHP, Symfony, MySQL requis',
        'expected' => 'Low Match'
    ],
    [
        'cv' => 'Étudiant en informatique, compétences: Java, Spring Boot, PostgreSQL',
        'offer' => 'Stage développement web - PHP, Symfony, MySQL requis',
        'expected' => 'Fair Match'
    ],
];

foreach ($examples as $i => $example) {
    echo "Exemple " . ($i + 1) . ":\n";
    echo "  CV: {$example['cv']}\n";
    echo "  Offre: {$example['offer']}\n";
    
    try {
        $response = $client->request('POST', 
            "https://api-inference.huggingface.co/models/$model",
            [
                'headers' => [
                    'Authorization' => 'Bearer ' . $apiKey,
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'inputs' => [
                        'source_sentence' => $example['cv'],
                        'sentences' => [$example['offer']]
                    ]
                ],
                'timeout' => 30,
            ]
        );
        
        $data = $response->toArray();
        $score = isset($data[0]) ? round($data[0] * 100, 2) : 0;
        
        $level = $score >= 80 ? '🟢 Excellent' : 
                ($score >= 60 ? '🟡 Good' : 
                ($score >= 40 ? '🟠 Fair' : '🔴 Low'));
        
        echo "  ✅ Score: {$score}% - {$level}\n";
        echo "  Attendu: {$example['expected']}\n\n";
        
        sleep(1); // Pause pour ne pas surcharger l'API
        
    } catch (\Exception $e) {
        echo "  ❌ Erreur: " . $e->getMessage() . "\n\n";
    }
}

echo "\n✅ Tests terminés!\n";
echo "\nProchaine étape: Intégrer dans CandidatureController\n";
