<?php

namespace App\Console\Commands;

use App\Helpers\TDB;
use App\Models\MpErpConnectionFlow;
use App\Models\QueueJob;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Imara\MpErpCore\Handlers\IMPHandler;
use Imara\MpErpCore\Models\FileImport;
use Imara\MpErpCore\Models\SellerErp;
use Imara\MpErpCore\Models\SellerMarketplace;

class listen_queue extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'listen_queue';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        $this->executeJobs();
    }

    private function executeJobs()
    {
        while (true) {
            try {
                $countProcessingJobs = QueueJob::getCountOfProcessingJobs();
                if ($countProcessingJobs >= 10) { // max 10 jobs at a time
                    Log::info("Limit Exceeded");
                    break;
                }

                $reciveingMessagesRequest = QueueJob::getQueueJob();

                if (!isset($reciveingMessagesRequest->message)) {
                    Log::info("Empty Queue");
                    break;
                } else {
                    if (!empty($reciveingMessagesRequest->message)) {
                        $receiptHandle = $reciveingMessagesRequest->id;

                        // update the message status from the queue
                        QueueJob::updateStatus($receiptHandle, QueueJob::STATUS_PROCESSING);

                        $message_j = $reciveingMessagesRequest->message;
                        $message = json_decode($message_j);

                        // execute the job
                        $this->executeJob($message);

                        // set to the default connection
                        TDB::setDefaultConnection();

                        // delete the message status from the queue
                        QueueJob::deleteQueue($receiptHandle, QueueJob::STATUS_DONE);
                    }
                }
            } catch (\Exception $ex) {
                Log::info($ex->getMessage());
                break;
            }
        }
    }

    private function executeJob($message)
    {
        $erp = $message->erp;
        $mp = $message->mp;
        $task = $message->task;
        $product_id = $message->product_id;
        $db_name = $message->db_name;

        Log::info("Queue - " . json_encode($message));

        TDB::setConnection($db_name);

        // check if the tenant has disable their automation
        // if disabled, terminate the process
        $automation = DB::table('seller_products')->where('product_id', $product_id)->first();
        if (!empty($automation) && $automation->t_status == 0)
            return;

        if ($erp == 'EnterpriseHub' && $mp == 'N/A') {  // execute ERP Only Jobs

            $erpInfo = DB::table('mp_erp_refs')->where('platform', 'EnterpriseHub')->first();

            return $this->executeERPOnlyJobs($erpInfo, $task);
        } elseif ($erp == 'EnterpriseHub' && $mp == 'All') { // execute ERP and All MP Jobs

            $erpInfo = DB::table('mp_erp_refs')->where('platform', 'EnterpriseHub')->first();
            $mpInfos = DB::table('mp_erp_refs')->where('type', 'mp')->get();

            return $this->executeERPAndAllMpJobs($erpInfo, $mpInfos, $task);
        } elseif ($erp == 'N/A' && $mp == 'All') { // execute MP Only Jobs

            $mpInfos = DB::table('mp_erp_refs')->where('type', 'mp')->get();

            return $this->executeMpOnlyJobs($mpInfos, $task);
        } elseif ($erp == 'N/A' && $mp == 'N/A') { // execute File Jobs

            return $this->executeFileJobs($task);
        } else
            return;
    }

    private function executeERPOnlyJobs($erpInfo, $task)
    {
        $serp = SellerErp::findById($erpInfo->id);
        // check the "connected" status
        if ($serp->active == 0)
            return;

        // check the status of the connection flow
        $mpErpConnectionFlowArr = MpErpConnectionFlow::getConnectionFlowArr($erpInfo->id);

        switch ($task) {
            case 'push_orders_to_erp':
                if (isset($mpErpConnectionFlowArr['push_orders_to_erp'])) {
                    if ($mpErpConnectionFlowArr['push_orders_to_erp'] == 1)
                        IMPHandler::pushOrders($serp);
                } else {
                    IMPHandler::pushOrders($serp);
                }
                break;

            case 'pull_shipments_from_erp':
                if (isset($mpErpConnectionFlowArr['pull_shipments_from_erp'])) {
                    if ($mpErpConnectionFlowArr['pull_shipments_from_erp'] == 1)
                        IMPHandler::pullTrackings($serp);
                } else {
                    IMPHandler::pullTrackings($serp);
                }
                break;

            // case 'pull_inventories_from_erp':
            //     if (isset($mpErpConnectionFlowArr['pull_inventories_from_erp'])) {
            //         if ($mpErpConnectionFlowArr['pull_inventories_from_erp'] == 1)
            //             IMPHandler::pullInventories($serp);
            //     } else {
            //         IMPHandler::pullInventories($serp);
            //     }
            //     break;

            default:
                # code...
                break;
        }
    }

    private function executeERPAndAllMpJobs($erpInfo, $mpInfos, $task)
    {
        $serp = SellerErp::findById($erpInfo->id);
        // check the "connected" status
        if ($serp->active == 0)
            return;

        // check the status of the connection flow
        $mpErpConnectionFlowArr = MpErpConnectionFlow::getConnectionFlowArr($erpInfo->id);

        foreach ($mpInfos as $mpInfo) {
            $smp = SellerMarketplace::findById($mpInfo->id);
            // check the "connected" status
            if ($smp->active == 0)
                continue;

            switch ($task) {
                case 'pull_products_from_erp':
                    if (isset($mpErpConnectionFlowArr['pull_products_from_erp'])) {
                        if ($mpErpConnectionFlowArr['pull_products_from_erp'] == 1)
                            IMPHandler::pullProducts($serp, $smp);;
                    } else {
                        IMPHandler::pullProducts($serp, $smp);
                    }
                    break;

                case 'push_products_to_mp':
                    if (isset($mpErpConnectionFlowArr['push_products_to_mp'])) {
                        if ($mpErpConnectionFlowArr['push_products_to_mp'] == 1)
                            IMPHandler::pushProductsFromErpToSmp($serp, $smp);
                    } else {
                        IMPHandler::pushProductsFromErpToSmp($serp, $smp);
                    }
                    break;

                case 'push_products_to_erp':
                    if (isset($mpErpConnectionFlowArr['push_products_to_erp'])) {
                        if ($mpErpConnectionFlowArr['push_products_to_erp'] == 1)
                            IMPHandler::pushProductsFromSmpToErp($smp, $serp);
                    } else {
                        IMPHandler::pushProductsFromSmpToErp($smp, $serp);
                    }
                    break;

                case 'push_inventories_to_mp':
                    if (isset($mpErpConnectionFlowArr['push_inventories_to_mp'])) {
                        if ($mpErpConnectionFlowArr['push_inventories_to_mp'] == 1)
                            IMPHandler::pushInventories($serp, $smp);
                    } else {
                        IMPHandler::pushInventories($serp, $smp);
                    }
                    break;

                default:
                    # code...
                    break;
            }
        }
    }

    private function executeMpOnlyJobs($mpInfos, $task)
    {
        foreach ($mpInfos as $mpInfo) {
            $smp = SellerMarketplace::findById($mpInfo->id);
            // check the "connected" status
            if ($smp->active == 0)
                continue;

            // check the status of the connection flow
            $mpErpConnectionFlowArr = MpErpConnectionFlow::getConnectionFlowArr($mpInfo->id);

            switch ($task) {
                case 'pull_products_from_mp':
                    if (isset($mpErpConnectionFlowArr['pull_products_from_mp'])) {
                        if ($mpErpConnectionFlowArr['pull_products_from_mp'] == 1)
                            IMPHandler::pullProductsFromSmp($smp);
                    } else {
                        IMPHandler::pullProductsFromSmp($smp);
                    }
                    break;

                case 'pull_orders_from_mp':
                    if (isset($mpErpConnectionFlowArr['pull_orders_from_mp'])) {
                        if ($mpErpConnectionFlowArr['pull_orders_from_mp'] == 1)
                            IMPHandler::pullOrders($smp);
                    } else {
                        IMPHandler::pullOrders($smp);
                    }
                    break;

                case 'push_shipments_to_mp':
                    if (isset($mpErpConnectionFlowArr['push_shipments_to_mp'])) {
                        if ($mpErpConnectionFlowArr['push_shipments_to_mp'] == 1)
                            IMPHandler::pushShipments($smp);
                    } else {
                        IMPHandler::pushShipments($smp);
                    }
                    break;

                // case 'pull_inventories_from_mp':
                //     if (isset($mpErpConnectionFlowArr['pull_inventories_from_mp'])) {
                //         if ($mpErpConnectionFlowArr['pull_inventories_from_mp'] == 1)
                //             IMPHandler::pullInventoriesFromSMP($smp);
                //     } else {
                //         IMPHandler::pullInventoriesFromSMP($smp);
                //     }
                //     break;

                default:
                    # code...
                    break;
            }
        }
    }

    private function executeFileJobs($task)
    {
        $fileImports = FileImport::all();

        foreach ($fileImports as $fileImport) {

            // check for mapping status
            if ($fileImport->status != 1)
                continue;

            // check if the file has recurring process

            switch ($task) {
                case 'pull_products_from_file':
                    if ($fileImport->file_type == FileImport::FILE_TYPE_PRODUCT)
                        IMPHandler::pullProductsFromFile($fileImport);
                    break;

                case 'push_products_from_file':
                    if ($fileImport->file_type == FileImport::FILE_TYPE_PRODUCT)
                        IMPHandler::pushProductsFromFileToSmp($fileImport);
                    break;

                case 'pull_inventories_from_file':
                    if ($fileImport->file_type == FileImport::FILE_TYPE_INVENTORY)
                        IMPHandler::pullInventoriesFromFile($fileImport);
                    break;

                case 'push_inventories_from_file':
                    if ($fileImport->file_type == FileImport::FILE_TYPE_INVENTORY)
                        IMPHandler::pushInventoriesFromFileToSmp($fileImport);
                    break;

                default:
                    # code...
                    break;
            }
        }
    }
}
