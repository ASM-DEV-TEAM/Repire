<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\BranchModel;
use App\Models\SubscriptionOrderModel;
use App\Models\SubscriptionPaymentModel;
use App\Models\SubscriptionPlanModel;
use App\Models\TenantSubscriptionModel;
use App\Models\UserModel;
use CodeIgniter\Database\BaseConnection;
use Config\Database;
use Config\Services as CIServices;
use Config\Subscription as SubscriptionConfig;

final class SubscriptionService
{
    /** @var list<string> */
    private const USABLE_STATUSES = ['active', 'trialing'];

    public function __construct(private readonly ?BaseConnection $db = null)
    {
    }

    /**
     * Returns the latest usable subscription (active/trialing) for the tenant.
     */
    public function activeSubscription(?int $tenantId = null): ?array
    {
        $tenantId = $tenantId ?? CIServices::context()->requireTenantId();
        $row = (new TenantSubscriptionModel())
            ->forTenant($tenantId)
            ->whereIn('status', self::USABLE_STATUSES)
            ->orderBy('id', 'DESC')
            ->first();

        return is_array($row) ? $row : null;
    }

    public function latestSubscription(?int $tenantId = null): ?array
    {
        $tenantId = $tenantId ?? CIServices::context()->requireTenantId();
        $row = (new TenantSubscriptionModel())
            ->forTenant($tenantId)
            ->orderBy('id', 'DESC')
            ->first();

        return is_array($row) ? $row : null;
    }

    public function isExpired(?int $tenantId = null): bool
    {
        $subscription = $this->activeSubscription($tenantId);
        if ($subscription === null || empty($subscription['expires_at'])) {
            return false;
        }

        return strtotime((string) $subscription['expires_at']) < time();
    }

    public function isGracePeriod(?int $tenantId = null): bool
    {
        $subscription = $this->activeSubscription($tenantId);
        if ($subscription === null || empty($subscription['expires_at'])) {
            return false;
        }

        $expiredAt = strtotime((string) $subscription['expires_at']);
        $graceDays = $this->config()->graceDays;
        $graceEnd  = $expiredAt + ($graceDays * 86400);

        return $expiredAt < time() && time() <= $graceEnd;
    }

    public function isReadOnly(?int $tenantId = null): bool
    {
        return $this->isExpired($tenantId) && ! $this->isGracePeriod($tenantId);
    }

    public function daysRemaining(?int $tenantId = null): ?int
    {
        $subscription = $this->activeSubscription($tenantId);
        if ($subscription === null || empty($subscription['expires_at'])) {
            return null;
        }

        $seconds = strtotime((string) $subscription['expires_at']) - time();

        return (int) ceil($seconds / 86400);
    }

    public function isTrial(?int $tenantId = null): bool
    {
        $subscription = $this->activeSubscription($tenantId);

        return is_array($subscription) && (string) ($subscription['status'] ?? '') === 'trialing';
    }

    public function branchLimit(?int $tenantId = null): int
    {
        $subscription = $this->activeSubscription($tenantId);

        return (int) ($subscription['branch_limit'] ?? 1);
    }

    public function staffLimit(?int $tenantId = null): int
    {
        $subscription = $this->activeSubscription($tenantId);

        return (int) ($subscription['staff_limit'] ?? 5);
    }

    /**
     * @return list<string>
     */
    public function enabledFeatures(?int $tenantId = null): array
    {
        $subscription = $this->activeSubscription($tenantId);
        $features     = $subscription['enabled_modules'] ?? null;
        if (is_array($features) && $features !== []) {
            return array_values(array_map(static fn (mixed $feature): string => (string) $feature, $features));
        }

        return ['inventory', 'accounting', 'repair', 'pos'];
    }

    public function canAddBranch(?int $tenantId = null): bool
    {
        $tenantId = $tenantId ?? CIServices::context()->requireTenantId();
        $count    = (new BranchModel())->forTenant($tenantId)->countAllResults();

        return $count < $this->branchLimit($tenantId);
    }

