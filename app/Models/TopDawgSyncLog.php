<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TopDawgSyncLog extends Model
{
    use HasFactory;

    protected $table = 'topdawg_sync_logs';

    protected $fillable = [
        'sync_type',
        'direction',
        'status',
        'reference_id',
        'tdid',
        'request_payload',
        'response_payload',
        'error_message',
        'http_status',
    ];

    protected $casts = [
        'request_payload' => 'array',
        'response_payload' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Sync types
     */
    const SYNC_TYPE_PRODUCT = 'product';
    const SYNC_TYPE_INVENTORY = 'inventory';
    const SYNC_TYPE_ORDER = 'order';
    const SYNC_TYPE_FULFILLMENT = 'fulfillment';

    /**
     * Directions
     */
    const DIRECTION_INBOUND = 'inbound';   // TopDawg to BC
    const DIRECTION_OUTBOUND = 'outbound'; // BC to TopDawg

    /**
     * Statuses
     */
    const STATUS_SUCCESS = 'success';
    const STATUS_FAILED = 'failed';
    const STATUS_PENDING = 'pending';

    /**
     * Log a successful sync operation
     */
    public static function logSuccess(
        string $syncType,
        string $direction,
        ?string $referenceId = null,
        ?string $tdid = null,
        ?array $requestPayload = null,
        ?array $responsePayload = null,
        ?string $httpStatus = null
    ): self {
        return self::create([
            'sync_type' => $syncType,
            'direction' => $direction,
            'status' => self::STATUS_SUCCESS,
            'reference_id' => $referenceId,
            'tdid' => $tdid,
            'request_payload' => $requestPayload,
            'response_payload' => $responsePayload,
            'http_status' => $httpStatus,
        ]);
    }

    /**
     * Log a failed sync operation
     */
    public static function logFailure(
        string $syncType,
        string $direction,
        string $errorMessage,
        ?string $referenceId = null,
        ?string $tdid = null,
        ?array $requestPayload = null,
        ?array $responsePayload = null,
        ?string $httpStatus = null
    ): self {
        return self::create([
            'sync_type' => $syncType,
            'direction' => $direction,
            'status' => self::STATUS_FAILED,
            'reference_id' => $referenceId,
            'tdid' => $tdid,
            'request_payload' => $requestPayload,
            'response_payload' => $responsePayload,
            'error_message' => $errorMessage,
            'http_status' => $httpStatus,
        ]);
    }

    /**
     * Get recent failed syncs
     */
    public static function getRecentFailures(int $limit = 50)
    {
        return self::where('status', self::STATUS_FAILED)
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get sync statistics
     */
    public static function getStats(string $syncType = null, string $startDate = null, string $endDate = null)
    {
        $query = self::query();

        if ($syncType) {
            $query->where('sync_type', $syncType);
        }

        if ($startDate) {
            $query->where('created_at', '>=', $startDate);
        }

        if ($endDate) {
            $query->where('created_at', '<=', $endDate);
        }

        return [
            'total' => $query->count(),
            'success' => (clone $query)->where('status', self::STATUS_SUCCESS)->count(),
            'failed' => (clone $query)->where('status', self::STATUS_FAILED)->count(),
            'pending' => (clone $query)->where('status', self::STATUS_PENDING)->count(),
        ];
    }
}
