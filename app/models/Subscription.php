<?php
// FILE: /app/models/Subscription.php

/**
 * SplashInventory - Subscription Model
 * Manages tenant subscriptions and quota enforcement
 */

class Subscription extends Model {
    protected $table = 'tenant_subscriptions';

    /**
     * Get active subscription for tenant
     */
    public function getActiveSubs cription($tenantId) {
        $sql = "SELECT ts.*, sp.*
                FROM {$this->table} ts
                JOIN subscription_plans sp ON ts.plan_id = sp.id
                WHERE ts.tenant_id = :tenant_id
                AND ts.status IN ('trialing', 'active')
                ORDER BY ts.id DESC
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['tenant_id' => $tenantId]);

        return $stmt->fetch();
    }

    /**
     * Check if subscription is active
     */
    public function isActive($tenantId) {
        $subscription = $this->getActiveSubscription($tenantId);

        if (!$subscription) {
            return false;
        }

        if ($subscription['status'] === 'active' || $subscription['status'] === 'trialing') {
            return strtotime($subscription['current_period_end']) >= time();
        }

        return false;
    }

    /**
     * Check quota for a specific resource
     */
    public function checkQuota($tenantId, $type) {
        $subscription = $this->getActiveSubscription($tenantId);

        if (!$subscription) {
            return ['allowed' => false, 'message' => 'No active subscription'];
        }

        $quotaField = 'max_' . $type;

        if (!isset($subscription[$quotaField])) {
            return ['allowed' => true, 'message' => 'No limit'];
        }

        $maxAllowed = $subscription[$quotaField];

        if ($maxAllowed === null) {
            return ['allowed' => true, 'message' => 'Unlimited'];
        }

        $currentUsage = $this->getCurrentUsage($tenantId, $type);

        if ($currentUsage >= $maxAllowed) {
            return [
                'allowed' => false,
                'message' => "Quota exceeded. Maximum {$maxAllowed} {$type} allowed.",
                'current' => $currentUsage,
                'max' => $maxAllowed
            ];
        }

        return [
            'allowed' => true,
            'current' => $currentUsage,
            'max' => $maxAllowed
        ];
    }

    /**
     * Get current usage for a resource type
     */
    private function getCurrentUsage($tenantId, $type) {
        switch ($type) {
            case 'products':
                $sql = "SELECT COUNT(*) as count FROM products WHERE tenant_id = :tenant_id";
                break;
            case 'warehouses':
                $sql = "SELECT COUNT(*) as count FROM warehouses WHERE tenant_id = :tenant_id";
                break;
            case 'users':
                $sql = "SELECT COUNT(*) as count FROM users WHERE tenant_id = :tenant_id";
                break;
            case 'documents_per_month':
                $sql = "SELECT COUNT(*) as count FROM (
                    SELECT id FROM purchase_orders WHERE tenant_id = :tenant_id AND MONTH(created_at) = MONTH(NOW())
                    UNION ALL
                    SELECT id FROM sales_invoices WHERE tenant_id = :tenant_id AND MONTH(created_at) = MONTH(NOW())
                    UNION ALL
                    SELECT id FROM stock_adjustments WHERE tenant_id = :tenant_id AND MONTH(created_at) = MONTH(NOW())
                    UNION ALL
                    SELECT id FROM stock_transfers WHERE tenant_id = :tenant_id AND MONTH(created_at) = MONTH(NOW())
                ) as docs";
                break;
            default:
                return 0;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['tenant_id' => $tenantId]);
        $result = $stmt->fetch();

        return $result['count'] ?? 0;
    }

    /**
     * Create subscription
     */
    public function createSubscription($tenantId, $planId, $billingCycle = 'monthly') {
        $data = [
            'tenant_id' => $tenantId,
            'plan_id' => $planId,
            'status' => 'trialing',
            'billing_cycle' => $billingCycle,
            'trial_ends_at' => date('Y-m-d H:i:s', strtotime('+14 days')),
            'current_period_start' => date('Y-m-d H:i:s'),
            'current_period_end' => date('Y-m-d H:i:s', strtotime('+1 month'))
        ];

        return $this->insert($data);
    }

    /**
     * Cancel subscription
     */
    public function cancelSubscription($subscriptionId) {
        return $this->update($subscriptionId, [
            'status' => 'canceled',
            'canceled_at' => date('Y-m-d H:i:s')
        ]);
    }
}
