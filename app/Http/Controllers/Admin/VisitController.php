<?php

namespace App\Http\Controllers\Admin;

use App\CollectionHelper;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Spatie\Analytics\Period;

class VisitController extends Controller
{
    public function index(Request $request)
    {
        $type          = $request->get('type',"monthly");

        $data          = \Analytics::fetchVisitorsAndPageViews(Period::days(self::Types()[$type]));


        dd($data);

        $visitorsAmar  = $this->getVisitorsAmar($data, $type);
        $pageViewsAmar = $this->getPageViewsAmar($data, $type);
        $data          = $this->visits($request, $data);

        $visitorsAmarKey   = collect(array_keys($visitorsAmar->toArray()));
        $visitorsAmarValue = $visitorsAmar->pluck('visitors');


        $pageViewsAmarKey   = collect(array_keys($pageViewsAmar->toArray()));
        $pageViewsAmarValue = $pageViewsAmar->pluck('pageViews');

        //dd($visitorsAmarKey,$visitorsAmarValue);
        // dd(json_encode($visitorsAmarKey));
        if ($type == 'daily' || $type == 'monthly' || $type == 'weekly' || $type == 'yearly') {
            $typeName = self::TypeName()[$type];
            return view("admin.visits.index", compact('data', 'visitorsAmarKey', 'visitorsAmarValue', 'pageViewsAmarKey', 'pageViewsAmarValue', 'typeName'));
        }
        abort(404);
    }

    private function visits(Request $request, $data)
    {
        $array = collect($data)->groupBy('pageTitle')->map(function ($dt) use ($data) {
            return [
                'pageTitle'      => $dt[0]['pageTitle'],
                'visitors'       => $dt->sum('visitors'),
                'pageViews'      => $dt->sum('pageViews'),
                'totalPageViews' => $data->sum('pageViews'),
                'totalVisitors'  => $data->sum('visitors'),
            ];
        });

        $pageSize  = 20;
        $paginated = CollectionHelper::paginate($array, $pageSize);

        return $paginated;
    }

    private static function Types()
    {
        return [
            'daily'   => 0,
            'weekly'  => 7,
            'monthly' => 30,
            'yearly'  => 365,
        ];
    }

    private static function TypeName()
    {
        return [
            'daily'   => 'روزانه',
            'weekly'  => 'هفتگی',
            'monthly' => 'ماهانه',
            'yearly'  => 'سالانه',
        ];
    }

    private function getVisitorsAmar($data, $type)
    {
        $newData = collect($data)->map(function ($dt) {
            return [
                'date'      => explode(' ', jdate($dt['date'])->toString())[0],
                'visitors'  => $dt['visitors'],
                'pageViews' => $dt['pageViews'],
                'pageTitle' => $dt['pageTitle'],
                'month'     => jdate($dt['date'])->format('%B'),
            ];
        });

        $groupByType = $type == 'yearly' ? 'month' : 'date';
        return $newData->groupBy($groupByType)->map(function ($dt) {
            return [
               'visitors' => $dt->sum('visitors'),
            ];
        });
    }

    private function getPageViewsAmar($data, $type)
    {
        $newData = collect($data)->map(function ($dt) {
            return [
                'date'      => explode(' ', jdate($dt['date'])->toString())[0],
                'visitors'  => $dt['visitors'],
                'pageViews' => $dt['pageViews'],
                'pageTitle' => $dt['pageTitle'],
                'month'     => jdate($dt['date'])->format('%B'),
            ];
        });
        $groupByType = $type == 'yearly' ? 'month' : 'date';
        return $newData->groupBy($groupByType)->map(function ($dt) {
            return [
                'pageViews' => $dt->sum('pageViews'),
            ];
        });
    }
}
