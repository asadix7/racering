<?php

namespace App\Console\Commands;

use App\Models\ACL\Permission;
use App\Models\ACL\Privilege;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

class SyncRoutesToTable extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sync:routes';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync all routes to privileges table';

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
     * @return int
     */

    public function handle()
    {
        $routeCollection = Route::getRoutes();

        $allowedPrefixes = ['admin', 'dashboard', 'api'];

        $routesData =[];



        foreach ($routeCollection as $route) {
            $prefix = $route->getPrefix();
            $name = $route->getName();

            $defaults = $route->defaults;
            $roleLabel = $defaults["roleLabel"] ?? null;

            if(is_null($roleLabel)){
                continue;
            }


            if(!$name && !$this->checkNameisAllowed($name, $allowedPrefixes)){
                continue;
            }

            // دریافت اطلاعات هر روت
            $method = implode('|', $route->methods());
            $uri = $route->uri();
            $action = $route->getActionName();
            $middleware = implode(',', $route->middleware());
            // بررسی namespace برای تشخیص فایل
            $sourceFile = $this->getSourceFileFromNamespace($prefix);

            $routesData[] = [
                'name' => $name,
                'method' => $method,
                'uri' => $uri,
                'prefix' => $prefix,
                'label' => $roleLabel ,
                'isMenu' => $defaults["isMenu"] ?? null,
                'isParent' => $defaults["isParent"] ?? null,
                'action' => $action,
                'middleware' => $middleware,
                'source_file' => $sourceFile,
            ];
        }

            $count = 0;
            $skipped = 0;

            DB::beginTransaction();

            foreach ( $routesData as $routeData){

                $extraData = json_encode([
                    'middleware' => $routeData["middleware"],
                    'source_file' => $routeData["source_file"],
                ]);

                $routeName = $routeData["name"];
                $uri = $routeData["uri"];

                try {
                    $defaultGuard = config('auth.defaults.guard');


                    $permission = Permission::create(['name' => $routeName,"guard_name"=>$defaultGuard]);

                    Privilege::query()->updateOrCreate(

                        ['name' => $routeData["name"]],
                        [
                            'name' => $routeName,
                            'method' => $routeData["method"],
                            'uri' => $uri,
                            'prefix' => $routeData["prefix"],
                            'label' => $routeData["label"],
                            'is_menu' => $routeData["isMenu"],
                            'parent_id' => $routeData["isParent"] == true ? 1 : 0 ,
                            "description" => $extraData,
                            "permission_id" => $permission->id,
                        ]
                    );
                    $count++;
                    DB::commit();

                }
                catch (\Exception $e) {

                    DB::rollBack();
                    // لاگ کردن خطا
                    Log::warning("Duplicate route: {$routeName} ({$uri}) - Error: {$e->getMessage()}");
                    $skipped++;
                }


            }





        $this->info("Successfully synced {$count} routes. Skipped {$skipped} duplicate routes.");
    }

    private function getSourceFileFromNamespace(string $prefix)
    {
        if (str_starts_with($prefix, 'admin')) {
            return 'routes/admin.php';
        } elseif (str_starts_with($prefix, 'dashboard')) {
            return 'routes/dashboard.php';
        } elseif (str_starts_with($prefix, 'api')) {
            return 'routes/api.php';
        } else {
            return 'routes/web.php';
        }
    }

    private function checkNameisAllowed($name, array $allowedPrefixes)
    {
        if (
            ! str_starts_with($name, 'admin') ||
     //      !  str_starts_with($name, 'dashboard') ||
           ! str_starts_with($name, 'api')

        ) {
            return false;
        }
    }


}
