<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Message;
use App\Models\Department;
use App\Exceptions\RoutingException;
use App\Repositories\DepartmentRepository;
use App\Repositories\RoutingRuleRepository;
use App\Repositories\SettingsRepository;

class RoutingService
{
    private DepartmentRepository $departmentRepo;
    private RoutingRuleRepository $ruleRepo;
    private SettingsRepository $settingsRepo;
    private bool $useDatabase = false;
    private ?array $matchedRule = null;

    public function __construct()
    {
        try {
            $this->departmentRepo = new DepartmentRepository();
            $this->ruleRepo = new RoutingRuleRepository();
            $this->settingsRepo = new SettingsRepository();
            $this->useDatabase = true;
        } catch (\Exception $e) {
            $this->useDatabase = false;
        }
    }

    public function route(Message $message): Department
    {
        if ($this->useDatabase) {
            return $this->routeFromDatabase($message);
        }
        return $this->routeFromConfig($message);
    }

    private function routeFromDatabase(Message $message): Department
    {
        $this->matchedRule = $this->ruleRepo->findMatchingRule($message->getContent());

        if ($this->matchedRule) {
            $dept = $this->departmentRepo->getById((int) $this->matchedRule['department_id']);
            if ($dept) {
                return $this->departmentRepo->toModel($dept);
            }
        }

        $default = $this->departmentRepo->getDefault();
        if ($default) {
            return $this->departmentRepo->toModel($default);
        }

        throw new RoutingException('No default department configured');
    }

    private function routeFromConfig(Message $message): Department
    {
        $config = require __DIR__ . '/../../config/departments.php';
        $departments = $config['departments'];
        $rules = $config['routing_rules'];

        $content = $this->normalizeText($message->getContent());

        foreach ($rules as $rule) {
            foreach ($rule['keywords'] as $keyword) {
                $normalizedKeyword = $this->normalizeText($keyword);
                if (str_contains($content, $normalizedKeyword)) {
                    $dept = $departments[$rule['department']];
                    return new Department(
                        id: $rule['department'],
                        name: $dept['name'],
                        email: $dept['email']
                    );
                }
            }
        }

        $dept = $departments['general'];
        return new Department(id: 'general', name: $dept['name'], email: $dept['email']);
    }

    public function getMatchedRule(): ?array
    {
        return $this->matchedRule;
    }

    public function getMatchedKeyword(): ?string
    {
        return $this->matchedRule['keyword'] ?? null;
    }

    public function getAutoReplyTemplate(Department $department): string
    {
        if (!$this->useDatabase) {
            return $this->getDefaultTemplate($department);
        }

        // 1. Keyword-specific template (highest priority - only if keyword matched)
        if ($this->matchedRule && !empty($this->matchedRule['auto_reply_template'])) {
            return $this->matchedRule['auto_reply_template'];
        }

        // 2. No-match message (if NO keyword matched) - takes priority over department template
        if (!$this->matchedRule) {
            $noMatchMessage = $this->settingsRepo->get('no_match_message');
            if (!empty($noMatchMessage)) {
                return $noMatchMessage;
            }
            // Default no-match message if not configured
            return "Merhaba {sender_name}!\n\nMesajınız alındı. En kısa sürede size dönüş yapılacaktır.\n\nTeşekkürler.";
        }

        // 3. Department template (only if keyword matched but no keyword-specific template)
        if ($this->matchedRule) {
            $dept = $this->departmentRepo->getById((int) $department->getId());
            if ($dept && !empty($dept['auto_reply_template'])) {
                return $dept['auto_reply_template'];
            }
        }

        // 4. Global auto-reply (fallback)
        return $this->settingsRepo->getGlobalAutoReply();
    }

    public function isAutoReplyEnabled(Department $department): bool
    {
        if (!$this->useDatabase) {
            return true;
        }

        if (!$this->settingsRepo->isAutoReplyEnabled()) {
            return false;
        }

        $dept = $this->departmentRepo->getById((int) $department->getId());
        return $dept ? (bool) $dept['auto_reply_enabled'] : true;
    }

    public function formatAutoReply(string $template, Message $message, Department $department): string
    {
        $replacements = [
            '{sender_name}' => $message->getFromName(),
            '{department_name}' => $department->getName(),
            '{message_preview}' => mb_substr($message->getContent(), 0, 50, 'UTF-8'),
        ];
        return strtr($template, $replacements);
    }

    private function getDefaultTemplate(Department $department): string
    {
        return "Merhaba {sender_name},\n\n"
            . "Mesajiniz *{department_name}*'ne iletilmistir.\n"
            . "En kisa surede size donecegiz.\n\n"
            . "Tesekkurler.";
    }

    private function normalizeText(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');
        $search = ['ı', 'ğ', 'ü', 'ş', 'ö', 'ç', 'İ', 'Ğ', 'Ü', 'Ş', 'Ö', 'Ç'];
        $replace = ['i', 'g', 'u', 's', 'o', 'c', 'i', 'g', 'u', 's', 'o', 'c'];
        return str_replace($search, $replace, $text);
    }

    public function getAllDepartments(): array
    {
        if ($this->useDatabase) {
            $depts = $this->departmentRepo->getAll(true);
            return array_map(fn($d) => $this->departmentRepo->toModel($d), $depts);
        }

        $config = require __DIR__ . '/../../config/departments.php';
        $result = [];
        foreach ($config['departments'] as $id => $dept) {
            $result[] = new Department(id: $id, name: $dept['name'], email: $dept['email']);
        }
        return $result;
    }

    /**
     * Create Department model from array data
     */
    public function createDepartmentModel(array $data): Department
    {
        if ($this->useDatabase) {
            return $this->departmentRepo->toModel($data);
        }

        return new Department(
            id: $data['id'] ?? $data['slug'] ?? 'unknown',
            name: $data['name'] ?? 'Unknown',
            email: $data['email'] ?? ''
        );
    }
}
