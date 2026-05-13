<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\AutomationRule;
use App\Models\EmailDraft;
use App\Models\Lead;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Mail\EmailDraftMail;

class RuleEngine
{
    /**
     * Evaluate and execute all matching rules for a trigger + subject model.
     */
    public function process(string $triggerEvent, Model $subject, array $extraContext = []): void
    {
        $rules = AutomationRule::active()->forTrigger($triggerEvent)->get();

        foreach ($rules as $rule) {
            try {
                if ($this->matchesConditions($rule->conditions ?? [], $subject, $extraContext)) {
                    $this->executeAction($rule, $subject, $extraContext);
                }
            } catch (\Throwable $e) {
                Log::error("RuleEngine: rule [{$rule->id}] failed — {$e->getMessage()}");
            }
        }
    }

    /**
     * Alias that accepts extra context (e.g., from_stage / to_stage for stage_change events).
     */
    public function processWithContext(string $triggerEvent, Model $subject, array $extraContext): void
    {
        $this->process($triggerEvent, $subject, $extraContext);
    }

    // -------------------------------------------------------------------------
    // Condition evaluation
    // -------------------------------------------------------------------------

    private function matchesConditions(array $conditions, Model $subject, array $extraContext): bool
    {
        foreach ($conditions as $field => $expected) {
            // Check extra context first (e.g., from_stage, to_stage), then model attribute
            $actual = array_key_exists($field, $extraContext)
                ? $extraContext[$field]
                : ($subject->{$field} ?? null);

            if (! $this->evaluate($actual, $expected)) {
                return false;
            }
        }

        return true;
    }

    private function evaluate(mixed $actual, mixed $expected): bool
    {
        if (! is_string($expected)) {
            return $actual == $expected;
        }

        // Operator-prefixed numeric comparisons: >=, <=, >, <
        if (str_starts_with($expected, '>=')) {
            return is_numeric($actual) && $actual >= (float) substr($expected, 2);
        }
        if (str_starts_with($expected, '<=')) {
            return is_numeric($actual) && $actual <= (float) substr($expected, 2);
        }
        if (str_starts_with($expected, '>')) {
            return is_numeric($actual) && $actual > (float) substr($expected, 1);
        }
        if (str_starts_with($expected, '<')) {
            return is_numeric($actual) && $actual < (float) substr($expected, 1);
        }

        return (string) $actual === $expected;
    }

    // -------------------------------------------------------------------------
    // Action execution
    // -------------------------------------------------------------------------

    private function executeAction(AutomationRule $rule, Model $subject, array $extraContext): void
    {
        match ($rule->action_type) {
            AutomationRule::ACTION_SEND_EMAIL   => $this->actionSendEmail($rule, $subject),
            AutomationRule::ACTION_CREATE_TASK  => $this->actionCreateTask($rule, $subject),
            AutomationRule::ACTION_UPDATE_FIELD => $this->actionUpdateField($rule, $subject),
            default                             => null,
        };
    }

    private function actionSendEmail(AutomationRule $rule, Model $subject): void
    {
        $config = $rule->action_config ?? [];

        // Resolve recipient: use explicit email or read from model field
        $recipient = $config['recipient_email']
            ?? ($config['recipient_field'] ? $subject->{$config['recipient_field']} ?? null : null)
            ?? ($subject->email ?? null);

        if (! $recipient) {
            return;
        }

        $draft = EmailDraft::create([
            'client_id'          => $subject instanceof Lead ? $subject->converted_to_client_id : ($subject->client_id ?? null),
            'subject'            => $this->interpolate($config['subject'] ?? 'Automated Email', $subject),
            'body'               => $this->interpolate($config['body']    ?? '', $subject),
            'status'             => EmailDraft::STATUS_DRAFT,
            'recipient_email'    => $recipient,
            'cc_emails'          => $config['cc_emails'] ?? null,
        ]);

        // Auto-send if configured
        if (! empty($config['auto_send'])) {
            Mail::to($recipient)->send(new EmailDraftMail($draft));

            $draft->update([
                'status'  => EmailDraft::STATUS_SENT,
                'sent_at' => now(),
            ]);
        }
    }

    private function actionCreateTask(AutomationRule $rule, Model $subject): void
    {
        $config = $rule->action_config ?? [];

        Activity::create([
            'lead_id'     => $subject instanceof Lead ? $subject->id : null,
            'client_id'   => $subject->client_id ?? null,
            'type'        => Activity::TYPE_TASK_COMPLETED,
            'description' => $this->interpolate($config['title'] ?? 'Automated task', $subject),
            'metadata'    => $config,
            'created_by'  => null,
        ]);
    }

    private function actionUpdateField(AutomationRule $rule, Model $subject): void
    {
        $config = $rule->action_config ?? [];
        $field  = $config['field'] ?? null;
        $value  = $config['value'] ?? null;

        if ($field !== null && $value !== null && in_array($field, $subject->getFillable(), true)) {
            $subject->update([$field => $value]);
        }
    }

    // -------------------------------------------------------------------------
    // Template interpolation
    // -------------------------------------------------------------------------

    private function interpolate(string $template, Model $subject): string
    {
        return preg_replace_callback('/\{\{(\w+)\}\}/', function (array $m) use ($subject) {
            return $subject->{$m[1]} ?? $m[0];
        }, $template);
    }
}
