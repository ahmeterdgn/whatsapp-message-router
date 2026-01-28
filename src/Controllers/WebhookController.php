<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\WhatsAppService;
use App\Services\RoutingService;
use App\Services\MailService;
use App\Helpers\Logger;
use App\Exceptions\ValidationException;
use App\Repositories\MessageLogRepository;
use App\Repositories\ConversationRepository;
use App\Repositories\DepartmentRepository;

class WebhookController
{
    private WhatsAppService $whatsAppService;
    private RoutingService $routingService;
    private MailService $mailService;
    private Logger $logger;
    private ?MessageLogRepository $messageLogRepo = null;
    private ?ConversationRepository $conversationRepo = null;
    private ?DepartmentRepository $departmentRepo = null;

    public function __construct()
    {
        $this->whatsAppService = new WhatsAppService();
        $this->routingService = new RoutingService();
        $this->mailService = new MailService();
        $this->logger = new Logger();

        try {
            $this->messageLogRepo = new MessageLogRepository();
            $this->conversationRepo = new ConversationRepository();
            $this->departmentRepo = new DepartmentRepository();
        } catch (\Exception $e) {
            $this->logger->warning('Database not available', ['error' => $e->getMessage()]);
        }
    }

    public function index(): void
    {
        $this->respond([
            'status' => 'ok',
            'service' => 'WhatsApp Email Router',
            'version' => '2.0.0'
        ]);
    }

    public function verify(): void
    {
        $mode = $_GET['hub_mode'] ?? '';
        $token = $_GET['hub_verify_token'] ?? '';
        $challenge = $_GET['hub_challenge'] ?? '';

        $verifyToken = $_ENV['WHATSAPP_VERIFY_TOKEN'] ?? '';

        if ($mode === 'subscribe' && $token === $verifyToken) {
            $this->logger->info('Webhook verified successfully');
            echo $challenge;
            return;
        }

        if (!empty($token) && $token === $verifyToken) {
            $this->logger->info('Webhook verified (simple token)');
            $this->respond(['status' => 'verified']);
            return;
        }

        $this->logger->warning('Webhook verification failed', [
            'mode' => $mode,
            'token_match' => $token === $verifyToken
        ]);

        http_response_code(403);
        $this->respond(['error' => 'Verification failed']);
    }

