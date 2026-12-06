<?php
namespace SmartKasir\Controllers;

use SmartKasir\Services\AIService;
use SmartKasir\Utils\SessionManager;

/**
 * Class AIController
 * Menangani halaman AI Insights & SmartKasir Assistant serta API rekomendasi POS.
 */
class AIController
{
    private AIService $aiService;

    public function __construct(?AIService $aiService = null)
    {
        $this->aiService = $aiService ?? new AIService();
    }

    /**
     * Menampilkan dashboard analitik AI & asisten bisnis (/ai).
     */
    public function index(): void
    {
        if (!SessionManager::isLoggedIn()) {
            SessionManager::setFlash('warning', 'Silakan masuk terlebih dahulu untuk mengakses SmartKasir AI.');
            header('Location: /login');
            exit;
        }

        $user = SessionManager::getUser();
        $insights = $this->aiService->getBusinessInsights();
        $pageTitle = 'AI Insights & Asisten - SmartKasir';

        require_once __DIR__ . '/../views/ai/index.php';
    }

    /**
     * Endpoint API rekomendasi cross-selling untuk layar kasir POS (/pos/ai-recommend).
     */
    public function recommend(): void
    {
        header('Content-Type: application/json');
        if (!SessionManager::isLoggedIn()) {
            http_response_code(401);
            echo json_encode(['success' => false, 'recommendations' => []]);
            exit;
        }

        $rawBody = file_get_contents('php://input');
        $payload = json_decode($rawBody ?: '', true);
        $codes = [];

        if (is_array($payload) && isset($payload['codes']) && is_array($payload['codes'])) {
            $codes = $payload['codes'];
        } elseif (!empty($_GET['codes'])) {
            $codes = explode(',', (string)$_GET['codes']);
        }

        $recs = $this->aiService->getCartRecommendations($codes, 3);
        echo json_encode([
            'success' => true,
            'recommendations' => $recs,
        ]);
        exit;
    }

    /**
     * Endpoint API Tanya Jawab AI Assistant (/ai/ask).
     */
    public function ask(): void
    {
        header('Content-Type: application/json');
        if (!SessionManager::isLoggedIn()) {
            http_response_code(401);
            echo json_encode(['success' => false, 'answer' => 'Sesi login berakhir.']);
            exit;
        }

        $rawBody = file_get_contents('php://input');
        $payload = json_decode($rawBody ?: '', true);
        $question = is_array($payload)
            ? (string)($payload['question'] ?? '')
            : (string)($_POST['question'] ?? $_GET['question'] ?? '');

        $reply = $this->aiService->answerBusinessQuestion($question);
        echo json_encode([
            'success' => true,
            'intent' => $reply['intent'],
            'answer' => $reply['answer'],
            'suggestions' => $reply['suggestions'],
        ]);
        exit;
    }
}
