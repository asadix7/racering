<?php


namespace App\Competition\Commands;


use App\Models\FakeMatch;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AddMatchCompetitionCommand {

    protected $user;
    protected $request;
    public function __construct(Request $request)
    {
        $this->request = $request;
    }
    public function execute($competition)
    {




        $step  = $this->request->get('step');
        $host_name  = $this->request->get('host_name');
        $host_score  = $this->request->get('host_score');
        $guest_name = $this->request->get('guest_name');
        $guest_score = $this->request->get('guest_score');

        $winner = $this->request->get('winner');


        $data= $this->request->except(['action','token']);
        $data['status'] = 5;
        if ( isset($data['winner']) && $data['winner']!='tie')
        {
            $data['winner'] = $data['winner'] == 'host' ? $data['host_name'] : $data['guest_name'];
        }
        $data['end_at'] = Carbon::now();

        // dd($data);
        if($this->request->get('id')!='undefined'){

            dd( FakeMatch::find($id));

            $match = FakeMatch::find($this->request->get('id'))->update($data);

        }
        else{
// dd($this->request->all());

            $match = FakeMatch::create($data);
        }




        $results = [
            'ok'     => true,
            'msg'    => 'مسابقه با موفقیت ساخته شد',
            'result' => $match,
        ];
        return $results;
    }

}