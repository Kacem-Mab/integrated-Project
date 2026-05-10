<?php

namespace App\Controller;

use App\Entity\ChatMessage;
use App\Repository\ChatMessageRepository;
use App\Service\ChatbotService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/chatbot')]
class ChatbotController extends AbstractController
{
    public function __construct(
        private ChatbotService $chatbotService,
        private EntityManagerInterface $entityManager,
        private ChatMessageRepository $chatMessageRepository,
    ) {
    }

    #[Route('/message', name: 'chatbot_message', methods: ['POST'])]
    public function sendMessage(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $message = $data['message'] ?? '';
        $sessionId = $data['sessionId'] ?? session_id();

        if (empty($message) || strlen($message) > 500) {
            return new JsonResponse(['error' => 'Invalid message'], Response::HTTP_BAD_REQUEST);
        }

        // Get response from chatbot service
        $user = $this->getUser();
        $response = $this->chatbotService->getResponse($message, $user);

        // Save to database
        $chatMessage = new ChatMessage();
        $chatMessage->setUser($user);
        $chatMessage->setSessionId($sessionId);
        $chatMessage->setMessage($message);
        $chatMessage->setResponse($response);
        $chatMessage->setContext($request->headers->get('referer'));

        $this->entityManager->persist($chatMessage);
        $this->entityManager->flush();

        return new JsonResponse([
            'response' => $response,
            'timestamp' => $chatMessage->getCreatedAt()->format('H:i'),
        ]);
    }

    #[Route('/suggestions', name: 'chatbot_suggestions', methods: ['GET'])]
    public function getSuggestions(): JsonResponse
    {
        $user = $this->getUser();
        $suggestions = $this->chatbotService->getSuggestions($user);

        return new JsonResponse(['suggestions' => $suggestions]);
    }

    #[Route('/history', name: 'chatbot_history', methods: ['GET'])]
    public function getHistory(Request $request): JsonResponse
    {
        $sessionId = $request->query->get('sessionId', session_id());
        $messages = $this->chatMessageRepository->findBySession($sessionId, 20);

        $history = array_map(function($msg) {
            return [
                'message' => $msg->getMessage(),
                'response' => $msg->getResponse(),
                'timestamp' => $msg->getCreatedAt()->format('H:i'),
            ];
        }, array_reverse($messages));

        return new JsonResponse(['history' => $history]);
    }

    #[Route('/clear', name: 'chatbot_clear', methods: ['POST'])]
    public function clearHistory(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $sessionId = $data['sessionId'] ?? session_id();

        $this->chatMessageRepository->deleteBySession($sessionId);

        return new JsonResponse(['success' => true]);
    }
}