    public function receive(): void
    {
        try {
            $payload = file_get_contents('php://input');
            $this->logger->info('Webhook received', ['payload_length' => strlen($payload)]);
            $this->logger->debug('Webhook payload', ['payload' => $payload]);

            // Verify signature
            $secret = $_ENV['WHATSAPP_APP_SECRET'] ?? '';
            if (!empty($secret)) {
                $signature = $_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? '';
                if (!$this->whatsAppService->verifySignature($payload, $signature)) {
                    $this->logger->warning('Webhook signature verification failed');
                    http_response_code(401);
                    $this->respond(['error' => 'Invalid signature']);
                    return;
                }
            }

            $message = $this->whatsAppService->parseWebhook($payload);

            if ($message === null) {
                $this->logger->info('Non-message webhook received, acknowledging');
                $this->respond(['status' => 'acknowledged']);
                return;
            }

            $this->logger->info('Message parsed', [
                'from' => $message->getFrom(),
                'type' => $message->getType(),
                'content_preview' => mb_substr($message->getContent(), 0, 50)
            ]);

            // Interactive flow with conversation state
            if ($this->conversationRepo && $this->departmentRepo) {
                $this->handleInteractiveFlow($message);
            } else {
                // Fallback to original flow if database not available
                $this->handleClassicFlow($message);
            }

        } catch (ValidationException $e) {
            $this->logger->warning('Validation failed', ['error' => $e->getMessage()]);
            http_response_code(400);
            $this->respond(['error' => $e->getMessage()]);

        } catch (\Throwable $e) {
            $this->logger->error('Webhook processing failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            http_response_code(500);
            $this->respond(['error' => 'Processing failed']);
        }
    }

    /**
     * Handle interactive button flow
     */
    private function handleInteractiveFlow(\App\Models\Message $message): void
    {
        $phoneNumber = $message->getFrom();
        $conversation = $this->conversationRepo->getOrCreate($phoneNumber);

        $this->logger->info('Conversation state', [
            'phone' => $phoneNumber,
            'state' => $conversation['state']
        ]);

        // Check if this is a button response
        $isButtonResponse = $this->whatsAppService->isButtonResponse($message->getType());
        $buttonId = $message->getContent(); // For interactive messages, content is the button ID

        switch ($conversation['state']) {
            case 'new':
                // Send welcome message with department buttons
                $this->sendWelcomeMessage($message);
                $this->conversationRepo->updateState($phoneNumber, 'awaiting_selection');
                $this->respond(['status' => 'welcome_sent']);
                break;

            case 'awaiting_selection':
                if ($isButtonResponse && str_starts_with($buttonId, 'dept_')) {
                    // User selected a department via button
                    $this->handleDepartmentSelection($message, $buttonId);
                } else {
                    // User sent a regular message instead of selecting
                    // Try to route based on keywords, or prompt again
                    $this->handleUnexpectedMessage($message, $conversation);
                }
                break;

            case 'active':
                // Active conversation - route to the assigned department
                $this->handleActiveConversation($message, $conversation);
                break;

            default:
                // Unknown state, reset and start over
                $this->conversationRepo->resetState($phoneNumber);
                $this->sendWelcomeMessage($message);
                $this->conversationRepo->updateState($phoneNumber, 'awaiting_selection');
                $this->respond(['status' => 'reset']);
        }
    }

    /**
     * Send welcome message with department selection buttons
     */
    private function sendWelcomeMessage(\App\Models\Message $message): void
    {
        $departments = $this->departmentRepo->getAll();
        $activeDepts = array_filter($departments, fn($d) => $d['is_active']);

        // Max 3 buttons for WhatsApp interactive messages
        $buttons = [];
        foreach (array_slice($activeDepts, 0, 3) as $dept) {
            $buttons[] = [
                'id' => 'dept_' . $dept['slug'],
                'title' => $dept['name']
            ];
        }

        // Get welcome message settings from database
        $settingsRepo = new \App\Repositories\SettingsRepository();

        $welcomeMessage = $settingsRepo->get('welcome_message',
            "Merhaba {sender_name}!\n\nSize nasıl yardımcı olabiliriz? Lütfen aşağıdaki seçeneklerden birini seçin.");
        $welcomeHeader = $settingsRepo->get('welcome_header', 'Hoş Geldiniz! 👋');
        $welcomeFooter = $settingsRepo->get('welcome_footer', 'Departman seçin');

        // Replace placeholders
        $bodyText = str_replace('{sender_name}', $message->getFromName(), $welcomeMessage);

        $result = $this->whatsAppService->sendButtonMessage(
            $message->getFrom(),
            $bodyText,
            $buttons,
            $welcomeHeader,
            $welcomeFooter
        );

        $this->logger->info('Welcome message sent', ['result' => $result]);

        // Log the incoming message
        $this->logMessage([
            'phone_number' => $message->getFrom(),
            'sender_name' => $message->getFromName(),
            'message_type' => $message->getType(),
            'content' => $message->getContent(),
            'department_id' => null,
            'matched_keyword' => null,
            'auto_reply_sent' => $result['success'],
            'email_sent' => false,
            'media_id' => $message->getMediaId(),
            'media_url' => $message->getMediaUrl(),
            'direction' => 'incoming',
        ]);

        // Log the outgoing welcome message
        if ($result['success']) {
            $this->logOutgoingMessage([
                'phone_number' => $message->getFrom(),
                'content' => $welcomeHeader . "\n\n" . $bodyText . "\n\n" . $welcomeFooter,
                'department_id' => null,
            ]);
        }
    }

    /**
     * Handle department selection from button
     */
    private function handleDepartmentSelection(\App\Models\Message $message, string $buttonId): void
    {
        $slug = str_replace('dept_', '', $buttonId);
        $department = $this->departmentRepo->getBySlug($slug);

        if (!$department) {
            $this->logger->warning('Unknown department selected', ['button_id' => $buttonId]);
            $this->sendWelcomeMessage($message);
            return;
        }

        $phoneNumber = $message->getFrom();

        // Update conversation state
        $this->conversationRepo->updateState($phoneNumber, 'active', (int) $department['id']);

        // Send confirmation with department-specific template
        $deptModel = $this->routingService->createDepartmentModel($department);
        $template = $this->routingService->getAutoReplyTemplate($deptModel);
        $autoReply = $this->routingService->formatAutoReply($template, $message, $deptModel);

        $sendResult = $this->whatsAppService->sendMessage($phoneNumber, $autoReply);

        $this->logger->info('Department selected', [
            'department' => $department['name'],
            'phone' => $phoneNumber
        ]);

        // Log selection
        $this->logMessage([
            'phone_number' => $phoneNumber,
            'sender_name' => $message->getFromName(),
            'message_type' => 'button_selection',
            'content' => 'Departman seçildi: ' . $department['name'],
            'department_id' => (int) $department['id'],
            'matched_keyword' => null,
            'auto_reply_sent' => $sendResult['success'],
            'email_sent' => false,
        ]);

        $this->respond([
            'status' => 'department_selected',
            'department' => $department['name']
        ]);
    }

    /**
     * Handle unexpected message when awaiting button selection
     */
    private function handleUnexpectedMessage(\App\Models\Message $message, array $conversation): void
    {
        // Try to route based on message content (keywords)
        $department = $this->routingService->route($message);
        $matchedKeyword = $this->routingService->getMatchedKeyword();

        if ($matchedKeyword) {
            // Found a keyword match, use that department
            $this->logger->info('Keyword match during selection', [
                'keyword' => $matchedKeyword,
                'department' => $department->getName()
            ]);

            $this->conversationRepo->updateState(
                $message->getFrom(),
                'active',
                (int) $department->getId()
            );

            // Process as normal message
            $this->processMessage($message, $department, $matchedKeyword);
        } else {
            // No keyword match, send a gentle reminder with buttons
            $departments = $this->departmentRepo->getAll();
            $activeDepts = array_filter($departments, fn($d) => $d['is_active']);

            $buttons = [];
            foreach (array_slice($activeDepts, 0, 3) as $dept) {
                $buttons[] = [
                    'id' => 'dept_' . $dept['slug'],
                    'title' => $dept['name']
                ];
            }

            $bodyText = "Mesajınızı aldık! 📝\n\n" .
                "Daha hızlı yardımcı olabilmemiz için lütfen aşağıdaki butonlardan uygun departmanı seçin:";

            $result = $this->whatsAppService->sendButtonMessage(
                $message->getFrom(),
                $bodyText,
                $buttons,
                null,
                "Seçim yaparak devam edin"
            );

            // Log the message anyway
            $this->logMessage([
                'phone_number' => $message->getFrom(),
                'sender_name' => $message->getFromName(),
                'message_type' => $message->getType(),
                'content' => $message->getContent(),
                'department_id' => null,
                'matched_keyword' => null,
                'auto_reply_sent' => $result['success'],
                'email_sent' => false,
                'media_id' => $message->getMediaId(),
                'media_url' => $message->getMediaUrl(),
            ]);

            $this->respond(['status' => 'awaiting_selection']);
        }
    }

    /**
     * Handle message in active conversation
     */
    private function handleActiveConversation(\App\Models\Message $message, array $conversation): void
    {
        // Check if user wants to change department
        if ($this->isResetRequest($message->getContent())) {
            $this->conversationRepo->resetState($message->getFrom());
            $this->sendWelcomeMessage($message);
            $this->conversationRepo->updateState($message->getFrom(), 'awaiting_selection');
            $this->respond(['status' => 'conversation_reset']);
            return;
        }

        // Check for keyword match - if keyword matches a DIFFERENT department, switch to it
        $routedDepartment = $this->routingService->route($message);
        $matchedKeyword = $this->routingService->getMatchedKeyword();
        $matchedRule = $this->routingService->getMatchedRule();

        // Determine which department to use
        $deptId = $conversation['current_department_id'];
        $department = null;

        if ($matchedKeyword && $matchedRule) {
            // Keyword matched - use the keyword's department
            $keywordDeptId = (int) $matchedRule['department_id'];
            if ($keywordDeptId !== $deptId) {
                // Switch to the keyword's department
                $this->logger->info('Switching department based on keyword', [
                    'from_dept' => $deptId,
                    'to_dept' => $keywordDeptId,
                    'keyword' => $matchedKeyword
                ]);
                $deptId = $keywordDeptId;
                $this->conversationRepo->updateState($message->getFrom(), 'active', $deptId);
            }
            $deptData = $this->departmentRepo->getById($deptId);
            $department = $deptData ? $this->routingService->createDepartmentModel($deptData) : null;
        }

        if (!$department) {
            // No keyword match or department not found - use current conversation department
            $deptData = $this->departmentRepo->getById($conversation['current_department_id']);
            if (!$deptData) {
                // Department not found, reset conversation
                $this->conversationRepo->resetState($message->getFrom());
                $this->sendWelcomeMessage($message);
                $this->conversationRepo->updateState($message->getFrom(), 'awaiting_selection');
                return;
            }
            $department = $this->routingService->createDepartmentModel($deptData);
        }

        $this->processMessage($message, $department, $matchedKeyword);

        // Update last message time
        $this->conversationRepo->touch($message->getFrom());
    }

    /**
     * Check if message is a request to change department
     */
    private function isResetRequest(string $content): bool
    {
        $resetKeywords = ['değiştir', 'degistir', 'başka', 'baska', 'menu', 'menü', 'sıfırla', 'reset', 'yeni'];
        $content = mb_strtolower($content);

        foreach ($resetKeywords as $keyword) {
            if (str_contains($content, $keyword)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Process message and send to department
     */
    private function processMessage(\App\Models\Message $message, \App\Models\Department $department, ?string $matchedKeyword): void
    {
        // Send email to department
        $emailSent = false;
        try {
            $this->mailService->sendToDepartment($department, $message);
            $emailSent = true;
        } catch (\Exception $e) {
            $this->logger->error('Email sending failed', ['error' => $e->getMessage()]);
        }

        // Send auto-reply if enabled for this department
        $autoReplySent = false;
        $autoReply = '';
        if ($this->routingService->isAutoReplyEnabled($department)) {
            $template = $this->routingService->getAutoReplyTemplate($department);
            $autoReply = $this->routingService->formatAutoReply($template, $message, $department);

            $sendResult = $this->whatsAppService->sendMessage($message->getFrom(), $autoReply);
            $autoReplySent = $sendResult['success'];

            if (!$autoReplySent) {
                $this->logger->error('Auto-reply failed', ['result' => $sendResult]);
            }
        }

        // Log incoming message
        $this->logMessage([
            'phone_number' => $message->getFrom(),
            'sender_name' => $message->getFromName(),
            'message_type' => $message->getType(),
            'content' => $message->getContent(),
            'department_id' => (int) $department->getId(),
            'matched_keyword' => $matchedKeyword,
            'auto_reply_sent' => $autoReplySent,
            'email_sent' => $emailSent,
            'media_id' => $message->getMediaId(),
            'media_url' => $message->getMediaUrl(),
            'direction' => 'incoming',
        ]);

        // Log outgoing auto-reply if sent
        if ($autoReplySent && !empty($autoReply)) {
            $this->logOutgoingMessage([
                'phone_number' => $message->getFrom(),
                'content' => $autoReply,
                'department_id' => (int) $department->getId(),
            ]);
        }

        $this->logger->info('Message processed', [
            'from' => $message->getFrom(),
            'department' => $department->getName(),
            'email_sent' => $emailSent
        ]);

        $this->respond([
            'status' => 'success',
            'routed_to' => $department->getName()
        ]);
    }

    /**
     * Classic flow without interactive buttons (fallback)
     */
    private function handleClassicFlow(\App\Models\Message $message): void
    {
        $department = $this->routingService->route($message);
        $matchedKeyword = $this->routingService->getMatchedKeyword();

        $this->logger->info('Message routed (classic)', [
            'department' => $department->getName(),
            'matched_keyword' => $matchedKeyword
        ]);

        $emailSent = false;
        try {
            $this->mailService->sendToDepartment($department, $message);
            $emailSent = true;
        } catch (\Exception $e) {
            $this->logger->error('Email sending failed', ['error' => $e->getMessage()]);
        }

        $autoReplySent = false;
        if ($this->routingService->isAutoReplyEnabled($department)) {
            $template = $this->routingService->getAutoReplyTemplate($department);
            $autoReply = $this->routingService->formatAutoReply($template, $message, $department);

            $sendResult = $this->whatsAppService->sendMessage($message->getFrom(), $autoReply);
            $autoReplySent = $sendResult['success'];
        }

        $this->logMessage([
            'phone_number' => $message->getFrom(),
            'sender_name' => $message->getFromName(),
            'message_type' => $message->getType(),
            'content' => $message->getContent(),
            'department_id' => (int) $department->getId(),
            'matched_keyword' => $matchedKeyword,
            'auto_reply_sent' => $autoReplySent,
            'email_sent' => $emailSent,
            'media_id' => $message->getMediaId(),
            'media_url' => $message->getMediaUrl(),
        ]);

        $this->respond([
            'status' => 'success',
            'routed_to' => $department->getName()
        ]);
    }

    private function logMessage(array $data): void
    {
        if ($this->messageLogRepo === null) {
            return;
        }

        try {
            $this->messageLogRepo->log($data);
        } catch (\Exception $e) {
            $this->logger->warning('Failed to log message to database', [
                'error' => $e->getMessage()
            ]);
        }
    }

    private function logOutgoingMessage(array $data): void
    {
        if ($this->messageLogRepo === null) {
            return;
        }

        try {
            $this->messageLogRepo->logOutgoing($data);
        } catch (\Exception $e) {
            $this->logger->warning('Failed to log outgoing message', [
                'error' => $e->getMessage()
            ]);
        }
    }

    private function respond(array $data): void
    {
        header('Content-Type: application/json');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }
}