    public function canAddStaff(?int $tenantId = null): bool
    {
        $tenantId = $tenantId ?? CIServices::context()->requireTenantId();
        $count    = (new UserModel())->where('tenant_id', $tenantId)->countAllResults();

        return $count < $this->staffLimit($tenantId);
    }

    /**
     * Checks a subscription feature toggle for the tenant plan.
     * The key may match an HMVC module slug and/or permission domain prefix.
     */
    public function featureEnabled(string $feature, ?int $tenantId = null): bool
    {
        return in_array($feature, $this->enabledFeatures($tenantId), true);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function availablePlans(bool $activeOnly = true): array
    {
        $model = new SubscriptionPlanModel();
        if ($activeOnly) {
            $model->where('is_active', 1);
        }

        /** @var list<array<string, mixed>> $plans */
        $plans = $model->orderBy('price_cents', 'ASC')->orderBy('id', 'ASC')->findAll();

        return $plans;
    }

    public function findPlanByCode(string $code): ?array
    {
        $code = strtolower(trim($code));
        if ($code === '') {
            return null;
        }

        $row = (new SubscriptionPlanModel())->where('code', $code)->first();

        return is_array($row) ? $row : null;
    }

    /**
     * Starts a trial subscription for a tenant if they never had one.
     *
     * @return array<string, mixed>
     */
    public function startTrial(int $tenantId, ?string $planCode = null): array
    {
        if ($tenantId <= 0) {
            throw new DomainException('Invalid tenant for trial.');
        }

        $db = $this->connection();
        $manageTransaction = $db->transDepth === 0;
        if ($manageTransaction) {
            $db->transException(true)->transStart();
        }

        $existing = (new TenantSubscriptionModel())->forTenant($tenantId)->orderBy('id', 'DESC')->first();
        if (is_array($existing)) {
            if ($manageTransaction) {
                $db->transComplete();
            }
            return $existing;
        }

        $planCode = $planCode !== null && trim($planCode) !== ''
            ? strtolower(trim($planCode))
            : $this->config()->defaultTrialPlanCode;
        $plan = $this->findPlanByCode($planCode);
        if ($plan === null) {
            $plan = $this->findPlanByCode('starter');
        }
        if ($plan === null) {
            $plan = [
                'code' => $planCode,
                'branch_limit' => 1,
                'staff_limit' => 5,
                'enabled_modules' => ['pos', 'inventory'],
                'billing_period_days' => $this->config()->trialDays,
            ];
        }

        $now = date('Y-m-d H:i:s');
        $days = $this->config()->trialDays;
        if ((string) ($plan['code'] ?? '') === $this->config()->defaultTrialPlanCode
            && (int) ($plan['billing_period_days'] ?? 0) > 0) {
            $days = (int) $plan['billing_period_days'];
        }

        $data = [
            'tenant_id' => $tenantId,
            'plan_code' => (string) ($plan['code'] ?? $planCode),
            'status' => 'trialing',
            'starts_at' => $now,
            'expires_at' => date('Y-m-d H:i:s', strtotime('+' . max(1, $days) . ' days')),
            'branch_limit' => (int) ($plan['branch_limit'] ?? 1),
            'staff_limit' => (int) ($plan['staff_limit'] ?? 5),
            'enabled_modules' => is_array($plan['enabled_modules'] ?? null) ? $plan['enabled_modules'] : [],
        ];

        $id = (new TenantSubscriptionModel())->forTenant($tenantId)->insert($data);
        if (! is_int($id) || $id <= 0) {
            if ($manageTransaction) {
                $db->transRollback();
            }
            throw new DomainException('Unable to start trial subscription.');
        }

        if ($manageTransaction) {
            $db->transComplete();
        }
        $row = (new TenantSubscriptionModel())->forTenant($tenantId)->find($id);

        return is_array($row) ? $row : $data;
    }

    /**
     * @return array<string, mixed>
     */
    public function createCheckoutOrder(int $tenantId, string $planCode, int $actorUserId, string $intent = 'new'): array
    {
        $plan = $this->findPlanByCode($planCode);
        if ($plan === null || ! (bool) ($plan['is_active'] ?? true)) {
            throw new DomainException('Selected plan is not available.');
        }

        $code = (string) $plan['code'];
        if ($code === $this->config()->defaultTrialPlanCode) {
            throw new DomainException('Trial plan cannot be purchased.');
        }

        $intent = strtolower(trim($intent));
        if (! in_array($intent, ['new', 'renew', 'upgrade'], true)) {
            $intent = 'new';
        }

        $current = $this->activeSubscription($tenantId);
        $periodDays = max(1, (int) ($plan['billing_period_days'] ?? 30));
        $startsAt = time();
        if ($intent === 'renew' && is_array($current) && ! empty($current['expires_at'])) {
            $currentExpires = strtotime((string) $current['expires_at']);
            if ($currentExpires !== false && $currentExpires > $startsAt) {
                $startsAt = $currentExpires;
            }
        }

        $endsAt = strtotime('+' . $periodDays . ' days', $startsAt);
        $token = bin2hex(random_bytes(32));

        $db = $this->db ?? Database::connect();
        $db->transException(true)->transStart();

        $orderId = (new SubscriptionOrderModel())->forTenant($tenantId)->insert([
            'tenant_id' => $tenantId,
            'plan_code' => $code,
            'intent' => $intent,
            'amount_cents' => (int) ($plan['price_cents'] ?? 0),
            'currency_code' => 'THB',
            'status' => 'pending_payment',
            'period_days' => $periodDays,
            'starts_at' => date('Y-m-d H:i:s', $startsAt),
            'ends_at' => date('Y-m-d H:i:s', $endsAt),
            'payment_method' => 'manual_transfer',
            'payment_token_hash' => hash('sha256', $token),
            'payment_token_expires_at' => date('Y-m-d H:i:s', strtotime('+7 days')),
            'snapshot' => [
                'plan_name' => (string) ($plan['name'] ?? $code),
                'branch_limit' => (int) ($plan['branch_limit'] ?? 1),
                'staff_limit' => (int) ($plan['staff_limit'] ?? 5),
                'enabled_modules' => is_array($plan['enabled_modules'] ?? null) ? array_values($plan['enabled_modules']) : [],
                'price_cents' => (int) ($plan['price_cents'] ?? 0),
                'billing_period_days' => $periodDays,
            ],
            'created_by' => $actorUserId > 0 ? $actorUserId : null,
        ]);

        if (! is_int($orderId) || $orderId <= 0) {
            $db->transRollback();
            throw new DomainException('Unable to create subscription order.');
        }

        $db->transComplete();

        $order = (new SubscriptionOrderModel())->forTenant($tenantId)->find($orderId);
        if (! is_array($order)) {
            throw new DomainException('Unable to load subscription order.');
        }
        $order['_payment_token'] = $token;

        return $order;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findOrderForTenant(int $tenantId, int $orderId): ?array
    {
        $row = (new SubscriptionOrderModel())->forTenant($tenantId)->find($orderId);

        return is_array($row) ? $row : null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listOrdersForTenant(int $tenantId, int $limit = 10): array
    {
        /** @var list<array<string, mixed>> $rows */
        $rows = (new SubscriptionOrderModel())
            ->forTenant($tenantId)
            ->orderBy('id', 'DESC')
            ->findAll($limit);

        return $rows;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listPendingOrders(): array
    {
        /** @var list<array<string, mixed>> $rows */
        $rows = $this->connection()->table('subscription_orders')
            ->select('subscription_orders.*, tenants.name as tenant_name, tenants.slug as tenant_slug')
            ->join('tenants', 'tenants.id = subscription_orders.tenant_id', 'left')
            ->whereIn('subscription_orders.status', ['pending_payment', 'pending_review'])
            ->orderBy('subscription_orders.id', 'DESC')
            ->get()
            ->getResultArray();

        return $rows;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findOrderByToken(string $token): ?array
    {
        $token = trim($token);
        if ($token === '' || ! preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }

        $row = $this->connection()->table('subscription_orders')
            ->where('payment_token_hash', hash('sha256', $token))
            ->get()
            ->getRowArray();

        if (! is_array($row)) {
            return null;
        }

        $expires = (string) ($row['payment_token_expires_at'] ?? '');
        if ($expires !== '' && strtotime($expires) < time()) {
            return null;
        }

        return $row;
    }

    public function submitManualPayment(int $tenantId, int $orderId, string $reference, ?string $note = null): void
    {
        $order = $this->findOrderForTenant($tenantId, $orderId);
        if ($order === null) {
            throw new DomainException('Order not found.');
        }

        $status = (string) ($order['status'] ?? '');
        if (! in_array($status, ['pending_payment', 'pending_review'], true)) {
            throw new DomainException('This order cannot accept payment submission.');
        }

        $reference = trim($reference);
        if ($reference === '' || strlen($reference) > 190) {
            throw new DomainException('Payment reference is required.');
        }

        $db = $this->db ?? Database::connect();
        $db->transException(true)->transStart();

        (new SubscriptionPaymentModel())->forTenant($tenantId)->insert([
            'tenant_id' => $tenantId,
            'order_id' => $orderId,
            'amount_cents' => (int) ($order['amount_cents'] ?? 0),
            'status' => 'submitted',
            'method' => (string) ($order['payment_method'] ?? 'manual_transfer'),
            'reference' => $reference,
            'note' => $note !== null && trim($note) !== '' ? trim($note) : null,
        ]);

        (new SubscriptionOrderModel())->forTenant($tenantId)->update($orderId, [
            'status' => 'pending_review',
            'provider_ref' => $reference,
        ]);

        $db->transComplete();
    }

    public function confirmOrder(int $orderId, int $reviewerUserId): void
    {
        $db = $this->db ?? Database::connect();
        $db->transException(true)->transStart();

        $order = $db->table('subscription_orders')->where('id', $orderId)->get()->getRowArray();
        if (! is_array($order)) {
            $db->transRollback();
            throw new DomainException('Order not found.');
        }

        $status = (string) ($order['status'] ?? '');
        if ($status === 'paid') {
            $db->transComplete();
            return;
        }
        if (! in_array($status, ['pending_payment', 'pending_review'], true)) {
            $db->transRollback();
            throw new DomainException('Order cannot be confirmed.');
        }

        $tenantId = (int) ($order['tenant_id'] ?? 0);
        $plan = $this->findPlanByCode((string) ($order['plan_code'] ?? ''));
        $snapshot = is_array($order['snapshot'] ?? null) ? $order['snapshot'] : [];

        $startsAt = (string) ($order['starts_at'] ?? date('Y-m-d H:i:s'));
        $endsAt = (string) ($order['ends_at'] ?? date('Y-m-d H:i:s', strtotime('+30 days')));

        (new TenantSubscriptionModel())->forTenant($tenantId)->insert([
            'tenant_id' => $tenantId,
            'plan_code' => (string) ($order['plan_code'] ?? 'starter'),
            'status' => 'active',
            'starts_at' => $startsAt,
            'expires_at' => $endsAt,
            'branch_limit' => (int) ($snapshot['branch_limit'] ?? $plan['branch_limit'] ?? 1),
            'staff_limit' => (int) ($snapshot['staff_limit'] ?? $plan['staff_limit'] ?? 5),
            'enabled_modules' => is_array($snapshot['enabled_modules'] ?? null)
                ? $snapshot['enabled_modules']
                : (is_array($plan['enabled_modules'] ?? null) ? $plan['enabled_modules'] : []),
        ]);

        (new SubscriptionOrderModel())->forTenant($tenantId)->update($orderId, [
            'status' => 'paid',
            'reviewed_by' => $reviewerUserId > 0 ? $reviewerUserId : null,
            'reviewed_at' => date('Y-m-d H:i:s'),
        ]);

        $payment = $db->table('subscription_payments')
            ->where('order_id', $orderId)
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        if (is_array($payment)) {
            $db->table('subscription_payments')->where('id', (int) $payment['id'])->update([
                'status' => 'confirmed',
                'confirmed_by' => $reviewerUserId > 0 ? $reviewerUserId : null,
                'confirmed_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        } else {
            (new SubscriptionPaymentModel())->forTenant($tenantId)->insert([
                'tenant_id' => $tenantId,
                'order_id' => $orderId,
                'amount_cents' => (int) ($order['amount_cents'] ?? 0),
                'status' => 'confirmed',
                'method' => (string) ($order['payment_method'] ?? 'manual_transfer'),
                'reference' => $order['provider_ref'] ?? null,
                'note' => 'Confirmed by platform admin.',
                'confirmed_by' => $reviewerUserId > 0 ? $reviewerUserId : null,
                'confirmed_at' => date('Y-m-d H:i:s'),
            ]);
        }

        $db->transComplete();
    }

    public function rejectOrder(int $orderId, int $reviewerUserId, ?string $note = null): void
    {
        $db = $this->db ?? Database::connect();
        $db->transException(true)->transStart();

        $order = $db->table('subscription_orders')->where('id', $orderId)->get()->getRowArray();
        if (! is_array($order)) {
            $db->transRollback();
            throw new DomainException('Order not found.');
        }

        $status = (string) ($order['status'] ?? '');
        if ($status === 'paid') {
            $db->transRollback();
            throw new DomainException('Paid order cannot be rejected.');
        }

        $tenantId = (int) ($order['tenant_id'] ?? 0);
        (new SubscriptionOrderModel())->forTenant($tenantId)->update($orderId, [
            'status' => 'rejected',
            'reviewed_by' => $reviewerUserId > 0 ? $reviewerUserId : null,
            'reviewed_at' => date('Y-m-d H:i:s'),
            'note' => $note !== null && trim($note) !== '' ? trim($note) : (string) ($order['note'] ?? ''),
        ]);

        $payment = $db->table('subscription_payments')->where('order_id', $orderId)->orderBy('id', 'DESC')->get()->getRowArray();
        if (is_array($payment)) {
            $db->table('subscription_payments')->where('id', (int) $payment['id'])->update([
                'status' => 'rejected',
                'confirmed_by' => $reviewerUserId > 0 ? $reviewerUserId : null,
                'confirmed_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }

        $db->transComplete();
    }

    /**
     * @return array{order: array<string, mixed>, token: string}
     */
    public function rotatePaymentToken(int $orderId): array
    {
        $db = $this->connection();
        $order = $db->table('subscription_orders')->where('id', $orderId)->get()->getRowArray();
        if (! is_array($order)) {
            throw new DomainException('Order not found.');
        }

        $status = (string) ($order['status'] ?? '');
        if (! in_array($status, ['pending_payment', 'pending_review'], true)) {
            throw new DomainException('Only pending orders can get a payment link.');
        }

        $token = bin2hex(random_bytes(32));
        $tenantId = (int) ($order['tenant_id'] ?? 0);
        (new SubscriptionOrderModel())->forTenant($tenantId)->update($orderId, [
            'payment_token_hash' => hash('sha256', $token),
            'payment_token_expires_at' => date('Y-m-d H:i:s', strtotime('+7 days')),
        ]);

        $fresh = $db->table('subscription_orders')->where('id', $orderId)->get()->getRowArray();

        return [
            'order' => is_array($fresh) ? $fresh : $order,
            'token' => $token,
        ];
    }

    public function publicPayUrl(array $order, ?string $token = null): ?string
    {
        $token = $token ?? (is_string($order['_payment_token'] ?? null) ? $order['_payment_token'] : null);
        if ($token === null || $token === '') {
            return null;
        }

        return site_url('pay/' . $token);
    }

    private function config(): SubscriptionConfig
    {
        /** @var SubscriptionConfig $config */
        $config = config('Subscription');

        return $config;
    }

    private function connection(): BaseConnection
    {
        return $this->db ?? Database::connect();
    }
}
