<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QueueJob extends Model
{
    use HasFactory;

    protected $fillable = [
        'process_id', 'message', 'status', 'is_priority'
    ];

    const STATUS_PENDING = 1;
    const STATUS_PROCESSING = 2;
    const STATUS_DONE = 3;

    public static function getCountOfProcessingJobs()
    {
        return self::where('status', self::STATUS_PROCESSING)->count();
    }

    public static function getQueueJob()
    {
        $priorityRecord = self::where('status', self::STATUS_PENDING)
            ->where('is_priority', 1)
            ->orderBy('id', 'ASC')
            ->first();

        if ($priorityRecord) {
            return $priorityRecord;
        }

        return self::where('status', self::STATUS_PENDING)
            ->where('is_priority', 0)
            ->orderBy('id', 'ASC')
            ->first();
    }

    public static function updateStatus($id, $status)
    {
        if ($status == self::STATUS_PROCESSING)
            return self::find($id)->update(['process_id' => getmypid(), 'status' => $status]);

        return self::find($id)->update(['status' => $status]);
    }

    public static function deleteQueue($id)
    {
        return self::find($id)->delete();
    }
}
